<?php
// app/Services/BackupEngine.php

namespace App\Services;

use App\Core\Database;
use App\Models\Backup;
use App\Models\BackupSetting;
use App\Models\AuditLog;
use ZipArchive;
use Exception;

class BackupEngine
{
    private string $storagePath;
    private array $dbConfig;

    public function __construct()
    {
        $this->storagePath = rtrim(self::getBackupDirectory(), '/\\');
        $this->ensureStorageDirectory();
        $this->dbConfig = require __DIR__ . '/../../config/database.php';
    }

    public static function getBackupDirectory(): string
    {
        $custom = BackupSetting::get('backup_storage_path');
        if ($custom && is_dir($custom)) {
            return $custom;
        }
        return __DIR__ . '/../../storage/backups';
    }

    private function ensureStorageDirectory(): void
    {
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }

        // Security: Create .htaccess to prevent direct browser access
        $htaccess = $this->storagePath . '/.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Order deny,allow\nDeny from all\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n");
        }
    }

    /**
     * Check available storage space against minimum requirement
     */
    public function checkStorageSpace(int $requiredBytes = 524288000): array
    {
        $freeSpace = @disk_free_space($this->storagePath);
        $minSpaceMb = (int)BackupSetting::get('min_free_space_mb', '500');
        $minSpaceBytes = max($minSpaceMb * 1024 * 1024, $requiredBytes);

        if ($freeSpace === false) {
            return ['status' => true, 'free_space' => 0, 'message' => 'Unable to determine disk space'];
        }

        if ($freeSpace < $minSpaceBytes) {
            $freeMb = round($freeSpace / (1024 * 1024), 2);
            $reqMb = round($minSpaceBytes / (1024 * 1024), 2);
            return [
                'status' => false,
                'free_space' => $freeSpace,
                'free_mb' => $freeMb,
                'required_mb' => $reqMb,
                'message' => "Insufficient backup storage space. Required: {$reqMb} MB, Available: {$freeMb} MB."
            ];
        }

        return ['status' => true, 'free_space' => $freeSpace, 'free_mb' => round($freeSpace / (1024 * 1024), 2)];
    }

    /**
     * Locate mysqldump executable path on Windows/Laragon/System
     */
    private function getMysqldumpPath(): string
    {
        // 1. Search Laragon MySQL bin path
        $laragonGlob = glob('C:/laragon/bin/mysql/mysql-*/bin/mysqldump.exe');
        if (!empty($laragonGlob) && file_exists($laragonGlob[0])) {
            return $laragonGlob[0];
        }

        // 2. Common XAMPP / WAMP / MySQL paths
        $commonPaths = [
            'C:/xampp/mysql/bin/mysqldump.exe',
            'C:/wamp64/bin/mysql/mysql*/bin/mysqldump.exe',
            'C:/Program Files/MySQL/MySQL Server */bin/mysqldump.exe',
        ];
        foreach ($commonPaths as $pattern) {
            $matches = glob($pattern);
            if (!empty($matches) && file_exists($matches[0])) {
                return $matches[0];
            }
        }

        // 3. Fallback to global PATH
        return 'mysqldump';
    }

    /**
     * Locate mysql CLI executable path
     */
    private function getMysqlPath(): string
    {
        // 1. Search Laragon MySQL bin path
        $laragonGlob = glob('C:/laragon/bin/mysql/mysql-*/bin/mysql.exe');
        if (!empty($laragonGlob) && file_exists($laragonGlob[0])) {
            return $laragonGlob[0];
        }

        // 2. Common XAMPP / WAMP / MySQL paths
        $commonPaths = [
            'C:/xampp/mysql/bin/mysql.exe',
            'C:/wamp64/bin/mysql/mysql*/bin/mysql.exe',
            'C:/Program Files/MySQL/MySQL Server */bin/mysql.exe',
        ];
        foreach ($commonPaths as $pattern) {
            $matches = glob($pattern);
            if (!empty($matches) && file_exists($matches[0])) {
                return $matches[0];
            }
        }

        // 3. Fallback to global PATH
        return 'mysql';
    }

    /**
     * Create Database Dump Backup
     */
    public function createDatabaseBackup(string $triggerType = 'manual', ?int $userId = null, string $prefix = 'db'): array
    {
        // 1. Storage Check
        $spaceCheck = $this->checkStorageSpace(104857600); // 100MB minimum estimate
        if (!$spaceCheck['status']) {
            AuditLog::log('BACKUP_FAILED', 'backup', null, $spaceCheck['message']);
            return ['status' => false, 'message' => $spaceCheck['message']];
        }

        $timestamp = date('Y-m-d_H-i-s');
        $randomCode = strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 6));
        $backupId = "BK-{$prefix}-" . date('Ymd-His') . "-{$randomCode}";
        $fileName = "ctp_challan_db_{$timestamp}_{$randomCode}.sql";
        $filePath = $this->storagePath . DIRECTORY_SEPARATOR . $fileName;

        // Register initial record in DB
        $dbRecordId = Backup::create([
            'backup_id' => $backupId,
            'backup_type' => 'database',
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => 0,
            'status' => 'pending',
            'verification_status' => 'unverified',
            'created_by_type' => $triggerType,
            'created_by_user_id' => $userId,
            'db_name' => $this->dbConfig['dbname'],
            'db_version' => $this->getMySQLVersion(),
            'app_version' => '1.0',
        ]);

        $mysqldump = $this->getMysqldumpPath();
        $cnfFile = tempnam(sys_get_temp_dir(), 'ctp_my_');
        $cnfContent = "[client]\n"
            . "host=\"" . addslashes($this->dbConfig['host']) . "\"\n"
            . "port=" . (int)$this->dbConfig['port'] . "\n"
            . "user=\"" . addslashes($this->dbConfig['username']) . "\"\n"
            . "password=\"" . addslashes($this->dbConfig['password']) . "\"\n"
            . "default-character-set=" . addslashes($this->dbConfig['charset']) . "\n";
        file_put_contents($cnfFile, $cnfContent);

        $cmd = sprintf(
            '"%s" --defaults-extra-file="%s" --single-transaction --quick --routines --triggers --events --extended-insert "%s" > "%s"',
            $mysqldump,
            $cnfFile,
            $this->dbConfig['dbname'],
            $filePath
        );

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($cmd, $descriptors, $pipes);
        $stderr = '';

        if (is_resource($process)) {
            fclose($pipes[0]);
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);
        } else {
            $exitCode = -1;
            $stderr = 'Failed to execute mysqldump process.';
        }

        @unlink($cnfFile);

        if ($exitCode !== 0 || !file_exists($filePath) || filesize($filePath) === 0) {
            $errorMsg = "mysqldump execution failed (Exit code {$exitCode}): " . trim($stderr);
            Backup::update($dbRecordId, [
                'status' => 'failed',
                'error_message' => $errorMsg,
            ]);
            AuditLog::log('BACKUP_FAILED', 'backup', $backupId, $errorMsg);
            return ['status' => false, 'message' => $errorMsg];
        }

        $fileSize = filesize($filePath);
        $checksum = hash_file('sha256', $filePath);

        $manifest = [
            'backup_id' => $backupId,
            'backup_type' => 'database',
            'created_at' => date('Y-m-d H:i:s'),
            'created_by_type' => $triggerType,
            'created_by_user_id' => $userId,
            'db_name' => $this->dbConfig['dbname'],
            'db_version' => $this->getMySQLVersion(),
            'app_version' => '1.0',
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'checksum_sha256' => $checksum,
        ];

        Backup::update($dbRecordId, [
            'status' => 'success',
            'file_size' => $fileSize,
            'checksum' => $checksum,
            'manifest_data' => $manifest,
        ]);

        AuditLog::log('BACKUP_CREATED', 'backup', $backupId, "Database backup created successfully. Size: " . round($fileSize / 1048576, 2) . " MB");

        // Auto verify if enabled
        if (BackupSetting::get('auto_verify') === '1') {
            $this->verifyBackup($dbRecordId);
        }

        return [
            'status' => true,
            'backup_id' => $backupId,
            'db_record_id' => $dbRecordId,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'file_size_formatted' => $this->formatBytes($fileSize),
            'checksum' => $checksum,
        ];
    }

    /**
     * Create Application Files Backup (ZIP archive)
     */
    public function createApplicationBackup(string $triggerType = 'manual', ?int $userId = null): array
    {
        $spaceCheck = $this->checkStorageSpace(104857600);
        if (!$spaceCheck['status']) {
            AuditLog::log('BACKUP_FAILED', 'backup', null, $spaceCheck['message']);
            return ['status' => false, 'message' => $spaceCheck['message']];
        }

        if (!class_exists('ZipArchive')) {
            $msg = 'PHP ZipArchive extension is not enabled on this server.';
            AuditLog::log('BACKUP_FAILED', 'backup', null, $msg);
            return ['status' => false, 'message' => $msg];
        }

        $timestamp = date('Y-m-d_H-i-s');
        $randomCode = strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 6));
        $backupId = "BK-app-" . date('Ymd-His') . "-{$randomCode}";
        $fileName = "ctp_challan_app_{$timestamp}_{$randomCode}.zip";
        $filePath = $this->storagePath . DIRECTORY_SEPARATOR . $fileName;

        $dbRecordId = Backup::create([
            'backup_id' => $backupId,
            'backup_type' => 'application',
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => 0,
            'status' => 'pending',
            'verification_status' => 'unverified',
            'created_by_type' => $triggerType,
            'created_by_user_id' => $userId,
            'app_version' => '1.0',
        ]);

        $rootPath = realpath(__DIR__ . '/../../');
        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $msg = "Unable to create ZIP archive at {$filePath}";
            Backup::update($dbRecordId, ['status' => 'failed', 'error_message' => $msg]);
            AuditLog::log('BACKUP_FAILED', 'backup', $backupId, $msg);
            return ['status' => false, 'message' => $msg];
        }

        $includeDirs = ['app', 'config', 'database', 'public', 'routes', 'storage/uploads'];
        $includeFiles = ['composer.json', '.htaccess'];

        foreach ($includeDirs as $dir) {
            $absDir = $rootPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir);
            if (!is_dir($absDir)) continue;

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($absDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $file) {
                if ($file->isDir()) continue;
                $filePathReal = $file->getRealPath();
                $relativePath = substr($filePathReal, strlen($rootPath) + 1);
                $zip->addFile($filePathReal, str_replace('\\', '/', $relativePath));
            }
        }

        foreach ($includeFiles as $f) {
            $absF = $rootPath . DIRECTORY_SEPARATOR . $f;
            if (file_exists($absF)) {
                $zip->addFile($absF, $f);
            }
        }

        $zip->close();

        if (!file_exists($filePath) || filesize($filePath) === 0) {
            $msg = 'Application ZIP archive creation failed or output file is empty.';
            Backup::update($dbRecordId, ['status' => 'failed', 'error_message' => $msg]);
            AuditLog::log('BACKUP_FAILED', 'backup', $backupId, $msg);
            return ['status' => false, 'message' => $msg];
        }

        $fileSize = filesize($filePath);
        $checksum = hash_file('sha256', $filePath);

        $manifest = [
            'backup_id' => $backupId,
            'backup_type' => 'application',
            'created_at' => date('Y-m-d H:i:s'),
            'created_by_type' => $triggerType,
            'created_by_user_id' => $userId,
            'app_version' => '1.0',
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'checksum_sha256' => $checksum,
        ];

        Backup::update($dbRecordId, [
            'status' => 'success',
            'file_size' => $fileSize,
            'checksum' => $checksum,
            'manifest_data' => $manifest,
        ]);

        AuditLog::log('BACKUP_CREATED', 'backup', $backupId, "Application files backup created successfully. Size: " . round($fileSize / 1048576, 2) . " MB");

        if (BackupSetting::get('auto_verify') === '1') {
            $this->verifyBackup($dbRecordId);
        }

        return [
            'status' => true,
            'backup_id' => $backupId,
            'db_record_id' => $dbRecordId,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'file_size_formatted' => $this->formatBytes($fileSize),
            'checksum' => $checksum,
        ];
    }

    /**
     * Create Complete Backup Package (DB Dump + App ZIP + Manifest inside one ZIP)
     */
    public function createCompleteBackup(string $triggerType = 'manual', ?int $userId = null): array
    {
        $spaceCheck = $this->checkStorageSpace(209715200); // 200MB check
        if (!$spaceCheck['status']) {
            AuditLog::log('BACKUP_FAILED', 'backup', null, $spaceCheck['message']);
            return ['status' => false, 'message' => $spaceCheck['message']];
        }

        if (!class_exists('ZipArchive')) {
            return ['status' => false, 'message' => 'PHP ZipArchive extension is required for complete backups.'];
        }

        $timestamp = date('Y-m-d_H-i-s');
        $randomCode = strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 6));
        $backupId = "BK-FULL-" . date('Ymd-His') . "-{$randomCode}";
        $fileName = "ctp_challan_complete_{$timestamp}_{$randomCode}.zip";
        $filePath = $this->storagePath . DIRECTORY_SEPARATOR . $fileName;

        $dbRecordId = Backup::create([
            'backup_id' => $backupId,
            'backup_type' => 'complete',
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => 0,
            'status' => 'pending',
            'verification_status' => 'unverified',
            'created_by_type' => $triggerType,
            'created_by_user_id' => $userId,
            'db_name' => $this->dbConfig['dbname'],
            'db_version' => $this->getMySQLVersion(),
            'app_version' => '1.0',
        ]);

        // 1. Create temporary database backup
        $tempDbRes = $this->createDatabaseBackup($triggerType, $userId, 'fulltemp');
        if (!$tempDbRes['status']) {
            Backup::update($dbRecordId, ['status' => 'failed', 'error_message' => 'Database backup sub-step failed: ' . $tempDbRes['message']]);
            return ['status' => false, 'message' => 'Complete backup failed during DB export: ' . $tempDbRes['message']];
        }

        $tempDbRec = Backup::findById($tempDbRes['db_record_id']);
        $sqlDumpPath = $tempDbRec['file_path'];

        // 2. Create ZIP package
        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            Backup::update($dbRecordId, ['status' => 'failed', 'error_message' => 'Failed to create final ZIP package']);
            return ['status' => false, 'message' => 'Failed to create complete ZIP package.'];
        }

        // Add database dump SQL into database/ subfolder inside ZIP
        $zip->addFile($sqlDumpPath, 'database/' . basename($sqlDumpPath));

        // Add application source files
        $rootPath = realpath(__DIR__ . '/../../');
        $includeDirs = ['app', 'config', 'database', 'public', 'routes', 'storage/uploads'];
        $includeFiles = ['composer.json', '.htaccess'];

        foreach ($includeDirs as $dir) {
            $absDir = $rootPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir);
            if (!is_dir($absDir)) continue;

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($absDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $file) {
                if ($file->isDir()) continue;
                $filePathReal = $file->getRealPath();
                $relativePath = substr($filePathReal, strlen($rootPath) + 1);
                $zip->addFile($filePathReal, 'application/' . str_replace('\\', '/', $relativePath));
            }
        }

        foreach ($includeFiles as $f) {
            $absF = $rootPath . DIRECTORY_SEPARATOR . $f;
            if (file_exists($absF)) {
                $zip->addFile($absF, 'application/' . $f);
            }
        }

        // Add Manifest JSON
        $manifest = [
            'backup_id' => $backupId,
            'backup_type' => 'complete',
            'created_at' => date('Y-m-d H:i:s'),
            'created_by_type' => $triggerType,
            'created_by_user_id' => $userId,
            'db_name' => $this->dbConfig['dbname'],
            'db_version' => $this->getMySQLVersion(),
            'app_version' => '1.0',
            'file_name' => $fileName,
            'included_database_dump' => basename($sqlDumpPath),
            'included_application' => true,
        ];

        $zip->addFromString('backup-manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();

        // Cleanup temporary database dump record & file
        @unlink($sqlDumpPath);
        Backup::delete($tempDbRes['db_record_id']);

        if (!file_exists($filePath) || filesize($filePath) === 0) {
            $msg = 'Complete ZIP package creation failed.';
            Backup::update($dbRecordId, ['status' => 'failed', 'error_message' => $msg]);
            AuditLog::log('BACKUP_FAILED', 'backup', $backupId, $msg);
            return ['status' => false, 'message' => $msg];
        }

        $fileSize = filesize($filePath);
        $checksum = hash_file('sha256', $filePath);
        $manifest['file_size'] = $fileSize;
        $manifest['checksum_sha256'] = $checksum;

        Backup::update($dbRecordId, [
            'status' => 'success',
            'file_size' => $fileSize,
            'checksum' => $checksum,
            'manifest_data' => $manifest,
        ]);

        AuditLog::log('BACKUP_CREATED', 'backup', $backupId, "Complete backup package created successfully. Size: " . round($fileSize / 1048576, 2) . " MB");

        if (BackupSetting::get('auto_verify') === '1') {
            $this->verifyBackup($dbRecordId);
        }

        return [
            'status' => true,
            'backup_id' => $backupId,
            'db_record_id' => $dbRecordId,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'file_size_formatted' => $this->formatBytes($fileSize),
            'checksum' => $checksum,
        ];
    }

    /**
     * Verify Backup Integrity & Structure
     */
    public function verifyBackup(int $id): array
    {
        $backup = Backup::findById($id);
        if (!$backup) {
            return ['status' => false, 'message' => 'Backup record not found.'];
        }

        $filePath = $backup['file_path'];

        // 1. File existence check
        if (!file_exists($filePath)) {
            Backup::update($id, [
                'verification_status' => 'failed',
                'error_message' => 'Backup file missing from storage path',
            ]);
            AuditLog::log('BACKUP_VERIFICATION_FAILED', 'backup', $backup['backup_id'], 'Backup file missing from disk');
            return ['status' => false, 'message' => 'Backup file missing on disk.'];
        }

        // 2. File size check (> 0)
        $currentSize = filesize($filePath);
        if ($currentSize === 0) {
            Backup::update($id, [
                'verification_status' => 'failed',
                'error_message' => 'Backup file size is 0 bytes',
            ]);
            AuditLog::log('BACKUP_VERIFICATION_FAILED', 'backup', $backup['backup_id'], 'Backup file size is 0 bytes');
            return ['status' => false, 'message' => 'Backup file size is 0 bytes.'];
        }

        // 3. Checksum verification
        $currentHash = hash_file('sha256', $filePath);
        if (!empty($backup['checksum']) && $backup['checksum'] !== $currentHash) {
            Backup::update($id, [
                'verification_status' => 'failed',
                'error_message' => 'SHA256 checksum mismatch. File may be corrupted or modified.',
            ]);
            AuditLog::log('BACKUP_VERIFICATION_FAILED', 'backup', $backup['backup_id'], 'Checksum mismatch');
            return ['status' => false, 'message' => 'SHA256 checksum validation failed.'];
        }

        // 4. Type specific structural audit
        if ($backup['backup_type'] === 'database') {
            // Read first and last 2048 bytes to verify SQL structure
            $fp = fopen($filePath, 'rb');
            $header = fread($fp, 2048);
            fseek($fp, max(0, $currentSize - 2048));
            $footer = fread($fp, 2048);
            fclose($fp);

            if (strpos($header, 'MySQL dump') === false && strpos($header, 'CREATE TABLE') === false) {
                Backup::update($id, [
                    'verification_status' => 'failed',
                    'error_message' => 'Database SQL header validation failed. Invalid dump format.',
                ]);
                AuditLog::log('BACKUP_VERIFICATION_FAILED', 'backup', $backup['backup_id'], 'SQL header invalid');
                return ['status' => false, 'message' => 'Invalid MySQL dump header format.'];
            }

            if (strpos($footer, 'Dump completed on') === false) {
                // Warning note: Extended inserts might end cleanly slightly differently, check if CREATE TABLE or INSERT exists
                if (strpos($footer, ';') === false) {
                    Backup::update($id, [
                        'verification_status' => 'failed',
                        'error_message' => 'Database SQL footer validation failed. File may be truncated.',
                    ]);
                    AuditLog::log('BACKUP_VERIFICATION_FAILED', 'backup', $backup['backup_id'], 'SQL footer truncated');
                    return ['status' => false, 'message' => 'Database SQL file appears incomplete or truncated.'];
                }
            }
        } elseif ($backup['backup_type'] === 'application' || $backup['backup_type'] === 'complete') {
            if (class_exists('ZipArchive')) {
                $zip = new ZipArchive();
                $res = $zip->open($filePath, ZipArchive::CHECKCONS);
                if ($res !== true) {
                    Backup::update($id, [
                        'verification_status' => 'failed',
                        'error_message' => "ZIP Archive consistency check failed (Error code {$res})",
                    ]);
                    AuditLog::log('BACKUP_VERIFICATION_FAILED', 'backup', $backup['backup_id'], 'ZIP consistency check failed');
                    return ['status' => false, 'message' => 'ZIP archive consistency check failed. File is corrupted.'];
                }
                $zip->close();
            }
        }

        $now = date('Y-m-d H:i:s');
        Backup::update($id, [
            'verification_status' => 'verified',
            'verified_at' => $now,
            'checksum' => $currentHash,
            'file_size' => $currentSize,
        ]);

        AuditLog::log('BACKUP_VERIFIED', 'backup', $backup['backup_id'], 'Backup verified successfully. Integrity and structure passed.');

        return [
            'status' => true,
            'message' => 'Backup verification completed successfully. Hash & structural audit passed.',
            'checksum' => $currentHash,
            'verified_at' => $now,
        ];
    }

    /**
     * Safe Restore Engine with Mandatory Pre-Restore Safety Backup
     */
    public function restoreBackup(int $id, int $userId, string $confirmationText): array
    {
        $requiredConfirmation = "I UNDERSTAND THAT RESTORE MAY REPLACE CURRENT DATA.";
        if (trim($confirmationText) !== $requiredConfirmation) {
            return ['status' => false, 'message' => 'Invalid confirmation text. Restore cancelled.'];
        }

        $targetBackup = Backup::findById($id);
        if (!$targetBackup) {
            return ['status' => false, 'message' => 'Target backup record not found.'];
        }

        if (!file_exists($targetBackup['file_path'])) {
            return ['status' => false, 'message' => 'Target backup file does not exist on storage.'];
        }

        // STEP 13: PRE-RESTORE SAFETY BACKUP IS MANDATORY
        AuditLog::log('RESTORE_STARTED', 'backup', $targetBackup['backup_id'], "Pre-restore safety backup initiated prior to restoring {$targetBackup['backup_id']}");

        $safetyResult = $this->createDatabaseBackup('manual', $userId, 'pre_restore_safety');
        if (!$safetyResult['status']) {
            $errMsg = "RESTORE CANCELLED: Pre-restore safety backup failed: " . $safetyResult['message'];
            AuditLog::log('RESTORE_FAILED', 'backup', $targetBackup['backup_id'], $errMsg);
            return ['status' => false, 'message' => $errMsg];
        }

        // Verify safety backup
        $safetyVerify = $this->verifyBackup($safetyResult['db_record_id']);
        if (!$safetyVerify['status']) {
            $errMsg = "RESTORE CANCELLED: Mandatory pre-restore safety backup could not be verified!";
            AuditLog::log('RESTORE_FAILED', 'backup', $targetBackup['backup_id'], $errMsg);
            return ['status' => false, 'message' => $errMsg];
        }

        // Determine SQL path to restore
        $sqlToRestore = null;
        $tempExtractedSql = null;

        if ($targetBackup['backup_type'] === 'database') {
            $sqlToRestore = $targetBackup['file_path'];
        } elseif ($targetBackup['backup_type'] === 'complete') {
            // Extract database dump from complete ZIP package
            if (!class_exists('ZipArchive')) {
                return ['status' => false, 'message' => 'ZipArchive extension required to restore complete package.'];
            }
            $zip = new ZipArchive();
            if ($zip->open($targetBackup['file_path']) === true) {
                // Find .sql inside database/
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = $zip->getNameIndex($i);
                    if (strpos($entry, 'database/') === 0 && str_ends_with($entry, '.sql')) {
                        $tempExtractedSql = tempnam(sys_get_temp_dir(), 'ctp_restore_');
                        file_put_contents($tempExtractedSql, $zip->getFromIndex($i));
                        $sqlToRestore = $tempExtractedSql;
                        break;
                    }
                }
                $zip->close();
            }
        } else {
            return ['status' => false, 'message' => 'Application-only backups cannot be restored automatically via database restore engine.'];
        }

        if (!$sqlToRestore || !file_exists($sqlToRestore)) {
            if ($tempExtractedSql) @unlink($tempExtractedSql);
            return ['status' => false, 'message' => 'Could not extract restorable database SQL file from target backup package.'];
        }

        // STEP 14: Execute MySQL Restore
        $mysqlBin = $this->getMysqlPath();
        $cnfFile = tempnam(sys_get_temp_dir(), 'ctp_my_res_');
        $cnfContent = "[client]\n"
            . "host=\"" . addslashes($this->dbConfig['host']) . "\"\n"
            . "port=" . (int)$this->dbConfig['port'] . "\n"
            . "user=\"" . addslashes($this->dbConfig['username']) . "\"\n"
            . "password=\"" . addslashes($this->dbConfig['password']) . "\"\n"
            . "default-character-set=" . addslashes($this->dbConfig['charset']) . "\n";
        file_put_contents($cnfFile, $cnfContent);

        $cmd = sprintf(
            '"%s" --defaults-extra-file="%s" "%s"',
            $mysqlBin,
            $cnfFile,
            $this->dbConfig['dbname']
        );

        $descriptors = [
            0 => ['file', $sqlToRestore, 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($cmd, $descriptors, $pipes);
        $stderr = '';

        if (is_resource($process)) {
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);
        } else {
            $exitCode = -1;
            $stderr = 'Failed to execute mysql restore process.';
        }

        @unlink($cnfFile);
        if ($tempExtractedSql) @unlink($tempExtractedSql);

        if ($exitCode !== 0) {
            $errorMsg = "Database restore command failed (Exit code {$exitCode}): " . trim($stderr);
            AuditLog::log('RESTORE_FAILED', 'backup', $targetBackup['backup_id'], $errorMsg);
            return ['status' => false, 'message' => $errorMsg];
        }

        AuditLog::log('RESTORE_COMPLETED', 'backup', $targetBackup['backup_id'], "Database successfully restored from backup {$targetBackup['backup_id']}. Safety backup preserved.");

        return [
            'status' => true,
            'message' => "Database successfully restored from backup [{$targetBackup['backup_id']}]. Pre-restore safety backup [{$safetyResult['backup_id']}] was created and verified.",
            'safety_backup_id' => $safetyResult['backup_id'],
        ];
    }

    /**
     * Delete Backup File & Record safely with Retention Protections
     */
    public function deleteBackup(int $id, ?int $userId = null): array
    {
        $backup = Backup::findById($id);
        if (!$backup) {
            return ['status' => false, 'message' => 'Backup record not found.'];
        }

        // SAFETY CONTROL: NEVER DELETE THE ONLY SUCCESSFUL BACKUP
        $successfulCount = Backup::countSuccessful();
        if ($backup['status'] === 'success' && $successfulCount <= 1) {
            return ['status' => false, 'message' => 'PROTECTION DENIED: Cannot delete the ONLY available successful backup.'];
        }

        if (file_exists($backup['file_path'])) {
            @unlink($backup['file_path']);
        }

        Backup::delete($id);
        AuditLog::log('BACKUP_DELETED', 'backup', $backup['backup_id'], "Backup file {$backup['file_name']} deleted by user ID " . ($userId ?? 'system'));

        return ['status' => true, 'message' => "Backup {$backup['backup_id']} deleted successfully."];
    }

    /**
     * Enforce Configured Retention Rules safely
     */
    public function enforceRetention(): array
    {
        $dailyKeep = (int)BackupSetting::get('retention_daily', '7');

        $backups = Backup::all(['status' => 'success']);
        $totalSuccessful = count($backups);

        if ($totalSuccessful <= 1) {
            return ['status' => true, 'deleted_count' => 0, 'message' => 'Retention check skipped: Only 1 backup available.'];
        }

        $deletedCount = 0;

        // Keep the latest $dailyKeep backups, remove older if count exceeds limit
        if ($totalSuccessful > $dailyKeep) {
            $toConsider = array_slice($backups, $dailyKeep);
            foreach ($toConsider as $oldB) {
                // Double check count before deletion
                if (Backup::countSuccessful() <= 1) break;

                $res = $this->deleteBackup((int)$oldB['id'], null);
                if ($res['status']) {
                    $deletedCount++;
                }
            }
        }

        return [
            'status' => true,
            'deleted_count' => $deletedCount,
            'message' => "Retention cleanup executed. {$deletedCount} old backups pruned.",
        ];
    }

    private function getMySQLVersion(): string
    {
        try {
            $row = Database::fetchOne("SELECT VERSION() as ver");
            return $row['ver'] ?? 'MySQL 8.4';
        } catch (Exception $e) {
            return 'MySQL 8.4';
        }
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

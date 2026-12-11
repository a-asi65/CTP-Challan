<?php
// app/Controllers/BackupController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Response;
use App\Models\Backup;
use App\Models\BackupSetting;
use App\Models\AuditLog;
use App\Services\BackupEngine;

class BackupController extends Controller
{
    private BackupEngine $engine;

    public function __construct()
    {
        parent::__construct();
        $this->engine = new BackupEngine();
    }

    /**
     * Dashboard View for Backup & Recovery
     */
    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);

        $stats = Backup::getStats();
        $recentBackups = Backup::all(['limit' => 15]);
        $settings = BackupSetting::all();
        $storageSpace = $this->engine->checkStorageSpace();

        $this->render('backup/index', [
            'title' => 'Backup & Disaster Recovery - CTP Faisalabad',
            'stats' => $stats,
            'recentBackups' => $recentBackups,
            'settings' => $settings,
            'storageSpace' => $storageSpace,
        ]);
    }

    /**
     * Full Searchable Backup History View
     */
    public function history(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);

        $filters = [
            'backup_type'         => $this->request->get('backup_type'),
            'status'              => $this->request->get('status'),
            'verification_status' => $this->request->get('verification_status'),
            'created_by_type'     => $this->request->get('created_by_type'),
            'date_from'           => $this->request->get('date_from'),
            'date_to'             => $this->request->get('date_to'),
        ];

        $backups = Backup::all($filters);

        $this->render('backup/history', [
            'title' => 'Backup History & Audit - CTP Faisalabad',
            'backups' => $backups,
            'filters' => $filters,
        ]);
    }

    /**
     * Backup Settings Page & Update Handler
     */
    public function settings(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);

        if ($this->request->isPost()) {
            $this->validateCsrf();

            $updated = [
                'backup_auto_enabled' => $this->request->post('backup_auto_enabled') ? '1' : '0',
                'backup_frequency'    => in_array($this->request->post('backup_frequency'), ['daily', 'weekly']) ? $this->request->post('backup_frequency') : 'daily',
                'backup_time'         => trim($this->request->post('backup_time') ?? '02:00'),
                'backup_types_auto'   => in_array($this->request->post('backup_types_auto'), ['database', 'complete']) ? $this->request->post('backup_types_auto') : 'complete',
                'retention_daily'     => max(1, (int)$this->request->post('retention_daily', 7)),
                'retention_weekly'    => max(1, (int)$this->request->post('retention_weekly', 4)),
                'retention_monthly'   => max(1, (int)$this->request->post('retention_monthly', 12)),
                'min_free_space_mb'   => max(100, (int)$this->request->post('min_free_space_mb', 500)),
                'auto_verify'         => $this->request->post('auto_verify') ? '1' : '0',
            ];

            BackupSetting::saveMany($updated);
            AuditLog::log('BACKUP_SETTINGS_UPDATED', 'backup', null, 'Backup configuration settings updated');

            Session::flash('success', 'Backup & Recovery settings updated successfully.');
            $appUrl = (require __DIR__ . '/../../config/app.php')['app_url'];
            $this->redirect($appUrl . '/backup/settings');
            return;
        }

        $settings = BackupSetting::all();
        $this->render('backup/settings', [
            'title' => 'Backup Configuration Settings - CTP Faisalabad',
            'settings' => $settings,
        ]);
    }

    /**
     * Handle Manual Backup Request (AJAX)
     */
    public function create(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $type = $this->request->post('backup_type') ?? 'complete';
        $userId = Auth::id();

        switch ($type) {
            case 'database':
                $result = $this->engine->createDatabaseBackup('manual', $userId);
                break;
            case 'application':
                $result = $this->engine->createApplicationBackup('manual', $userId);
                break;
            case 'complete':
            default:
                $result = $this->engine->createCompleteBackup('manual', $userId);
                break;
        }

        if ($result['status']) {
            $this->json([
                'status' => 'success',
                'message' => 'Backup created successfully!',
                'data' => $result,
            ]);
        } else {
            $this->json([
                'status' => 'error',
                'message' => $result['message'] ?? 'Backup creation failed.',
            ], 400);
        }
    }

    /**
     * Handle Manual Verification Request (AJAX)
     */
    public function verify(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $id = (int)$this->request->post('id');
        if (!$id) {
            $this->json(['status' => 'error', 'message' => 'Invalid backup ID.'], 400);
            return;
        }

        $res = $this->engine->verifyBackup($id);
        if ($res['status']) {
            $this->json(['status' => 'success', 'message' => $res['message'], 'data' => $res]);
        } else {
            $this->json(['status' => 'error', 'message' => $res['message']], 400);
        }
    }

    /**
     * Secure Download Handler for Backups
     */
    public function download(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);

        $id = (int)$this->request->get('id');
        $backup = Backup::findById($id);

        if (!$backup) {
            Session::flash('error', 'Backup record not found.');
            $appUrl = (require __DIR__ . '/../../config/app.php')['app_url'];
            $this->redirect($appUrl . '/backup');
            return;
        }

        $filePath = $backup['file_path'];
        $fileName = basename($backup['file_name']);

        // Path Traversal Security Protection
        $storageDir = realpath(BackupEngine::getBackupDirectory());
        $realFilePath = realpath($filePath);

        if (!$realFilePath || strpos($realFilePath, $storageDir) !== 0 || !file_exists($realFilePath)) {
            AuditLog::log('BACKUP_DOWNLOAD_BLOCKED', 'backup', $backup['backup_id'], 'Unauthorized or invalid backup file path');
            Session::flash('error', 'Security Violation: File is not accessible or missing.');
            $appUrl = (require __DIR__ . '/../../config/app.php')['app_url'];
            $this->redirect($appUrl . '/backup');
            return;
        }

        AuditLog::log('BACKUP_DOWNLOADED', 'backup', $backup['backup_id'], "Backup file {$fileName} downloaded by user " . Auth::user()['username']);

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($realFilePath));

        readfile($realFilePath);
        exit;
    }

    /**
     * Handle Database Restoration (AJAX)
     */
    public function restore(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $id = (int)$this->request->post('id');
        $confirmationText = trim($this->request->post('confirmation_text') ?? '');
        $userId = Auth::id();

        if (!$id) {
            $this->json(['status' => 'error', 'message' => 'Invalid backup ID selected.'], 400);
            return;
        }

        $result = $this->engine->restoreBackup($id, $userId, $confirmationText);

        if ($result['status']) {
            $this->json([
                'status' => 'success',
                'message' => $result['message'],
                'safety_backup_id' => $result['safety_backup_id'] ?? null,
            ]);
        } else {
            $this->json([
                'status' => 'error',
                'message' => $result['message'],
            ], 400);
        }
    }

    /**
     * Handle Backup Deletion (AJAX)
     */
    public function delete(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $id = (int)$this->request->post('id');
        $userId = Auth::id();

        if (!$id) {
            $this->json(['status' => 'error', 'message' => 'Invalid backup ID.'], 400);
            return;
        }

        $result = $this->engine->deleteBackup($id, $userId);

        if ($result['status']) {
            $this->json(['status' => 'success', 'message' => $result['message']]);
        } else {
            $this->json(['status' => 'error', 'message' => $result['message']], 400);
        }
    }

    /**
     * Export Printable Backup Report
     */
    public function exportReport(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);

        $stats = Backup::getStats();
        $backups = Backup::all(['limit' => 100]);
        $settings = BackupSetting::all();
        $storageSpace = $this->engine->checkStorageSpace();

        $this->render('backup/report', [
            'title' => 'Backup System Health Report - CTP Faisalabad',
            'stats' => $stats,
            'backups' => $backups,
            'settings' => $settings,
            'storageSpace' => $storageSpace,
        ], null); // Render standalone printable view without sidebar layout
    }
}

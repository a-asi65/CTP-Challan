<?php
// bin/cron_backup.php
/**
 * CTP Challan System - Automatic Backup CLI Runner
 * Designed for Windows Task Scheduler & Linux Cron Jobs.
 * 
 * Usage: php bin/cron_backup.php [--force]
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\BackupSetting;
use App\Models\AuditLog;
use App\Services\BackupEngine;

echo "=======================================================\n";
echo " CTP Faisalabad - Automatic Backup CLI Scheduler\n";
echo " Date: " . date('Y-m-d H:i:s') . "\n";
echo "=======================================================\n\n";

try {
    $settings = BackupSetting::all();
    $isForce = in_array('--force', $argv, true);

    if (!$isForce && ($settings['backup_auto_enabled'] ?? '1') !== '1') {
        echo "[!] Automatic backup scheduler is currently DISABLED in settings.\n";
        exit(0);
    }

    $lastRun = $settings['last_auto_run'] ?? '';
    $now = time();
    $scheduledTime = $settings['backup_time'] ?? '02:00';
    $frequency = $settings['backup_frequency'] ?? 'daily';
    $autoType = $settings['backup_types_auto'] ?? 'complete';

    // Frequency check logic
    if (!$isForce && !empty($lastRun)) {
        $lastRunTs = strtotime($lastRun);
        $hoursDiff = ($now - $lastRunTs) / 3600;

        if ($frequency === 'daily' && $hoursDiff < 20) {
            echo "[i] Daily backup was already executed recently ({$lastRun}). Skipping.\n";
            exit(0);
        }

        if ($frequency === 'weekly' && $hoursDiff < 140) {
            echo "[i] Weekly backup was already executed recently ({$lastRun}). Skipping.\n";
            exit(0);
        }
    }

    echo "[*] Initiating automatic {$autoType} backup...\n";

    $engine = new BackupEngine();

    if ($autoType === 'database') {
        $result = $engine->createDatabaseBackup('automatic', null);
    } else {
        $result = $engine->createCompleteBackup('automatic', null);
    }

    if (!$result['status']) {
        echo "[✗] AUTOMATIC BACKUP FAILED: " . ($result['message'] ?? 'Unknown error') . "\n";
        AuditLog::log('AUTOMATIC_BACKUP_FAILED', 'backup', null, $result['message'] ?? 'Unknown error');
        exit(1);
    }

    echo "[✓] AUTOMATIC BACKUP CREATED SUCCESSFULLY!\n";
    echo "    - Backup ID: {$result['backup_id']}\n";
    echo "    - File Name: {$result['file_name']}\n";
    echo "    - File Size: " . round($result['file_size'] / 1048576, 2) . " MB\n";
    echo "    - SHA256 Checksum: {$result['checksum']}\n\n";

    // Enforce retention policy
    echo "[*] Running backup retention cleanup...\n";
    $retentionRes = $engine->enforceRetention();
    echo "    - " . $retentionRes['message'] . "\n";

    // Update last auto run timestamp
    BackupSetting::set('last_auto_run', date('Y-m-d H:i:s'));

    echo "\n=======================================================\n";
    echo "[✓] ALL SCHEDULER OPERATIONS COMPLETED CLEANLY.\n";
    echo "=======================================================\n";
    exit(0);

} catch (Throwable $e) {
    echo "\n[✗] CRITICAL ERROR IN SCHEDULER: " . $e->getMessage() . "\n";
    exit(1);
}

<?php
// app/Views/backup/settings.php
?>
<div class="pagetitle d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1 text-dark fw-bold">
            <i class="bi bi-gear-fill text-primary me-2"></i>Backup Configuration & Scheduler
        </h1>
        <p class="text-muted small mb-0">Configure automatic background backups, retention policies, storage rules & server task scheduling.</p>
    </div>
    <div>
        <a href="<?= $appConfig['app_url'] ?>/backup" class="btn btn-outline-secondary shadow-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Settings Form -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                    <i class="bi bi-sliders text-success me-2"></i> Automatic Schedule & Retention Controls
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= $appConfig['app_url'] ?>/backup/settings">
                    <input type="hidden" name="_csrf_token" value="<?= \App\Core\Csrf::generateToken() ?>">

                    <!-- Enable Automatic Backup -->
                    <div class="form-check form-switch mb-4 p-3 bg-light rounded border">
                        <input class="form-check-input ms-0 me-3" type="checkbox" role="switch" id="backup_auto_enabled" name="backup_auto_enabled" value="1" <?= (($settings['backup_auto_enabled'] ?? '1') === '1') ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold text-dark" for="backup_auto_enabled">
                            Enable Server-Side Automatic Backups
                            <small class="text-muted d-block font-normal">When enabled, background tasks will execute backups according to the frequency and time set below.</small>
                        </label>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Execution Frequency</label>
                            <select name="backup_frequency" class="form-select">
                                <option value="daily" <?= (($settings['backup_frequency'] ?? 'daily') === 'daily') ? 'selected' : '' ?>>Daily Backup</option>
                                <option value="weekly" <?= (($settings['backup_frequency'] ?? 'daily') === 'weekly') ? 'selected' : '' ?>>Weekly Backup (Sundays)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Scheduled Time (24h)</label>
                            <input type="time" name="backup_time" value="<?= htmlspecialchars($settings['backup_time'] ?? '02:00') ?>" class="form-control" required>
                            <small class="text-muted">Recommended off-peak hours (e.g. 02:00 AM)</small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Automatic Backup Type</label>
                        <select name="backup_types_auto" class="form-select">
                            <option value="complete" <?= (($settings['backup_types_auto'] ?? 'complete') === 'complete') ? 'selected' : '' ?>>Complete Package (Database + Source Code + Uploads)</option>
                            <option value="database" <?= (($settings['backup_types_auto'] ?? 'complete') === 'database') ? 'selected' : '' ?>>Database Only (MySQL Dump)</option>
                        </select>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-trash3 text-danger me-2"></i>Backup Retention Policy</h6>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Keep Daily Copies</label>
                            <input type="number" name="retention_daily" value="<?= htmlspecialchars($settings['retention_daily'] ?? '7') ?>" min="1" max="60" class="form-control" required>
                            <small class="text-muted">Last N daily backups</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Keep Weekly Copies</label>
                            <input type="number" name="retention_weekly" value="<?= htmlspecialchars($settings['retention_weekly'] ?? '4') ?>" min="1" max="52" class="form-control" required>
                            <small class="text-muted">Last N weekly backups</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Keep Monthly Copies</label>
                            <input type="number" name="retention_monthly" value="<?= htmlspecialchars($settings['retention_monthly'] ?? '12') ?>" min="1" max="120" class="form-control" required>
                            <small class="text-muted">Last N monthly backups</small>
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 px-3 small border-0 mb-4">
                        <i class="bi bi-info-circle-fill me-1"></i> <strong>Safety Guarantee:</strong> Retention rules will <strong>NEVER</strong> delete the only existing backup file.
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-shield-check text-info me-2"></i>Storage & Integrity Rules</h6>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Minimum Storage Required (MB)</label>
                            <input type="number" name="min_free_space_mb" value="<?= htmlspecialchars($settings['min_free_space_mb'] ?? '500') ?>" min="100" class="form-control" required>
                            <small class="text-muted">Aborts backup if free space &lt; threshold</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Auto Verification</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="auto_verify" name="auto_verify" value="1" <?= (($settings['auto_verify'] ?? '1') === '1') ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="auto_verify">Run SHA256 checksum & SQL verification immediately after creation</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-success fw-semibold px-4">
                            <i class="bi bi-check-lg me-1"></i> Save Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Server Task Scheduler Setup Guide -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm bg-dark text-white">
            <div class="card-header bg-dark border-bottom border-secondary py-3">
                <h5 class="card-title mb-0 fw-bold text-white d-flex align-items-center">
                    <i class="bi bi-terminal-fill text-warning me-2"></i> Server Task Scheduler Setup
                </h5>
            </div>
            <div class="card-body p-4 text-light small">
                <p class="text-light">
                    The automatic backup module executes server-side non-interactively using PHP CLI. It runs even when no user is logged into the web app.
                </p>

                <h6 class="fw-bold text-warning mt-3">Option A: Windows Task Scheduler (Current Server)</h6>
                <ol class="ps-3 mb-3">
                    <li>Open <strong>Task Scheduler</strong> on Windows Server / Laragon host.</li>
                    <li>Click <strong>Create Basic Task...</strong> and name it <code>CTP_Challan_Auto_Backup</code>.</li>
                    <li>Set trigger to <strong>Daily</strong> at <code>02:00 AM</code>.</li>
                    <li>Action: <strong>Start a Program</strong></li>
                    <li>Program/script: <code>php.exe</code></li>
                    <li>Add arguments:
                        <div class="user-select-all p-2 bg-secondary text-white rounded font-monospace my-1" style="font-size: 0.78rem;">
                            "c:\laragon\www\CTP-Challan\bin\cron_backup.php"
                        </div>
                    </li>
                </ol>

                <h6 class="fw-bold text-warning mt-3">Option B: Linux / cPanel Cron Job</h6>
                <p class="mb-1">Add the following crontab line:</p>
                <div class="user-select-all p-2 bg-secondary text-white rounded font-monospace mb-3" style="font-size: 0.78rem;">
                    0 2 * * * /usr/bin/php /var/www/ctp-challan/bin/cron_backup.php &gt;/dev/null 2&gt;&amp;1
                </div>

                <div class="alert alert-secondary text-dark border-0 p-3 mb-0 small">
                    <i class="bi bi-lightbulb-fill text-warning me-1"></i> <strong>CLI Test Execution Command:</strong><br>
                    You can test the CLI scheduler execution right now by running:
                    <div class="user-select-all font-monospace fw-bold mt-1">php bin/cron_backup.php</div>
                </div>
            </div>
        </div>
    </div>
</div>

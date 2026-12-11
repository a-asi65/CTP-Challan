<?php
// app/Views/backup/index.php
?>
<div class="pagetitle d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1 text-dark fw-bold d-flex align-items-center">
            <i class="bi bi-shield-check text-success fs-2 me-2"></i>Backup & Disaster Recovery
        </h1>
        <p class="text-muted small mb-0">Manage automatic schedules, manual exports, storage health monitoring, integrity verification & safe system restore.</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" class="btn btn-success shadow-sm fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#createBackupModal">
            <i class="bi bi-plus-circle me-1"></i> Create Backup
        </button>
        <a href="<?= $appConfig['app_url'] ?>/backup/history" class="btn btn-outline-secondary shadow-sm fw-semibold">
            <i class="bi bi-journal-text me-1"></i> Full History
        </a>
        <a href="<?= $appConfig['app_url'] ?>/backup/settings" class="btn btn-outline-primary shadow-sm fw-semibold">
            <i class="bi bi-gear-fill me-1"></i> Settings
        </a>
        <a href="<?= $appConfig['app_url'] ?>/backup/report" target="_blank" class="btn btn-outline-info shadow-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Health Report
        </a>
    </div>
</div>

<!-- Storage Alert Notice if space low -->
<?php if (!$storageSpace['status']): ?>
    <div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-danger"></i>
        <div>
            <h5 class="alert-heading mb-1 fw-bold">Storage Warning!</h5>
            <p class="mb-0 small"><?= htmlspecialchars($storageSpace['message']) ?></p>
        </div>
    </div>
<?php endif; ?>

<!-- Health Indicators & KPI Cards -->
<div class="row g-3 mb-4">
    <!-- Storage Gauge -->
    <div class="col-xl-3 col-md-6">
        <div class="card h-100 border-0 shadow-sm border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Backup Storage Space</span>
                    <i class="bi bi-hdd-network text-success fs-4"></i>
                </div>
                <h4 class="fw-bold mb-1 text-dark"><?= $storageSpace['free_mb'] ?> MB <small class="fs-6 text-muted font-normal">Free</small></h4>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 85%;" aria-valuenow="85" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <small class="text-muted mt-2 d-block text-truncate" style="font-size: 0.75rem;" title="<?= htmlspecialchars(App\Services\BackupEngine::getBackupDirectory()) ?>">
                    Path: <?= htmlspecialchars(App\Services\BackupEngine::getBackupDirectory()) ?>
                </small>
            </div>
        </div>
    </div>

    <!-- Last Successful Backup -->
    <div class="col-xl-3 col-md-6">
        <div class="card h-100 border-0 shadow-sm border-start border-4 border-primary">
            <div class="card-body py-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Last Successful Backup</span>
                    <i class="bi bi-check-circle-fill text-primary fs-4"></i>
                </div>
                <?php if (!empty($stats['last_successful_backup'])): ?>
                    <h6 class="fw-bold mb-1 text-dark"><?= date('M d, Y h:i A', strtotime($stats['last_successful_backup']['created_at'])) ?></h6>
                    <div class="d-flex align-items-center gap-1 mt-1">
                        <span class="badge bg-primary text-uppercase"><?= $stats['last_successful_backup']['backup_type'] ?></span>
                        <small class="text-muted ms-1"><?= round($stats['last_successful_backup']['file_size'] / 1048576, 2) ?> MB</small>
                    </div>
                <?php else: ?>
                    <h6 class="fw-bold mb-1 text-muted">No backups created yet</h6>
                    <small class="text-muted">Click "Create Backup" to start</small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Last Verified Backup -->
    <div class="col-xl-3 col-md-6">
        <div class="card h-100 border-0 shadow-sm border-start border-4 border-info">
            <div class="card-body py-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Last Verified Backup</span>
                    <i class="bi bi-shield-check text-info fs-4"></i>
                </div>
                <?php if (!empty($stats['last_verified_backup'])): ?>
                    <h6 class="fw-bold mb-1 text-dark"><?= date('M d, Y h:i A', strtotime($stats['last_verified_backup']['verified_at'])) ?></h6>
                    <div class="d-flex align-items-center gap-1 mt-1">
                        <span class="badge bg-info text-dark">VERIFIED</span>
                        <small class="text-muted ms-1 font-monospace" style="font-size:0.75rem;"><?= htmlspecialchars($stats['last_verified_backup']['backup_id']) ?></small>
                    </div>
                <?php else: ?>
                    <h6 class="fw-bold mb-1 text-muted">No verified backups</h6>
                    <small class="text-muted">Verification pending</small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Scheduler Status -->
    <div class="col-xl-3 col-md-6">
        <div class="card h-100 border-0 shadow-sm border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Automatic Scheduler</span>
                    <i class="bi bi-clock-history text-warning fs-4"></i>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><?= ucfirst($settings['backup_frequency'] ?? 'daily') ?> @ <?= htmlspecialchars($settings['backup_time'] ?? '02:00') ?></h6>
                        <small class="text-muted">Retention: <?= htmlspecialchars($settings['retention_daily'] ?? '7') ?> copies</small>
                    </div>
                    <div>
                        <?php if (($settings['backup_auto_enabled'] ?? '1') === '1'): ?>
                            <span class="badge bg-success"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Active</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Disabled</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Backups Table -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
            <i class="bi bi-clock-history text-primary me-2"></i> Recent Backups Overview
        </h5>
        <span class="badge bg-light text-dark border">Showing latest <?= count($recentBackups) ?> entries</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="backupsTable">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Backup ID / Date</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Trigger</th>
                        <th>Status</th>
                        <th>Verification</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentBackups)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                No backups recorded yet. Click <strong>Create Backup</strong> to create your first backup.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentBackups as $b): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark font-monospace"><?= htmlspecialchars($b['backup_id']) ?></div>
                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('M d, Y h:i:s A', strtotime($b['created_at'])) ?></small>
                                </td>
                                <td>
                                    <?php if ($b['backup_type'] === 'complete'): ?>
                                        <span class="badge bg-primary"><i class="bi bi-box-seam me-1"></i> Complete</span>
                                    <?php elseif ($b['backup_type'] === 'database'): ?>
                                        <span class="badge bg-info text-dark"><i class="bi bi-database me-1"></i> Database</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><i class="bi bi-folder me-1"></i> Application</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold text-dark">
                                    <?= round($b['file_size'] / 1048576, 2) ?> MB
                                </td>
                                <td>
                                    <?php if ($b['created_by_type'] === 'automatic'): ?>
                                        <span class="badge bg-light text-dark border"><i class="bi bi-robot me-1 text-primary"></i> Auto</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border"><i class="bi bi-person me-1 text-secondary"></i> Manual</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($b['status'] === 'success'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold"><i class="bi bi-check-circle me-1"></i> Success</span>
                                    <?php elseif ($b['status'] === 'failed'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold" title="<?= htmlspecialchars($b['error_message'] ?? '') ?>"><i class="bi bi-x-circle me-1"></i> Failed</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle fw-semibold"><i class="bi bi-hourglass-split me-1"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($b['verification_status'] === 'verified'): ?>
                                        <span class="badge bg-success"><i class="bi bi-shield-check me-1"></i> Verified</span>
                                    <?php elseif ($b['verification_status'] === 'failed'): ?>
                                        <span class="badge bg-danger"><i class="bi bi-shield-x me-1"></i> Corrupted</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border"><i class="bi bi-shield-slash me-1"></i> Unverified</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="btn-group btn-group-sm">
                                        <!-- Verify Button -->
                                        <button type="button" class="btn btn-outline-info btn-verify" data-id="<?= $b['id'] ?>" title="Verify Integrity">
                                            <i class="bi bi-shield-check"></i>
                                        </button>

                                        <!-- Download Button -->
                                        <?php if ($b['status'] === 'success'): ?>
                                            <a href="<?= $appConfig['app_url'] ?>/backup/download?id=<?= $b['id'] ?>" class="btn btn-outline-primary" title="Download File">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        <?php endif; ?>

                                        <!-- Restore Button -->
                                        <?php if ($b['status'] === 'success' && ($b['backup_type'] === 'database' || $b['backup_type'] === 'complete')): ?>
                                            <button type="button" class="btn btn-outline-warning btn-restore" data-id="<?= $b['id'] ?>" data-bid="<?= htmlspecialchars($b['backup_id']) ?>" data-date="<?= date('M d, Y h:i A', strtotime($b['created_at'])) ?>" data-type="<?= $b['backup_type'] ?>" data-size="<?= round($b['file_size'] / 1048576, 2) ?> MB" title="Restore Database">
                                                <i class="bi bi-arrow-counterclockwise"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Delete Button -->
                                        <button type="button" class="btn btn-outline-danger btn-delete" data-id="<?= $b['id'] ?>" data-bid="<?= htmlspecialchars($b['backup_id']) ?>" title="Delete Backup">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal 1: Create Backup Modal -->
<div class="modal fade" id="createBackupModal" tabindex="-1" aria-labelledby="createBackupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold" id="createBackupModalLabel">
                    <i class="bi bi-plus-circle me-2"></i>Create New System Backup
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="createBackupForm">
                <input type="hidden" name="_csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                <div class="modal-body p-4">
                    <p class="text-muted small mb-3">Select the backup scope below. Backups will be generated cleanly using non-locking stream pipelines.</p>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Backup Scope / Type</label>
                        
                        <div class="form-check card p-3 mb-2 border-primary bg-light cursor-pointer">
                            <input class="form-check-input" type="radio" name="backup_type" id="typeComplete" value="complete" checked>
                            <label class="form-check-label fw-bold w-100" for="typeComplete">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><i class="bi bi-box-seam me-2 text-primary"></i>Complete Package (Recommended)</span>
                                    <span class="badge bg-primary">Full</span>
                                </div>
                                <small class="text-muted d-block mt-1 font-normal">Bundles full database dump + source code + file uploads + backup metadata manifest into a single ZIP archive.</small>
                            </label>
                        </div>

                        <div class="form-check card p-3 mb-2 border">
                            <input class="form-check-input" type="radio" name="backup_type" id="typeDatabase" value="database">
                            <label class="form-check-label fw-bold w-100" for="typeDatabase">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><i class="bi bi-database me-2 text-info"></i>Database Only</span>
                                    <span class="badge bg-info text-dark">MySQL</span>
                                </div>
                                <small class="text-muted d-block mt-1 font-normal">Exports complete MySQL database dump (all 16 tables, 1.2M rows, schemas, indexes, keys & routines).</small>
                            </label>
                        </div>

                        <div class="form-check card p-3 border">
                            <input class="form-check-input" type="radio" name="backup_type" id="typeApplication" value="application">
                            <label class="form-check-label fw-bold w-100" for="typeApplication">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><i class="bi bi-folder me-2 text-secondary"></i>Application Files Only</span>
                                    <span class="badge bg-secondary">Files</span>
                                </div>
                                <small class="text-muted d-block mt-1 font-normal">Archives application source code, controllers, models, routes, views, config & user uploads.</small>
                            </label>
                        </div>
                    </div>

                    <div id="createProgressNotice" class="d-none alert alert-info py-2 small mb-0">
                        <i class="bi bi-arrow-repeat spin me-2"></i> Creating backup... Please do not refresh the page.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-semibold" id="btnSubmitCreate">
                        <i class="bi bi-play-fill me-1"></i> Start Backup Creation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Restore Safety Confirmation Modal -->
<div class="modal fade" id="restoreModal" data-bs-backdrop="static" tabindex="-1" aria-labelledby="restoreModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title fw-bold" id="restoreModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>RESTORE SYSTEM DATABASE
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="restoreForm">
                <input type="hidden" name="_csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                <input type="hidden" name="id" id="restoreBackupId">
                <div class="modal-body p-4">
                    
                    <div class="alert alert-danger border-2 shadow-sm mb-4">
                        <h6 class="fw-bold mb-2 text-danger d-flex align-items-center">
                            <i class="bi bi-shield-slash-fill fs-4 me-2"></i> CRITICAL WARNING: RESTORE OVERWRITES CURRENT DATABASE
                        </h6>
                        <p class="mb-0 small">
                            Restoring a backup will <strong>REPLACE ALL CURRENT LIVE CHALLAN RECORDS, USERS, AND SETTINGS</strong> with the data contained inside the selected backup file.
                        </p>
                    </div>

                    <div class="card bg-light border-0 p-3 mb-4">
                        <h6 class="fw-bold text-dark mb-2">Target Backup Details:</h6>
                        <div class="row g-2 small">
                            <div class="col-6"><strong>Backup ID:</strong> <span id="resTargetBid" class="font-monospace text-primary"></span></div>
                            <div class="col-6"><strong>Date Created:</strong> <span id="resTargetDate"></span></div>
                            <div class="col-6"><strong>Backup Scope:</strong> <span id="resTargetType" class="text-uppercase badge bg-secondary"></span></div>
                            <div class="col-6"><strong>File Size:</strong> <span id="resTargetSize"></span></div>
                        </div>
                    </div>

                    <div class="card border-success bg-success-subtle p-3 mb-4">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-shield-lock-fill fs-2 text-success me-3"></i>
                            <div>
                                <h6 class="fw-bold text-success mb-1">Mandatory Pre-Restore Safety Control</h6>
                                <p class="mb-0 small text-success-emphasis">
                                    The system will <strong>AUTOMATICALLY CREATE AND VERIFY A FRESH SAFETY BACKUP</strong> of your current database right now before performing the restore. If the safety backup fails, restore will be aborted immediately.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">
                            To confirm restore, type the exact phrase below:
                        </label>
                        <div class="user-select-all p-2 bg-white border rounded font-monospace small mb-2 text-danger fw-bold">
                            I UNDERSTAND THAT RESTORE MAY REPLACE CURRENT DATA.
                        </div>
                        <input type="text" name="confirmation_text" id="restoreConfirmInput" class="form-control form-control-lg" placeholder="Type or copy exact phrase here..." autocomplete="off" required>
                    </div>

                    <div id="restoreProgressNotice" class="d-none alert alert-warning py-2 small mb-0">
                        <i class="bi bi-arrow-repeat spin me-2"></i> Creating pre-restore safety backup and executing database restore... Please wait.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-semibold" id="btnSubmitRestore" disabled>
                        <i class="bi bi-arrow-counterclockwise me-1"></i> RESTORE DATABASE NOW
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.spin {
    animation: spin 1s linear infinite;
    display: inline-block;
}
@keyframes spin {
    100% { transform: rotate(360deg); }
}
.cursor-pointer {
    cursor: pointer;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const appUrl = "<?= $appConfig['app_url'] ?>";

    // 1. Create Backup Form Handler
    const createForm = document.getElementById("createBackupForm");
    if (createForm) {
        createForm.addEventListener("submit", function(e) {
            e.preventDefault();
            const btn = document.getElementById("btnSubmitCreate");
            const notice = document.getElementById("createProgressNotice");
            btn.disabled = true;
            notice.classList.remove("d-none");

            const formData = new FormData(createForm);
            fetch(appUrl + "/backup/create", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                notice.classList.add("d-none");
                if (data.status === "success") {
                    alert("✓ " + data.message);
                    window.location.reload();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => {
                btn.disabled = false;
                notice.classList.add("d-none");
                alert("Network or execution error: " + err.message);
            });
        });
    }

    // 2. Verify Buttons Handler
    document.querySelectorAll(".btn-verify").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.getAttribute("data-id");
            if (!confirm("Run integrity & checksum verification on backup #" + id + "?")) return;
            
            const formData = new FormData();
            formData.append("id", id);
            formData.append("_csrf_token", "<?= \App\Core\Csrf::token() ?>");

            fetch(appUrl + "/backup/verify", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    alert("✓ Verification Passed!\n" + data.message + "\nSHA256 Hash: " + (data.data ? data.data.checksum : "OK"));
                    window.location.reload();
                } else {
                    alert("Verification Failed: " + data.message);
                    window.location.reload();
                }
            });
        });
    });

    // 3. Restore Modal Handler
    const restoreConfirmInput = document.getElementById("restoreConfirmInput");
    const btnSubmitRestore = document.getElementById("btnSubmitRestore");
    const requiredPhrase = "I UNDERSTAND THAT RESTORE MAY REPLACE CURRENT DATA.";

    document.querySelectorAll(".btn-restore").forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("restoreBackupId").value = this.getAttribute("data-id");
            document.getElementById("resTargetBid").textContent = this.getAttribute("data-bid");
            document.getElementById("resTargetDate").textContent = this.getAttribute("data-date");
            document.getElementById("resTargetType").textContent = this.getAttribute("data-type");
            document.getElementById("resTargetSize").textContent = this.getAttribute("data-size");
            
            restoreConfirmInput.value = "";
            btnSubmitRestore.disabled = true;

            const modal = new bootstrap.Modal(document.getElementById("restoreModal"));
            modal.show();
        });
    });

    if (restoreConfirmInput) {
        restoreConfirmInput.addEventListener("input", function() {
            btnSubmitRestore.disabled = (this.value.trim() !== requiredPhrase);
        });
    }

    const restoreForm = document.getElementById("restoreForm");
    if (restoreForm) {
        restoreForm.addEventListener("submit", function(e) {
            e.preventDefault();
            if (restoreConfirmInput.value.trim() !== requiredPhrase) return;

            btnSubmitRestore.disabled = true;
            document.getElementById("restoreProgressNotice").classList.remove("d-none");

            const formData = new FormData(restoreForm);
            fetch(appUrl + "/backup/restore", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btnSubmitRestore.disabled = false;
                document.getElementById("restoreProgressNotice").classList.add("d-none");
                if (data.status === "success") {
                    alert("SUCCESS!\n" + data.message);
                    window.location.reload();
                } else {
                    alert("RESTORE FAILED:\n" + data.message);
                }
            })
            .catch(err => {
                btnSubmitRestore.disabled = false;
                document.getElementById("restoreProgressNotice").classList.add("d-none");
                alert("Execution failure: " + err.message);
            });
        });
    }

    // 4. Delete Buttons Handler
    document.querySelectorAll(".btn-delete").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.getAttribute("data-id");
            const bid = this.getAttribute("data-bid");
            if (!confirm("Are you sure you want to delete backup [" + bid + "]?\nThis action cannot be undone.")) return;

            const formData = new FormData();
            formData.append("id", id);
            formData.append("_csrf_token", "<?= \App\Core\Csrf::token() ?>");

            fetch(appUrl + "/backup/delete", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    alert("✓ " + data.message);
                    window.location.reload();
                } else {
                    alert("Delete Failed: " + data.message);
                }
            });
        });
    });
});
</script>

<?php
// app/Views/backup/history.php
?>
<div class="pagetitle d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1 text-dark fw-bold">
            <i class="bi bi-journal-text text-primary me-2"></i>Backup History & Search Audit
        </h1>
        <p class="text-muted small mb-0">Search, filter, verify, download and audit all past manual and automatic backups.</p>
    </div>
    <div>
        <a href="<?= $appConfig['app_url'] ?>/backup" class="btn btn-outline-secondary shadow-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= $appConfig['app_url'] ?>/backup/history" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold">Backup Scope</label>
                <select name="backup_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="complete" <?= ($filters['backup_type'] === 'complete') ? 'selected' : '' ?>>Complete</option>
                    <option value="database" <?= ($filters['backup_type'] === 'database') ? 'selected' : '' ?>>Database</option>
                    <option value="application" <?= ($filters['backup_type'] === 'application') ? 'selected' : '' ?>>Application</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label small fw-bold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="success" <?= ($filters['status'] === 'success') ? 'selected' : '' ?>>Success</option>
                    <option value="failed" <?= ($filters['status'] === 'failed') ? 'selected' : '' ?>>Failed</option>
                    <option value="pending" <?= ($filters['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold">Verification</label>
                <select name="verification_status" class="form-select form-select-sm">
                    <option value="">All Verification</option>
                    <option value="verified" <?= ($filters['verification_status'] === 'verified') ? 'selected' : '' ?>>Verified</option>
                    <option value="unverified" <?= ($filters['verification_status'] === 'unverified') ? 'selected' : '' ?>>Unverified</option>
                    <option value="failed" <?= ($filters['verification_status'] === 'failed') ? 'selected' : '' ?>>Failed</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold">Trigger</label>
                <select name="created_by_type" class="form-select form-select-sm">
                    <option value="">All Triggers</option>
                    <option value="manual" <?= ($filters['created_by_type'] === 'manual') ? 'selected' : '' ?>>Manual</option>
                    <option value="automatic" <?= ($filters['created_by_type'] === 'automatic') ? 'selected' : '' ?>>Automatic</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold">Date From</label>
                <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>" class="form-control form-control-sm">
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                    <i class="bi bi-search me-1"></i> Filter
                </button>
                <a href="<?= $appConfig['app_url'] ?>/backup/history" class="btn btn-outline-secondary btn-sm" title="Reset">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- History Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h5 class="card-title mb-0 fw-bold text-dark">
            <i class="bi bi-table me-2 text-primary"></i> Backup Execution Logs
        </h5>
        <span class="badge bg-light text-dark border"><?= count($backups) ?> records found</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Backup ID & Filename</th>
                        <th>Created Date</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Trigger / User</th>
                        <th>Status</th>
                        <th>Verification</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($backups)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-search fs-1 d-block mb-2 text-secondary"></i>
                                No backup execution records matched your filter parameters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($backups as $b): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark font-monospace"><?= htmlspecialchars($b['backup_id']) ?></div>
                                    <small class="text-muted font-monospace" style="font-size: 0.78rem;"><?= htmlspecialchars($b['file_name']) ?></small>
                                </td>
                                <td>
                                    <span class="text-dark small"><i class="bi bi-calendar3 me-1"></i><?= date('Y-m-d', strtotime($b['created_at'])) ?></span>
                                    <small class="text-muted d-block"><?= date('h:i:s A', strtotime($b['created_at'])) ?></small>
                                </td>
                                <td>
                                    <?php if ($b['backup_type'] === 'complete'): ?>
                                        <span class="badge bg-primary">Complete</span>
                                    <?php elseif ($b['backup_type'] === 'database'): ?>
                                        <span class="badge bg-info text-dark">Database</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Application</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold">
                                    <?= round($b['file_size'] / 1048576, 2) ?> MB
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= htmlspecialchars($b['created_by_name'] ?? ($b['created_by_type'] === 'automatic' ? 'System Scheduler' : 'Manual Admin')) ?></div>
                                    <small class="text-muted text-capitalize"><?= htmlspecialchars($b['created_by_type']) ?></small>
                                </td>
                                <td>
                                    <?php if ($b['status'] === 'success'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Success</span>
                                    <?php elseif ($b['status'] === 'failed'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="<?= htmlspecialchars($b['error_message'] ?? '') ?>">Failed</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($b['verification_status'] === 'verified'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-all me-1"></i> Verified</span>
                                    <?php elseif ($b['verification_status'] === 'failed'): ?>
                                        <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i> Corrupted</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Unverified</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <?php if ($b['status'] === 'success'): ?>
                                        <a href="<?= $appConfig['app_url'] ?>/backup/download?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary" title="Download Backup">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

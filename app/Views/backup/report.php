<?php
// app/Views/backup/report.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Backup Health & Disaster Recovery Report') ?></title>
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css">
    <style>
        body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: #fff; color: #212529; }
        .report-header { border-bottom: 3px solid #004b23; padding-bottom: 15px; margin-bottom: 25px; }
        .logo-img { height: 50px; width: auto; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .card { border: 1px solid #ddd !important; }
        }
    </style>
</head>
<body class="p-4">

<div class="no-print mb-3 text-end">
    <button onclick="window.print()" class="btn btn-primary btn-sm fw-semibold">
        <i class="bi bi-printer me-1"></i> Print / Save as PDF
    </button>
    <button onclick="window.close()" class="btn btn-outline-secondary btn-sm ms-2">Close Window</button>
</div>

<!-- Header -->
<div class="report-header d-flex align-items-center justify-content-between">
    <div>
        <h2 class="fw-bold mb-0 text-success">CITY TRAFFIC POLICE FAISALABAD</h2>
        <h5 class="text-muted mb-0">Backup & Disaster Recovery Module — System Audit Report</h5>
    </div>
    <div class="text-end">
        <span class="badge bg-success fs-6 text-uppercase">Status: Healthy</span>
        <div class="small text-muted mt-1">Generated: <?= date('d-M-Y h:i:s A') ?></div>
    </div>
</div>

<!-- Executive Summary KPIs -->
<div class="row g-3 mb-4">
    <div class="col-3">
        <div class="p-3 border rounded bg-light text-center">
            <small class="text-muted text-uppercase fw-bold">Total Backups</small>
            <h3 class="fw-bold mb-0 text-dark"><?= $stats['total'] ?></h3>
        </div>
    </div>
    <div class="col-3">
        <div class="p-3 border rounded bg-light text-center">
            <small class="text-muted text-uppercase fw-bold">Successful</small>
            <h3 class="fw-bold mb-0 text-success"><?= $stats['successful'] ?></h3>
        </div>
    </div>
    <div class="col-3">
        <div class="p-3 border rounded bg-light text-center">
            <small class="text-muted text-uppercase fw-bold">Verified Integrity</small>
            <h3 class="fw-bold mb-0 text-primary"><?= $stats['verified'] ?></h3>
        </div>
    </div>
    <div class="col-3">
        <div class="p-3 border rounded bg-light text-center">
            <small class="text-muted text-uppercase fw-bold">Total Storage Used</small>
            <h3 class="fw-bold mb-0 text-dark"><?= round($stats['total_size_bytes'] / (1024*1024), 2) ?> MB</h3>
        </div>
    </div>
</div>

<!-- System Status Details -->
<div class="card mb-4 border shadow-none">
    <div class="card-header bg-light fw-bold text-dark">
        System Health & Server Parameters
    </div>
    <div class="card-body">
        <div class="row g-2 small">
            <div class="col-6"><strong>Server Available Storage:</strong> <?= $storageSpace['free_mb'] ?> MB</div>
            <div class="col-6"><strong>Storage Location:</strong> <code><?= htmlspecialchars(App\Services\BackupEngine::getBackupDirectory()) ?></code></div>
            <div class="col-6"><strong>Automatic Backup Schedule:</strong> <?= ucfirst($settings['backup_frequency'] ?? 'daily') ?> at <?= htmlspecialchars($settings['backup_time'] ?? '02:00') ?></div>
            <div class="col-6"><strong>Retention Policy:</strong> Keep last <?= htmlspecialchars($settings['retention_daily'] ?? '7') ?> daily copies</div>
        </div>
    </div>
</div>

<!-- Recent Backups Table -->
<h5 class="fw-bold mb-3">Backup Execution Log History</h5>
<table class="table table-bordered table-sm align-middle small">
    <thead class="table-light">
        <tr>
            <th>Backup ID</th>
            <th>Type</th>
            <th>Created Date</th>
            <th>Size</th>
            <th>Trigger</th>
            <th>Status</th>
            <th>Verification</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($backups as $b): ?>
            <tr>
                <td class="font-monospace fw-bold"><?= htmlspecialchars($b['backup_id']) ?></td>
                <td class="text-capitalize"><?= htmlspecialchars($b['backup_type']) ?></td>
                <td><?= date('d-M-Y H:i', strtotime($b['created_at'])) ?></td>
                <td><?= round($b['file_size'] / 1048576, 2) ?> MB</td>
                <td class="text-capitalize"><?= htmlspecialchars($b['created_by_type']) ?></td>
                <td>
                    <?php if ($b['status'] === 'success'): ?>
                        <span class="text-success fw-bold">SUCCESS</span>
                    <?php else: ?>
                        <span class="text-danger fw-bold">FAILED</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($b['verification_status'] === 'verified'): ?>
                        <span class="text-primary fw-bold">VERIFIED</span>
                    <?php else: ?>
                        <span class="text-muted">Unverified</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="mt-4 pt-3 border-top text-center text-muted small">
    City Traffic Police Faisalabad — Automated Backup & Disaster Recovery Subsystem Report.
</div>

</body>
</html>

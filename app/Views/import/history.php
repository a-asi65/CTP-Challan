<?php
// app/Views/import/history.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Excel Ingestion Batch History</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb m-0 small text-muted">
                <li class="breadcrumb-item"><a href="<?= $appConfig['app_url'] ?>/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Import History</li>
            </ol>
        </nav>
    </div>
    <a href="<?= $appConfig['app_url'] ?>/import" class="btn btn-success btn-sm">
        <i class="bi bi-cloud-arrow-up me-1"></i> Upload New Excel File
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fs-6"><i class="bi bi-clock-history text-success me-2"></i> All Ingestion Batches</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0 datatable">
                <thead class="table-light">
                    <tr>
                        <th>Batch ID</th>
                        <th>Import Mode</th>
                        <th>File Name</th>
                        <th>Target Period</th>
                        <th class="text-center">Total Rows</th>
                        <th class="text-center">Imported</th>
                        <th class="text-center">Skipped / Duplicates</th>
                        <th>Imported By</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($batches)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">No import batch records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($batches as $b): ?>
                            <tr>
                                <td><span class="fw-bold text-dark">#<?= $b['id'] ?></span></td>
                                <td>
                                    <?php if (($b['import_type'] ?? 'CURRENT') === 'HISTORICAL'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                                            <i class="bi bi-shield-lock-fill me-1"></i> Historical
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary px-2 py-1">
                                            <i class="bi bi-clock-history me-1"></i> Current
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold"><i class="bi bi-file-earmark-excel text-success me-2"></i><?= htmlspecialchars($b['file_name']) ?></td>
                                <td>
                                    <?php if (!empty($b['period_start'])): ?>
                                        <span class="small font-monospace"><?= date('d M Y', strtotime($b['period_start'])) ?> → <?= date('d M Y', strtotime($b['period_end'])) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">N/A (Operational)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= number_format($b['records_found']) ?></td>
                                <td class="text-center"><span class="badge bg-success"><?= number_format($b['records_imported']) ?></span></td>
                                <td class="text-center"><span class="badge bg-warning text-dark"><?= number_format($b['records_skipped']) ?></span></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($b['importer_name'] ?? 'System Admin') ?></span></td>
                                <td class="small text-muted"><?= date('d M Y, h:i A', strtotime($b['upload_date'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

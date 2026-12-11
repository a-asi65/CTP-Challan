<?php
// app/Views/import/violation_mapping_history.php
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold text-dark m-0 d-flex align-items-center">
                <i class="bi bi-clock-history text-success me-2 fs-3"></i>
                Violation Code Mapping Import History
            </h4>
            <span class="text-muted small">City Traffic Police Faisalabad — Audit Trail & Batch Log</span>
        </div>
        <div>
            <a href="<?= $appConfig['app_url'] ?>/import/violation-mapping" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> New Mapping Import
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-journal-check me-1"></i> Executed Batch Operations</h6>
            <span class="badge bg-light text-dark border font-monospace">Total Batches: <?= count($batches) ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 80px;">Batch #</th>
                            <th>Spreadsheet File Name</th>
                            <th>Uploaded By</th>
                            <th>Upload Timestamp</th>
                            <th class="text-center">Total Rows</th>
                            <th class="text-center text-success">Updated / Mapped</th>
                            <th class="text-center text-secondary">Skipped</th>
                            <th class="text-center text-danger">Unmatched / Failed</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($batches)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-1 d-block text-secondary mb-2"></i>
                                    No mapping import batches recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($batches as $b): ?>
                                <tr>
                                    <td class="text-center font-monospace fw-bold">#<?= $b['id'] ?></td>
                                    <td class="fw-semibold text-dark">
                                        <i class="bi bi-file-earmark-excel text-success me-1"></i>
                                        <?= htmlspecialchars($b['file_name']) ?>
                                    </td>
                                    <td>
                                        <i class="bi bi-person-circle text-muted me-1"></i>
                                        <?= htmlspecialchars((string)($b['uploaded_by_name'] ?? ('User #' . $b['uploaded_by']))) ?>
                                    </td>
                                    <td class="font-monospace text-muted"><?= htmlspecialchars($b['upload_date']) ?></td>
                                    <td class="text-center font-monospace font-semibold"><?= number_format($b['records_found']) ?></td>
                                    <td class="text-center font-monospace fw-bold text-success bg-success-subtle"><?= number_format($b['records_imported']) ?></td>
                                    <td class="text-center font-monospace text-secondary"><?= number_format($b['records_skipped']) ?></td>
                                    <td class="text-center font-monospace text-danger"><?= number_format($b['records_failed']) ?></td>
                                    <td class="text-center">
                                        <?php if ($b['status'] === 'COMPLETED'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> COMPLETED</span>
                                        <?php elseif ($b['status'] === 'PARTIAL'): ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i> PARTIAL</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i> <?= htmlspecialchars($b['status']) ?></span>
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
</div>

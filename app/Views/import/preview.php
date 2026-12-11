<?php
$isHistorical = ($preview['import_type'] ?? 'CURRENT') === 'HISTORICAL';
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">File Ingestion Preview & Validation</h1>
        <p class="text-muted small m-0">File: <strong><?= htmlspecialchars($originalName) ?></strong> (Only 7 Required Business Fields Analyzed)</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if ($isHistorical): ?>
            <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fs-7">
                <i class="bi bi-shield-lock-fill me-1"></i> Historical Import Mode — Current Postings Protected
            </span>
        <?php else: ?>
            <span class="badge bg-primary-subtle text-primary border border-primary px-3 py-2 fs-7">
                <i class="bi bi-clock-history me-1"></i> Current Operational Import Mode
            </span>
        <?php endif; ?>
        <a href="<?= $appConfig['app_url'] ?>/import" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Upload Different File
        </a>
    </div>
</div>

<?php if ($isHistorical): ?>
<div class="alert alert-success border-success bg-success-subtle d-flex align-items-center mb-4 shadow-sm">
    <i class="bi bi-shield-check fs-2 me-3 text-success"></i>
    <div>
        <h6 class="fw-bold m-0 text-dark">Historical Data Import Safety Guarantee</h6>
        <p class="small text-dark m-0">Historical challan records will be saved with their historical sector (from the source file). <strong>Current officer postings, designations, and circle assignments will remain 100% UNTOUCHED.</strong></p>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($preview['file_hash_duplicate'])): ?>
<div class="alert alert-warning border-warning d-flex align-items-center mb-4 shadow-sm">
    <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning"></i>
    <div>
        <h6 class="fw-bold m-0 text-dark">Duplicate File Warning</h6>
        <p class="small text-dark m-0">An identical spreadsheet file was previously imported (Batch #<?= htmlspecialchars($preview['existing_batch']['id'] ?? 'N/A') ?> on <?= date('d M Y, h:i A', strtotime($preview['existing_batch']['upload_date'] ?? 'now')) ?>). Duplicate PSID records already in the database will be automatically skipped.</p>
    </div>
</div>
<?php endif; ?>

<!-- 6 Statistics Cards Row -->
<div class="row g-3 mb-4">
    <div class="col-md-2">
        <div class="card bg-primary text-white border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-white-50 text-uppercase fw-semibold">Total Rows</div>
                <div class="display-6 fw-bold"><?= number_format($preview['total_rows']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-success text-white border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-white-50 text-uppercase fw-semibold">Ready to Import</div>
                <div class="display-6 fw-bold"><?= number_format($preview['valid_count']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-warning text-dark border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-dark-50 text-uppercase fw-semibold">Duplicate PSIDs</div>
                <div class="display-6 fw-bold"><?= number_format($preview['duplicate_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-danger text-white border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-white-50 text-uppercase fw-semibold">Invalid Sectors</div>
                <div class="display-6 fw-bold"><?= number_format($preview['invalid_sector_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-info text-white border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-white-50 text-uppercase fw-semibold">New Wardens (Auto Belt#)</div>
                <div class="display-6 fw-bold"><?= number_format($preview['new_officer_count'] ?? $preview['unmatched_officer_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card bg-dark text-white border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-white-50 text-uppercase fw-semibold">Invalid Dates</div>
                <div class="display-6 fw-bold"><?= number_format($preview['invalid_date_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- 7-Field Validation Table Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="card-title m-0 fs-6"><i class="bi bi-list-check text-primary me-2"></i> 7-Field Business Data Extraction &amp; Validation Matrix</h5>
        <div class="d-flex align-items-center gap-2">
            <?php if (($preview['duplicate_count'] ?? 0) + ($preview['error_count'] ?? 0) > 0): ?>
                <a href="<?= $appConfig['app_url'] ?>/import/download-exceptions" class="btn btn-sm btn-outline-danger shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Download Exception Report (.csv)
                </a>
            <?php endif; ?>
            <div class="badge bg-light text-dark border p-2">
                Valid Fine Total: <strong>PKR <?= number_format($preview['total_amount'], 2) ?></strong>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 450px;">
            <table class="table table-hover align-middle m-0 small">
                <thead class="table-light sticky-top">
                    <tr>
                        <th style="width: 50px;">Row#</th>
                        <th>PSID</th>
                        <th>Challan Date</th>
                        <th>Warden Name</th>
                        <th>Sector</th>
                        <th>Violator Name</th>
                        <th>Vehicle Type</th>
                        <th class="text-end">Fine Amount</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preview['rows'] as $row): ?>
                        <tr class="<?= $row['status'] === 'valid' ? 'table-success-subtle' : ($row['status'] === 'duplicate' ? 'table-warning-subtle' : ($row['status'] === 'conflict' ? 'table-secondary-subtle' : 'table-danger-subtle')) ?>">
                            <td><span class="text-muted fw-bold">#<?= $row['row_number'] ?></span></td>
                            <td><span class="font-monospace fw-bold text-dark"><?= htmlspecialchars((string)($row['psid'] ?? $row['psid_raw'] ?? 'N/A')) ?></span></td>
                            <td class="fw-bold"><?= htmlspecialchars((string)($row['challan_date'] ?? $row['challan_date_raw'])) ?></td>
                            <td>
                                <?= htmlspecialchars((string)$row['officer_raw']) ?>
                                <?php if (!empty($row['officer_id'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success ms-1">Matched</span>
                                <?php elseif (!empty($row['is_new_officer'])): ?>
                                    <span class="badge bg-info-subtle text-info border border-info ms-1">New Warden (Auto Belt#)</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger ms-1">Missing</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string)$row['sector_raw']) ?>
                                <?php if (!empty($row['sector_id'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success ms-1">Official Master</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger ms-1">Invalid</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string)$row['violator_name']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)$row['vehicle_type']) ?></span></td>
                            <td class="text-end fw-semibold">PKR <?= number_format((float)$row['fine_amount'], 2) ?></td>
                            <td class="text-center">
                                <?php if ($row['status'] === 'valid'): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Ready to Import</span>
                                <?php elseif ($row['status'] === 'duplicate'): ?>
                                    <span class="badge bg-warning text-dark" data-bs-toggle="tooltip" title="<?= htmlspecialchars(implode(', ', $row['errors'] ?? [])) ?>">
                                        <i class="bi bi-copy me-1"></i> Duplicate PSID
                                    </span>
                                <?php elseif ($row['status'] === 'conflict'): ?>
                                    <span class="badge bg-secondary text-white" data-bs-toggle="tooltip" title="<?= htmlspecialchars(implode(', ', $row['errors'] ?? [])) ?>">
                                        <i class="bi bi-exclamation-triangle me-1"></i> PSID Conflict
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger" data-bs-toggle="tooltip" title="<?= htmlspecialchars(implode(', ', $row['errors'] ?? [])) ?>">
                                        <i class="bi bi-x-circle me-1"></i> <?= htmlspecialchars($row['errors'][0] ?? 'Invalid') ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Commit Action Footer -->
    <div class="card-footer bg-white p-3 d-flex justify-content-between align-items-center border-top flex-wrap gap-2">
        <a href="<?= $appConfig['app_url'] ?>/import" class="btn btn-outline-danger">
            <i class="bi bi-x-lg me-1"></i> Cancel Import
        </a>

        <?php if ($preview['valid_count'] > 0): ?>
            <form action="<?= $appConfig['app_url'] ?>/import/commit" method="POST" class="m-0">
                <?= $csrfField ?>
                <button type="submit" class="btn btn-success btn-lg px-4 fw-bold shadow-sm" onclick="return confirm('Commit <?= number_format($preview['valid_count']) ?> valid 7-field records to database?\n\n<?= $isHistorical ? "HISTORICAL IMPORT GUARANTEE: Current officer postings will remain 100% unchanged." : "" ?>');">
                    <i class="bi bi-check-lg me-2"></i> Confirm &amp; Commit Ingestion to Database
                </button>
            </form>
        <?php else: ?>
            <button class="btn btn-secondary btn-lg px-4" disabled>
                <i class="bi bi-exclamation-triangle me-1"></i> No Valid Unique Records to Import
            </button>
        <?php endif; ?>
    </div>
</div>

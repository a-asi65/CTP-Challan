<?php
$pagination = $pagination ?? [
    'current_page' => 1,
    'per_page' => 25,
    'total_records' => count($mismatches),
    'total_pages' => 1,
];
$currentPage = (int)($pagination['current_page'] ?? 1);
$totalPages = (int)($pagination['total_pages'] ?? 1);
$totalRecords = (int)($pagination['total_records'] ?? 0);
$perPage = (int)($pagination['per_page'] ?? 25);
$startIdx = (($currentPage - 1) * $perPage) + 1;
?>
<!-- app/Views/reports/posting_mismatches.php -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark">
            <i class="bi bi-exclamation-triangle text-warning me-2"></i>Import Posting Mismatch Report
        </h4>
        <p class="text-muted small mb-0">Identifies imported challans where the sector reported in source Excel files differs from the Officer's active posted sector on that date.</p>
    </div>
    <div>
        <a href="<?= $appConfig['app_url'] ?>/masters/postings" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Posting Management
        </a>
    </div>
</div>

<!-- Informational Card -->
<div class="alert alert-warning border-0 shadow-sm d-flex align-items-center mb-4">
    <i class="bi bi-info-circle-fill fs-3 me-3 text-warning"></i>
    <div>
        <strong class="d-block text-dark">Data Audit & Inspection Tool</strong>
        <span class="small text-muted">This report flags potential duty mismatch exceptions for administrative review. Per strict data integrity rules, the system <strong>NEVER</strong> automatically alters historical challan sectors without explicit audit authorization.</span>
    </div>
</div>

<!-- Date Filter Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= $appConfig['app_url'] ?>/reports/posting-mismatches" class="row g-3 align-items-center">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFrom) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($dateTo) ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end gap-2 mt-auto">
                <button type="submit" class="btn btn-sm btn-warning text-dark fw-semibold w-100"><i class="bi bi-search me-1"></i> Filter Report</button>
                <a href="<?= $appConfig['app_url'] ?>/reports/posting-mismatches" class="btn btn-sm btn-light border"><i class="bi bi-x-circle"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Mismatches Summary Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-list-check me-2 text-warning"></i> Flagged Mismatch Records</h6>
        <span class="badge bg-warning text-dark font-monospace"><?= number_format($totalRecords) ?> Mismatches Found</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="bg-light">
                    <tr>
                        <th width="40" class="text-center">#</th>
                        <th>Challan Date</th>
                        <th>PSID Number</th>
                        <th>Warden / Officer</th>
                        <th>Imported Sector (Excel)</th>
                        <th>Posted Sector (Duty Registry)</th>
                        <th class="text-end">Fine Amount</th>
                        <th class="text-center">Mismatch Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mismatches)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle fs-2 text-success d-block mb-2"></i>
                                <div>No posting mismatches detected for the selected period. All imported challan sectors align with active officer posting records!</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mismatches as $idx => $m): ?>
                            <tr>
                                <td class="text-center text-muted small"><?= $startIdx + $idx ?></td>
                                <td class="font-monospace fw-semibold text-dark">
                                    <?= date('d M Y', strtotime($m['challan_date'])) ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($m['psid']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($m['officer_name']) ?></div>
                                    <small class="text-muted font-monospace"><?= htmlspecialchars($m['badge_number']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-danger-subtle text-danger border border-danger">
                                        <i class="bi bi-file-earmark-excel me-1"></i><?= htmlspecialchars($m['imported_sector_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($m['posted_sector_name'])): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary">
                                            <i class="bi bi-building me-1"></i><?= htmlspecialchars($m['posted_sector_name']) ?> (<?= htmlspecialchars($m['posted_circle_name'] ?? 'N/A') ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Unassigned / No Active Posting</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end font-monospace fw-semibold text-dark">
                                    PKR <?= number_format($m['fine_amount'], 2) ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i> Posting / Sector Mismatch</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">
            Showing Page <?= $currentPage ?> of <?= $totalPages ?> (Total <?= number_format($totalRecords) ?> records)
        </small>
        <ul class="pagination pagination-sm m-0">
            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&page=<?= $currentPage - 1 ?>">Previous</a>
            </li>
            <?php
            $startP = max(1, $currentPage - 2);
            $endP = min($totalPages, $startP + 4);
            if ($endP - $startP < 4) {
                $startP = max(1, $endP - 4);
            }
            for ($p = $startP; $p <= $endP; $p++):
            ?>
                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="?date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&page=<?= $p ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="?date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&page=<?= $currentPage + 1 ?>">Next</a>
            </li>
        </ul>
    </div>
    <?php endif; ?>
</div>

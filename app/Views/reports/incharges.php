<?php
use App\Core\Database;
// app/Views/reports/incharges.php
$selectedSectorId   = $filters['sector_id'] ?? null;
$selectedCircleId   = $filters['circle_id'] ?? null;
$selectedOfficerIds = (array)($filters['officer_ids'] ?? []);
$selectedOfficerId  = !empty($selectedOfficerIds) ? (int)$selectedOfficerIds[0] : (int)($filters['officer_id'] ?? 0);

$records = $report['data'] ?? $report['records'] ?? [];
$totalIncharges = $report['total_incharges'] ?? count($records);
$totalChallans  = $report['total_report_challans'] ?? 0;
$totalAmount    = $report['total_report_fine'] ?? 0.00;
$sort           = $report['sort'] ?? $sort ?? 'circle_sector_perf';

$pagination = $report['pagination'] ?? $pagination ?? [
    'current_page'  => 1,
    'per_page'      => 25,
    'total_records' => $totalIncharges,
    'total_pages'   => 1,
];

$currentPage  = (int)($pagination['current_page'] ?? 1);
$perPage      = (int)($pagination['per_page'] ?? 25);
$totalRecords = (int)($pagination['total_records'] ?? $totalIncharges);
$totalPages   = (int)($pagination['total_pages'] ?? 1);

// Fetch incharge assignment relations for all officers
$inchargeAssignments = \App\Core\Database::query("
    SELECT DISTINCT a.officer_id, a.sector_id, a.circle_id 
    FROM sector_incharge_assignments a 
    WHERE a.status != 'CANCELLED'
");

$inchargeOfficerIds = [];
$officerInchargeSectors = [];
$officerInchargeCircles = [];
foreach ($inchargeAssignments as $ia) {
    $offId = (int)$ia['officer_id'];
    $inchargeOfficerIds[$offId] = true;
    $officerInchargeSectors[$offId][] = (int)$ia['sector_id'];
    $officerInchargeCircles[$offId][] = (int)$ia['circle_id'];
}

$dateFrom = $filters['date_from'] ?? date('Y-m-d');
$dateTo   = $filters['date_to'] ?? date('Y-m-d');
$isOneDay = (!empty($dateFrom) && !empty($dateTo) && $dateFrom === $dateTo);
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Sector Incharge Performance Report</h1>
        <p class="text-muted small m-0">Individual Officer Performance Analytics Attributed to Date-Effective Sector Incharges</p>
    </div>
    <?php if ($hasFilter): ?>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= $appConfig['app_url'] ?>/export/excel/incharges?date_from=<?= urlencode((string)$dateFrom) ?>&date_to=<?= urlencode((string)$dateTo) ?>&sector_id=<?= $selectedSectorId ?>&circle_id=<?= $selectedCircleId ?>&officer_id=<?= $selectedOfficerId ?>&sort=<?= urlencode((string)$sort) ?>&filter=1" class="btn btn-sm btn-outline-success shadow-sm" target="_blank" id="exportExcelBtn">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (.xlsx)
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/incharges?date_from=<?= urlencode((string)$dateFrom) ?>&date_to=<?= urlencode((string)$dateTo) ?>&sector_id=<?= $selectedSectorId ?>&circle_id=<?= $selectedCircleId ?>&officer_id=<?= $selectedOfficerId ?>&sort=<?= urlencode((string)$sort) ?>&filter=1" class="btn btn-sm btn-outline-danger shadow-sm" target="_blank" id="exportPdfBtn">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF Report
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- Filter Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fs-6 fw-bold text-dark"><i class="bi bi-funnel text-success me-2"></i> Report Filter Parameters</h5>
    </div>
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/incharges" method="GET" id="inchargeReportFilterForm" class="row g-3 align-items-end m-0">
            <input type="hidden" name="filter" value="1">
            <input type="hidden" name="page" id="pageInput" value="<?= $currentPage ?>">
            <input type="hidden" name="per_page" id="perPageInput" value="<?= $perPage ?>">

            <div class="col-xl-2 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">From Date:</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$dateFrom) ?>">
            </div>
            
            <div class="col-xl-2 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">To Date:</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$dateTo) ?>">
            </div>

            <div class="col-xl-3 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Circle Jurisdiction:</label>
                <select name="circle_id" id="circleSelect" class="form-select form-select-sm">
                    <option value="">-- All Circles --</option>
                    <?php foreach ($allCircles as $cir): ?>
                        <option value="<?= $cir['id'] ?>" <?= (string)$selectedCircleId === (string)$cir['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($cir['name'] ?? $cir['circle_name'] ?? 'Circle')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-xl-2 col-md-6">
                <label class="form-label small fw-semibold text-muted mb-1">Traffic Sector:</label>
                <select name="sector_id" id="sectorSelect" class="form-select form-select-sm">
                    <option value="">-- All Sectors --</option>
                    <?php foreach ($allSectors as $sec): ?>
                        <option value="<?= $sec['id'] ?>" 
                                data-circle-id="<?= $sec['circle_id'] ?? 0 ?>"
                                <?= (string)$selectedSectorId === (string)$sec['id'] ? 'selected' : '' ?>>
                            [<?= htmlspecialchars((string)($sec['code'] ?? $sec['sector_code'] ?? 'SEC')) ?>] <?= htmlspecialchars((string)($sec['name'] ?? $sec['sector_name'] ?? 'Sector')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-xl-3 col-md-6">
                <label class="form-label small fw-semibold text-muted mb-1">Officer / Incharge:</label>
                <select name="officer_id" id="officerSelect" class="form-select form-select-sm">
                    <option value="">-- All Officers / Incharges --</option>
                    <?php foreach ($allOfficers as $off): ?>
                        <?php 
                            $offId = (int)$off['id'];
                            $isIncharge = isset($inchargeOfficerIds[$offId]);
                            
                            $secIds = array_unique(array_merge(
                                [(int)($off['current_sector_id'] ?? $off['sector_id'] ?? 0)],
                                $officerInchargeSectors[$offId] ?? []
                            ));
                            $secIds = array_values(array_filter($secIds, fn($id) => $id > 0));
                            
                            $cirIds = array_unique(array_merge(
                                [(int)($off['circle_id'] ?? $off['current_circle_id'] ?? 0)],
                                $officerInchargeCircles[$offId] ?? []
                            ));
                            $cirIds = array_values(array_filter($cirIds, fn($id) => $id > 0));
                            
                            $isSel = ($selectedOfficerId === $offId);
                        ?>
                        <option value="<?= $offId ?>" 
                                data-is-incharge="<?= $isIncharge ? '1' : '0' ?>"
                                data-sector-ids="<?= implode(',', $secIds) ?>"
                                data-circle-ids="<?= implode(',', $cirIds) ?>"
                                <?= $isSel ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($off['name'] ?? $off['officer_name'] ?? 'Officer')) ?> (Belt #<?= htmlspecialchars((string)($off['belt_no'] ?? $off['badge_number'] ?? 'N/A')) ?>) <?= $isIncharge ? ' - [Sector Incharge]' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Sorting / Data Arrange Select -->
            <div class="col-xl-3 col-md-6">
                <label class="form-label small fw-semibold text-dark mb-1">
                    <i class="bi bi-arrow-down-up me-1 text-primary"></i> Data Arrange / Sort By:
                </label>
                <select name="sort" id="sortSelect" class="form-select form-select-sm border-primary-subtle fw-semibold">
                    <option value="circle_sector_perf" <?= $sort === 'circle_sector_perf' ? 'selected' : '' ?>>Circle & Sector (A-Z) &rarr; Performance (Default)</option>
                    <option value="challans_desc" <?= $sort === 'challans_desc' ? 'selected' : '' ?>>Total Challans (High &rarr; Low)</option>
                    <option value="challans_asc" <?= $sort === 'challans_asc' ? 'selected' : '' ?>>Total Challans (Low &rarr; High)</option>
                    <option value="fine_desc" <?= $sort === 'fine_desc' ? 'selected' : '' ?>>Total Fine Amount (High &rarr; Low)</option>
                    <option value="fine_asc" <?= $sort === 'fine_asc' ? 'selected' : '' ?>>Total Fine Amount (Low &rarr; High)</option>
                    <option value="sector_asc" <?= $sort === 'sector_asc' ? 'selected' : '' ?>>Sector Name (A &rarr; Z)</option>
                    <option value="sector_desc" <?= $sort === 'sector_desc' ? 'selected' : '' ?>>Sector Name (Z &rarr; A)</option>
                    <option value="circle_asc" <?= $sort === 'circle_asc' ? 'selected' : '' ?>>Circle Name (A &rarr; Z)</option>
                    <option value="circle_desc" <?= $sort === 'circle_desc' ? 'selected' : '' ?>>Circle Name (Z &rarr; A)</option>
                    <option value="officer_asc" <?= $sort === 'officer_asc' ? 'selected' : '' ?>>Officer Name (A &rarr; Z)</option>
                    <option value="officer_desc" <?= $sort === 'officer_desc' ? 'selected' : '' ?>>Officer Name (Z &rarr; A)</option>
                    <option value="days_desc" <?= $sort === 'days_desc' ? 'selected' : '' ?>>Active Days (High &rarr; Low)</option>
                </select>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 pt-2 border-top">
                <a href="<?= $appConfig['app_url'] ?>/reports/incharges" class="btn btn-sm btn-outline-secondary px-3">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filters
                </a>
                <button type="submit" class="btn btn-sm btn-success px-4 fw-semibold shadow-sm">
                    <i class="bi bi-search me-1"></i> Filter Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-white border-start border-4 border-success h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Incharges Evaluated</span>
                        <h4 class="fw-bold text-dark m-0" id="kpiTotalIncharges"><?= $hasFilter ? number_format((int)$totalIncharges) : 0 ?></h4>
                    </div>
                    <div class="rounded-circle bg-success-subtle p-3 text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-person-badge fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-white border-start border-4 border-primary h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Attributed Challans</span>
                        <h4 class="fw-bold text-primary m-0" id="kpiTotalChallans"><?= $hasFilter ? number_format((int)$totalChallans) : 0 ?></h4>
                    </div>
                    <div class="rounded-circle bg-primary-subtle p-3 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-file-earmark-text fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-white border-start border-4 border-info h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Attributed Fine (PKR)</span>
                        <h4 class="fw-bold text-info m-0" id="kpiTotalAmount">PKR <?= $hasFilter ? number_format((float)$totalAmount, 2) : '0.00' ?></h4>
                    </div>
                    <div class="rounded-circle bg-info-subtle p-3 text-info d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-white border-start border-4 border-warning h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Evaluation Period</span>
                        <h6 class="fw-bold text-dark m-0 mt-1" id="kpiPeriodName"><?= $hasFilter ? htmlspecialchars((string)($report['period_name'] ?? '')) : 'No filter selected' ?></h6>
                    </div>
                    <div class="rounded-circle bg-warning-subtle p-3 text-warning d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-calendar-range fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Performance Report Table Card -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="card-title m-0 fs-6 fw-bold text-dark"><i class="bi bi-table text-success me-2"></i> Sector Incharge Output Summary Table</h5>
        <span class="badge bg-light text-dark border font-monospace" id="sortingBadge">
            <i class="bi bi-sort-down me-1 text-primary"></i> Arrange: 
            <strong>
            <?php
                switch ($sort) {
                    case 'challans_desc': echo 'Total Challans (High to Low)'; break;
                    case 'challans_asc': echo 'Total Challans (Low to High)'; break;
                    case 'fine_desc': echo 'Total Fine Amount (High to Low)'; break;
                    case 'fine_asc': echo 'Total Fine Amount (Low to High)'; break;
                    case 'sector_asc': echo 'Sector Name (A-Z)'; break;
                    case 'sector_desc': echo 'Sector Name (Z-A)'; break;
                    case 'circle_asc': echo 'Circle Name (A-Z)'; break;
                    case 'circle_desc': echo 'Circle Name (Z-A)'; break;
                    case 'officer_asc': echo 'Officer Name (A-Z)'; break;
                    case 'officer_desc': echo 'Officer Name (Z-A)'; break;
                    case 'days_desc': echo 'Active Days (High to Low)'; break;
                    default: echo 'Circle & Sector (A-Z) -> Performance (Default)'; break;
                }
            ?>
            </strong>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0" id="inchargeReportTable">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 50px;">#</th>
                        <th class="sortable-header" data-sort-asc="officer_asc" data-sort-desc="officer_desc" style="cursor: pointer;" title="Click to sort by Officer Name">
                            Officer / Incharge Name
                            <?php if ($sort === 'officer_asc'): ?><i class="bi bi-sort-alpha-down text-success ms-1"></i>
                            <?php elseif ($sort === 'officer_desc'): ?><i class="bi bi-sort-alpha-down-alt text-success ms-1"></i>
                            <?php else: ?><i class="bi bi-arrow-down-up text-white-50 ms-1 small opacity-50"></i><?php endif; ?>
                        </th>
                        <th class="sortable-header" data-sort-asc="sector_asc" data-sort-desc="sector_desc" style="cursor: pointer;" title="Click to sort by Sector / Circle">
                            Duty Sector & Circle
                            <?php if ($sort === 'sector_asc' || $sort === 'circle_asc' || $sort === 'circle_sector_perf'): ?><i class="bi bi-sort-alpha-down text-success ms-1"></i>
                            <?php elseif ($sort === 'sector_desc' || $sort === 'circle_desc'): ?><i class="bi bi-sort-alpha-down-alt text-success ms-1"></i>
                            <?php else: ?><i class="bi bi-arrow-down-up text-white-50 ms-1 small opacity-50"></i><?php endif; ?>
                        </th>
                        <th class="text-center sortable-header" data-sort-asc="challans_asc" data-sort-desc="challans_desc" style="cursor: pointer;" title="Click to sort by Total Challans">
                            Total Challans
                            <?php if ($sort === 'challans_desc'): ?><i class="bi bi-sort-numeric-down-alt text-success ms-1"></i>
                            <?php elseif ($sort === 'challans_asc'): ?><i class="bi bi-sort-numeric-down text-success ms-1"></i>
                            <?php else: ?><i class="bi bi-arrow-down-up text-white-50 ms-1 small opacity-50"></i><?php endif; ?>
                        </th>
                        <th class="text-center sortable-header" data-sort-asc="days_asc" data-sort-desc="days_desc" style="cursor: pointer;" title="Click to sort by Active Days">
                            Active Days
                            <?php if ($sort === 'days_desc'): ?><i class="bi bi-sort-numeric-down-alt text-success ms-1"></i>
                            <?php elseif ($sort === 'days_asc'): ?><i class="bi bi-sort-numeric-down text-success ms-1"></i>
                            <?php else: ?><i class="bi bi-arrow-down-up text-white-50 ms-1 small opacity-50"></i><?php endif; ?>
                        </th>
                        <?php if (!$isOneDay): ?>
                            <th class="text-center">Daily Avg</th>
                        <?php endif; ?>
                        <th class="text-end sortable-header" data-sort-asc="fine_asc" data-sort-desc="fine_desc" style="cursor: pointer;" title="Click to sort by Fine Amount">
                            Total Fine Amount
                            <?php if ($sort === 'fine_desc'): ?><i class="bi bi-sort-numeric-down-alt text-success ms-1"></i>
                            <?php elseif ($sort === 'fine_asc'): ?><i class="bi bi-sort-numeric-down text-success ms-1"></i>
                            <?php else: ?><i class="bi bi-arrow-down-up text-white-50 ms-1 small opacity-50"></i><?php endif; ?>
                        </th>
                        <th class="text-center" style="width: 140px;">Action</th>
                    </tr>
                </thead>
                <tbody id="inchargeReportTableBody">
                    <?php if (!$hasFilter): ?>
                        <tr>
                            <td colspan="<?= $isOneDay ? 7 : 8 ?>" class="text-center py-5 text-muted">
                                <i class="bi bi-funnel fs-2 text-success d-block mb-2"></i>
                                Select date range and filter parameters above, then click <strong>"Filter Report"</strong> to generate performance analytics.
                            </td>
                        </tr>
                    <?php elseif (empty($records)): ?>
                        <tr>
                            <td colspan="<?= $isOneDay ? 7 : 8 ?>" class="text-center py-5 text-muted">
                                <i class="bi bi-info-circle fs-2 text-warning d-block mb-2"></i>
                                No incharge performance records found matching the selected filter criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                            $startIdx = ($perPage > 0) ? (($currentPage - 1) * $perPage) + 1 : 1;
                            $sr = $startIdx; 
                            foreach ($records as $r): 
                        ?>
                            <tr>
                                <td class="text-muted small text-center fw-bold"><?= $sr++ ?></td>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars((string)($r['officer_name'] ?? 'Officer')) ?></strong>
                                    
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars((string)($r['sector_name'] ?? 'N/A')) ?></strong>
                                    <span class="small text-muted d-block mt-1">
                                        <i class="bi bi-diagram-3 me-1 text-primary"></i><?= htmlspecialchars((string)($r['circle_name'] ?? 'N/A')) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success rounded-pill px-3 py-2 fw-bold fs-6"><?= number_format((int)($r['total_challans'] ?? 0)) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border font-monospace"><?= number_format((int)($r['active_days'] ?? 0)) ?> days</span>
                                </td>
                                <?php if (!$isOneDay): ?>
                                    <td class="text-center fw-bold text-primary font-monospace">
                                        <?= number_format((float)($r['avg_daily_challans'] ?? 0), 1) ?>
                                    </td>
                                <?php endif; ?>
                                <td class="text-end fw-bold text-success font-monospace">
                                    PKR <?= number_format((float)($r['total_fine'] ?? 0), 2) ?>
                                </td>
                                <td class="text-center">
                                    <button type="button" 
                                            class="btn btn-sm btn-outline-primary shadow-xs px-2 py-1 text-nowrap view-incharge-detail-btn"
                                            data-officer-id="<?= (int)($r['officer_id'] ?? 0) ?>"
                                            data-officer-name="<?= htmlspecialchars((string)($r['officer_name'] ?? 'Officer')) ?>"
                                            data-belt-no="<?= htmlspecialchars((string)($r['belt_no'] ?? 'N/A')) ?>"
                                            data-rank="<?= htmlspecialchars((string)($r['rank'] ?? 'Officer')) ?>"
                                            data-sector-id="<?= (int)($r['sector_id'] ?? 0) ?>"
                                            data-sector-name="<?= htmlspecialchars((string)($r['sector_name'] ?? 'N/A')) ?>"
                                            data-circle-name="<?= htmlspecialchars((string)($r['circle_name'] ?? 'N/A')) ?>"
                                            data-perf-start="<?= htmlspecialchars((string)($r['perf_start'] ?? $dateFrom)) ?>"
                                            data-perf-end="<?= htmlspecialchars((string)($r['perf_end'] ?? $dateTo)) ?>"
                                            title="View Violation-Vehicle Wise Performance">
                                        <i class="bi bi-grid-3x3-gap-fill me-1"></i> Detailed View
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination Footer -->
    <div class="card-footer bg-white py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2" id="inchargePaginationFooter">
        <div class="d-flex align-items-center gap-3">
            <small class="text-muted" id="inchargePaginationInfo">
                <?php if ($totalRecords > 0): ?>
                    <?php 
                        $fromItem = ($perPage > 0) ? (($currentPage - 1) * $perPage) + 1 : 1;
                        $toItem   = ($perPage > 0) ? min($totalRecords, $currentPage * $perPage) : $totalRecords;
                    ?>
                    Showing <strong><?= number_format($fromItem) ?></strong> to <strong><?= number_format($toItem) ?></strong> of <strong><?= number_format($totalRecords) ?></strong> incharges (Page <strong><?= $currentPage ?></strong> of <strong><?= $totalPages ?></strong>)
                <?php else: ?>
                    No incharge records to display.
                <?php endif; ?>
            </small>
            <div class="d-flex align-items-center gap-1">
                <label for="inchargePerPageSelect" class="small text-muted me-1">Per Page:</label>
                <select id="inchargePerPageSelect" class="form-select form-select-sm" style="width: auto;">
                    <option value="15" <?= $perPage == 15 ? 'selected' : '' ?>>15</option>
                    <option value="25" <?= $perPage == 25 ? 'selected' : '' ?>>25</option>
                    <option value="50" <?= $perPage == 50 ? 'selected' : '' ?>>50</option>
                    <option value="100" <?= $perPage == 100 ? 'selected' : '' ?>>100</option>
                    <option value="-1" <?= $perPage == -1 ? 'selected' : '' ?>>All</option>
                </select>
            </div>
        </div>
        <ul class="pagination pagination-sm m-0" id="inchargePaginationList">
            <!-- Rendered by JavaScript -->
        </ul>
    </div>
</div>

<!-- Officer Violation-Vehicle Wise Performance Detailed View Modal -->
<div class="modal fade" id="inchargeViolationVehicleModal" tabindex="-1" aria-labelledby="inchargeViolationVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-dark text-white py-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <i class="bi bi-grid-3x3-gap-fill text-success fs-4 me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold m-0" id="inchargeViolationVehicleModalLabel">
                            Violation-Vehicle Wise Performance Report
                        </h5>
                        <small class="text-white-50">Cross-Tabulation Matrix: Traffic Violation Codes vs Vehicle Output Breakdown</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Officer Name (BOLD) and Date Header Banner -->
            <div class="bg-light border-bottom p-3">
                <div class="row align-items-center g-2">
                    <div class="col-md-7">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="fs-5 text-dark">
                                Officer Name: <strong class="text-primary fw-bold fs-5" id="modalOfficerNameDisplay"></strong>
                            </span>
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 font-monospace" id="modalOfficerBeltDisplay"></span>
                        </div>
                        <div class="small text-muted mt-1">
                            <i class="bi bi-building me-1 text-info"></i>Sector: <strong class="text-dark" id="modalOfficerSectorText"></strong> 
                            <span class="mx-1">|</span> 
                            <i class="bi bi-diagram-3 me-1 text-primary"></i>Circle: <strong class="text-dark" id="modalOfficerCircleText"></strong>
                        </div>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <div class="d-inline-block bg-white border rounded px-3 py-2 shadow-xs">
                            <span class="small text-muted d-block font-monospace">Attributed Date Period:</span>
                            <i class="bi bi-calendar-range text-success me-1"></i>
                            <strong class="text-dark font-monospace" id="modalOfficerDateDisplay"></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-body p-3">
                <div id="modalMatrixLoading" class="text-center py-5">
                    <div class="spinner-border text-success" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted fw-semibold">Loading Violation-Vehicle Performance Matrix...</p>
                </div>

                <div id="modalMatrixContent" style="display: none;">
                    <!-- KPI Summary Row -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-success-subtle text-success text-center">
                                <small class="d-block text-uppercase fw-bold text-muted" style="font-size:0.7rem;">Total Challans</small>
                                <span class="fs-5 fw-bold" id="modalKpiChallans">0</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-primary-subtle text-primary text-center">
                                <small class="d-block text-uppercase fw-bold text-muted" style="font-size:0.7rem;">Active Vehicles</small>
                                <span class="fs-5 fw-bold" id="modalKpiVehicles">0</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-info-subtle text-info text-center">
                                <small class="d-block text-uppercase fw-bold text-muted" style="font-size:0.7rem;">Triggered Codes</small>
                                <span class="fs-5 fw-bold" id="modalKpiCodes">0</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-warning-subtle text-dark text-center">
                                <small class="d-block text-uppercase fw-bold text-muted" style="font-size:0.7rem;">Total Fine Amount</small>
                                <span class="fs-6 fw-bold" id="modalKpiFine">PKR 0.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- Matrix Table -->
                    <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                        <table class="table table-bordered table-striped text-center align-middle mb-0" id="modalMatrixTable" style="font-size: 0.8rem;">
                            <thead class="table-dark sticky-top" id="modalMatrixThead">
                            </thead>
                            <tbody id="modalMatrixTbody">
                            </tbody>
                            <tfoot class="table-light fw-bold sticky-bottom" id="modalMatrixTfoot">
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-outline-primary shadow-xs" onclick="printModalMatrix()">
                    <i class="bi bi-printer me-1"></i> Print Matrix
                </button>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const filterForm = document.getElementById("inchargeReportFilterForm");
    const circleSelect = document.getElementById("circleSelect");
    const sectorSelect = document.getElementById("sectorSelect");
    const officerSelect = document.getElementById("officerSelect");
    const sortSelect = document.getElementById("sortSelect");
    const pageInput = document.getElementById("pageInput");
    const perPageInput = document.getElementById("perPageInput");
    const perPageSelect = document.getElementById("inchargePerPageSelect");
    const exportPdfBtn = document.getElementById("exportPdfBtn");

    let currentPage = <?= $currentPage ?>;
    let totalPages = <?= $totalPages ?>;
    let perPage = <?= $perPage ?>;
    let currentSort = "<?= htmlspecialchars((string)$sort) ?>";

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function filterOfficerOptions() {
        if (!officerSelect) return;
        const selectedCircleId = circleSelect ? circleSelect.value : "";
        const selectedSectorId = sectorSelect ? sectorSelect.value : "";

        const officerOptions = officerSelect.querySelectorAll("option");

        officerOptions.forEach(opt => {
            if (!opt.value) {
                opt.style.display = "";
                opt.hidden = false;
                opt.disabled = false;
                return;
            }

            const isIncharge = opt.getAttribute("data-is-incharge") === "1";
            const secIds = (opt.getAttribute("data-sector-ids") || "").split(",").filter(Boolean);
            const cirIds = (opt.getAttribute("data-circle-ids") || "").split(",").filter(Boolean);

            let matches = true;

            if (!selectedCircleId && !selectedSectorId) {
                if (!isIncharge) {
                    matches = false;
                }
            } else {
                if (selectedCircleId && !cirIds.includes(selectedCircleId)) {
                    matches = false;
                }
                if (selectedSectorId && !secIds.includes(selectedSectorId)) {
                    matches = false;
                }
            }

            if (matches) {
                opt.style.display = "";
                opt.hidden = false;
                opt.disabled = false;
            } else {
                opt.style.display = "none";
                opt.hidden = true;
                opt.disabled = true;
                if (opt.selected) {
                    opt.selected = false;
                }
            }
        });

        const selectedOpt = officerSelect.options[officerSelect.selectedIndex];
        if (selectedOpt && selectedOpt.value && selectedOpt.hidden) {
            officerSelect.value = "";
        }
    }

    if (circleSelect && sectorSelect) {
        circleSelect.addEventListener("change", function() {
            const selectedCircleId = this.value;
            const sectorOptions = sectorSelect.querySelectorAll("option");

            sectorOptions.forEach(opt => {
                if (!opt.value) return;
                const optCircleId = opt.getAttribute("data-circle-id");
                if (!selectedCircleId || optCircleId === selectedCircleId) {
                    opt.style.display = "";
                    opt.hidden = false;
                    opt.disabled = false;
                } else {
                    opt.style.display = "none";
                    opt.hidden = true;
                    opt.disabled = true;
                    if (opt.selected) opt.selected = false;
                }
            });

            filterOfficerOptions();
        });
    }

    if (sectorSelect) {
        sectorSelect.addEventListener("change", function() {
            filterOfficerOptions();
        });
    }

    filterOfficerOptions();

    // Detailed View Modal Handler for Incharge Violation-Vehicle Performance
    let activeModalPrintData = null;

    document.addEventListener("click", function(e) {
        const btn = e.target.closest(".view-incharge-detail-btn");
        if (!btn) return;

        const officerId   = btn.getAttribute("data-officer-id");
        const officerName = btn.getAttribute("data-officer-name");
        const beltNo      = btn.getAttribute("data-belt-no");
        const sectorId    = btn.getAttribute("data-sector-id");
        const sectorName  = btn.getAttribute("data-sector-name");
        const circleName  = btn.getAttribute("data-circle-name");
        const perfStart   = btn.getAttribute("data-perf-start");
        const perfEnd     = btn.getAttribute("data-perf-end");

        const rawAppUrl = <?= json_encode($appConfig['app_url'] ?? '') ?>;
        const appUrl = (rawAppUrl || '').replace(/\/+$/, '');

        // Format Date Display clearly
        let dateFormatted = "";
        if (perfStart && perfEnd) {
            const startDate = new Date(perfStart + "T00:00:00");
            const endDate   = new Date(perfEnd + "T00:00:00");
            const options   = { day: '2-digit', month: 'short', year: 'numeric' };
            
            if (perfStart === perfEnd) {
                dateFormatted = startDate.toLocaleDateString('en-GB', options);
            } else {
                dateFormatted = startDate.toLocaleDateString('en-GB', options) + " — " + endDate.toLocaleDateString('en-GB', options);
            }
        } else {
            dateFormatted = "N/A";
        }

        // Set Officer Name in BOLD and Date in Modal Header
        document.getElementById("modalOfficerNameDisplay").innerHTML = `<strong>${escapeHtml(officerName)}</strong>`;
        document.getElementById("modalOfficerBeltDisplay").textContent = beltNo ? `Belt #${beltNo}` : "N/A";
        document.getElementById("modalOfficerSectorText").textContent  = sectorName || "N/A";
        document.getElementById("modalOfficerCircleText").textContent  = circleName || "N/A";
        document.getElementById("modalOfficerDateDisplay").innerHTML   = `<strong>${escapeHtml(dateFormatted)}</strong>`;

        // Reset UI state
        const loadingEl = document.getElementById("modalMatrixLoading");
        const contentEl = document.getElementById("modalMatrixContent");
        loadingEl.style.display = "block";
        loadingEl.innerHTML = `
            <div class="spinner-border text-success" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted fw-semibold">Loading Violation-Vehicle Performance Matrix for <strong>${escapeHtml(officerName)}</strong>...</p>
        `;
        contentEl.style.display = "none";

        const modalEl = document.getElementById("inchargeViolationVehicleModal");
        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();

        // Fetch violation-vehicle matrix AJAX endpoint
        const ajaxUrl = `${appUrl}/reports/violation-vehicle/ajax?officer_id=${encodeURIComponent(officerId)}&sector_id=${encodeURIComponent(sectorId || '')}&date_from=${encodeURIComponent(perfStart || '')}&date_to=${encodeURIComponent(perfEnd || '')}`;

        fetch(ajaxUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(resData => {
            if (!resData.success || !resData.data) {
                throw new Error("Unable to fetch officer performance matrix.");
            }

            const data = resData.data;
            activeModalPrintData = {
                officerName: officerName,
                beltNo: beltNo,
                sectorName: sectorName,
                circleName: circleName,
                dateFormatted: dateFormatted,
                matrix: data
            };

            const codes = data.codes || [];
            const vehicles = data.vehicles || [];
            const colTotals = data.col_totals || {};
            const colFineTotals = data.col_fine_totals || {};
            const grandChallans = parseInt(data.grand_total_challans) || 0;
            const grandFine = parseFloat(data.grand_total_amount) || 0.00;

            // Calculate active triggered codes
            let activeCodesCount = 0;
            Object.values(colTotals).forEach(c => { if (parseInt(c) > 0) activeCodesCount++; });

            document.getElementById("modalKpiChallans").textContent = grandChallans.toLocaleString();
            document.getElementById("modalKpiVehicles").textContent = vehicles.length.toString();
            document.getElementById("modalKpiCodes").textContent    = `${activeCodesCount} / ${codes.length}`;
            document.getElementById("modalKpiFine").textContent     = `PKR ${grandFine.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;

            // Build Table Header
            let theadHtml = `
                <tr>
                    <th style="width: 40px;" class="text-center">Sr.#</th>
                    <th style="min-width: 160px;" class="text-start">Vehicle Category / Code</th>
            `;
            codes.forEach(c => {
                theadHtml += `<th style="min-width: 45px;" class="text-center" title="Code #${c.code}: ${escapeHtml(c.name)}">Code ${c.code}</th>`;
            });
            theadHtml += `
                    <th style="min-width: 90px;" class="bg-success text-white text-center">Row Total</th>
                    <th style="min-width: 110px;" class="bg-primary text-white text-end">Fine (PKR)</th>
                </tr>
            `;
            document.getElementById("modalMatrixThead").innerHTML = theadHtml;

            // Build Table Body
            let tbodyHtml = "";
            if (vehicles.length === 0) {
                tbodyHtml = `
                    <tr>
                        <td colspan="${codes.length + 4}" class="text-center py-4 text-muted">
                            <i class="bi bi-info-circle fs-3 text-warning d-block mb-2"></i>
                            No violation-vehicle performance records recorded for officer <strong>${escapeHtml(officerName)}</strong> during period <strong>${escapeHtml(dateFormatted)}</strong>.
                        </td>
                    </tr>
                `;
            } else {
                vehicles.forEach((v, idx) => {
                    const rowChallans = parseInt(v.total_challans) || 0;
                    const rowFine = parseFloat(v.total_amount) || 0;
                    tbodyHtml += `
                        <tr>
                            <td class="text-center text-muted small">${idx + 1}</td>
                            <td class="text-start fw-bold text-dark">
                                <i class="bi bi-car-front-fill me-1 text-primary"></i> ${escapeHtml(v.vehicle_type)}
                            </td>
                    `;

                    codes.forEach(c => {
                        const cnt = parseInt(v.code_counts[c.code]) || 0;
                        if (cnt > 0) {
                            tbodyHtml += `<td class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle fw-bold px-2 py-1 fs-7">${cnt.toLocaleString()}</span></td>`;
                        } else {
                            tbodyHtml += `<td class="text-center text-muted opacity-50">-</td>`;
                        }
                    });

                    tbodyHtml += `
                            <td class="text-center fw-bold bg-success-subtle text-success fs-7">${rowChallans.toLocaleString()}</td>
                            <td class="text-end fw-bold text-primary font-monospace fs-7">PKR ${rowFine.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                        </tr>
                    `;
                });
            }
            document.getElementById("modalMatrixTbody").innerHTML = tbodyHtml;

            // Build Table Footer
            let tfootHtml = `
                <tr>
                    <td colspan="2" class="text-start bg-dark text-white fw-bold">Column Totals (Challans)</td>
            `;
            codes.forEach(c => {
                const cSum = parseInt(colTotals[c.code]) || 0;
                tfootHtml += `<td class="text-center bg-dark text-white font-monospace">${cSum > 0 ? cSum.toLocaleString() : '-'}</td>`;
            });
            tfootHtml += `
                    <td class="text-center bg-success text-white fs-6 font-monospace">${grandChallans.toLocaleString()}</td>
                    <td class="text-end bg-dark text-white font-monospace fs-7">-</td>
                </tr>
                <tr>
                    <td colspan="2" class="text-start bg-secondary text-white fw-bold">Column Total Fine (PKR)</td>
            `;
            codes.forEach(c => {
                const cFine = parseFloat(colFineTotals[c.code]) || 0;
                tfootHtml += `<td class="text-center bg-secondary text-white font-monospace small">${cFine > 0 ? cFine.toLocaleString(undefined, {maximumFractionDigits: 0}) : '-'}</td>`;
            });
            tfootHtml += `
                    <td class="text-center bg-secondary text-white font-monospace">-</td>
                    <td class="text-end bg-primary text-white font-monospace fs-7">PKR ${grandFine.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                </tr>
            `;
            document.getElementById("modalMatrixTfoot").innerHTML = tfootHtml;

            loadingEl.style.display = "none";
            contentEl.style.display = "block";
        })
        .catch(err => {
            console.error("Modal matrix fetch error:", err);
            loadingEl.innerHTML = `
                <div class="text-danger py-4">
                    <i class="bi bi-exclamation-triangle fs-2 d-block mb-2"></i>
                    Failed to load performance matrix data. (${escapeHtml(err.message)})
                </div>
            `;
        });
    });

    // Print Modal Matrix Window Function
    window.printModalMatrix = function() {
        if (!activeModalPrintData) return;
        const info = activeModalPrintData;

        const printWin = window.open('', '_blank', 'width=1200,height=800');
        if (!printWin) {
            alert("Popup blocked! Please allow popups to print matrix.");
            return;
        }

        const modalTableHtml = document.getElementById("modalMatrixTable").outerHTML;

        printWin.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Violation-Vehicle Performance — ${escapeHtml(info.officerName)}</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                <style>
                    body { padding: 20px; font-family: sans-serif; background: #fff; color: #000; }
                    @media print {
                        @page { size: landscape; margin: 10mm; }
                        body { padding: 0; }
                    }
                    .table th { background-color: #004b23 !important; color: white !important; font-size: 0.75rem; }
                    .table td { font-size: 0.75rem; }
                </style>
            </head>
            <body>
                <div class="text-center mb-3">
                    <h4 class="fw-bold m-0" style="color: #004b23;">CITY TRAFFIC POLICE FAISALABAD</h4>
                    <h5 class="fw-bold text-dark my-1">Violation-Vehicle Wise Performance Report</h5>
                    <div class="fs-6 text-dark my-2">
                        Officer Name: <strong class="fs-5">${escapeHtml(info.officerName)}</strong> (Belt #${escapeHtml(info.beltNo || 'N/A')})
                    </div>
                    <div class="small text-dark font-monospace">
                        Sector: <strong>${escapeHtml(info.sectorName)}</strong> | Circle: <strong>${escapeHtml(info.circleName)}</strong> | Date: <strong>${escapeHtml(info.dateFormatted)}</strong>
                    </div>
                </div>
                ${modalTableHtml}
                <script>
                    window.onload = function() {
                        setTimeout(function() { window.print(); }, 400);
                    };
                <\/script>
            </body>
            </html>
        `);
        printWin.document.close();
    };

    // Render Pagination Buttons
    function renderPaginationLinks(page, total) {
        const listEl = document.getElementById("inchargePaginationList");
        if (!listEl) return;
        listEl.innerHTML = "";

        if (total <= 1) return;

        // First & Prev
        const prevLi = document.createElement("li");
        prevLi.className = `page-item ${page <= 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `<a class="page-link" href="#" data-page="${page - 1}">&laquo; Prev</a>`;
        listEl.appendChild(prevLi);

        // Calculate Window
        const maxVisible = 5;
        let startPage = Math.max(1, page - Math.floor(maxVisible / 2));
        let endPage = Math.min(total, startPage + maxVisible - 1);
        if (endPage - startPage + 1 < maxVisible) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }

        if (startPage > 1) {
            const p1 = document.createElement("li");
            p1.className = "page-item";
            p1.innerHTML = `<a class="page-link" href="#" data-page="1">1</a>`;
            listEl.appendChild(p1);

            if (startPage > 2) {
                const dots = document.createElement("li");
                dots.className = "page-item disabled";
                dots.innerHTML = `<span class="page-link">...</span>`;
                listEl.appendChild(dots);
            }
        }

        for (let p = startPage; p <= endPage; p++) {
            const li = document.createElement("li");
            li.className = `page-item ${p === page ? 'active' : ''}`;
            li.innerHTML = `<a class="page-link" href="#" data-page="${p}">${p}</a>`;
            listEl.appendChild(li);
        }

        if (endPage < total) {
            if (endPage < total - 1) {
                const dots = document.createElement("li");
                dots.className = "page-item disabled";
                dots.innerHTML = `<span class="page-link">...</span>`;
                listEl.appendChild(dots);
            }
            const pLast = document.createElement("li");
            pLast.className = "page-item";
            pLast.innerHTML = `<a class="page-link" href="#" data-page="${total}">${total}</a>`;
            listEl.appendChild(pLast);
        }

        // Next
        const nextLi = document.createElement("li");
        nextLi.className = `page-item ${page >= total ? 'disabled' : ''}`;
        nextLi.innerHTML = `<a class="page-link" href="#" data-page="${page + 1}">Next &raquo;</a>`;
        listEl.appendChild(nextLi);

        // Bind clicks
        listEl.querySelectorAll("a.page-link[data-page]").forEach(a => {
            a.addEventListener("click", function(e) {
                e.preventDefault();
                const targetPage = parseInt(this.getAttribute("data-page"), 10);
                if (targetPage >= 1 && targetPage <= total && targetPage !== page) {
                    if (pageInput) pageInput.value = targetPage;
                    filterForm.submit();
                }
            });
        });
    }

    renderPaginationLinks(currentPage, totalPages);

    // Per Page Change Listener
    if (perPageSelect) {
        perPageSelect.addEventListener("change", function() {
            if (perPageInput) perPageInput.value = this.value;
            if (pageInput) pageInput.value = 1; // Reset to page 1
            filterForm.submit();
        });
    }

    // Sort Dropdown Change Listener
    if (sortSelect) {
        sortSelect.addEventListener("change", function() {
            if (pageInput) pageInput.value = 1;
            filterForm.submit();
        });
    }

    // Interactive Column Header Click Handlers
    document.querySelectorAll("#inchargeReportTable th.sortable-header").forEach(th => {
        th.addEventListener("click", function() {
            const ascSort = this.getAttribute("data-sort-asc");
            const descSort = this.getAttribute("data-sort-desc");

            let newSort = descSort; // Default click action is DESC or toggle
            if (currentSort === descSort) {
                newSort = ascSort;
            }

            if (sortSelect) {
                sortSelect.value = newSort;
            }
            if (pageInput) {
                pageInput.value = 1;
            }
            filterForm.submit();
        });
    });
});
</script>
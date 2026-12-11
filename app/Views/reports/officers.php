<?php
// app/Views/reports/officers.php
$selectedOfficerIds = $selectedOfficerIds ?? [];
$excludeIncharges = $excludeIncharges ?? false;
$hasFilter = $hasFilter ?? false;
$pdfOfficerIds = !empty($selectedOfficerIds) ? implode(',', $selectedOfficerIds) : '';
$pagination = $pagination ?? [
    'current_page' => 1,
    'per_page' => 25,
    'total_records' => count($officers ?? []),
    'total_pages' => 1,
];
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Traffic Officer Performance Analytics</h1>
        <p class="text-muted small m-0">Individual Warden Performance & Output Metrics</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= $appConfig['app_url'] ?>/export/excel/officers?date_from=<?= urlencode((string)($dateFrom ?? '')) ?>&date_to=<?= urlencode((string)($dateTo ?? '')) ?>&officer_ids=<?= urlencode($pdfOfficerIds) ?><?= !empty($excludeIncharges) ? '&exclude_incharges=1' : '' ?>&search=<?= urlencode((string)($search ?? '')) ?>&filter=1" id="exportExcelBtn" class="btn btn-sm btn-outline-success shadow-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Officer Report Excel
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/officers?date_from=<?= urlencode((string)($dateFrom ?? '')) ?>&date_to=<?= urlencode((string)($dateTo ?? '')) ?>&officer_ids=<?= urlencode($pdfOfficerIds) ?><?= !empty($excludeIncharges) ? '&exclude_incharges=1' : '' ?>&search=<?= urlencode((string)($search ?? '')) ?>&filter=1" id="exportPdfBtn" class="btn btn-sm btn-outline-danger shadow-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export Officer Report PDF
        </a>
    </div>
</div>

<!-- Search & Filter Controls Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
        <span class="fw-bold small text-dark"><i class="bi bi-sliders me-1 text-success"></i> Officer Search & Filter Controls</span>
        <span class="badge bg-success-subtle text-success border border-success-subtle">Active Analytics Filter</span>
    </div>
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/officers" method="GET" id="officerFilterForm" class="row g-3 align-items-start m-0">
            <input type="hidden" name="filter" value="1">
            
            <!-- 1. Hot Search Input -->
            <div class="col-xl-3 col-lg-3 col-md-6">
                <label class="form-label small fw-semibold text-dark mb-1">
                    <i class="bi bi-search me-1 text-primary"></i> Hot Search Officer:
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="hotSearchInput" class="form-control border-start-0 ps-0" placeholder="Type Name, Belt # or Sector..." value="<?= htmlspecialchars((string)($search ?? '')) ?>" autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary" id="clearHotSearchBtn" style="display: <?= !empty($search) ? 'inline-block' : 'none' ?>;" title="Clear Search">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <!-- 2. Select Officer Dropdown Menu -->
            <div class="col-xl-4 col-lg-4 col-md-6">
                <label class="form-label small fw-semibold text-dark mb-1">
                    <i class="bi bi-person-check-fill me-1 text-success"></i> Select Officer:
                </label>
                
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle w-100 text-start d-flex justify-content-between align-items-center shadow-sm" type="button" id="officerDropdownMenu" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="text-truncate fw-semibold" id="officerDropdownLabel">
                            <?php if (!empty($excludeIncharges)): ?>
                                <i class="bi bi-person-badge me-1 text-primary"></i> All Officers except Sector Incharges
                            <?php elseif (empty($selectedOfficerIds) || count($selectedOfficerIds) === count($allOfficers)): ?>
                                <i class="bi bi-check-all me-1 text-success"></i> All Traffic Officers (<?= count($allOfficers) ?>)
                            <?php else: ?>
                                <i class="bi bi-funnel-fill me-1 text-primary"></i> <?= count($selectedOfficerIds) ?> Officer<?= count($selectedOfficerIds) > 1 ? 's' : '' ?> Selected
                            <?php endif; ?>
                        </span>
                    </button>
                    
                    <div class="dropdown-menu p-3 shadow-lg w-100" aria-labelledby="officerDropdownMenu" style="max-height: 380px; overflow-y: auto; min-width: 290px;">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom flex-wrap gap-1">
                            <span class="fw-bold small text-dark">Traffic Officers (<?= count($allOfficers) ?>)</span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-link text-success p-0 me-2 text-decoration-none" onclick="selectAllOfficerCheckboxes(true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link text-primary p-0 me-2 text-decoration-none" onclick="selectExceptIncharges()">Except Incharges</button>
                                <button type="button" class="btn btn-xs btn-link text-danger p-0 text-decoration-none" onclick="selectAllOfficerCheckboxes(false)">Clear All</button>
                            </div>
                        </div>

                        <!-- Quick Search inside Officer Dropdown -->
                        <div class="mb-2">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" id="dropdownOfficerSearch" class="form-control border-start-0 ps-0" placeholder="Search name or belt #..." autocomplete="off">
                                <button type="button" class="btn btn-outline-secondary" id="clearDropdownOfficerSearch" style="display: none;" title="Clear search">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-check mb-1">
                            <input class="form-check-input officer-checkbox-all" type="checkbox" id="off_all" <?= empty($excludeIncharges) && (empty($selectedOfficerIds) || count($selectedOfficerIds) === count($allOfficers)) ? 'checked' : '' ?> onchange="toggleAllOfficersCheckbox(this)">
                            <label class="form-check-label small fw-bold text-dark" for="off_all">
                                -- All Traffic Officers --
                            </label>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input officer-checkbox-non-incharge" type="checkbox" id="off_non_incharge" <?= !empty($excludeIncharges) ? 'checked' : '' ?> onchange="toggleNonInchargeOfficersCheckbox(this)">
                            <label class="form-check-label small fw-bold text-primary" for="off_non_incharge">
                                <i class="bi bi-person-badge me-1"></i> -- All Officers except Sector Incharges --
                            </label>
                        </div>

                        <hr class="my-1">

                        <div id="officerCheckboxList">
                            <?php foreach ($allOfficers as $off): ?>
                                <?php $isChecked = in_array((int)$off['id'], $selectedOfficerIds, true); ?>
                                <div class="form-check my-1 officer-check-wrapper">
                                    <input class="form-check-input officer-checkbox-item" type="checkbox" name="officer_ids[]" value="<?= $off['id'] ?>" id="off_<?= $off['id'] ?>" <?= $isChecked ? 'checked' : '' ?> onchange="updateOfficerDropdownState()">
                                    <label class="form-check-label small text-secondary" for="off_<?= $off['id'] ?>">
                                        [<?= htmlspecialchars((string)($off['belt_no'] ?? $off['badge_number'] ?? 'N/A')) ?>] <?= htmlspecialchars((string)($off['name'] ?? $off['officer_name'] ?? 'Officer')) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <small class="text-muted d-block mt-1" style="font-size: 0.78rem;">
                    <i class="bi bi-info-circle me-1 text-primary"></i> Tip: Select officers to filter specific wardens.
                </small>
            </div>

            <!-- 3. From Date -->
            <div class="col-xl-2 col-lg-2 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-event me-1"></i> From Date:</label>
                <input type="date" name="date_from" id="dateFromInput" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($dateFrom ?? '')) ?>">
            </div>

            <!-- 4. To Date -->
            <div class="col-xl-2 col-lg-2 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-event me-1"></i> To Date:</label>
                <input type="date" name="date_to" id="dateToInput" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($dateTo ?? '')) ?>">
            </div>

            <!-- 5. Apply Filter Button -->
            <div class="col-xl-1 col-lg-1 col-md-4 d-flex">
                <button type="submit" class="btn btn-sm btn-success w-100 fw-bold shadow-sm" title="Apply Filter">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
            </div>
        </form>

        <!-- Live Search Status Badge -->
        <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-bold text-secondary"><i class="bi bi-activity me-1"></i> Search Status:</span>
                <?php if (!$hasFilter): ?>
                    <span id="searchResultBadge" class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 fs-7">
                        <i class="bi bi-funnel me-1"></i> Filter Required (Data Hidden by Default)
                    </span>
                <?php else: ?>
                    <span id="searchResultBadge" class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-7">
                        <i class="bi bi-people-fill me-1"></i> Showing <?= count($officers) ?> Officers (Page <?= (int)$pagination['current_page'] ?> of <?= (int)$pagination['total_pages'] ?>)
                    </span>
                <?php endif; ?>
                <span id="multiSelectCounterBadge" class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-7" style="display: <?= !empty($selectedOfficerIds) && count($selectedOfficerIds) < count($allOfficers) ? 'inline-block' : 'none' ?>;">
                    <i class="bi bi-check2-square me-1"></i> <?= count($selectedOfficerIds) ?> Officers Selected
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Officer Metrics Datatable Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title m-0 fs-6"><i class="bi bi-person-badge text-success me-2"></i> Officer Performance Ranking</h5>
        <span class="badge bg-light text-dark border">
            Total Officers: <strong id="officerTotalCount"><?= number_format((int)$pagination['total_records']) ?></strong>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0 datatable" id="officerTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;" class="text-center">#</th>
                        <th>Officer Name</th>
                        <th>Assigned Sector</th>
                        <th class="text-center">Active Days</th>
                        <th class="text-center">Total Challans</th>
                        <th class="text-center">Challans per Day</th>
                        <th class="text-end">Total Fine (PKR)</th>
                        <th class="text-center" style="width: 140px;">Action</th>
                    </tr>
                </thead>
                <tbody id="officerTableBody">
                    <?php if (!$hasFilter): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-funnel text-primary display-6 d-block mb-3"></i>
                                <h6 class="fw-bold text-dark">No Performance Data Displayed</h6>
                                <p class="small text-muted mb-0">Please apply a filter (select Date range, Officer, or Search) and click <strong>Filter</strong> to view officer performance analytics.</p>
                            </td>
                        </tr>
                    <?php elseif (empty($officers)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-info-circle fs-3 d-block text-warning mb-2"></i>
                                No officer performance records found for the selected filter parameters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $startIdx = (($pagination['current_page'] - 1) * $pagination['per_page']) + 1;
                        foreach ($officers as $idx => $o): 
                            $isRowSel = in_array((int)$o['officer_id'], $selectedOfficerIds, true); 
                        ?>
                            <tr data-officer-id="<?= $o['officer_id'] ?>" class="officer-row <?= $isRowSel ? 'table-success' : '' ?>" style="cursor: pointer;">
                                <td class="text-center fw-bold text-secondary small">
                                    <?= $startIdx + $idx ?>
                                </td>
                                <td class="fw-bold text-dark">
                                    <?= htmlspecialchars((string)($o['officer_name'] ?? $o['name'] ?? 'N/A')) ?>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($o['current_sector_name'] ?? 'Unassigned')) ?></span></td>
                                <td class="text-center"><?= number_format((int)($o['active_days'] ?? 0)) ?> days</td>
                                <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-2 fs-6"><?= number_format((int)($o['total_challans'] ?? 0)) ?></span></td>
                                <td class="text-center fw-semibold text-primary"><?= number_format((float)($o['avg_per_day'] ?? 0), 1) ?> / day</td>
                                <td class="text-end fw-bold text-success">PKR <?= number_format((float)($o['total_amount'] ?? 0), 2) ?></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-primary view-officer-matrix-btn shadow-sm py-1 px-2" data-officer-id="<?= $o['officer_id'] ?>" data-officer-name="<?= htmlspecialchars((string)($o['officer_name'] ?? $o['name'] ?? 'Officer')) ?>" data-belt-no="<?= htmlspecialchars((string)($o['belt_no'] ?? $o['badge_number'] ?? '')) ?>" title="View Monthly Challan Matrix">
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
    <!-- Card Footer with Server-Side Pagination -->
    <div class="card-footer bg-white py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <small class="text-muted" id="officerPaginationInfo">
                Showing Page <?= (int)($pagination['current_page'] ?? 1) ?> of <?= (int)($pagination['total_pages'] ?? 1) ?> (Total <?= number_format((int)($pagination['total_records'] ?? 0)) ?> records)
            </small>
            <div class="d-flex align-items-center gap-1">
                <label for="officerPerPageSelect" class="small text-muted me-1">Per Page:</label>
                <select id="officerPerPageSelect" class="form-select form-select-sm" style="width: auto;">
                    <option value="15" <?= ($pagination['per_page'] ?? 25) == 15 ? 'selected' : '' ?>>15</option>
                    <option value="25" <?= ($pagination['per_page'] ?? 25) == 25 ? 'selected' : '' ?>>25</option>
                    <option value="50" <?= ($pagination['per_page'] ?? 25) == 50 ? 'selected' : '' ?>>50</option>
                    <option value="100" <?= ($pagination['per_page'] ?? 25) == 100 ? 'selected' : '' ?>>100</option>
                </select>
            </div>
        </div>
        <ul class="pagination pagination-sm m-0" id="officerPaginationList">
            <!-- Rendered by JS -->
        </ul>
    </div>
</div>

<!-- Officer Monthly Challan Matrix Modal -->
<div class="modal fade" id="officerMatrixModal" tabindex="-1" aria-labelledby="officerMatrixModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-success p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-grid-3x3-gap-fill fs-5 text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold m-0 fs-6" id="officerMatrixModalLabel">Officer Monthly Performance Matrix</h5>
                        <p class="small text-white-50 m-0" id="officerMatrixSubheading">Day-by-Day (1..31) Cross-Tabulation Grid</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                
                <!-- Filter Controls inside Modal -->
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body py-2 px-3 bg-white">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6 d-flex align-items-center gap-2">
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-6" id="modalOfficerBadge">
                                    <i class="bi bi-person-fill me-1"></i><strong class="fw-bold" id="modalOfficerName">--</strong>
                                </span>
                                <span class="badge bg-secondary-subtle text-secondary border px-2 py-1 fs-7" id="modalSectorBadge">
                                    <i class="bi bi-geo-alt me-1"></i> Sector: <span id="modalSectorName">--</span>
                                </span>
                            </div>
                            <div class="col-md-6 d-flex justify-content-end align-items-center gap-2">
                                <label class="small fw-semibold text-muted mb-0 me-1"><i class="bi bi-calendar3 me-1"></i> Month &amp; Year:</label>
                                <select id="modalSelectMonth" class="form-select form-select-sm w-auto">
                                    <?php for ($m = 1; $m <= 12; $m++): ?>
                                        <option value="<?= $m ?>" <?= $m == date('n') ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select id="modalSelectYear" class="form-select form-select-sm w-auto">
                                    <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                                        <option value="<?= $y ?>" <?= $y == date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button type="button" class="btn btn-sm btn-outline-success" id="reloadMatrixBtn" title="Refresh Matrix">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KPI Summary Row inside Modal -->
                <div class="row g-3 mb-3" id="modalKpiRow">
                    <div class="col-md-3 col-6">
                        <div class="p-3 bg-white rounded shadow-sm border border-start border-4 border-success">
                            <div class="text-muted small text-uppercase fw-bold">Total Challans</div>
                            <div class="fs-4 fw-bold text-success" id="modalKpiChallans">0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 bg-white rounded shadow-sm border border-start border-4 border-primary">
                            <div class="text-muted small text-uppercase fw-bold">Total Fine Amount</div>
                            <div class="fs-5 fw-bold text-primary" id="modalKpiAmount">PKR 0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 bg-white rounded shadow-sm border border-start border-4 border-info">
                            <div class="text-muted small text-uppercase fw-bold">Active Days</div>
                            <div class="fs-4 fw-bold text-info" id="modalKpiActiveDays">0 days</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 bg-white rounded shadow-sm border border-start border-4 border-warning">
                            <div class="text-muted small text-uppercase fw-bold">Challans per Day</div>
                            <div class="fs-4 fw-bold text-warning" id="modalKpiAvg">0 / day</div>
                        </div>
                    </div>
                </div>

                <!-- Loading Spinner -->
                <div id="modalLoadingState" class="text-center py-5" style="display: none;">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted small">Fetching officer performance matrix data...</p>
                </div>

                <!-- Matrix Table Container -->
                <div id="modalMatrixContent" class="card border-0 shadow-sm overflow-hidden mb-3">
                    <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-dark"><i class="bi bi-grid-3x3 me-1 text-success"></i> Daily Activity Grid (<span id="modalMonthTitle">Current Month</span>)</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle fs-7">Days 1 to <span id="modalDaysInMonth">30</span></span>
                    </div>
                    <div class="table-responsive" style="max-height: 380px;">
                        <table class="table table-bordered table-striped text-center align-middle mb-0" id="officerMatrixTable" style="font-size: 0.85rem;">
                            <thead class="table-dark sticky-top">
                                <tr id="matrixHeaderRow">
                                    <th style="min-width: 150px;" class="text-start">Metric / Day</th>
                                    <th class="bg-success text-white" style="min-width: 80px;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr id="matrixChallansRow">
                                    <td class="fw-bold text-start bg-light text-dark"><i class="bi bi-file-earmark-text me-1 text-success"></i> Challans Count</td>
                                </tr>
                                <tr id="matrixAmountRow">
                                    <td class="fw-bold text-start bg-light text-dark"><i class="bi bi-cash-stack me-1 text-primary"></i> Fine Amount (PKR)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Vehicle Breakdown Section -->
                <div class="card border-0 shadow-sm" id="modalVehicleCard">
                    <div class="card-header bg-white py-2 px-3">
                        <span class="fw-bold small text-dark"><i class="bi bi-truck me-1 text-primary"></i> Vehicle Category Output Breakdown</span>
                    </div>
                    <div class="card-body p-3 bg-white" id="modalVehicleList">
                        <!-- Dynamic Badges -->
                    </div>
                </div>

            </div>
            <div class="modal-footer py-2 bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="modalExportPdfBtn" target="_blank" class="btn btn-sm btn-danger shadow-sm">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary shadow-sm" id="modalPrintBtn" onclick="printOfficerMatrixModalContent()">
                        <i class="bi bi-printer-fill me-1"></i> Print Matrix
                    </button>
                </div>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- AJAX Data Loading, Pagination & Multi-Select JS Logic -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const rawAppUrl = <?= json_encode($appConfig['app_url'] ?? '') ?>;
    const appUrl = (rawAppUrl || '').replace(/\/+$/, '');
    const ajaxEndpoint = `${appUrl}/reports/officers/ajax`;

    let currentPage = <?= (int)($pagination['current_page'] ?? 1) ?>;
    let totalPages = <?= (int)($pagination['total_pages'] ?? 1) ?>;
    let perPage = <?= (int)($pagination['per_page'] ?? 25) ?>;
    let currentRequestId = 0;
    let searchDebounceTimer = null;

    const searchInput = document.getElementById("hotSearchInput");
    const clearBtn = document.getElementById("clearHotSearchBtn");
    const searchResultBadge = document.getElementById("searchResultBadge");
    const multiSelectCounterBadge = document.getElementById("multiSelectCounterBadge");
    const tableBody = document.getElementById("officerTableBody");
    const labelSpan = document.getElementById("officerDropdownLabel");
    const filterForm = document.getElementById("officerFilterForm");
    const perPageSelect = document.getElementById("officerPerPageSelect");
    const totalCountElem = document.getElementById("officerTotalCount");
    const paginationInfoElem = document.getElementById("officerPaginationInfo");
    const paginationListElem = document.getElementById("officerPaginationList");
    const dateFromInput = document.getElementById("dateFromInput");
    const dateToInput = document.getElementById("dateToInput");
    const exportPdfBtn = document.getElementById("exportPdfBtn");
    const exportExcelBtn = document.getElementById("exportExcelBtn");
    const totalOfficersCount = <?= count($allOfficers) ?>;

    if (!tableBody) return;

    function escapeHtml(str) {
        return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }

    function parseSafeJson(text) {
        let jsonStr = (text || '').trim();
        let start = jsonStr.indexOf('{');
        if (start !== -1) {
            jsonStr = jsonStr.substring(start);
            const lastBrace = jsonStr.lastIndexOf('}');
            if (lastBrace !== -1) {
                jsonStr = jsonStr.substring(0, lastBrace + 1);
            }
            return JSON.parse(jsonStr);
        }
        throw new Error("No JSON object found");
    }

    function renderPagination(page, pages) {
        if (!paginationListElem) return;
        if (pages <= 1) {
            paginationListElem.innerHTML = '';
            return;
        }

        let html = '';
        const prevDisabled = page <= 1 ? 'disabled' : '';
        html += `<li class="page-item ${prevDisabled}"><a class="page-link officer-page-link" href="#" data-page="${page - 1}">Previous</a></li>`;

        let startPage = Math.max(1, page - 2);
        let endPage = Math.min(pages, startPage + 4);
        if (endPage - startPage < 4) {
            startPage = Math.max(1, endPage - 4);
        }

        for (let p = startPage; p <= endPage; p++) {
            const active = p === page ? 'active' : '';
            html += `<li class="page-item ${active}"><a class="page-link officer-page-link" href="#" data-page="${p}">${p}</a></li>`;
        }

        const nextDisabled = page >= pages ? 'disabled' : '';
        html += `<li class="page-item ${nextDisabled}"><a class="page-link officer-page-link" href="#" data-page="${page + 1}">Next</a></li>`;

        paginationListElem.innerHTML = html;
    }

    function getSelectedOfficerIds() {
        const itemCbs = Array.from(document.querySelectorAll(".officer-checkbox-item"));
        const checkedCbs = itemCbs.filter(cb => cb.checked);
        if (checkedCbs.length === 0 || checkedCbs.length === itemCbs.length) {
            return [];
        }
        return checkedCbs.map(cb => parseInt(cb.value));
    }

    function loadOfficersAjax(page = 1) {
        currentRequestId++;
        const requestId = currentRequestId;

        tableBody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                    <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                    Fetching officer performance metrics...
                </td>
            </tr>
        `;

        const searchVal = searchInput ? searchInput.value.trim() : '';
        const dateFrom = dateFromInput ? dateFromInput.value : '';
        const dateTo = dateToInput ? dateToInput.value : '';
        const selectedIds = getSelectedOfficerIds();

        const nonIncCb = document.querySelector(".officer-checkbox-non-incharge");
        const isNonInchargesOnlySelected = nonIncCb && nonIncCb.checked;

        const params = new URLSearchParams();
        params.set('page', page);
        params.set('per_page', perPage);
        params.set('filter', '1');

        if (searchVal) params.set('search', searchVal);
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);

        if (isNonInchargesOnlySelected) {
            params.set('exclude_incharges', '1');
        } else if (selectedIds.length > 0) {
            selectedIds.forEach(id => params.append('officer_ids[]', id));
        }

        // Update Export PDF & Excel Button URLs
        if (exportPdfBtn || exportExcelBtn) {
            const expParams = new URLSearchParams(params);
            if (isNonInchargesOnlySelected) {
                expParams.set('exclude_incharges', '1');
                expParams.delete('officer_ids[]');
                expParams.delete('officer_ids');
            } else if (selectedIds.length > 0) {
                expParams.set('officer_ids', selectedIds.join(','));
            }
            if (exportPdfBtn) {
                exportPdfBtn.href = `${appUrl}/export/pdf/officers?${expParams.toString()}`;
            }
            if (exportExcelBtn) {
                exportExcelBtn.href = `${appUrl}/export/excel/officers?${expParams.toString()}`;
            }
        }

        // Sync browser address bar URL state
        const newUrl = `${window.location.pathname}?${params.toString()}`;
        history.pushState({ page, perPage, searchVal, dateFrom, dateTo, selectedIds, excludeIncharges: isNonInchargesOnlySelected ? 1 : 0 }, '', newUrl);

        fetch(`${ajaxEndpoint}?${params.toString()}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => {
            if (!res.ok) throw new Error(`HTTP ${res.status} ${res.statusText}`);
            return res.text();
        })
        .then(text => {
            if (requestId !== currentRequestId) return; // Out of order request guard

            let res = parseSafeJson(text);
            if (res.success) {
                currentPage = res.pagination.current_page;
                totalPages = res.pagination.total_pages;
                const totalRecords = res.pagination.total_records;

                if (totalCountElem) totalCountElem.textContent = totalRecords.toLocaleString();
                if (paginationInfoElem) {
                    paginationInfoElem.textContent = `Showing Page ${currentPage} of ${totalPages} (Total ${totalRecords.toLocaleString()} records)`;
                }

                renderPagination(currentPage, totalPages);

                // Update Search Badges
                if (searchResultBadge) {
                    if (totalRecords === 0) {
                        searchResultBadge.className = "badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 fs-7";
                        searchResultBadge.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i> No matching officers found`;
                    } else if (searchVal) {
                        searchResultBadge.className = "badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-7";
                        searchResultBadge.innerHTML = `<i class="bi bi-search me-1"></i> Found ${totalRecords.toLocaleString()} Officers matching "${escapeHtml(searchVal)}"`;
                    } else {
                        searchResultBadge.className = "badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-7";
                        searchResultBadge.innerHTML = `<i class="bi bi-people-fill me-1"></i> Showing ${totalRecords.toLocaleString()} Officers (Page ${currentPage} of ${totalPages})`;
                    }
                }

                if (!res.data || res.data.length === 0) {
                    tableBody.innerHTML = `
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-info-circle fs-3 d-block text-warning mb-2"></i>
                                No officer performance records found for the selected filter parameters.
                            </td>
                        </tr>
                    `;
                    return;
                }

                let rowsHtml = '';
                const startIdx = ((currentPage - 1) * perPage) + 1;

                res.data.forEach((o, idx) => {
                    const isRowSel = selectedIds.includes(parseInt(o.officer_id));
                    const offName = escapeHtml(o.officer_name || o.name || 'N/A');
                    const beltNo = escapeHtml(o.belt_no || o.badge_number || 'N/A');
                    const sectorName = escapeHtml(o.current_sector_name || 'Unassigned');
                    const activeDays = Number(o.active_days || 0).toLocaleString();
                    const totalChallans = Number(o.total_challans || 0).toLocaleString();
                    const avgPerDay = (parseFloat(o.avg_per_day) || 0).toFixed(1);
                    const totalAmount = (parseFloat(o.total_amount) || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

                    rowsHtml += `
                        <tr data-officer-id="${o.officer_id}" class="officer-row ${isRowSel ? 'table-success' : ''}" style="cursor: pointer;">
                            <td class="text-center fw-bold text-secondary small">${startIdx + idx}</td>
                            <td class="fw-bold text-dark">${offName}</td>
                            <td><span class="badge bg-light text-dark border">${sectorName}</span></td>
                            <td class="text-center">${activeDays} days</td>
                            <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-2 fs-6">${totalChallans}</span></td>
                            <td class="text-center fw-semibold text-primary">${avgPerDay} / day</td>
                            <td class="text-end fw-bold text-success">PKR ${totalAmount}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-primary view-officer-matrix-btn shadow-sm py-1 px-2" data-officer-id="${o.officer_id}" data-officer-name="${offName}" data-belt-no="${beltNo}" title="View Monthly Challan Matrix">
                                    <i class="bi bi-grid-3x3-gap-fill me-1"></i> Detailed View
                                </button>
                            </td>
                        </tr>
                    `;
                });

                tableBody.innerHTML = rowsHtml;
                bindMatrixModalButtons();
            } else {
                throw new Error(res.message || "Failed to load officer performance data.");
            }
        })
        .catch(err => {
            console.error(err);
            if (requestId !== currentRequestId) return;
            tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-danger py-4">
                        <i class="bi bi-exclamation-octagon fs-3 d-block mb-2"></i>
                        Failed to fetch data from server (${escapeHtml(err.message)})
                    </td>
                </tr>
            `;
        });
    }

    const inchargeOfficerIds = <?= json_encode($inchargeOfficerIds ?? []) ?>;

    // Update Dropdown Button Text & Counter Badges
    window.updateOfficerDropdownState = function() {
        const itemCbs = Array.from(document.querySelectorAll(".officer-checkbox-item"));
        const allCb = document.querySelector(".officer-checkbox-all");
        const nonIncCb = document.querySelector(".officer-checkbox-non-incharge");
        const inchargeSet = new Set(inchargeOfficerIds.map(id => parseInt(id)));
        const checkedCount = itemCbs.filter(cb => cb.checked).length;

        const isAllSelected = (checkedCount === itemCbs.length);
        const isNonInchargesOnlySelected = (checkedCount > 0) && itemCbs.every(cb => {
            const val = parseInt(cb.value);
            const isIncharge = inchargeSet.has(val);
            return isIncharge ? !cb.checked : cb.checked;
        });

        if (allCb) {
            allCb.checked = (isAllSelected || checkedCount === 0);
        }

        if (nonIncCb) {
            nonIncCb.checked = isNonInchargesOnlySelected && !isAllSelected;
        }

        if (labelSpan) {
            if (checkedCount === 0 || isAllSelected) {
                labelSpan.innerHTML = `<i class="bi bi-check-all me-1 text-success"></i> All Traffic Officers (${totalOfficersCount})`;
            } else if (isNonInchargesOnlySelected) {
                labelSpan.innerHTML = `<i class="bi bi-person-badge me-1 text-primary"></i> All Officers except Sector Incharges (${checkedCount})`;
            } else {
                labelSpan.innerHTML = `<i class="bi bi-funnel-fill me-1 text-primary"></i> ${checkedCount} Officer${checkedCount > 1 ? 's' : ''} Selected`;
            }
        }

        if (multiSelectCounterBadge) {
            if (checkedCount > 0 && !isAllSelected) {
                multiSelectCounterBadge.style.display = "inline-block";
                if (isNonInchargesOnlySelected) {
                    multiSelectCounterBadge.innerHTML = `<i class="bi bi-person-badge me-1"></i> Except Sector Incharges (${checkedCount})`;
                } else {
                    multiSelectCounterBadge.innerHTML = `<i class="bi bi-check2-square me-1"></i> ${checkedCount} Officer${checkedCount > 1 ? 's' : ''} Selected`;
                }
            } else {
                multiSelectCounterBadge.style.display = "none";
            }
        }
    };

    // Inline Dropdown Officer Search Filter
    const dropdownOfficerSearch = document.getElementById("dropdownOfficerSearch");
    const clearDropdownOfficerSearch = document.getElementById("clearDropdownOfficerSearch");

    if (dropdownOfficerSearch) {
        dropdownOfficerSearch.addEventListener("input", function() {
            const query = this.value.trim().toLowerCase();
            if (clearDropdownOfficerSearch) {
                clearDropdownOfficerSearch.style.display = query.length > 0 ? "inline-block" : "none";
            }

            const wrappers = document.querySelectorAll(".officer-check-wrapper");
            wrappers.forEach(wrapper => {
                const text = wrapper.textContent.toLowerCase();
                if (query === "" || text.includes(query)) {
                    wrapper.style.display = "";
                } else {
                    wrapper.style.display = "none";
                }
            });
        });

        dropdownOfficerSearch.addEventListener("click", function(e) {
            e.stopPropagation();
        });
        dropdownOfficerSearch.addEventListener("keydown", function(e) {
            e.stopPropagation();
        });
    }

    if (clearDropdownOfficerSearch) {
        clearDropdownOfficerSearch.addEventListener("click", function(e) {
            e.stopPropagation();
            if (dropdownOfficerSearch) {
                dropdownOfficerSearch.value = "";
                dropdownOfficerSearch.dispatchEvent(new Event("input"));
                dropdownOfficerSearch.focus();
            }
        });
    }

    window.selectAllOfficerCheckboxes = function(select) {
        const query = dropdownOfficerSearch ? dropdownOfficerSearch.value.trim() : "";
        const itemCbs = document.querySelectorAll(".officer-checkbox-item");
        const allCb = document.querySelector(".officer-checkbox-all");

        itemCbs.forEach(cb => {
            const wrapper = cb.closest(".officer-check-wrapper");
            if (!query || (wrapper && wrapper.style.display !== "none")) {
                cb.checked = select;
            }
        });

        if (allCb && !query) allCb.checked = select;
        updateOfficerDropdownState();
        loadOfficersAjax(1);
    };

    window.selectExceptIncharges = function() {
        const itemCbs = document.querySelectorAll(".officer-checkbox-item");
        const allCb = document.querySelector(".officer-checkbox-all");
        const nonIncCb = document.querySelector(".officer-checkbox-non-incharge");
        const inchargeSet = new Set(inchargeOfficerIds.map(id => parseInt(id)));

        itemCbs.forEach(cb => {
            const val = parseInt(cb.value);
            cb.checked = !inchargeSet.has(val);
        });

        if (allCb) allCb.checked = false;
        if (nonIncCb) nonIncCb.checked = true;

        updateOfficerDropdownState();
        loadOfficersAjax(1);
    };

    window.toggleNonInchargeOfficersCheckbox = function(cb) {
        if (cb.checked) {
            selectExceptIncharges();
        } else {
            selectAllOfficerCheckboxes(false);
        }
    };

    window.toggleAllOfficersCheckbox = function(allCb) {
        const select = allCb.checked;
        const itemCbs = document.querySelectorAll(".officer-checkbox-item");
        itemCbs.forEach(cb => cb.checked = select);
        updateOfficerDropdownState();
        loadOfficersAjax(1);
    };

    // Filter Form submit listener
    if (filterForm) {
        filterForm.addEventListener("submit", function(e) {
            e.preventDefault();
            loadOfficersAjax(1);
        });
    }

    // Hot search debouncing
    if (searchInput) {
        searchInput.addEventListener("input", function() {
            if (clearBtn) clearBtn.style.display = this.value.length > 0 ? "inline-block" : "none";
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                loadOfficersAjax(1);
            }, 300);
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener("click", function() {
            if (searchInput) searchInput.value = "";
            clearBtn.style.display = "none";
            loadOfficersAjax(1);
        });
    }

    // Per Page Select Change
    if (perPageSelect) {
        perPageSelect.addEventListener("change", function() {
            perPage = parseInt(this.value);
            loadOfficersAjax(1);
        });
    }

    // Pagination Link Click Delegation
    if (paginationListElem) {
        paginationListElem.addEventListener("click", function(e) {
            const link = e.target.closest("a.officer-page-link");
            if (!link) return;
            e.preventDefault();
            const item = link.closest(".page-item");
            if (item && item.classList.contains("disabled")) return;
            const targetPage = parseInt(link.getAttribute("data-page"));
            if (targetPage && targetPage > 0 && targetPage !== currentPage) {
                loadOfficersAjax(targetPage);
            }
        });
    }

    // Checkbox items change
    document.querySelectorAll(".officer-checkbox-item").forEach(cb => {
        cb.addEventListener("change", function() {
            updateOfficerDropdownState();
            loadOfficersAjax(1);
        });
    });

    // Handle Click Row for Matrix Modal
    tableBody.addEventListener("click", function(e) {
        const row = e.target.closest("tr.officer-row");
        if (!row) return;
        if (e.target.tagName === "INPUT" || e.target.tagName === "BUTTON" || e.target.tagName === "A" || e.target.closest("button") || e.target.closest("a")) return;
        
        const offId = row.getAttribute("data-officer-id");
        const btn = row.querySelector(".view-officer-matrix-btn");
        if (btn) btn.click();
    });

    // Detailed View Matrix Modal Handlers
    let currentModalOfficerId = null;
    const matrixModalElem = document.getElementById("officerMatrixModal");
    const bsMatrixModal = matrixModalElem ? new bootstrap.Modal(matrixModalElem) : null;

    function bindMatrixModalButtons() {
        document.querySelectorAll(".view-officer-matrix-btn").forEach(btn => {
            btn.removeEventListener("click", handleMatrixBtnClick);
            btn.addEventListener("click", handleMatrixBtnClick);
        });
    }

    let isModalMonthFilterActive = false;

    function handleMatrixBtnClick(e) {
        e.stopPropagation();
        const offId = this.getAttribute("data-officer-id");
        const offName = this.getAttribute("data-officer-name");
        const beltNo = this.getAttribute("data-belt-no");

        currentModalOfficerId = offId;
        isModalMonthFilterActive = false;

        const titleElem = document.getElementById("officerMatrixModalLabel");
        const officerNameElem = document.getElementById("modalOfficerName");

        if (titleElem) titleElem.textContent = "Performance Matrix: " + offName;
        if (officerNameElem) officerNameElem.textContent = offName || "N/A";

        if (dateFromInput && dateFromInput.value) {
            const d = new Date(dateFromInput.value);
            if (!isNaN(d.getTime())) {
                if (monthSelect) monthSelect.value = d.getMonth() + 1;
                if (yearSelect) yearSelect.value = d.getFullYear();
            }
        }

        if (bsMatrixModal) {
            bsMatrixModal.show();
        }

        loadOfficerMatrixData(offId, false);
    }

    const monthSelect = document.getElementById("modalSelectMonth");
    const yearSelect = document.getElementById("modalSelectYear");
    const reloadBtn = document.getElementById("reloadMatrixBtn");

    if (reloadBtn) {
        reloadBtn.addEventListener("click", function() {
            if (currentModalOfficerId) loadOfficerMatrixData(currentModalOfficerId, true);
        });
    }

    if (monthSelect) {
        monthSelect.addEventListener("change", function() {
            if (currentModalOfficerId) loadOfficerMatrixData(currentModalOfficerId, true);
        });
    }

    if (yearSelect) {
        yearSelect.addEventListener("change", function() {
            if (currentModalOfficerId) loadOfficerMatrixData(currentModalOfficerId, true);
        });
    }

    function loadOfficerMatrixData(officerId, isMonthFilterActive = false) {
        if (isMonthFilterActive) {
            isModalMonthFilterActive = true;
        }

        const selectedMonth = monthSelect ? monthSelect.value : "";
        const selectedYear = yearSelect ? yearSelect.value : "";

        let dateFrom = "";
        let dateTo = "";
        if (!isModalMonthFilterActive) {
            dateFrom = dateFromInput ? dateFromInput.value : "";
            dateTo = dateToInput ? dateToInput.value : "";
        }

        const pdfBtn = document.getElementById("modalExportPdfBtn");
        if (pdfBtn) {
            pdfBtn.href = `${appUrl}/export/pdf/officer-matrix?officer_id=${officerId}&month=${selectedMonth}&year=${selectedYear}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`;
        }

        const loadingElem = document.getElementById("modalLoadingState");
        const matrixContent = document.getElementById("modalMatrixContent");
        const kpiRow = document.getElementById("modalKpiRow");

        if (loadingElem) loadingElem.style.display = "block";
        if (matrixContent) matrixContent.style.opacity = "0.3";
        if (kpiRow) kpiRow.style.opacity = "0.3";

        const url = `${appUrl}/reports/officer-matrix?officer_id=${officerId}&month=${selectedMonth}&year=${selectedYear}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (loadingElem) loadingElem.style.display = "none";
                if (matrixContent) matrixContent.style.opacity = "1";
                if (kpiRow) kpiRow.style.opacity = "1";

                if (data.status !== "success" || data.error) {
                    alert(data.error || "Failed to load matrix data.");
                    return;
                }

                const secNameElem = document.getElementById("modalSectorName");
                const officerNameElem = document.getElementById("modalOfficerName");
                if (secNameElem && data.officer) {
                    secNameElem.textContent = data.officer.current_sector_name || "Unassigned";
                }
                if (officerNameElem && data.officer) {
                    officerNameElem.textContent = data.officer.officer_name;
                }

                const monthTitleElem = document.getElementById("modalMonthTitle");
                const daysInMonthElem = document.getElementById("modalDaysInMonth");
                const subheadingElem = document.getElementById("officerMatrixSubheading");

                if (monthTitleElem) monthTitleElem.textContent = data.month_name;
                if (daysInMonthElem) daysInMonthElem.textContent = data.days_in_month;
                if (subheadingElem) subheadingElem.textContent = `Monthly Activity Matrix for ${data.month_name}`;

                const kpiChallans = document.getElementById("modalKpiChallans");
                const kpiAmount = document.getElementById("modalKpiAmount");
                const kpiActiveDays = document.getElementById("modalKpiActiveDays");
                const kpiAvg = document.getElementById("modalKpiAvg");

                if (kpiChallans) kpiChallans.textContent = Number(data.total_count).toLocaleString();
                if (kpiAmount) kpiAmount.textContent = "PKR " + Number(data.total_amount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                if (kpiActiveDays) kpiActiveDays.textContent = data.active_days + " days";
                if (kpiAvg) kpiAvg.textContent = data.avg_per_day + " / day";

                const matrixTable = document.getElementById("officerMatrixTable");
                if (matrixTable) {
                    if (data.is_multi_month && data.months_list && data.months_list.length > 0) {
                        if (daysInMonthElem) daysInMonthElem.textContent = `${data.date_from} to ${data.date_to}`;
                        
                        let tableHtml = `<thead class="table-dark sticky-top"><tr><th style="min-width: 180px;" class="text-start sticky-col">Month / Day</th>`;
                        for (let d = 1; d <= 31; d++) {
                            tableHtml += `<th style="min-width: 36px;">${d}</th>`;
                        }
                        tableHtml += `<th class="bg-success text-white" style="min-width: 90px;">Total</th></tr></thead><tbody>`;

                        const grandCounts = new Array(32).fill(0);

                        data.months_list.forEach(m => {
                            tableHtml += `<tr><td class="fw-bold text-start bg-light text-dark"><i class="bi bi-calendar-month me-1 text-success"></i> ${escapeHtml(m.month_name)}</td>`;
                            for (let d = 1; d <= 31; d++) {
                                const dData = (m.daily && m.daily[d]) ? m.daily[d] : { count: 0, amount: 0, in_range: false };
                                const cnt = Number(dData.count || 0);
                                if (dData.in_range) {
                                    grandCounts[d] += cnt;
                                    if (cnt > 0) {
                                        tableHtml += `<td class="fw-bold text-success bg-success-subtle">${cnt}</td>`;
                                    } else {
                                        tableHtml += `<td class="text-muted opacity-50">-</td>`;
                                    }
                                } else {
                                    tableHtml += `<td class="text-muted opacity-25 bg-light">-</td>`;
                                }
                            }
                            tableHtml += `<td class="fw-bold bg-success text-white fs-6">${Number(m.total_count || 0).toLocaleString()}</td></tr>`;
                        });

                        tableHtml += `<tr class="border-top border-2 border-dark"><td class="fw-bold text-start bg-dark text-warning"><i class="bi bi-check-circle-fill me-1 text-warning"></i> GRAND TOTAL</td>`;
                        for (let d = 1; d <= 31; d++) {
                            const gc = grandCounts[d];
                            tableHtml += gc > 0 ? `<td class="fw-bold bg-warning-subtle text-dark">${gc}</td>` : `<td class="text-muted opacity-50">-</td>`;
                        }
                        tableHtml += `<td class="fw-bold bg-dark text-warning fs-6">${Number(data.total_count || 0).toLocaleString()}</td></tr>`;

                        tableHtml += `</tbody>`;
                        matrixTable.innerHTML = tableHtml;
                    } else {
                        const startDay = data.start_day || 1;
                        const endDay = data.end_day || data.days_in_month || 30;
                        if (daysInMonthElem) daysInMonthElem.textContent = (startDay === 1) ? `1 to ${endDay}` : `${startDay} to ${endDay}`;

                        let tableHtml = `<thead class="table-dark sticky-top"><tr id="matrixHeaderRow"><th style="min-width: 150px;" class="text-start bg-dark text-white sticky-col">Metric / Day</th>`;
                        for (let d = startDay; d <= endDay; d++) {
                            tableHtml += `<th style="min-width: 36px;">${d}</th>`;
                        }
                        tableHtml += `<th class="bg-success text-white" style="min-width: 90px;">Total</th></tr></thead><tbody>`;

                        tableHtml += `<tr id="matrixChallansRow"><td class="fw-bold text-start bg-light text-dark"><i class="bi bi-file-earmark-text me-1 text-success"></i> Challans Count</td>`;
                        for (let d = startDay; d <= endDay; d++) {
                            const dayData = (data.daily && data.daily[d]) ? data.daily[d] : { count: 0, amount: 0 };
                            const cnt = Number(dayData.count || 0);
                            tableHtml += cnt > 0 ? `<td class="fw-bold text-success bg-success-subtle">${cnt}</td>` : `<td class="text-muted opacity-50">-</td>`;
                        }
                        tableHtml += `<td class="fw-bold bg-success text-white fs-6">${Number(data.total_count || 0).toLocaleString()}</td></tr>`;

                        tableHtml += `<tr id="matrixAmountRow"><td class="fw-bold text-start bg-light text-dark"><i class="bi bi-cash-stack me-1 text-primary"></i> Fine Amount (PKR)</td>`;
                        for (let d = startDay; d <= endDay; d++) {
                            const dayData = (data.daily && data.daily[d]) ? data.daily[d] : { count: 0, amount: 0 };
                            const amt = Number(dayData.amount || 0);
                            tableHtml += amt > 0 ? `<td class="small text-primary font-monospace">${Math.round(amt)}</td>` : `<td class="text-muted opacity-50 small">-</td>`;
                        }
                        tableHtml += `<td class="fw-bold bg-primary text-white small">PKR ${Number(data.total_amount || 0).toLocaleString()}</td></tr></tbody>`;

                        matrixTable.innerHTML = tableHtml;
                    }
                }

                const vehicleList = document.getElementById("modalVehicleList");
                if (vehicleList) {
                    vehicleList.innerHTML = "";
                    if (!data.vehicle_breakdown || data.vehicle_breakdown.length === 0) {
                        vehicleList.innerHTML = `<span class="text-muted small">No vehicle category data recorded for this duration.</span>`;
                    } else {
                        let html = '<div class="row g-3">';
                        data.vehicle_breakdown.forEach(v => {
                            const vType = escapeHtml(v.vehicle_type || 'General');
                            const cnt = Number(v.cnt || 0).toLocaleString();
                            const amt = Number(v.amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

                            let vCodesHtml = '';
                            if (v.violation_codes && v.violation_codes.length > 0) {
                                vCodesHtml = `
                                    <div class="pt-2 border-top">
                                        <div class="small fw-semibold text-secondary mb-1"><i class="bi bi-card-checklist me-1 text-danger"></i> Violation Codes Breakdown:</div>
                                        <div class="d-flex flex-wrap gap-1">
                                            ${v.violation_codes.map(vc => `
                                                <span class="badge bg-light text-dark border px-2 py-1 fs-7">
                                                    <strong class="text-danger">Code #${escapeHtml((vc.code || vc.code_number || '').toString())}</strong>: ${Number(vc.count ?? vc.challan_count ?? 0).toLocaleString()} challans
                                                </span>
                                            `).join('')}
                                        </div>
                                    </div>
                                `;
                            } else {
                                vCodesHtml = `<div class="pt-2 border-top text-muted small fst-italic">No violation codes recorded</div>`;
                            }

                            html += `
                                <div class="col-md-6 col-12">
                                    <div class="card h-100 border shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="fw-bold text-dark fs-6"><i class="bi bi-car-front-fill me-1 text-primary"></i> ${vType}</span>
                                                <span class="badge bg-success rounded-pill px-2 py-1 fs-7">${cnt} Challans</span>
                                            </div>
                                            <div class="small text-muted mb-2"><i class="bi bi-cash-stack me-1 text-success"></i> Fine Amount: <strong class="text-dark">PKR ${amt}</strong></div>
                                            ${vCodesHtml}
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                        vehicleList.innerHTML = html;
                    }
                }
            })
            .catch(err => {
                console.error(err);
                if (loadingElem) loadingElem.style.display = "none";
                if (matrixContent) matrixContent.style.opacity = "1";
                if (kpiRow) kpiRow.style.opacity = "1";
                alert("An error occurred while fetching officer matrix data.");
            });
    }

    // Keyboard shortcut '/' to focus hot search input
    document.addEventListener("keydown", function(e) {
        if (e.key === "/" && document.activeElement !== searchInput && document.activeElement.tagName !== "INPUT" && document.activeElement.tagName !== "SELECT" && document.activeElement.tagName !== "TEXTAREA") {
            e.preventDefault();
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
    });

    window.printOfficerMatrixModalContent = function() {
        const title = document.getElementById("officerMatrixModalLabel") ? document.getElementById("officerMatrixModalLabel").textContent : "Officer Performance Matrix";
        const subheading = document.getElementById("officerMatrixSubheading") ? document.getElementById("officerMatrixSubheading").textContent : "";
        const beltNo = document.getElementById("modalBeltNo") ? document.getElementById("modalBeltNo").textContent : "";
        const sectorName = document.getElementById("modalSectorName") ? document.getElementById("modalSectorName").textContent : "";
        
        const kpiHtml = document.getElementById("modalKpiRow") ? document.getElementById("modalKpiRow").outerHTML : "";
        const matrixHtml = document.getElementById("modalMatrixContent") ? document.getElementById("modalMatrixContent").outerHTML : "";
        const vehicleHtml = document.getElementById("modalVehicleCard") ? document.getElementById("modalVehicleCard").outerHTML : "";

        const printWin = window.open('', '_blank', 'width=1100,height=700');
        if (!printWin) {
            alert("Popup blocked! Please allow popups to print matrix.");
            return;
        }
        printWin.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>${title}</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
                <style>
                    body { padding: 20px; font-family: sans-serif; background: #fff; color: #000; }
                    @media print {
                        @page { size: landscape; margin: 10mm; }
                        .btn, .no-print { display: none !important; }
                        body { padding: 0; }
                        .table-responsive { overflow: visible !important; max-height: none !important; }
                    }
                    .header-banner { border-bottom: 2px solid #004b23; margin-bottom: 15px; padding-bottom: 8px; }
                </style>
            </head>
            <body>
                <div class="header-banner d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <h3 class="fw-bold text-success m-0">CITY TRAFFIC POLICE FAISALABAD</h3>
                        <h5 class="fw-semibold text-dark m-0">${title}</h5>
                        <p class="text-muted small m-0">${subheading} | Belt #${beltNo} | Sector: ${sectorName}</p>
                    </div>
                    <div class="no-print">
                        <button class="btn btn-sm btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print Now</button>
                        <button class="btn btn-sm btn-secondary ms-1" onclick="window.close()">Close</button>
                    </div>
                </div>
                
                <div class="mb-3">${kpiHtml}</div>
                <div class="mb-3">${matrixHtml}</div>
                <div>${vehicleHtml}</div>

                <script>
                    window.onload = function() {
                        setTimeout(function() {
                            window.print();
                        }, 500);
                    };
                <\/script>
            </body>
            </html>
        `);
        printWin.document.close();
    };

    // Listen to browser Back/Forward navigation
    window.addEventListener("popstate", function(e) {
        if (e.state) {
            currentPage = e.state.page || 1;
            perPage = e.state.perPage || 25;
            if (searchInput) searchInput.value = e.state.searchVal || "";
            if (dateFromInput) dateFromInput.value = e.state.dateFrom || "";
            if (dateToInput) dateToInput.value = e.state.dateTo || "";
            loadOfficersAjax(currentPage);
        }
    });

    // Initial setup
    updateOfficerDropdownState();
    renderPagination(currentPage, totalPages);
    bindMatrixModalButtons();
});
</script>

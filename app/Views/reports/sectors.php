<?php
// app/Views/reports/sectors.php
$hasFilter = $hasFilter ?? false;

$selectedCircleNames = [];
if (!empty($selectedCircleIds)) {
    foreach ($allCircles as $cir) {
        if (in_array((int)$cir['id'], $selectedCircleIds)) {
            $selectedCircleNames[] = $cir['name'] ?? $cir['circle_name'] ?? 'Circle';
        }
    }
} elseif (!empty($selectedCircleId)) {
    foreach ($allCircles as $cir) {
        if ((int)$cir['id'] === (int)$selectedCircleId) {
            $selectedCircleNames[] = $cir['name'] ?? $cir['circle_name'] ?? 'Circle';
        }
    }
}
$circleHeadingSuffix = !empty($selectedCircleNames) 
    ? ' — ' . implode(', ', $selectedCircleNames) . ' Circle' . (count($selectedCircleNames) > 1 ? 's' : '')
    : '';

$pdfExportParams = "date_from=" . urlencode((string)($dateFrom ?? '')) . "&date_to=" . urlencode((string)($dateTo ?? ''));
if (!empty($selectedCircleIds)) {
    foreach ($selectedCircleIds as $cId) {
        $pdfExportParams .= "&circle_ids[]={$cId}";
    }
}
if (!empty($selectedSectorIds)) {
    foreach ($selectedSectorIds as $sId) {
        $pdfExportParams .= "&sector_ids[]={$sId}";
    }
}
$pdfExportParams .= "&filter=1";
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Sector Performance Analytics<?= htmlspecialchars($circleHeadingSuffix) ?></h1>
        <p class="text-muted small m-0">Duty Sector Aggregate Output & Warden Productivity</p>
    </div>
    <div>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/sectors?<?= $pdfExportParams ?>" class="btn btn-sm btn-outline-danger" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export Sector Report PDF
        </a>
    </div>
</div>

<!-- Sector Filter Form -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fs-6 fw-bold text-dark"><i class="bi bi-funnel text-success me-2"></i> Report Filter Parameters</h5>
    </div>
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/sectors" method="GET" class="row g-3 align-items-end m-0" id="sectorFilterForm">
            <input type="hidden" name="filter" value="1">
            
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">From Date:</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($dateFrom ?? '')) ?>">
            </div>
            
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">To Date:</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($dateTo ?? '')) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-geo-alt-fill me-1 text-success"></i> Circle Jurisdiction:
                </label>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle w-100 text-start d-flex justify-content-between align-items-center shadow-sm" type="button" id="circleDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="text-truncate fw-semibold" id="circleDropdownLabel">
                            <?php if (empty($selectedCircleIds) || count($selectedCircleIds) === count($allCircles)): ?>
                                <i class="bi bi-check-all me-1 text-success"></i> All Circles (<?= count($allCircles) ?>)
                            <?php elseif (count($selectedCircleIds) === 1): ?>
                                <?php 
                                    $firstCirName = '1 Circle Selected';
                                    foreach ($allCircles as $c) {
                                        if ((int)$c['id'] === (int)$selectedCircleIds[0]) {
                                            $firstCirName = $c['name'] ?? $c['circle_name'] ?? 'Circle';
                                            break;
                                        }
                                    }
                                ?>
                                <i class="bi bi-funnel-fill me-1 text-primary"></i> <?= htmlspecialchars($firstCirName) ?>
                            <?php else: ?>
                                <i class="bi bi-funnel-fill me-1 text-primary"></i> <?= count($selectedCircleIds) ?> Circles Selected
                            <?php endif; ?>
                        </span>
                    </button>
                    
                    <div class="dropdown-menu p-3 shadow-lg w-100" aria-labelledby="circleDropdownBtn" style="max-height: 320px; overflow-y: auto; min-width: 260px;">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                            <span class="fw-bold small text-dark">Circle Jurisdiction</span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-link text-success p-0 me-2 text-decoration-none" onclick="selectAllCircles(true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link text-danger p-0 text-decoration-none" onclick="selectAllCircles(false)">Clear All</button>
                            </div>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input circle-checkbox-all" type="checkbox" id="circle_all" <?= empty($selectedCircleIds) || count($selectedCircleIds) === count($allCircles) ? 'checked' : '' ?> onchange="toggleAllCirclesCheckbox(this)">
                            <label class="form-check-label small fw-bold text-dark" for="circle_all">
                                -- All Circles --
                            </label>
                        </div>

                        <hr class="my-1">

                        <div id="circleCheckboxList">
                            <?php foreach ($allCircles as $cir): ?>
                                <?php 
                                $cId = (int)$cir['id']; 
                                $isChecked = in_array($cId, $selectedCircleIds ?? [], true) || (int)($selectedCircleId ?? 0) === $cId;
                                ?>
                                <div class="form-check my-1">
                                    <input class="form-check-input circle-checkbox-item" type="checkbox" name="circle_ids[]" value="<?= $cId ?>" id="cir_<?= $cId ?>" <?= $isChecked ? 'checked' : '' ?> onchange="updateCircleDropdownState()">
                                    <label class="form-check-label small text-secondary" for="cir_<?= $cId ?>">
                                        <?= htmlspecialchars((string)($cir['name'] ?? $cir['circle_name'] ?? 'Circle')) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-building me-1 text-success"></i> Traffic Sector(s):
                </label>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle w-100 text-start d-flex justify-content-between align-items-center shadow-sm" type="button" id="sectorDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="text-truncate fw-semibold" id="sectorDropdownLabel">
                            <?php if (empty($selectedSectorIds) || count($selectedSectorIds) === count($allSectors)): ?>
                                <i class="bi bi-check-all me-1 text-success"></i> All Traffic Sectors
                            <?php elseif (count($selectedSectorIds) === 1): ?>
                                <?php 
                                    $firstSecName = '1 Sector Selected';
                                    foreach ($allSectors as $s) {
                                        if ((int)$s['id'] === (int)$selectedSectorIds[0]) {
                                            $firstSecName = $s['name'] ?? $s['sector_name'] ?? 'Sector';
                                            break;
                                        }
                                    }
                                ?>
                                <i class="bi bi-funnel-fill me-1 text-primary"></i> <?= htmlspecialchars($firstSecName) ?>
                            <?php else: ?>
                                <i class="bi bi-funnel-fill me-1 text-primary"></i> <?= count($selectedSectorIds) ?> Sectors Selected
                            <?php endif; ?>
                        </span>
                    </button>
                    
                    <div class="dropdown-menu p-3 shadow-lg w-100" aria-labelledby="sectorDropdownBtn" style="max-height: 320px; overflow-y: auto; min-width: 260px;">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                            <span class="fw-bold small text-dark">Traffic Sector(s)</span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-link text-success p-0 me-2 text-decoration-none" onclick="selectAllSectors(true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link text-danger p-0 text-decoration-none" onclick="selectAllSectors(false)">Clear All</button>
                            </div>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input sector-checkbox-all" type="checkbox" id="sec_all" <?= empty($selectedSectorIds) || count($selectedSectorIds) === count($allSectors) ? 'checked' : '' ?> onchange="toggleAllSectorsCheckbox(this)">
                            <label class="form-check-label small fw-bold text-dark" for="sec_all">
                                -- All Traffic Sectors --
                            </label>
                        </div>

                        <hr class="my-1">

                        <div id="sectorCheckboxList">
                            <?php foreach ($allSectors as $sec): ?>
                                <?php
                                $sId = (int)$sec['id'];
                                $secCircleId = (int)($sec['circle_id'] ?? 0);
                                $isSecSelected = in_array($sId, $selectedSectorIds ?? [], true) || (int)($selectedSectorId ?? 0) === $sId;
                                ?>
                                <div class="form-check my-1 sector-check-wrapper" data-circle-id="<?= $secCircleId ?>">
                                    <input class="form-check-input sector-checkbox-item" type="checkbox" name="sector_ids[]" value="<?= $sId ?>" id="sec_<?= $sId ?>" data-circle-id="<?= $secCircleId ?>" <?= $isSecSelected ? 'checked' : '' ?> onchange="updateSectorDropdownState()">
                                    <label class="form-check-label small text-secondary" for="sec_<?= $sId ?>">
                                        <?= htmlspecialchars((string)($sec['name'] ?? $sec['sector_name'] ?? 'Sector')) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-12 d-flex justify-content-end gap-2 pt-1">
                <a href="<?= $appConfig['app_url'] ?>/reports/sectors" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-circle me-1"></i> Reset Filters
                </a>
                <button type="submit" class="btn btn-sm btn-success px-4">
                    <i class="bi bi-search me-1"></i> Filter Sectors
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Sector Datatable Card -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title m-0 fs-6"><i class="bi bi-building text-success me-2"></i> Duty Sector Performance Overview<?= htmlspecialchars($circleHeadingSuffix) ?></h5>
        <?php if ($hasFilter): ?>
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2" id="btnExpandAllDaily" title="Expand All Daily Breakdown Rows">
                <i class="bi bi-plus-circle me-1"></i> Expand Days (+)
            </button>
            <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" id="btnCollapseAllDaily" title="Collapse All Daily Breakdown Rows">
                <i class="bi bi-dash-circle me-1"></i> Collapse Days (-)
            </button>
        </div>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Sector / Date</th>
                        <th class="text-center">Active Wardens</th>
                        <th class="text-center">Per Day Avg / Warden</th>
                        <th class="text-center">Total Challans</th>
                        <th class="text-center">Avg / Warden (Total)</th>
                        <th class="text-end">Total Fine (PKR)</th>
                        <th class="text-center" style="width: 120px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$hasFilter): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-funnel text-primary display-6 d-block mb-3"></i>
                                <h6 class="fw-bold text-dark">No Performance Data Displayed</h6>
                                <p class="small text-muted mb-0">Please apply a filter (select Circle, Sector, or Date range) and click <strong>Filter Sectors</strong> to view sector performance analytics.</p>
                            </td>
                        </tr>
                    <?php elseif (empty($sectors)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-info-circle fs-3 d-block text-warning mb-2"></i>
                                No sector performance records found for the selected filter parameters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $lastCircleName = null;
                        foreach ($sectors as $s): 
                            $sId = $s['sector_id'] ?? $s['id'] ?? 0;
                            $cirName = !empty($s['circle_name']) ? $s['circle_name'] : 'Unassigned Circle';
                            if ($lastCircleName !== $cirName):
                                $lastCircleName = $cirName;
                        ?>
                            <tr class="table-light">
                                <td colspan="7" class="fw-bold text-dark py-2 px-3" style="background-color: #e9ecef !important; border-left: 5px solid #198754; font-size: 0.95rem;">
                                    <i class="bi bi-geo-alt-fill text-success me-2"></i><?= htmlspecialchars((string)$cirName) ?> Circle Jurisdiction
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php if (!empty($s['daily_breakdown']) && is_array($s['daily_breakdown'])): ?>
                            <!-- Multi-day Sector Header Banner with Toggle (+/-) -->
                            <tr class="table-light">
                                <td colspan="7" class="fw-semibold py-2 ps-3 text-dark" style="background-color: #f8f9fa !important; border-left: 4px solid #0d6efd; font-size: 0.95rem;">
                                    <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 me-2 btn-toggle-sector-daily" data-target="sector-daily-<?= $sId ?>" title="Toggle Date-Wise Breakdown (+/-)">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                    <i class="bi bi-building text-primary me-2"></i><?= htmlspecialchars((string)($s['sector_name'] ?? $s['name'] ?? 'N/A')) ?>
                                    <small class="text-muted fw-normal ms-2">(<?= htmlspecialchars((string)($s['description'] ?? '')) ?>)</small>
                                </td>
                            </tr>

                            <!-- Daily Breakdown Rows (Collapsed by default) -->
                            <?php foreach ($s['daily_breakdown'] as $day): ?>
                                <tr class="sector-daily-row sector-daily-<?= $sId ?>" style="display: none;">
                                    <td class="ps-5 text-muted small">
                                        <i class="bi bi-calendar-day text-success me-1"></i><?= htmlspecialchars((string)$day['formatted_date']) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border px-2 py-1"><?= number_format((int)$day['active_officers']) ?> Wardens</span>
                                    </td>
                                    <td class="text-center fw-semibold text-info"><?= number_format((float)$day['per_day_avg_per_officer'], 1) ?> / day</td>
                                    <td class="text-center"><span class="badge bg-secondary rounded-pill px-3 py-1"><?= number_format((int)$day['total_challans']) ?></span></td>
                                    <td class="text-center fw-semibold text-primary"><?= number_format((float)$day['avg_per_officer'], 1) ?></td>
                                    <td class="text-end text-dark">PKR <?= number_format((float)$day['total_amount'], 2) ?></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-success btn-sector-monthly-detail py-0 px-2 text-nowrap" style="font-size: 0.75rem;"
                                                data-sector-id="<?= $sId ?>"
                                                data-sector-name="<?= htmlspecialchars((string)($s['sector_name'] ?? $s['name'] ?? 'Sector')) ?>"
                                                data-date-from="<?= htmlspecialchars((string)$day['challan_date']) ?>"
                                                data-date-to="<?= htmlspecialchars((string)$day['challan_date']) ?>">
                                            <i class="bi bi-eye me-1"></i> Detailed View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Sector Grand Total Row -->
                            <tr class="table-success fw-bold" style="background-color: #e8f5e9 !important; border-bottom: 2px solid #a3cfbb;">
                                <td class="ps-4 text-dark">
                                    <i class="bi bi-calculator text-success me-1"></i><?= htmlspecialchars((string)($s['sector_name'] ?? $s['name'] ?? 'Sector')) ?> Grand Total (<?= number_format((int)$s['active_days']) ?> Days)
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info text-white px-3 py-1" style="color: #ffffff !important;">
                                        <i class="bi bi-people me-1"></i><?= number_format((int)($s['active_officers'] ?? 0)) ?> Wardens
                                    </span>
                                </td>
                                <td class="text-center fw-bold text-success fs-6"><?= number_format((float)($s['per_day_avg_per_officer'] ?? 0), 1) ?> / day</td>
                                <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-2 fs-6"><?= number_format((int)($s['total_challans'] ?? 0)) ?></span></td>
                                <td class="text-center fw-bold text-primary fs-6"><?= number_format((float)($s['avg_per_officer'] ?? 0), 1) ?></td>
                                <td class="text-end fw-bold text-success fs-6">PKR <?= number_format((float)($s['total_amount'] ?? 0), 2) ?></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-success btn-sector-monthly-detail py-1 px-2 text-nowrap"
                                            data-sector-id="<?= $sId ?>"
                                            data-sector-name="<?= htmlspecialchars((string)($s['sector_name'] ?? $s['name'] ?? 'Sector')) ?>"
                                            data-date-from="<?= htmlspecialchars((string)($dateFrom ?? '')) ?>"
                                            data-date-to="<?= htmlspecialchars((string)($dateTo ?? '')) ?>">
                                        <i class="bi bi-eye me-1"></i> Detailed View
                                    </button>
                                </td>
                            </tr>
                        <?php else: ?>
                            <!-- Single Day / Summary Row -->
                            <tr>
                                <td class="ps-4">
                                    <strong class="text-dark"><?= htmlspecialchars((string)($s['sector_name'] ?? $s['name'] ?? 'N/A')) ?></strong>
                                    <small class="d-block text-muted"><?= htmlspecialchars((string)($s['description'] ?? '')) ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info text-white px-3 py-1 font-weight-bold" style="color: #ffffff !important;">
                                        <i class="bi bi-people me-1"></i><?= number_format((int)($s['active_officers'] ?? 0)) ?> Wardens
                                    </span>
                                </td>
                                <td class="text-center fw-bold text-success"><?= number_format((float)($s['per_day_avg_per_officer'] ?? 0), 1) ?> / day</td>
                                <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-2 fs-6"><?= number_format((int)($s['total_challans'] ?? 0)) ?></span></td>
                                <td class="text-center fw-semibold text-primary"><?= number_format((float)($s['avg_per_officer'] ?? 0), 1) ?></td>
                                <td class="text-end fw-bold text-success">PKR <?= number_format((float)($s['total_amount'] ?? 0), 2) ?></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-success btn-sector-monthly-detail py-1 px-2 text-nowrap"
                                            data-sector-id="<?= $sId ?>"
                                            data-sector-name="<?= htmlspecialchars((string)($s['sector_name'] ?? $s['name'] ?? 'Sector')) ?>"
                                            data-date-from="<?= htmlspecialchars((string)($dateFrom ?? '')) ?>"
                                            data-date-to="<?= htmlspecialchars((string)($dateTo ?? '')) ?>">
                                        <i class="bi bi-eye me-1"></i> Detailed View
                                    </button>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Sector Officers Performance Detailed View Modal -->
<div class="modal fade" id="sectorMonthlyModal" tabindex="-1" aria-labelledby="sectorMonthlyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fs-6 fw-bold" id="sectorMonthlyModalLabel">
                    <i class="bi bi-calendar-check me-2"></i> Duty Sector Officer Breakdown — <span id="sectorMonthlyModalName"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <!-- Controls & Filters Bar -->
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body p-2 bg-white rounded border">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <label class="small fw-semibold text-muted m-0 text-nowrap"><i class="bi bi-calendar3 me-1 text-success"></i> Month Override:</label>
                                <select id="sectorMonthlyMonthSelect" class="form-select form-select-sm" style="width: 130px;">
                                    <?php
                                    $months = [
                                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                                    ];
                                    $currMonth = (int)date('m');
                                    foreach ($months as $mNum => $mName):
                                    ?>
                                        <option value="<?= $mNum ?>" <?= $mNum === $currMonth ? 'selected' : '' ?>><?= $mName ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select id="sectorMonthlyYearSelect" class="form-select form-select-sm" style="width: 90px;">
                                    <?php
                                    $currYear = (int)date('Y');
                                    for ($y = $currYear - 2; $y <= $currYear + 1; $y++):
                                    ?>
                                        <option value="<?= $y ?>" <?= $y === $currYear ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-7" id="sectorMonthlyModalActivePeriod">
                                    <i class="bi bi-calendar-range me-1"></i> Duration: --
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-7" id="sectorMonthlyModalOfficerCount">
                                    <i class="bi bi-people-fill me-1"></i> 0 Active Wardens
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="btn-group btn-group-sm shadow-sm" role="group" aria-label="Export Actions">
                                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="printSectorMonthlyModal()" title="Print Sector Report">
                                        <i class="bi bi-printer me-1"></i> Print
                                    </button>
                                    <a href="#" id="sectorMonthlyExportPdf" class="btn btn-sm btn-outline-danger" target="_blank" title="Export PDF Report">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                                    </a>
                                    <a href="#" id="sectorMonthlyExportExcel" class="btn btn-sm btn-outline-success" target="_blank" title="Export Excel (XLSX) Report">
                                        <i class="bi bi-file-earmark-excel me-1"></i> XLSX
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive" id="sectorMonthlyPrintArea">
                    <div class="d-none mb-3 text-center" id="printReportHeader">
                        <h4 class="fw-bold m-0" style="color: #004b23;">CITY TRAFFIC POLICE FAISALABAD</h4>
                        <h6 class="fw-semibold text-dark">Duty Sector Detailed Officer Breakdown Report</h6>
                        <p class="small text-muted mb-1" id="printReportHeaderInfo"></p>
                    </div>
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 45px;" class="text-center">#</th>
                                <th>Officer / Warden Name</th>
                                <th class="text-center">Active Days</th>
                                <th class="text-center">Total Challans</th>
                                <th class="text-center">Avg / Day</th>
                                <th class="text-end">Fine Amount (PKR)</th>
                            </tr>
                        </thead>
                        <tbody id="sectorMonthlyModalBody">
                            <!-- Dynamically populated via JS -->
                        </tbody>
                        <tfoot class="table-light fw-bold" id="sectorMonthlyModalFooter">
                            <!-- Dynamically populated via JS -->
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="btn-group btn-group-sm shadow-sm" role="group">
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="printSectorMonthlyModal()">
                        <i class="bi bi-printer me-1"></i> Print
                    </button>
                    <a href="#" id="sectorMonthlyExportPdfFooter" class="btn btn-sm btn-outline-danger" target="_blank">
                        <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                    </a>
                    <a href="#" id="sectorMonthlyExportExcelFooter" class="btn btn-sm btn-outline-success" target="_blank">
                        <i class="bi bi-file-earmark-excel me-1"></i> XLSX
                    </a>
                </div>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Circle & Sector Multi-Select Dropdown Handlers
    const totalCirclesCount = <?= count($allCircles) ?>;
    const totalSectorsCount = <?= count($allSectors) ?>;

    window.updateCircleDropdownState = function() {
        const itemCbs = Array.from(document.querySelectorAll(".circle-checkbox-item"));
        const allCb = document.querySelector(".circle-checkbox-all");
        const checkedCbs = itemCbs.filter(cb => cb.checked);
        const labelSpan = document.getElementById("circleDropdownLabel");

        if (allCb) {
            allCb.checked = (checkedCbs.length === itemCbs.length || checkedCbs.length === 0);
        }

        if (labelSpan) {
            if (checkedCbs.length === 0 || checkedCbs.length === itemCbs.length) {
                labelSpan.innerHTML = `<i class="bi bi-check-all me-1 text-success"></i> All Circles (${totalCirclesCount})`;
            } else if (checkedCbs.length === 1) {
                const labelText = checkedCbs[0].nextElementSibling ? checkedCbs[0].nextElementSibling.textContent.trim() : '1 Circle Selected';
                labelSpan.innerHTML = `<i class="bi bi-funnel-fill me-1 text-primary"></i> ${escapeHtml(labelText)}`;
            } else {
                labelSpan.innerHTML = `<i class="bi bi-funnel-fill me-1 text-primary"></i> ${checkedCbs.length} Circles Selected`;
            }
        }

        filterSectorsByCircle();
    };

    window.selectAllCircles = function(select) {
        const itemCbs = document.querySelectorAll(".circle-checkbox-item");
        const allCb = document.querySelector(".circle-checkbox-all");
        itemCbs.forEach(cb => cb.checked = select);
        if (allCb) allCb.checked = select;
        updateCircleDropdownState();
    };

    window.toggleAllCirclesCheckbox = function(allCb) {
        const select = allCb.checked;
        const itemCbs = document.querySelectorAll(".circle-checkbox-item");
        itemCbs.forEach(cb => cb.checked = select);
        updateCircleDropdownState();
    };

    function filterSectorsByCircle() {
        const circleItemCbs = Array.from(document.querySelectorAll(".circle-checkbox-item"));
        const checkedCircleCbs = circleItemCbs.filter(cb => cb.checked);
        const selectedCircleIds = (checkedCircleCbs.length === 0 || checkedCircleCbs.length === circleItemCbs.length)
            ? [] 
            : checkedCircleCbs.map(cb => cb.value);

        const sectorWrappers = document.querySelectorAll(".sector-check-wrapper");
        sectorWrappers.forEach(wrapper => {
            const circleId = wrapper.getAttribute("data-circle-id");
            if (selectedCircleIds.length === 0 || selectedCircleIds.includes(circleId)) {
                wrapper.style.display = "";
            } else {
                wrapper.style.display = "none";
                const cb = wrapper.querySelector(".sector-checkbox-item");
                if (cb) cb.checked = false;
            }
        });

        updateSectorDropdownState();
    }

    window.updateSectorDropdownState = function() {
        const visibleWrappers = Array.from(document.querySelectorAll(".sector-check-wrapper")).filter(w => w.style.display !== "none");
        const visibleItemCbs = visibleWrappers.map(w => w.querySelector(".sector-checkbox-item")).filter(Boolean);
        const checkedCbs = visibleItemCbs.filter(cb => cb.checked);
        const allCb = document.querySelector(".sector-checkbox-all");
        const labelSpan = document.getElementById("sectorDropdownLabel");

        if (allCb) {
            allCb.checked = (visibleItemCbs.length > 0 && checkedCbs.length === visibleItemCbs.length) || checkedCbs.length === 0;
        }

        if (labelSpan) {
            if (checkedCbs.length === 0 || checkedCbs.length === visibleItemCbs.length) {
                labelSpan.innerHTML = `<i class="bi bi-check-all me-1 text-success"></i> All Traffic Sectors`;
            } else if (checkedCbs.length === 1) {
                const labelText = checkedCbs[0].nextElementSibling ? checkedCbs[0].nextElementSibling.textContent.trim() : '1 Sector Selected';
                labelSpan.innerHTML = `<i class="bi bi-funnel-fill me-1 text-primary"></i> ${escapeHtml(labelText)}`;
            } else {
                labelSpan.innerHTML = `<i class="bi bi-funnel-fill me-1 text-primary"></i> ${checkedCbs.length} Sectors Selected`;
            }
        }
    };

    window.selectAllSectors = function(select) {
        const visibleWrappers = Array.from(document.querySelectorAll(".sector-check-wrapper")).filter(w => w.style.display !== "none");
        visibleWrappers.forEach(w => {
            const cb = w.querySelector(".sector-checkbox-item");
            if (cb) cb.checked = select;
        });
        const allCb = document.querySelector(".sector-checkbox-all");
        if (allCb) allCb.checked = select;
        updateSectorDropdownState();
    };

    window.toggleAllSectorsCheckbox = function(allCb) {
        const select = allCb.checked;
        const visibleWrappers = Array.from(document.querySelectorAll(".sector-check-wrapper")).filter(w => w.style.display !== "none");
        visibleWrappers.forEach(w => {
            const cb = w.querySelector(".sector-checkbox-item");
            if (cb) cb.checked = select;
        });
        updateSectorDropdownState();
    };

    updateCircleDropdownState();

    // 2. Toggle Date-wise View (+ / -)
    document.addEventListener('click', function(e) {
        const toggleBtn = e.target.closest('.btn-toggle-sector-daily');
        if (toggleBtn) {
            const targetClass = toggleBtn.getAttribute('data-target');
            const rows = document.querySelectorAll('.' + targetClass);
            const icon = toggleBtn.querySelector('i');
            
            let isHiddenNow = false;
            rows.forEach(row => {
                if (row.style.display === 'none') {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                    isHiddenNow = true;
                }
            });

            if (icon) {
                if (isHiddenNow) {
                    icon.className = 'bi bi-plus-lg';
                    toggleBtn.classList.remove('btn-outline-primary');
                    toggleBtn.classList.add('btn-outline-success');
                } else {
                    icon.className = 'bi bi-dash-lg';
                    toggleBtn.classList.remove('btn-outline-success');
                    toggleBtn.classList.add('btn-outline-primary');
                }
            }
        }
    });

    document.getElementById('btnExpandAllDaily')?.addEventListener('click', function() {
        document.querySelectorAll('.sector-daily-row').forEach(r => r.style.display = '');
        document.querySelectorAll('.btn-toggle-sector-daily').forEach(btn => {
            const icon = btn.querySelector('i');
            if (icon) icon.className = 'bi bi-dash-lg';
            btn.classList.remove('btn-outline-success');
            btn.classList.add('btn-outline-primary');
        });
    });

    document.getElementById('btnCollapseAllDaily')?.addEventListener('click', function() {
        document.querySelectorAll('.sector-daily-row').forEach(r => r.style.display = 'none');
        document.querySelectorAll('.btn-toggle-sector-daily').forEach(btn => {
            const icon = btn.querySelector('i');
            if (icon) icon.className = 'bi bi-plus-lg';
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-outline-success');
        });
    });

    // 3. Detailed View Modal Logic
    let currentSectorId = null;
    let currentSectorName = '';
    let currentDateFrom = '';
    let currentDateTo = '';
    let currentFormattedDate = '';

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function loadSectorMonthlyData(sectorId, year, month, dateFrom, dateTo) {
        if (!sectorId) return;

        const baseUrl = '<?= $appConfig['app_url'] ?>';
        let queryParams = `sector_id=${sectorId}`;
        let exportParams = `sector_id=${sectorId}`;

        if (dateFrom && dateTo) {
            queryParams += `&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`;
            exportParams += `&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`;
        } else {
            queryParams += `&year=${year}&month=${month}`;
            exportParams += `&year=${year}&month=${month}`;
        }

        const pdfUrl = `${baseUrl}/export/pdf/sector-detail?${exportParams}`;
        const excelUrl = `${baseUrl}/export/excel/sector-detail?${exportParams}`;

        const pdfBtn = document.getElementById('sectorMonthlyExportPdf');
        if (pdfBtn) pdfBtn.href = pdfUrl;

        const excelBtn = document.getElementById('sectorMonthlyExportExcel');
        if (excelBtn) excelBtn.href = excelUrl;

        const pdfFooterBtn = document.getElementById('sectorMonthlyExportPdfFooter');
        if (pdfFooterBtn) pdfFooterBtn.href = pdfUrl;

        const excelFooterBtn = document.getElementById('sectorMonthlyExportExcelFooter');
        if (excelFooterBtn) excelFooterBtn.href = excelUrl;

        const tbody = document.getElementById('sectorMonthlyModalBody');
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-muted py-4">
                    <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                    Loading sector performance records...
                </td>
            </tr>
        `;

        fetch(`${baseUrl}/reports/sectors/monthly-officers?${queryParams}`)
            .then(res => res.json())
            .then(data => {
                if (data.status !== 'success') return;

                const officers = data.officers || [];
                const monthName = data.month_name || '';
                currentFormattedDate = monthName;

                document.getElementById('sectorMonthlyModalActivePeriod').textContent = `Duration: ${monthName}`;
                document.getElementById('sectorMonthlyModalOfficerCount').textContent = `${officers.length} Active Wardens`;

                let tbodyHtml = '';
                let totChallans = 0;
                let totAmount = 0;

                if (officers.length === 0) {
                    tbodyHtml = `<tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-info-circle me-1"></i> No officer performance records found for this sector in ${monthName}.</td></tr>`;
                } else {
                    officers.forEach((off, idx) => {
                        const count = parseInt(off.total_challans) || 0;
                        const amt = parseFloat(off.total_amount) || 0;
                        const days = parseInt(off.active_days) || 0;
                        const avg = parseFloat(off.avg_per_day) || 0;
                        totChallans += count;
                        totAmount += amt;

                        tbodyHtml += `
                            <tr>
                                <td class="text-center text-muted small">${idx + 1}</td>
                                <td class="fw-semibold text-dark">${escapeHtml(off.officer_name)}</td>
                                <td class="text-center"><span class="badge bg-light text-dark border">${days} days</span></td>
                                <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1 fs-6">${count.toLocaleString()}</span></td>
                                <td class="text-center fw-semibold text-primary">${avg.toFixed(1)}</td>
                                <td class="text-end fw-semibold text-success">PKR ${amt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            </tr>
                        `;
                    });
                }

                tbody.innerHTML = tbodyHtml;
                document.getElementById('sectorMonthlyModalFooter').innerHTML = `
                    <tr>
                        <td colspan="3" class="text-end fw-bold">Sector Grand Total (${monthName}):</td>
                        <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1 fs-6">${totChallans.toLocaleString()}</span></td>
                        <td></td>
                        <td class="text-end text-success fw-bold">PKR ${totAmount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                    </tr>
                `;
            })
            .catch(err => {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4"><i class="bi bi-exclamation-triangle me-1"></i> Error loading report data. Please try again.</td></tr>`;
            });
    }

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-sector-monthly-detail');
        if (btn) {
            currentSectorId = btn.getAttribute('data-sector-id');
            currentSectorName = btn.getAttribute('data-sector-name');
            currentDateFrom = btn.getAttribute('data-date-from') || '';
            currentDateTo = btn.getAttribute('data-date-to') || '';

            document.getElementById('sectorMonthlyModalName').textContent = currentSectorName;

            const mSelect = document.getElementById('sectorMonthlyMonthSelect');
            const ySelect = document.getElementById('sectorMonthlyYearSelect');

            if (currentDateFrom) {
                const parts = currentDateFrom.split('-');
                if (parts.length === 3) {
                    ySelect.value = parseInt(parts[0], 10);
                    mSelect.value = parseInt(parts[1], 10);
                }
            }

            loadSectorMonthlyData(currentSectorId, ySelect.value, mSelect.value, currentDateFrom, currentDateTo);

            const modal = new bootstrap.Modal(document.getElementById('sectorMonthlyModal'));
            modal.show();
        }
    });

    document.getElementById('sectorMonthlyMonthSelect').addEventListener('change', function() {
        if (currentSectorId) {
            currentDateFrom = '';
            currentDateTo = '';
            const yVal = document.getElementById('sectorMonthlyYearSelect').value;
            loadSectorMonthlyData(currentSectorId, yVal, this.value, '', '');
        }
    });

    document.getElementById('sectorMonthlyYearSelect').addEventListener('change', function() {
        if (currentSectorId) {
            currentDateFrom = '';
            currentDateTo = '';
            const mVal = document.getElementById('sectorMonthlyMonthSelect').value;
            loadSectorMonthlyData(currentSectorId, this.value, mVal, '', '');
        }
    });

    window.printSectorMonthlyModal = function() {
        if (!currentSectorId) return;

        const modalArea = document.getElementById('sectorMonthlyPrintArea').cloneNode(true);
        const headerDiv = modalArea.querySelector('#printReportHeader');
        if (headerDiv) {
            headerDiv.classList.remove('d-none');
            const infoP = headerDiv.querySelector('#printReportHeaderInfo');
            if (infoP) {
                infoP.textContent = `Duty Sector: ${currentSectorName} | Reporting Duration: ${currentFormattedDate}`;
            }
        }

        const printWin = window.open('', '_blank', 'width=900,height=750');
        printWin.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Sector Performance Detailed Report - ${escapeHtml(currentSectorName)}</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                <style>
                    body { padding: 25px; font-family: sans-serif; color: #222; }
                    .table th { background-color: #004b23 !important; color: white !important; }
                    .badge { border: 1px solid #ccc; padding: 4px 8px; }
                    @media print {
                        body { padding: 0; }
                    }
                </style>
            </head>
            <body>
                ${modalArea.innerHTML}
            </body>
            </html>
        `);
        printWin.document.close();
        printWin.focus();
        setTimeout(function() {
            printWin.print();
            printWin.close();
        }, 400);
    };
});
</script>


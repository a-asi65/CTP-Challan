<?php
// app/Views/reports/violation_vehicle.php
$filters = $filters ?? [];
$matrix = $matrix ?? [];
$codes = $matrix['codes'] ?? [];
$vehicles = $matrix['vehicles'] ?? [];
$colTotals = $matrix['col_totals'] ?? [];
$colFineTotals = $matrix['col_fine_totals'] ?? [];
$grandTotalChallans = $matrix['grand_total_challans'] ?? 0;
$grandTotalAmount = $matrix['grand_total_amount'] ?? 0.00;

$dateFrom = $filters['date_from'] ?? date('Y-m-d');
$dateTo = $filters['date_to'] ?? date('Y-m-d');
$search = $filters['search'] ?? '';
$selectedCircleId = $filters['circle_id'] ?? null;
$selectedSectorId = $filters['sector_id'] ?? null;

$selectedCircleName = $matrix['filters']['circle_name'] ?? '';
if (empty($selectedCircleName) && !empty($selectedCircleId) && !empty($allCircles)) {
    foreach ($allCircles as $cir) {
        if ((int)$cir['id'] === (int)$selectedCircleId) {
            $selectedCircleName = $cir['name'] ?? $cir['circle_name'] ?? '';
            break;
        }
    }
}

$selectedSectorName = $matrix['filters']['sector_name'] ?? '';
if (empty($selectedSectorName) && !empty($selectedSectorId) && !empty($allSectors)) {
    foreach ($allSectors as $sec) {
        if ((int)$sec['id'] === (int)$selectedSectorId) {
            $selectedSectorName = $sec['name'] ?? $sec['sector_name'] ?? '';
            break;
        }
    }
}

$activeCodesCount = 0;
foreach ($colTotals as $cnt) {
    if ($cnt > 0) $activeCodesCount++;
}

$pdfExportParams = "date_from=" . urlencode((string)$dateFrom) . "&date_to=" . urlencode((string)$dateTo);
if (!empty($search)) $pdfExportParams .= "&search=" . urlencode((string)$search);
if (!empty($selectedCircleId)) $pdfExportParams .= "&circle_id=" . (int)$selectedCircleId;
if (!empty($selectedSectorId)) $pdfExportParams .= "&sector_id=" . (int)$selectedSectorId;
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Violation-Vehicle wise Report</h1>
        <p class="text-muted small m-0">Cross-Tabulation Matrix: Traffic Violation Codes (Codes 1..25) vs Vehicle Output Breakdown</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary shadow-sm" onclick="printViolationVehicleMatrix()">
            <i class="bi bi-printer-fill me-1"></i> Print Matrix
        </button>
        <a href="<?= $appConfig['app_url'] ?>/export/excel/violation-vehicle?<?= $pdfExportParams ?>" id="exportExcelBtn" class="btn btn-sm btn-success shadow-sm me-1" target="_blank">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Export XLSX
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/violation-vehicle?<?= $pdfExportParams ?>" id="exportPdfBtn" class="btn btn-sm btn-danger shadow-sm" target="_blank">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
        </a>
    </div>
</div>

<!-- Search & Filter Controls Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
        <span class="fw-bold small text-dark"><i class="bi bi-sliders me-1 text-success"></i> Matrix Filter Controls</span>
        <span class="badge bg-success-subtle text-success border border-success-subtle">Active Analytics Filter</span>
    </div>
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/violation-vehicle" method="GET" id="matrixFilterForm" class="row g-3 align-items-start m-0">
            
            <!-- 1. Hot Search Officer Input with Autocomplete Suggestions -->
            <div class="col-xl-3 col-lg-3 col-md-6 position-relative">
                <label class="form-label small fw-semibold text-dark mb-1">
                    <i class="bi bi-search me-1 text-primary"></i> Search Warden / Officer:
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-person-search"></i></span>
                    <input type="text" name="search" id="hotSearchInput" class="form-control border-start-0 ps-0" placeholder="Type Warden Name or Belt #..." value="<?= htmlspecialchars((string)$search) ?>" autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary" id="clearHotSearchBtn" style="display: <?= !empty($search) ? 'inline-block' : 'none' ?>;" title="Clear Search">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <!-- Interactive Autocomplete Dropdown List -->
                <div id="hotSearchSuggestions" class="dropdown-menu w-100 shadow-lg border border-light-subtle mt-1 p-0 position-absolute" style="max-height: 280px; overflow-y: auto; z-index: 1050; display: none;">
                </div>
            </div>

            <!-- 2. Circle Jurisdiction Dropdown -->
            <div class="col-xl-3 col-lg-3 col-md-6">
                <label class="form-label small fw-semibold text-dark mb-1">
                    <i class="bi bi-geo-alt-fill me-1 text-success"></i> Circle Jurisdiction:
                </label>
                <select name="circle_id" id="circleSelect" class="form-select form-select-sm">
                    <option value="">-- All Circles --</option>
                    <?php foreach ($allCircles as $cir): ?>
                        <option value="<?= $cir['id'] ?>" <?= (int)($selectedCircleId ?? 0) === (int)$cir['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($cir['name'] ?? $cir['circle_name'] ?? 'Circle')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 3. Traffic Sector Dropdown -->
            <div class="col-xl-2 col-lg-3 col-md-6">
                <label class="form-label small fw-semibold text-dark mb-1">
                    <i class="bi bi-building me-1 text-info"></i> Traffic Sector:
                </label>
                <select name="sector_id" id="sectorSelect" class="form-select form-select-sm">
                    <option value="">-- All Sectors --</option>
                    <?php foreach ($allSectors as $sec): ?>
                        <option value="<?= $sec['id'] ?>" data-circle-id="<?= $sec['circle_id'] ?? 0 ?>" <?= (int)($selectedSectorId ?? 0) === (int)$sec['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($sec['name'] ?? $sec['sector_name'] ?? 'Sector')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 4. From Date -->
            <div class="col-xl-2 col-lg-2 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-event me-1"></i> From Date:</label>
                <input type="date" name="date_from" id="dateFromInput" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$dateFrom) ?>">
            </div>

            <!-- 5. To Date -->
            <div class="col-xl-2 col-lg-2 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-event me-1"></i> To Date:</label>
                <input type="date" name="date_to" id="dateToInput" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$dateTo) ?>">
            </div>

            <!-- Action Buttons -->
            <div class="col-12 d-flex justify-content-end gap-2 pt-2 border-top">
                <a href="<?= $appConfig['app_url'] ?>/reports/violation-vehicle" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-circle me-1"></i> Reset Filters
                </a>
                <button type="submit" class="btn btn-sm btn-success px-4 fw-bold shadow-sm">
                    <i class="bi bi-funnel-fill me-1"></i> Filter Matrix
                </button>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary Row -->
<div class="row g-3 mb-4" id="kpiSummaryRow">
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
            <div class="card-body p-3">
                <div class="text-uppercase small fw-bold text-muted mb-1">Total Matrix Challans</div>
                <div class="fs-3 fw-bold text-success" id="kpiGrandChallans"><?= number_format($grandTotalChallans) ?></div>
                <small class="text-muted fs-7"><i class="bi bi-check-circle me-1 text-success"></i> Sum across filtered vehicles &amp; codes</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
            <div class="card-body p-3">
                <div class="text-uppercase small fw-bold text-muted mb-1">Active Vehicle Categories</div>
                <div class="fs-3 fw-bold text-primary" id="kpiActiveVehicles"><?= count($vehicles) ?> Categories</div>
                <small class="text-muted fs-7"><i class="bi bi-truck me-1 text-primary"></i> Categories with recorded output</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
            <div class="card-body p-3">
                <div class="text-uppercase small fw-bold text-muted mb-1">Violation Codes Triggered</div>
                <div class="fs-3 fw-bold text-info" id="kpiActiveCodes"><?= $activeCodesCount ?> / <?= count($codes) ?> Codes</div>
                <small class="text-muted fs-7"><i class="bi bi-card-checklist me-1 text-info"></i> Codes with non-zero violations</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
            <div class="card-body p-3">
                <div class="text-uppercase small fw-bold text-muted mb-1">Total Fine Amount</div>
                <div class="fs-4 fw-bold text-dark" id="kpiGrandAmount">PKR <?= number_format($grandTotalAmount, 2) ?></div>
                <small class="text-muted fs-7"><i class="bi bi-cash-stack me-1 text-warning"></i> Cumulative fine imposition</small>
            </div>
        </div>
    </div>
</div>

<!-- Report Active Filter Context Header -->
<div class="card border-0 shadow-sm mb-4 bg-white border-start border-4 border-success">
    <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center flex-wrap gap-4">
            <?php if (!empty($search)): ?>
                <span class="fs-6 fw-bold text-dark d-flex align-items-center">
                    <i class="bi bi-person-badge-fill text-primary me-2 fs-5"></i>
                    <span class="border-bottom border-2 border-primary pb-1"><?= htmlspecialchars($search) ?></span>
                </span>
            <?php endif; ?>

            <?php if (!empty($selectedCircleName)): ?>
                <span class="badge bg-success fs-7 px-3 py-2 shadow-xs">
                    <i class="bi bi-geo-alt-fill me-1"></i> Circle: <strong><?= htmlspecialchars($selectedCircleName) ?></strong>
                </span>
            <?php endif; ?>

            <?php if (!empty($selectedSectorName)): ?>
                <span class="badge bg-info text-dark fs-7 px-3 py-2 shadow-xs">
                    <i class="bi bi-building me-1"></i> Sector: <strong><?= htmlspecialchars($selectedSectorName) ?></strong>
                </span>
            <?php endif; ?>

            <span class="badge bg-secondary fs-7 px-3 py-2 shadow-xs">
                <i class="bi bi-calendar-range me-1"></i> Date Range: <strong><?= date('d M Y', strtotime($dateFrom)) ?> — <?= date('d M Y', strtotime($dateTo)) ?></strong>
            </span>
        </div>
        <div class="text-end">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill font-monospace fw-bold">
                <i class="bi bi-check-circle-fill me-1"></i> Filtered Matrix Data
            </span>
        </div>
    </div>
</div>

<!-- Matrix Table Card -->
<div class="card shadow-sm border-0 mb-4" id="matrixCard">
    <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="card-title m-0 fs-6 fw-bold"><i class="bi bi-grid-3x3 text-success me-2"></i> Violation-Vehicle wise Report</h5>
            <small class="text-muted">Hover over Code column headers to inspect full violation description names</small>
        </div>
        <div class="btn-group btn-group-sm shadow-sm" role="group">
            <button type="button" class="btn btn-outline-dark" onclick="printViolationVehicleMatrix()">
                <i class="bi bi-printer me-1"></i> Print
            </button>
            <a href="<?= $appConfig['app_url'] ?>/export/excel/violation-vehicle?<?= $pdfExportParams ?>" id="matrixCardExcelBtn" class="btn btn-outline-success" target="_blank">
                <i class="bi bi-file-earmark-excel me-1"></i> Export XLSX
            </a>
            <a href="<?= $appConfig['app_url'] ?>/export/pdf/violation-vehicle?<?= $pdfExportParams ?>" id="matrixCardPdfBtn" class="btn btn-outline-danger" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" id="printMatrixArea" style="max-height: 600px; overflow-y: auto;">
            <div class="d-none mb-3 text-center" id="printReportHeader">
                <h4 class="fw-bold m-0" style="color: #004b23;">CITY TRAFFIC POLICE FAISALABAD</h4>
                <h6 class="fw-semibold text-dark my-1">Violation-Vehicle wise Report</h6>
                <div class="small text-dark fw-bold my-2" id="printReportHeaderInfo">
                    <?php if (!empty($search)): ?>
                        <span class="me-4 fs-6"><u><?= htmlspecialchars($search) ?></u></span>
                    <?php endif; ?>
                    <?php if (!empty($selectedCircleName)): ?>
                        <span class="me-4">Circle: <u><?= htmlspecialchars($selectedCircleName) ?></u></span>
                    <?php endif; ?>
                    <?php if (!empty($selectedSectorName)): ?>
                        <span class="me-4">Sector: <u><?= htmlspecialchars($selectedSectorName) ?></u></span>
                    <?php endif; ?>
                    <span>Reporting Duration: <u><?= date('d M Y', strtotime($dateFrom)) ?> — <?= date('d M Y', strtotime($dateTo)) ?></u></span>
                </div>
            </div>

            <table class="table table-bordered table-striped text-center align-middle mb-0" id="matrixTable" style="font-size: 0.82rem;">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th style="width: 45px;" class="text-center">Sr.#</th>
                        <th style="min-width: 170px;" class="text-start">Vehicle Category / Code</th>
                        <?php foreach ($codes as $c): ?>
                            <th style="min-width: 50px;" class="text-center" title="Code #<?= $c['code'] ?>: <?= htmlspecialchars($c['name']) ?>" data-bs-toggle="tooltip">
                                Code <?= $c['code'] ?>
                            </th>
                        <?php endforeach; ?>
                        <th style="min-width: 100px;" class="bg-success text-white text-center">Row Total</th>
                        <th style="min-width: 120px;" class="bg-primary text-white text-end">Fine (PKR)</th>
                    </tr>
                </thead>
                <tbody id="matrixTableBody">
                    <?php if (empty($vehicles)): ?>
                        <tr>
                            <td colspan="<?= count($codes) + 4 ?>" class="text-center py-5 text-muted">
                                <i class="bi bi-info-circle fs-2 text-warning d-block mb-2"></i>
                                No violation records found for the selected filter criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $sr = 1; foreach ($vehicles as $v): ?>
                            <tr>
                                <td class="text-center text-muted fw-semibold small"><?= $sr++ ?></td>
                                <td class="text-start fw-bold text-dark">
                                    <i class="bi bi-car-front-fill me-1 text-primary"></i> <?= htmlspecialchars($v['vehicle_type']) ?>
                                </td>
                                <?php foreach ($codes as $c): ?>
                                    <?php 
                                    $cNum = (int)$c['code'];
                                    $cnt = (int)($v['code_counts'][$cNum] ?? 0);
                                    ?>
                                    <td class="text-center">
                                        <?php if ($cnt > 0): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold px-2 py-1 fs-7"><?= number_format($cnt) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted opacity-50">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="text-center fw-bold bg-success-subtle text-success fs-7">
                                    <?= number_format($v['total_challans']) ?>
                                </td>
                                <td class="text-end fw-bold text-primary font-monospace fs-7">
                                    PKR <?= number_format($v['total_amount'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-bold sticky-bottom" id="matrixTableFoot">
                    <tr>
                        <td colspan="2" class="text-start bg-dark text-white fw-bold">Column Totals (Challans)</td>
                        <?php foreach ($codes as $c): ?>
                            <?php 
                            $cNum = (int)$c['code'];
                            $colSum = (int)($colTotals[$cNum] ?? 0);
                            ?>
                            <td class="text-center bg-dark text-white font-monospace">
                                <?= $colSum > 0 ? number_format($colSum) : '-' ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="text-center bg-success text-white fs-6 font-monospace" id="footGrandChallans">
                            <?= number_format($grandTotalChallans) ?>
                        </td>
                        <td class="text-end bg-dark text-white font-monospace fs-7">
                            -
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" class="text-start bg-secondary text-white fw-bold">Column Total Fine (PKR)</td>
                        <?php foreach ($codes as $c): ?>
                            <?php 
                            $cNum = (int)$c['code'];
                            $colFine = (float)($colFineTotals[$cNum] ?? 0.00);
                            ?>
                            <td class="text-center bg-secondary text-white font-monospace small" title="Code #<?= $cNum ?> Total Fine: PKR <?= number_format($colFine, 2) ?>">
                                <?= $colFine > 0 ? number_format($colFine, 0) : '-' ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="text-center bg-secondary text-white font-monospace">
                            -
                        </td>
                        <td class="text-end bg-primary text-white font-monospace fs-7" id="footGrandAmount">
                            PKR <?= number_format($grandTotalAmount, 2) ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const rawAppUrl = <?= json_encode($appConfig['app_url'] ?? '') ?>;
    const appUrl = (rawAppUrl || '').replace(/\/+$/, '');
    const ajaxEndpoint = `${appUrl}/reports/violation-vehicle/ajax`;

    const circleSelect = document.getElementById("circleSelect");
    const sectorSelect = document.getElementById("sectorSelect");
    const hotSearchInput = document.getElementById("hotSearchInput");
    const clearHotSearchBtn = document.getElementById("clearHotSearchBtn");
    const dateFromInput = document.getElementById("dateFromInput");
    const dateToInput = document.getElementById("dateToInput");
    const filterForm = document.getElementById("matrixFilterForm");

    let searchDebounceTimer = null;

    // 1. Dependent Sector Filtering based on Selected Circle
    function filterSectorsByCircle() {
        if (!circleSelect || !sectorSelect) return;
        const selectedCircleId = circleSelect.value;
        const sectorOptions = sectorSelect.querySelectorAll("option");

        sectorOptions.forEach(opt => {
            if (!opt.value) return; // Skip "-- All Sectors --"
            const circleId = opt.getAttribute("data-circle-id");
            if (!selectedCircleId || circleId === selectedCircleId) {
                opt.style.display = "";
            } else {
                opt.style.display = "none";
            }
        });

        // Reset sector selection if current sector doesn't match selected circle
        const selectedSectorOpt = sectorSelect.querySelector("option:checked");
        if (selectedSectorOpt && selectedSectorOpt.value && selectedCircleId) {
            const secCircleId = selectedSectorOpt.getAttribute("data-circle-id");
            if (secCircleId !== selectedCircleId) {
                sectorSelect.value = "";
            }
        }
    }

    if (circleSelect) {
        circleSelect.addEventListener("change", function() {
            filterSectorsByCircle();
        });
        filterSectorsByCircle(); // Initial run
    }

    // 2. Hot Search Autocomplete Dropdown & User Selection
    const hotSearchSuggestions = document.getElementById("hotSearchSuggestions");

    function hideSuggestions() {
        if (hotSearchSuggestions) {
            hotSearchSuggestions.style.display = "none";
            hotSearchSuggestions.innerHTML = "";
        }
    }

    if (hotSearchInput && clearHotSearchBtn && hotSearchSuggestions) {
        hotSearchInput.addEventListener("input", function() {
            const query = this.value.trim();
            clearHotSearchBtn.style.display = this.value.length > 0 ? "inline-block" : "none";

            if (searchDebounceTimer) {
                clearTimeout(searchDebounceTimer);
            }

            if (query.length < 1) {
                hideSuggestions();
                return;
            }

            searchDebounceTimer = setTimeout(function() {
                const searchEndpoint = `${appUrl}/reports/violation-vehicle/officers-search?q=${encodeURIComponent(query)}`;
                fetch(searchEndpoint)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && Array.isArray(data.officers) && data.officers.length > 0) {
                            let html = '';
                            data.officers.forEach(off => {
                                const name = off.officer_name || 'Officer';
                                const belt = off.badge_number || 'N/A';
                                const sector = off.sector_name || 'Unassigned';
                                const circle = off.circle_name ? ` (${off.circle_name})` : '';

                                html += `
                                    <button type="button" class="dropdown-item py-2 px-3 border-bottom text-start autocomplete-item" data-value="${name}">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold small text-dark"><i class="bi bi-person-badge text-primary me-1"></i> ${name}</span>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 font-monospace" style="font-size:0.7rem;">[${belt}]</span>
                                        </div>
                                        <div class="text-muted small mt-1" style="font-size:0.75rem;">
                                            <i class="bi bi-geo-alt me-1 text-success"></i> ${sector}${circle}
                                        </div>
                                    </button>
                                `;
                            });
                            hotSearchSuggestions.innerHTML = html;
                            hotSearchSuggestions.style.display = "block";

                            // Attach click handlers to suggestion items
                            hotSearchSuggestions.querySelectorAll(".autocomplete-item").forEach(item => {
                                item.addEventListener("click", function(e) {
                                    e.preventDefault();
                                    const selectedVal = this.getAttribute("data-value");
                                    hotSearchInput.value = selectedVal;
                                    hideSuggestions();
                                    if (filterForm) filterForm.submit();
                                });
                            });
                        } else {
                            hotSearchSuggestions.innerHTML = `
                                <div class="p-3 text-center text-muted small">
                                    <i class="bi bi-exclamation-circle me-1 text-warning"></i> No matching officers found for "${query}"
                                </div>
                            `;
                            hotSearchSuggestions.style.display = "block";
                        }
                    })
                    .catch(err => {
                        console.error("Officer search error:", err);
                        hideSuggestions();
                    });
            }, 250);
        });

        // Hide suggestions on click outside
        document.addEventListener("click", function(e) {
            if (!hotSearchInput.contains(e.target) && !hotSearchSuggestions.contains(e.target)) {
                hideSuggestions();
            }
        });

        hotSearchInput.addEventListener("keydown", function(e) {
            if (e.key === "Escape") {
                hideSuggestions();
            } else if (e.key === "Enter") {
                hideSuggestions();
                if (filterForm) filterForm.submit();
            }
        });

        clearHotSearchBtn.addEventListener("click", function() {
            hotSearchInput.value = "";
            clearHotSearchBtn.style.display = "none";
            hideSuggestions();
            if (filterForm) filterForm.submit();
        });
    }

    // 3. Print Function
    window.printViolationVehicleMatrix = function() {
        const printArea = document.getElementById("printMatrixArea");
        if (!printArea) return;

        const clonedArea = printArea.cloneNode(true);
        const printHeader = clonedArea.querySelector("#printReportHeader");
        if (printHeader) printHeader.classList.remove("d-none");

        const printWin = window.open('', '_blank', 'width=1200,height=800');
        if (!printWin) {
            alert("Popup blocked! Please allow popups to print matrix.");
            return;
        }

        printWin.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Violation-Vehicle wise Report - CTP Faisalabad</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                <style>
                    body { padding: 20px; font-family: sans-serif; background: #fff; color: #000; }
                    @media print {
                        @page { size: landscape; margin: 10mm; }
                        body { padding: 0; }
                        .table-responsive { overflow: visible !important; max-height: none !important; }
                    }
                    .table th { background-color: #004b23 !important; color: white !important; font-size: 0.75rem; }
                    .table td { font-size: 0.75rem; }
                </style>
            </head>
            <body>
                ${clonedArea.innerHTML}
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
});
</script>

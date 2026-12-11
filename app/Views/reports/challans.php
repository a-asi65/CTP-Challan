<?php
// app/Views/reports/challans.php

$exportParamsArray = array_filter($filters ?? [], function($val) {
    return $val !== null && $val !== '';
});
$exportQueryString = http_build_query($exportParamsArray);
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Raw Challan Records Explorer</h1>
        <p class="text-muted small m-0">Source of Truth Transactional Database Records (Total: <strong id="challanTotalCount"><?= number_format($totalRecords) ?></strong>)</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-primary shadow-sm" id="challanPrintBtn" onclick="printChallanRecords()" title="Print Current Records View">
            <i class="bi bi-printer-fill me-1"></i> Print
        </button>
        <a href="<?= $appConfig['app_url'] ?>/export/excel/challans?<?= $exportQueryString ?>" id="challanExportExcelBtn" class="btn btn-sm btn-success shadow-sm" target="_blank" title="Export all matching records to Excel (.xlsx)">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Export XLSX
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/challans?<?= $exportQueryString ?>" id="challanExportPdfBtn" class="btn btn-sm btn-danger shadow-sm" target="_blank" title="Export matching records to PDF">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
        </a>
    </div>
</div>

<style>
@media print {
    #sidebar, .sidebar, header, .header, #challanFilterForm, .card-footer, #challanPaginationFooter, .btn, .pagetitle .d-flex {
        display: none !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    body {
        background: #fff !important;
        color: #000 !important;
    }
}
</style>

<!-- Search & Filters -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form id="challanFilterForm" action="<?= $appConfig['app_url'] ?>/reports/challans" method="GET" class="row g-2 align-items-center m-0">
            <div class="col-12 col-md-3 col-lg-2">
                <input type="text" name="search" id="challanSearchInput" class="form-control form-control-sm" placeholder="Search Officer, Sector, Vehicle, PSID..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
            </div>
            <div class="col-12 col-md-3 col-lg-2">
                <select name="officer_id" id="challanOfficerSelect" class="form-select form-select-sm">
                    <option value="">-- All Officers --</option>
                    <?php foreach ($allOfficers as $off): ?>
                        <option value="<?= $off['id'] ?>" <?= ($filters['officer_id'] ?? '') == $off['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($off['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 col-lg-2">
                <select name="circle_id" id="challanCircleSelect" class="form-select form-select-sm">
                    <option value="">-- All Circles --</option>
                    <?php foreach (($allCircles ?? []) as $crc): ?>
                        <option value="<?= $crc['id'] ?>" <?= ($filters['circle_id'] ?? '') == $crc['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($crc['circle_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 col-lg-2">
                <select name="sector_id" id="challanSectorSelect" class="form-select form-select-sm">
                    <option value="">-- All Sectors --</option>
                    <?php foreach ($allSectors as $sec): ?>
                        <option value="<?= $sec['id'] ?>" data-circle-id="<?= $sec['circle_id'] ?? '' ?>" <?= ($filters['sector_id'] ?? '') == $sec['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sec['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 col-lg-2">
                <select name="violation_status" id="challanViolationStatusSelect" class="form-select form-select-sm">
                    <option value="">-- All Violation Codes --</option>
                    <option value="unassigned" <?= ($filters['violation_status'] ?? '') === 'unassigned' ? 'selected' : '' ?>>No Violation Code (Unassigned)</option>
                    <option value="assigned" <?= ($filters['violation_status'] ?? '') === 'assigned' ? 'selected' : '' ?>>With Violation Code (Assigned)</option>
                </select>
            </div>
            <div class="col-12 col-md-3 col-lg-2">
                <select name="sort_by" id="challanSortSelect" class="form-select form-select-sm fw-semibold">
                    <option value="sector_officer_asc" <?= ($filters['sort_by'] ?? 'sector_officer_asc') === 'sector_officer_asc' ? 'selected' : '' ?>>Sort: Sector & Officer Name (A-Z)</option>
                    <option value="officer_asc" <?= ($filters['sort_by'] ?? '') === 'officer_asc' ? 'selected' : '' ?>>Sort: Officer Name Only (A-Z)</option>
                    <option value="officer_desc" <?= ($filters['sort_by'] ?? '') === 'officer_desc' ? 'selected' : '' ?>>Sort: Officer Name (Z-A)</option>
                    <option value="date_desc" <?= ($filters['sort_by'] ?? '') === 'date_desc' ? 'selected' : '' ?>>Sort: Date (Latest First)</option>
                    <option value="date_asc" <?= ($filters['sort_by'] ?? '') === 'date_asc' ? 'selected' : '' ?>>Sort: Date (Oldest First)</option>
                    <option value="fine_desc" <?= ($filters['sort_by'] ?? '') === 'fine_desc' ? 'selected' : '' ?>>Sort: Fine (High to Low)</option>
                    <option value="fine_asc" <?= ($filters['sort_by'] ?? '') === 'fine_asc' ? 'selected' : '' ?>>Sort: Fine (Low to High)</option>
                    <option value="id_desc" <?= ($filters['sort_by'] ?? '') === 'id_desc' ? 'selected' : '' ?>>Sort: Record ID (Newest First)</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <input type="date" name="date_from" id="challanDateFromInput" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>" title="From Date">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <input type="date" name="date_to" id="challanDateToInput" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>" title="To Date">
            </div>
            <div class="col-12 col-md-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success flex-grow-1" title="Apply Filters">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <button type="button" id="challanResetBtn" class="btn btn-sm btn-outline-secondary" title="Reset All Filters">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Records Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive" style="min-height: 380px;">
            <table class="table table-hover align-middle m-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width: 80px;">Record ID</th>
                        <th>PSID</th>
                        <th>Challan Date</th>
                        <th>Violation Codes</th>
                        <th>Violator Name</th>
                        <th>Warden / Officer</th>
                        <th>Duty Sector</th>
                        <th>Vehicle Type</th>
                        <th class="text-end">Fine Amount</th>
                    </tr>
                </thead>
                <tbody id="challanTableBody">
                    <?php if (empty($challans)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4"><i class="bi bi-info-circle me-1"></i> No challan records matching query.</td></tr>
                    <?php else: ?>
                        <?php 
                            $lastSectorName = null;
                            $currentSort = $filters['sort_by'] ?? 'sector_officer_asc';
                            foreach ($challans as $c): 
                                $secName = $c['sector_name'] ?? 'N/A';
                                $showSectorHeader = ($currentSort === 'sector_officer_asc') && ($secName !== $lastSectorName);
                                if ($showSectorHeader) {
                                    $lastSectorName = $secName;
                                }
                        ?>
                            <?php if ($showSectorHeader): ?>
                                <tr class="table-secondary">
                                    <td colspan="9" class="fw-bold py-1 px-3 text-dark bg-body-secondary border-top border-bottom">
                                        <i class="bi bi-geo-alt-fill text-primary me-1"></i> Duty Sector: <?= htmlspecialchars($secName) ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td class="fw-bold text-muted font-monospace">#<?= $c['id'] ?></td>
                                <td><span class="badge bg-outline-dark font-monospace border text-dark"><?= htmlspecialchars($c['psid'] ?? 'N/A') ?></span></td>
                                <td><?= date('d M Y', strtotime($c['challan_date'])) ?></td>
                                <td>
                                    <?php if (!empty($c['violation_codes'])): ?>
                                        <?php foreach ($c['violation_codes'] as $vc): ?>
                                            <span class="badge bg-primary me-1 my-1" title="<?= htmlspecialchars($vc['violation_code_name']) ?>">
                                                Code <?= htmlspecialchars((string)$vc['violation_code_number']) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="fw-semibold text-dark"><?= htmlspecialchars(!empty($c['violator_name']) ? $c['violator_name'] : 'N/A') ?></span></td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($c['officer_name']) ?></strong>
                                    <?php if (!empty($c['badge_number'])): ?>
                                        <small class="d-block text-muted"><?= htmlspecialchars($c['badge_number']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($c['sector_name']) ?></span></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($c['vehicle_type']) ?></span></td>
                                <td class="text-end fw-bold text-success">PKR <?= number_format($c['fine_amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination Footer -->
    <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2" id="challanPaginationFooter">
        <span class="small text-muted" id="challanPaginationInfo">
            Showing Page <?= $page ?> of <?= $totalPages ?> (Total <?= number_format($totalRecords) ?> records)
        </span>
        <ul class="pagination pagination-sm m-0" id="challanPaginationList">
            <!-- Rendered by JS -->
        </ul>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const rawAppUrl = <?= json_encode($appConfig['app_url'] ?? '') ?>;
    const appUrl = (rawAppUrl || '').replace(/\/+$/, '');
    const ajaxEndpoint = `${appUrl}/reports/challans/ajax`;

    let currentPage = <?= (int)($page ?? 1) ?>;
    let totalPages = <?= (int)($totalPages ?? 1) ?>;
    let perPage = <?= (int)($limit ?? 25) ?>;
    let currentRequestId = 0;
    let searchDebounceTimer = null;

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function formatDate(dateStr) {
        if (!dateStr) return 'N/A';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        const day = String(d.getDate()).padStart(2, '0');
        const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
        const month = monthNames[d.getMonth()];
        const year = d.getFullYear();
        return `${day} ${month} ${year}`;
    }

    function parseSafeJson(text) {
        let jsonStr = (text || '').trim();
        const firstBrace = jsonStr.indexOf('{');
        const firstBracket = jsonStr.indexOf('[');
        let start = -1;
        if (firstBrace !== -1 && firstBracket !== -1) {
            start = Math.min(firstBrace, firstBracket);
        } else if (firstBrace !== -1) {
            start = firstBrace;
        } else if (firstBracket !== -1) {
            start = firstBracket;
        }

        if (start > -1) {
            jsonStr = jsonStr.substring(start);
            const lastBrace = jsonStr.lastIndexOf('}');
            const lastBracket = jsonStr.lastIndexOf(']');
            const end = Math.max(lastBrace, lastBracket);
            if (end !== -1) {
                jsonStr = jsonStr.substring(0, end + 1);
            }
            return JSON.parse(jsonStr);
        }
        throw new Error("No JSON payload found");
    }

    function renderPagination(page, totalPages) {
        const listEl = document.getElementById('challanPaginationList');
        if (!listEl) return;

        if (totalPages <= 1) {
            listEl.innerHTML = '';
            return;
        }

        let html = '';

        // Previous button
        const prevDisabled = page <= 1 ? 'disabled' : '';
        html += `<li class="page-item ${prevDisabled}"><a class="page-link challan-page-link" href="#" data-page="${page - 1}">Previous</a></li>`;

        // Page number buttons (max 5 items)
        let startPage = Math.max(1, page - 2);
        let endPage = Math.min(totalPages, startPage + 4);
        if (endPage - startPage < 4) {
            startPage = Math.max(1, endPage - 4);
        }

        for (let p = startPage; p <= endPage; p++) {
            const active = p === page ? 'active' : '';
            html += `<li class="page-item ${active}"><a class="page-link challan-page-link" href="#" data-page="${p}">${p}</a></li>`;
        }

        // Next button
        const nextDisabled = page >= totalPages ? 'disabled' : '';
        html += `<li class="page-item ${nextDisabled}"><a class="page-link challan-page-link" href="#" data-page="${page + 1}">Next</a></li>`;

        listEl.innerHTML = html;
    }

    function filterSectorDropdownByCircle() {
        const circleSelect = document.getElementById('challanCircleSelect');
        const sectorSelect = document.getElementById('challanSectorSelect');
        if (!circleSelect || !sectorSelect) return;

        const selectedCircleId = circleSelect.value;
        const options = sectorSelect.querySelectorAll('option');

        let currentSelectedStillValid = false;

        options.forEach(opt => {
            if (opt.value === '') {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }

            const circleId = opt.getAttribute('data-circle-id');
            if (!selectedCircleId || circleId === selectedCircleId) {
                opt.hidden = false;
                opt.disabled = false;
                if (opt.selected) {
                    currentSelectedStillValid = true;
                }
            } else {
                opt.hidden = true;
                opt.disabled = true;
                if (opt.selected) {
                    opt.selected = false;
                }
            }
        });

        if (!currentSelectedStillValid && selectedCircleId) {
            sectorSelect.value = '';
        }
    }

    // Initialize dependent dropdown filtering
    filterSectorDropdownByCircle();
    updateExportUrls();

    function updateExportUrls() {
        const searchVal = document.getElementById('challanSearchInput')?.value.trim() || '';
        const officerId = document.getElementById('challanOfficerSelect')?.value || '';
        const circleId = document.getElementById('challanCircleSelect')?.value || '';
        const sectorId = document.getElementById('challanSectorSelect')?.value || '';
        const violationStatus = document.getElementById('challanViolationStatusSelect')?.value || '';
        const sortBy = document.getElementById('challanSortSelect')?.value || 'sector_officer_asc';
        const dateFrom = document.getElementById('challanDateFromInput')?.value || '';
        const dateTo = document.getElementById('challanDateToInput')?.value || '';

        const params = new URLSearchParams();
        if (searchVal) params.set('search', searchVal);
        if (officerId) params.set('officer_id', officerId);
        if (circleId) params.set('circle_id', circleId);
        if (sectorId) params.set('sector_id', sectorId);
        if (violationStatus) params.set('violation_status', violationStatus);
        if (sortBy) params.set('sort_by', sortBy);
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);

        const qs = params.toString();
        const excelBtn = document.getElementById('challanExportExcelBtn');
        const pdfBtn = document.getElementById('challanExportPdfBtn');

        if (excelBtn) {
            excelBtn.href = `${appUrl}/export/excel/challans?${qs}`;
        }
        if (pdfBtn) {
            pdfBtn.href = `${appUrl}/export/pdf/challans?${qs}`;
        }
    }

    window.printChallanRecords = function() {
        const searchVal = document.getElementById('challanSearchInput')?.value.trim() || '';
        const officerEl = document.getElementById('challanOfficerSelect');
        const officerText = officerEl && officerEl.value ? officerEl.options[officerEl.selectedIndex].text : 'All Officers';
        const circleEl = document.getElementById('challanCircleSelect');
        const circleText = circleEl && circleEl.value ? circleEl.options[circleEl.selectedIndex].text : 'All Circles';
        const sectorEl = document.getElementById('challanSectorSelect');
        const sectorText = sectorEl && sectorEl.value ? sectorEl.options[sectorEl.selectedIndex].text : 'All Sectors';
        const vStatusEl = document.getElementById('challanViolationStatusSelect');
        const vStatusText = vStatusEl && vStatusEl.value ? vStatusEl.options[vStatusEl.selectedIndex].text : 'All Violation Codes';
        const dateFrom = document.getElementById('challanDateFromInput')?.value || '';
        const dateTo = document.getElementById('challanDateToInput')?.value || '';
        const totalCountText = document.getElementById('challanTotalCount')?.textContent || '0';

        const tableBody = document.getElementById('challanTableBody');
        if (!tableBody) return;

        const printWin = window.open('', '_blank', 'width=1100,height=850');
        if (!printWin) {
            alert("Popup blocked! Please allow popups to print report.");
            return;
        }

        let periodText = 'All Dates';
        if (dateFrom && dateTo) {
            periodText = `${formatDate(dateFrom)} to ${formatDate(dateTo)}`;
        } else if (dateFrom) {
            periodText = `From ${formatDate(dateFrom)}`;
        } else if (dateTo) {
            periodText = `Until ${formatDate(dateTo)}`;
        }

        printWin.document.write(`<!DOCTYPE html>
<html>
<head>
    <title>Raw Challan Records Explorer - CTP Faisalabad</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { padding: 15px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #fff; color: #212529; }
        @media print {
            @page { size: landscape; margin: 8mm; }
            body { padding: 0; }
            .no-print { display: none !important; }
            .table-responsive { overflow: visible !important; }
        }
        .header-title { color: #004b23; font-weight: 700; font-size: 1.3rem; margin: 0; text-align: center; }
        .header-subtitle { font-size: 0.95rem; font-weight: 600; color: #495057; text-align: center; margin-bottom: 12px; }
        .filter-badge-box { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 8px 12px; margin-bottom: 12px; font-size: 0.78rem; }
        .table th { background-color: #004b23 !important; color: white !important; font-size: 0.72rem; padding: 5px 6px; }
        .table td { font-size: 0.72rem; padding: 4px 6px; }
        .badge { font-weight: 500; }
    </style>
</head>
<body>
    <div class="no-print d-flex justify-content-between align-items-center mb-3 p-2 bg-light border rounded">
        <span class="small text-muted"><strong>Print Preview</strong> - Showing active filtered records view</span>
        <div>
            <button class="btn btn-sm btn-primary me-2" onclick="window.print()">Print Now</button>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.close()">Close</button>
        </div>
    </div>

    <div class="header-title">CITY TRAFFIC POLICE FAISALABAD</div>
    <div class="header-subtitle">Raw Challan Records Explorer</div>

    <div class="filter-badge-box">
        <div class="row g-2">
            <div class="col-4"><strong>Period:</strong> ${escapeHtml(periodText)}</div>
            <div class="col-4"><strong>Circle:</strong> ${escapeHtml(circleText)}</div>
            <div class="col-4"><strong>Sector:</strong> ${escapeHtml(sectorText)}</div>
            <div class="col-4"><strong>Officer:</strong> ${escapeHtml(officerText)}</div>
            <div class="col-4"><strong>Violation Status:</strong> ${escapeHtml(vStatusText)}</div>
            <div class="col-4"><strong>Search:</strong> ${escapeHtml(searchVal || 'None')}</div>
            <div class="col-6"><strong>Total Matching in Database:</strong> ${escapeHtml(totalCountText)} records</div>
            <div class="col-6 text-end"><strong>Generated:</strong> ${new Date().toLocaleString()}</div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-sm table-striped align-middle m-0">
            <thead>
                <tr>
                    <th style="width: 70px;">Record ID</th>
                    <th>PSID</th>
                    <th>Challan Date</th>
                    <th>Violation Codes</th>
                    <th>Violator Name</th>
                    <th>Warden / Officer</th>
                    <th>Duty Sector</th>
                    <th>Vehicle Type</th>
                    <th class="text-end">Fine Amount</th>
                </tr>
            </thead>
            <tbody>
                ${tableBody.innerHTML}
            </tbody>
        </table>
    </div>

    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 300);
        };
    <\/script>
</body>
</html>`);
        printWin.document.close();
    };

    function loadChallansAjax(page = 1) {
        currentRequestId++;
        const requestId = currentRequestId;

        const tbody = document.getElementById('challanTableBody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                        Loading challan records...
                    </td>
                </tr>
            `;
        }

        const searchVal = document.getElementById('challanSearchInput')?.value.trim() || '';
        const officerId = document.getElementById('challanOfficerSelect')?.value || '';
        const circleId = document.getElementById('challanCircleSelect')?.value || '';
        const sectorId = document.getElementById('challanSectorSelect')?.value || '';
        const violationStatus = document.getElementById('challanViolationStatusSelect')?.value || '';
        const sortBy = document.getElementById('challanSortSelect')?.value || 'sector_officer_asc';
        const dateFrom = document.getElementById('challanDateFromInput')?.value || '';
        const dateTo = document.getElementById('challanDateToInput')?.value || '';

        const params = new URLSearchParams();
        params.set('page', page);
        params.set('per_page', perPage);
        if (searchVal) params.set('search', searchVal);
        if (officerId) params.set('officer_id', officerId);
        if (circleId) params.set('circle_id', circleId);
        if (sectorId) params.set('sector_id', sectorId);
        if (violationStatus) params.set('violation_status', violationStatus);
        if (sortBy) params.set('sort_by', sortBy);
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);

        // Update URL state without page reload
        const newUrl = `${window.location.pathname}?${params.toString()}`;
        history.pushState({ page, search: searchVal, officerId, circleId, sectorId, violationStatus, sortBy, dateFrom, dateTo }, '', newUrl);
        updateExportUrls();

        fetch(`${ajaxEndpoint}?${params.toString()}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP ${res.status} ${res.statusText || 'Server Error'}`);
                }
                return res.text();
            })
            .then(text => {
                // Ignore out-of-order race condition responses
                if (requestId !== currentRequestId) return;

                let res;
                try {
                    res = parseSafeJson(text);
                } catch (e) {
                    const snippet = text.replace(/<[^>]*>?/gm, '').trim().substring(0, 100);
                    throw new Error("Invalid response format: " + (snippet || 'Non-JSON server response'));
                }

                if (res.success) {
                    currentPage = res.pagination.current_page;
                    totalPages = res.pagination.total_pages;
                    const totalRecords = res.pagination.total_records;

                    document.getElementById('challanTotalCount').textContent = totalRecords.toLocaleString();
                    document.getElementById('challanPaginationInfo').textContent = `Showing Page ${currentPage} of ${totalPages} (Total ${totalRecords.toLocaleString()} records)`;

                    renderPagination(currentPage, totalPages);

                    if (!res.data || res.data.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-4"><i class="bi bi-info-circle me-1"></i> No challan records matching query.</td></tr>`;
                        return;
                    }

                    let rowsHtml = '';
                    let lastSectorName = null;
                    res.data.forEach(c => {
                        const fineAmt = parseFloat(c.fine_amount) || 0;
                        const violator = c.violator_name && c.violator_name.trim() !== '' ? escapeHtml(c.violator_name) : 'N/A';
                        const badgeInfo = c.badge_number ? `<small class="d-block text-muted">${escapeHtml(c.badge_number)}</small>` : '';
                        const currentSector = c.sector_name || 'N/A';

                        if (sortBy === 'sector_officer_asc' && currentSector !== lastSectorName) {
                            lastSectorName = currentSector;
                            rowsHtml += `
                                <tr class="table-secondary">
                                    <td colspan="9" class="fw-bold py-1 px-3 text-dark bg-body-secondary border-top border-bottom">
                                        <i class="bi bi-geo-alt-fill text-primary me-1"></i> Duty Sector: ${escapeHtml(currentSector)}
                                    </td>
                                </tr>
                            `;
                        }

                        let vcodesHtml = '<span class="text-muted small fst-italic">Not Assigned</span>';
                        if (c.violation_codes && c.violation_codes.length > 0) {
                            vcodesHtml = c.violation_codes.map(vc => `
                                <span class="badge bg-primary me-1 my-1" title="${escapeHtml(vc.violation_code_name)}">
                                    Code ${escapeHtml(vc.violation_code_number)}
                                </span>
                            `).join('');
                        }

                        rowsHtml += `
                            <tr>
                                <td class="fw-bold text-muted font-monospace">#${c.id}</td>
                                <td><span class="badge bg-outline-dark font-monospace border text-dark">${escapeHtml(c.psid || 'N/A')}</span></td>
                                <td>${formatDate(c.challan_date)}</td>
                                <td>${vcodesHtml}</td>
                                <td><span class="fw-semibold text-dark">${violator}</span></td>
                                <td>
                                    <strong class="text-dark">${escapeHtml(c.officer_name)}</strong>
                                    ${badgeInfo}
                                </td>
                                <td><span class="badge bg-light text-dark border">${escapeHtml(c.sector_name)}</span></td>
                                <td><span class="badge bg-secondary">${escapeHtml(c.vehicle_type)}</span></td>
                                <td class="text-end fw-bold text-success">PKR ${fineAmt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            </tr>
                        `;
                    });

                    tbody.innerHTML = rowsHtml;
                } else {
                    tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">${escapeHtml(res.message || 'Unable to load data. Please try again.')}</td></tr>`;
                }
            })
            .catch(err => {
                if (requestId !== currentRequestId) return;
                console.error("Challan Table AJAX Error:", err);
                if (tbody) {
                    tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Unable to load data. Please try again (${escapeHtml(err.message)}).</td></tr>`;
                }
            });
    }

    // Render initial pagination
    renderPagination(currentPage, totalPages);

    // Filter Form Submission Interceptor
    const filterForm = document.getElementById('challanFilterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            loadChallansAjax(1);
        });
    }

    // Debounced Live Search Listener (300ms)
    const searchInput = document.getElementById('challanSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                loadChallansAjax(1);
            }, 300);
        });
    }

    // Circle Select Event Listener (Filters Sectors)
    const circleSelect = document.getElementById('challanCircleSelect');
    if (circleSelect) {
        circleSelect.addEventListener('change', function() {
            filterSectorDropdownByCircle();
            loadChallansAjax(1);
        });
    }

    // Dropdown & Date Filters Change Handlers
    ['challanOfficerSelect', 'challanSectorSelect', 'challanViolationStatusSelect', 'challanSortSelect', 'challanDateFromInput', 'challanDateToInput'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function() {
                loadChallansAjax(1);
            });
        }
    });

    // Reset Filters Button Handler
    const resetBtn = document.getElementById('challanResetBtn');
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            if (document.getElementById('challanOfficerSelect')) document.getElementById('challanOfficerSelect').value = '';
            if (document.getElementById('challanCircleSelect')) document.getElementById('challanCircleSelect').value = '';
            if (document.getElementById('challanSectorSelect')) document.getElementById('challanSectorSelect').value = '';
            if (document.getElementById('challanViolationStatusSelect')) document.getElementById('challanViolationStatusSelect').value = '';
            if (document.getElementById('challanSortSelect')) document.getElementById('challanSortSelect').value = 'sector_officer_asc';
            if (document.getElementById('challanDateFromInput')) document.getElementById('challanDateFromInput').value = '<?= htmlspecialchars($filters['date_from'] ?? '') ?>';
            if (document.getElementById('challanDateToInput')) document.getElementById('challanDateToInput').value = '<?= htmlspecialchars($filters['date_to'] ?? '') ?>';

            filterSectorDropdownByCircle();
            updateExportUrls();
            loadChallansAjax(1);
        });
    }

    // Pagination Link Click Delegation
    const paginationList = document.getElementById('challanPaginationList');
    if (paginationList) {
        paginationList.addEventListener('click', function(e) {
            e.preventDefault();
            const link = e.target.closest('.challan-page-link');
            if (link) {
                const targetPage = parseInt(link.getAttribute('data-page'));
                if (targetPage >= 1 && targetPage <= totalPages && targetPage !== currentPage) {
                    loadChallansAjax(targetPage);
                }
            }
        });
    }

    // Handle browser Back/Forward navigation (popstate)
    window.addEventListener('popstate', function(e) {
        const urlParams = new URLSearchParams(window.location.search);
        if (searchInput) searchInput.value = urlParams.get('search') || '';
        if (document.getElementById('challanOfficerSelect')) document.getElementById('challanOfficerSelect').value = urlParams.get('officer_id') || '';
        if (document.getElementById('challanCircleSelect')) document.getElementById('challanCircleSelect').value = urlParams.get('circle_id') || '';
        if (document.getElementById('challanSectorSelect')) document.getElementById('challanSectorSelect').value = urlParams.get('sector_id') || '';
        if (document.getElementById('challanViolationStatusSelect')) document.getElementById('challanViolationStatusSelect').value = urlParams.get('violation_status') || '';
        if (document.getElementById('challanSortSelect')) document.getElementById('challanSortSelect').value = urlParams.get('sort_by') || 'sector_officer_asc';
        if (document.getElementById('challanDateFromInput')) document.getElementById('challanDateFromInput').value = urlParams.get('date_from') || '';
        if (document.getElementById('challanDateToInput')) document.getElementById('challanDateToInput').value = urlParams.get('date_to') || '';
        
        filterSectorDropdownByCircle();
        updateExportUrls();
        const targetPage = parseInt(urlParams.get('page')) || 1;
        loadChallansAjax(targetPage);
    });
});
</script>

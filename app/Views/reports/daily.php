<?php
// app/Views/reports/daily.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Daily Performance Report</h1>
        <p class="text-muted small m-0">Date: <strong><?= date('d F Y', strtotime($date)) ?></strong></p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= $appConfig['app_url'] ?>/export/excel/daily?date=<?= $date ?>" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (.xlsx)
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/daily?date=<?= $date ?>" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF (.pdf)
        </a>
    </div>
</div>

<!-- Date Filter Form Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/daily" method="GET" class="row g-2 align-items-center m-0">
            <div class="col-12 col-sm-auto">
                <label class="form-label fw-semibold text-secondary m-0 small"><i class="bi bi-calendar-event me-1"></i> Select Challan Date:</label>
            </div>
            <div class="col-12 col-sm-auto">
                <input type="date" name="date" class="form-control form-control-sm" value="<?= htmlspecialchars($date) ?>" required>
            </div>
            <div class="col-12 col-sm-auto">
                <button type="submit" class="btn btn-sm btn-success w-100 px-3">
                    <i class="bi bi-filter me-1"></i> Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card bg-success text-white border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Total Challans</div>
                <div class="fs-3 fw-bold mt-1"><?= number_format($report['summary']['total_challans'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-5">
        <div class="card bg-primary text-white border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Total Fine Amount</div>
                <div class="fs-3 fw-bold text-nowrap mt-1">PKR <?= number_format($report['summary']['total_amount'] ?? 0, 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card bg-warning text-dark border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-dark-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Active Wardens</div>
                <div class="fs-3 fw-bold mt-1"><?= number_format($report['summary']['active_officers'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card bg-info text-white border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Active Sectors</div>
                <div class="fs-3 fw-bold mt-1"><?= number_format($report['summary']['active_sectors'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4 align-items-stretch">
    <!-- Sector Wise Breakdown Table -->
    <div class="col-lg-6 d-flex flex-column">
        <div class="card shadow-sm border-0 h-100 d-flex flex-column">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title m-0 fs-6"><i class="bi bi-geo-alt text-success me-2"></i> Sector-Wise Aggregation</h5>
                <span class="badge bg-light text-dark border"><?= count($report['by_sector'] ?? []) ?> Sectors</span>
            </div>
            <div class="card-body p-0 flex-grow-1 d-flex flex-column">
                <div class="table-responsive flex-grow-1" style="max-height: 780px; overflow-y: auto;">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light sticky-top" style="top: 0; z-index: 5;">
                            <tr>
                                <th>Sector Name</th>
                                <th class="text-center">Wardens</th>
                                <th class="text-center">Challans</th>
                                <th class="text-end">Fine Amount</th>
                                <th class="text-center" style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($report['by_sector'])): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No challans recorded for this date.</td></tr>
                            <?php else: ?>
                                <?php foreach ($report['by_sector'] as $sec): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark py-2.5"><?= htmlspecialchars($sec['sector_name']) ?></td>
                                        <td class="text-center"><?= number_format($sec['officer_count']) ?></td>
                                        <td class="text-center"><span class="badge bg-success rounded-pill px-3"><?= number_format($sec['total_challans']) ?></span></td>
                                        <td class="text-end fw-semibold">PKR <?= number_format($sec['total_amount'], 2) ?></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-success btn-sector-detail py-1 px-2 text-nowrap" 
                                                    data-sector-id="<?= $sec['sector_id'] ?>" 
                                                    data-sector-name="<?= htmlspecialchars($sec['sector_name']) ?>">
                                                <i class="bi bi-eye me-1"></i> Detailed View
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2 border-top">
                <div class="small text-muted">
                    Active Sectors: <strong><?= count($report['by_sector'] ?? []) ?></strong>
                </div>
                <div class="small text-muted fw-semibold">
                    Total Challans: <span class="badge bg-success rounded-pill px-2.5 me-2"><?= number_format(array_sum(array_column($report['by_sector'] ?? [], 'total_challans'))) ?></span>
                    Total Fine: <span class="text-success fw-bold">PKR <?= number_format(array_sum(array_column($report['by_sector'] ?? [], 'total_amount')), 2) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Officer Wise Breakdown Table -->
    <div class="col-lg-6 d-flex flex-column">
        <div class="card shadow-sm border-0 h-100 d-flex flex-column">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="card-title m-0 fs-6"><i class="bi bi-person-badge text-primary me-2"></i> Officer-Wise Aggregation</h5>
                    <span class="badge bg-light text-dark border" id="officerTotalBadge"><?= number_format($officersPaginated['total_records'] ?? 0) ?> Officers</span>
                </div>
                <div>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="officerSearchInput" class="form-control form-control-sm border-start-0" placeholder="Search officer name/belt..." style="max-width: 190px;">
                    </div>
                </div>
            </div>
            <div class="card-body p-0 flex-grow-1 d-flex flex-column">
                <div class="table-responsive flex-grow-1" style="max-height: 780px; overflow-y: auto;">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light sticky-top" style="top: 0; z-index: 5;">
                            <tr>
                                <th>Officer Name</th>
                                <th>Duty Sector</th>
                                <th class="text-center">Challans</th>
                                <th class="text-end">Fine Amount</th>
                                <th class="text-center" style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="officersTableBody">
                            <?php if (empty($officersPaginated['data'])): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No officer performance recorded for this date.</td></tr>
                            <?php else: ?>
                                <?php foreach ($officersPaginated['data'] as $off): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($off['officer_name']) ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($off['duty_sector_name']) ?></td>
                                        <td class="text-center"><span class="badge bg-primary rounded-pill px-3"><?= number_format($off['total_challans']) ?></span></td>
                                        <td class="text-end fw-semibold">PKR <?= number_format($off['total_amount'], 2) ?></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-officer-detail py-1 px-2 text-nowrap" 
                                                    data-officer-id="<?= $off['officer_id'] ?>" 
                                                    data-officer-name="<?= htmlspecialchars($off['officer_name']) ?>"
                                                    data-belt-no="<?= htmlspecialchars($off['belt_no']) ?>"
                                                    data-sector-name="<?= htmlspecialchars($off['duty_sector_name']) ?>">
                                                <i class="bi bi-eye me-1"></i> Detailed View
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2 border-top">
                <div class="small text-muted" id="officerPaginationInfo">
                    Page <?= $officersPaginated['page'] ?? 1 ?> of <?= $officersPaginated['total_pages'] ?? 1 ?> (<?= number_format($officersPaginated['total_records'] ?? 0) ?> Officers)
                </div>
                <nav aria-label="Officer Pagination">
                    <ul class="pagination pagination-sm m-0" id="officerPaginationList">
                        <!-- Populated by JS -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Sector Detailed View Modal -->
<div class="modal fade" id="sectorDetailModal" tabindex="-1" aria-labelledby="sectorDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fs-6 fw-bold" id="sectorDetailModalLabel">
                    <i class="bi bi-geo-alt me-2"></i> Sector Detailed View — <span id="sectorModalName"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded border flex-wrap gap-2">
                    <div>
                        <span class="small fw-bold text-secondary me-3"><i class="bi bi-calendar-event me-1"></i> Date: <?= date('d F Y', strtotime($date)) ?></span>
                        <span class="badge bg-success" id="sectorModalOfficerCount">0 Officers Active</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="#" id="sectorModalExportExcel" target="_blank" class="btn btn-sm btn-outline-success border bg-white shadow-sm fw-semibold">
                            <i class="bi bi-file-earmark-excel me-1"></i> Export XLSX
                        </a>
                        <a href="#" id="sectorModalExportPdf" target="_blank" class="btn btn-sm btn-outline-danger border bg-white shadow-sm fw-semibold">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 45px;" class="text-center">#</th>
                                <th>Officer Name</th>
                                <th class="text-center">Total Challans</th>
                                <th class="text-end">Fine Amount</th>
                                <th class="text-center" style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="sectorModalBody">
                            <!-- Dynamically filled -->
                        </tbody>
                        <tfoot class="table-light fw-bold" id="sectorModalFooter">
                            <!-- Dynamically filled -->
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Officer Detailed View Modal -->
<div class="modal fade" id="officerDetailModal" tabindex="-1" aria-labelledby="officerDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fs-6 fw-bold" id="officerDetailModalLabel">
                    <i class="bi bi-person-badge me-2"></i> Officer Detailed Performance — <span id="officerModalName"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <div class="p-2 bg-light rounded border">
                            <small class="text-muted d-block">Belt / Badge #</small>
                            <span class="fw-bold text-dark font-monospace" id="officerModalBelt"></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 bg-light rounded border">
                            <small class="text-muted d-block">Duty Sector</small>
                            <span class="fw-bold text-dark" id="officerModalSector"></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 bg-light rounded border">
                            <small class="text-muted d-block">Report Date</small>
                            <span class="fw-bold text-dark"><?= date('d F Y', strtotime($date)) ?></span>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold text-secondary mb-2 fs-6"><i class="bi bi-pie-chart me-1 text-primary"></i> Daily Challans Breakdown by Vehicle Category</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 45px;" class="text-center">#</th>
                                <th>Vehicle Type</th>
                                <th class="text-center">Challans Issued</th>
                                <th class="text-end">Fine Amount</th>
                            </tr>
                        </thead>
                        <tbody id="officerModalBody">
                            <!-- Dynamically filled via AJAX -->
                        </tbody>
                        <tfoot class="table-light fw-bold" id="officerModalFooter">
                            <!-- Dynamically filled via AJAX -->
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const officersBySector = <?= json_encode($report['officers_by_sector'] ?? []) ?>;
    const rawAppUrl = <?= json_encode($appConfig['app_url'] ?? '') ?>;
    const appUrl = (rawAppUrl || '').replace(/\/+$/, '');
    const reportDate = <?= json_encode($date) ?>;

    let currentOfficerPage = <?= (int)($officersPaginated['page'] ?? 1) ?>;
    let totalOfficerPages = <?= (int)($officersPaginated['total_pages'] ?? 1) ?>;
    let totalOfficerRecords = <?= (int)($officersPaginated['total_records'] ?? 0) ?>;
    let currentOfficerSearch = '';
    let searchDebounceTimer = null;

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function renderOfficerPaginationButtons(page, totalPages) {
        const listEl = document.getElementById('officerPaginationList');
        if (!listEl) return;

        let html = '';
        
        // Prev button
        const prevDisabled = page <= 1 ? 'disabled' : '';
        html += `<li class="page-item ${prevDisabled}"><a class="page-item-link page-link" href="#" data-page="${page - 1}">&laquo;</a></li>`;

        // Calculate page range (max 5 buttons)
        let startPage = Math.max(1, page - 2);
        let endPage = Math.min(totalPages, startPage + 4);
        if (endPage - startPage < 4) {
            startPage = Math.max(1, endPage - 4);
        }

        for (let p = startPage; p <= endPage; p++) {
            const active = p === page ? 'active' : '';
            html += `<li class="page-item ${active}"><a class="page-item-link page-link" href="#" data-page="${p}">${p}</a></li>`;
        }

        // Next button
        const nextDisabled = page >= totalPages ? 'disabled' : '';
        html += `<li class="page-item ${nextDisabled}"><a class="page-item-link page-link" href="#" data-page="${page + 1}">&raquo;</a></li>`;

        listEl.innerHTML = html;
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
        throw new Error("No JSON object found");
    }

    function loadOfficersAjax(page = 1, search = '') {
        const tbody = document.getElementById('officersTableBody');
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>Loading officers...</td></tr>`;
        }

        const queryUrl = `${appUrl}/reports/daily/officers-ajax?date=${reportDate}&page=${page}&limit=12&search=${encodeURIComponent(search)}`;

        fetch(queryUrl, {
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
                let res;
                try {
                    res = parseSafeJson(text);
                } catch (e) {
                    console.error("RAW SERVER RESPONSE:", text);
                    const snippet = text.replace(/<[^>]*>?/gm, '').trim().substring(0, 100);
                    throw new Error("Invalid response: " + (snippet || 'Non-JSON response'));
                }

                if (res.status === 'success') {
                    currentOfficerPage = res.page;
                    totalOfficerPages = res.total_pages;
                    totalOfficerRecords = res.total_records;

                    document.getElementById('officerTotalBadge').textContent = `${totalOfficerRecords.toLocaleString()} Officers`;
                    document.getElementById('officerPaginationInfo').textContent = `Page ${currentOfficerPage} of ${totalOfficerPages} (${totalOfficerRecords.toLocaleString()} Officers)`;

                    renderOfficerPaginationButtons(currentOfficerPage, totalOfficerPages);

                    if (!res.data || res.data.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-3">No officer performance recorded matching search.</td></tr>`;
                        return;
                    }

                    let rowsHtml = '';
                    res.data.forEach(off => {
                        const count = parseInt(off.total_challans) || 0;
                        const amt = parseFloat(off.total_amount) || 0;

                        rowsHtml += `
                            <tr>
                                <td class="fw-semibold text-dark">${escapeHtml(off.officer_name)}</td>
                                <td class="small text-muted">${escapeHtml(off.duty_sector_name || 'Unassigned')}</td>
                                <td class="text-center"><span class="badge bg-primary rounded-pill px-3">${count.toLocaleString()}</span></td>
                                <td class="text-end fw-semibold">PKR ${amt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-officer-detail py-1 px-2 text-nowrap" 
                                            data-officer-id="${off.officer_id}" 
                                            data-officer-name="${escapeHtml(off.officer_name)}"
                                            data-belt-no="${escapeHtml(off.belt_no || '')}"
                                            data-sector-name="${escapeHtml(off.duty_sector_name || '')}">
                                        <i class="bi bi-eye me-1"></i> Detailed View
                                    </button>
                                </td>
                            </tr>
                        `;
                    });

                    tbody.innerHTML = rowsHtml;
                } else {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-3">${escapeHtml(res.message || 'Error loading officers data.')}</td></tr>`;
                }
            })
            .catch(err => {
                console.error("Daily Officers AJAX Error:", err);
                if (tbody) {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-3">Failed to fetch data from server (${escapeHtml(err.message)}).</td></tr>`;
                }
            });
    }

    // Initial render of pagination buttons
    renderOfficerPaginationButtons(currentOfficerPage, totalOfficerPages);

    // Search Input Event Listener
    const searchInput = document.getElementById('officerSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            clearTimeout(searchDebounceTimer);
            currentOfficerSearch = e.target.value.trim();
            searchDebounceTimer = setTimeout(() => {
                loadOfficersAjax(1, currentOfficerSearch);
            }, 300);
        });
    }

    // Pagination Links Handler
    const paginationList = document.getElementById('officerPaginationList');
    if (paginationList) {
        paginationList.addEventListener('click', function(e) {
            e.preventDefault();
            const link = e.target.closest('.page-item-link');
            if (link) {
                const targetPage = parseInt(link.getAttribute('data-page'));
                if (targetPage >= 1 && targetPage <= totalOfficerPages && targetPage !== currentOfficerPage) {
                    loadOfficersAjax(targetPage, currentOfficerSearch);
                }
            }
        });
    }

    // Sector & Officer Detail Modal Click Listeners
    document.addEventListener('click', function(e) {
        const sectorBtn = e.target.closest('.btn-sector-detail');
        if (sectorBtn) {
            const sectorId = sectorBtn.getAttribute('data-sector-id');
            const sectorName = sectorBtn.getAttribute('data-sector-name');
            const officers = officersBySector[sectorId] || [];

            document.getElementById('sectorModalName').textContent = sectorName;
            document.getElementById('sectorModalOfficerCount').textContent = officers.length + ' Officers Active';

            // Set Export Links
            const excelLink = document.getElementById('sectorModalExportExcel');
            const pdfLink = document.getElementById('sectorModalExportPdf');
            if (excelLink) {
                excelLink.href = `${appUrl}/export/excel/sector-detail?sector_id=${sectorId}&date=${reportDate}`;
            }
            if (pdfLink) {
                pdfLink.href = `${appUrl}/export/pdf/sector-detail?sector_id=${sectorId}&date=${reportDate}`;
            }

            let tbodyHtml = '';
            let totChallans = 0;
            let totAmount = 0;

            if (officers.length === 0) {
                tbodyHtml = '<tr><td colspan="5" class="text-center text-muted py-3">No officer performance recorded for this sector on selected date.</td></tr>';
            } else {
                officers.forEach((off, idx) => {
                    const count = parseInt(off.total_challans) || 0;
                    const amt = parseFloat(off.total_amount) || 0;
                    totChallans += count;
                    totAmount += amt;

                    tbodyHtml += `
                        <tr>
                            <td class="text-center text-muted small">${idx + 1}</td>
                            <td class="fw-semibold text-dark">${escapeHtml(off.officer_name)}</td>
                            <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1">${count.toLocaleString()}</span></td>
                            <td class="text-end fw-semibold">PKR ${amt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-officer-detail py-1 px-2 text-nowrap" 
                                        data-officer-id="${off.officer_id}" 
                                        data-officer-name="${escapeHtml(off.officer_name)}"
                                        data-belt-no="${escapeHtml(off.belt_no || '')}"
                                        data-sector-name="${escapeHtml(sectorName)}">
                                    <i class="bi bi-eye me-1"></i> Detailed View
                                </button>
                            </td>
                        </tr>
                    `;
                });
            }

            document.getElementById('sectorModalBody').innerHTML = tbodyHtml;
            document.getElementById('sectorModalFooter').innerHTML = `
                <tr>
                    <td colspan="2" class="text-end fw-bold">Total Sector Figures:</td>
                    <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1">${totChallans.toLocaleString()}</span></td>
                    <td class="text-end text-success fw-bold">PKR ${totAmount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                    <td></td>
                </tr>
            `;

            const modal = new bootstrap.Modal(document.getElementById('sectorDetailModal'));
            modal.show();
        }

        const officerBtn = e.target.closest('.btn-officer-detail');
        if (officerBtn) {
            // If opened from inside Sector modal, hide sector modal first
            const sectorModalEl = document.getElementById('sectorDetailModal');
            const sectorModalInstance = bootstrap.Modal.getInstance(sectorModalEl);
            if (sectorModalInstance) {
                sectorModalInstance.hide();
            }

            const officerId = officerBtn.getAttribute('data-officer-id');
            const officerName = officerBtn.getAttribute('data-officer-name');
            const beltNo = officerBtn.getAttribute('data-belt-no');
            const sectorName = officerBtn.getAttribute('data-sector-name');

            document.getElementById('officerModalName').textContent = officerName;
            document.getElementById('officerModalBelt').textContent = beltNo || 'N/A';
            document.getElementById('officerModalSector').textContent = sectorName || 'N/A';
            document.getElementById('officerModalBody').innerHTML = `<tr><td colspan="4" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>Loading vehicle breakdown...</td></tr>`;
            document.getElementById('officerModalFooter').innerHTML = '';

            const modalEl = document.getElementById('officerDetailModal');
            let officerModal = bootstrap.Modal.getInstance(modalEl);
            if (!officerModal) {
                officerModal = new bootstrap.Modal(modalEl);
            }
            officerModal.show();

            // Fetch vehicle category breakdown via AJAX on-demand
            fetch(`${appUrl}/reports/daily/officer-detail-ajax?officer_id=${officerId}&date=${reportDate}`, {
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
                    let res;
                    try {
                        res = parseSafeJson(text);
                    } catch (e) {
                        console.error("RAW OFFICER DETAIL RESPONSE:", text);
                        const snippet = text.replace(/<[^>]*>?/gm, '').trim().substring(0, 100);
                        throw new Error("Invalid response: " + (snippet || 'Non-JSON response'));
                    }

                    if (res.status === 'success' && res.vehicles) {
                        let tbodyHtml = '';
                        let totChallans = 0;
                        let totAmount = 0;

                        if (res.vehicles.length === 0) {
                            tbodyHtml = '<tr><td colspan="4" class="text-center text-muted py-3">No vehicle breakdown figures recorded for this officer on selected date.</td></tr>';
                        } else {
                            res.vehicles.forEach((veh, idx) => {
                                const count = parseInt(veh.total_challans) || 0;
                                const amt = parseFloat(veh.total_amount) || 0;
                                totChallans += count;
                                totAmount += amt;

                                tbodyHtml += `
                                    <tr>
                                        <td class="text-center text-muted small">${idx + 1}</td>
                                        <td class="fw-semibold text-dark">${escapeHtml(veh.vehicle_type)}</td>
                                        <td class="text-center"><span class="badge bg-primary rounded-pill px-3 py-1">${count.toLocaleString()}</span></td>
                                        <td class="text-end fw-semibold">PKR ${amt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                    </tr>
                                `;
                            });
                        }

                        document.getElementById('officerModalBody').innerHTML = tbodyHtml;
                        document.getElementById('officerModalFooter').innerHTML = `
                            <tr>
                                <td colspan="2" class="text-end fw-bold">Daily Officer Grand Total:</td>
                                <td class="text-center"><span class="badge bg-primary rounded-pill px-3 py-1">${totChallans.toLocaleString()}</span></td>
                                <td class="text-end text-primary fw-bold">PKR ${totAmount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            </tr>
                        `;
                    } else {
                        document.getElementById('officerModalBody').innerHTML = `<tr><td colspan="4" class="text-center text-danger py-3">${escapeHtml(res.message || 'Failed to load officer details.')}</td></tr>`;
                    }
                })
                .catch(err => {
                    console.error("Officer Detail AJAX Error:", err);
                    document.getElementById('officerModalBody').innerHTML = `<tr><td colspan="4" class="text-center text-danger py-3">Server error fetching officer breakdown (${escapeHtml(err.message)}).</td></tr>`;
                });
        }
    });
});
</script>

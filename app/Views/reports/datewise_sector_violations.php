<style>
.date-display-badge,
.date-display-badge:hover {
    background-color: #f8fafc !important;
    color: #0d6efd !important;
    border-color: #b6d4fe !important;
}
.date-display-badge .text-dark,
.date-display-badge:hover .text-dark {
    color: #1e293b !important;
}
</style>
<?php
// app/Views/reports/datewise_sector_violations.php

$summary = $report['summary'] ?? [
    'total_records' => 0,
    'grand_total_psid' => 0,
    'grand_mapped_with' => 0,
    'grand_mapped_without' => 0,
];

$pageRows = $pageRows ?? [];
$uniqueDates = $uniqueDates ?? [];
$currentPage = $currentPage ?? 1;
$totalPages = $totalPages ?? 1;
$currentDate = $currentDate ?? ($dateFrom ?? date('Y-m-d'));
$isSectorDatewise = ($viewMode ?? '') === 'sector_datewise';

$exportQueryParams = [
    'date_from' => $dateFrom ?? '',
    'date_to' => $dateTo ?? '',
    'circle_id' => !empty($selectedCircleIds) ? $selectedCircleIds[0] : '',
    'sector_id' => !empty($selectedSectorIds) ? $selectedSectorIds[0] : '',
    'search' => $search ?? '',
];
$exportQuery = http_build_query($exportQueryParams);

function buildPaginationUrl($page, $queryParams, $appUrl) {
    $params = array_merge($queryParams, ['page' => $page]);
    return $appUrl . '/reports/datewise-sector-violations?' . http_build_query($params);
}
?>

<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Datewise Sector Violation Mapping Report</h1>
        <p class="text-muted small m-0">Daily breakdown of PSID counts mapped with & without official violation codes per sector</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary shadow-sm" onclick="window.print()" title="Print Current View">
            <i class="bi bi-printer-fill me-1"></i> Print
        </button>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/datewise-sector-violations?<?= $exportQuery ?>" class="btn btn-sm btn-outline-danger shadow-sm" target="_blank">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/excel/datewise-sector-violations?<?= $exportQuery ?>" class="btn btn-sm btn-outline-success shadow-sm" target="_blank">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
        </a>
    </div>
</div>

<!-- Filter Section -->
<div class="card shadow-sm border-0 mb-4 rounded-3">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0 fs-6 fw-bold text-dark"><i class="bi bi-funnel text-primary me-2"></i> Report Filters</h5>
    </div>
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/datewise-sector-violations" method="GET" class="row g-3 align-items-end" id="datewiseFilterForm">
            
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">From Date:</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$dateFrom) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">To Date:</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$dateTo) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Circle Jurisdiction:</label>
                <select name="circle_id" class="form-select form-select-sm" id="circleSelect">
                    <option value="">-- All Circles --</option>
                    <?php foreach ($allCircles as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (!empty($selectedCircleIds) && in_array((int)$c['id'], array_map('intval', (array)$selectedCircleIds))) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['circle_name'] ?? $c['name'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Sector:</label>
                <select name="sector_id" class="form-select form-select-sm" id="sectorSelect">
                    <option value="">-- All Sectors --</option>
                    <?php foreach ($allSectors as $s): ?>
                        <option value="<?= $s['id'] ?>" 
                                data-circle-id="<?= htmlspecialchars((string)($s['circle_id'] ?? '')) ?>"
                                <?= (!empty($selectedSectorIds) && in_array((int)$s['id'], array_map('intval', (array)$selectedSectorIds))) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(($s['sector_code'] ? '[' . $s['sector_code'] . '] ' : '') . ($s['sector_name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100 shadow-sm">
                    <i class="bi bi-search me-1"></i> Apply Filter
                </button>
                <a href="<?= $appConfig['app_url'] ?>/reports/datewise-sector-violations" class="btn btn-sm btn-light border" title="Reset Filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>

            <div class="col-12 mt-2">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control form-control-sm border-start-0 ps-0" placeholder="Filter table records by Sector Name, Code, or Circle..." value="<?= htmlspecialchars((string)$search) ?>" id="tableSearchInput">
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Report Table Card -->
<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <?php if ($isSectorDatewise): ?>
                <h5 class="card-title m-0 fs-6 fw-bold text-dark">
                    <i class="bi bi-calendar3-range text-success me-2"></i> Date-wise Breakdown for <?= htmlspecialchars($selectedSector['sector_name'] ?? 'Selected Sector') ?>
                </h5>
                <div class="mt-2 d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-white text-primary border border-primary-subtle px-3 py-2 fs-6 fw-bold shadow-sm date-display-badge">
                        <i class="bi bi-geo-alt-fill me-1 text-primary"></i>Sector: <span class="text-dark fw-bolder"><?= htmlspecialchars($selectedSector['sector_name'] ?? 'Selected Sector') ?></span>
                        <?php if (!empty($selectedSector['sector_code'])): ?>
                            <span class="badge bg-primary-subtle text-primary border ms-1">[<?= htmlspecialchars($selectedSector['sector_code']) ?>]</span>
                        <?php endif; ?>
                    </span>
                    <span class="badge bg-light text-dark border px-3 py-2 small">
                        <i class="bi bi-calendar3 me-1 text-success"></i>Date Range: <strong><?= date('d-M-Y', strtotime($dateFrom)) ?></strong> to <strong><?= date('d-M-Y', strtotime($dateTo)) ?></strong>
                    </span>
                    <?php if (!empty($selectedCircle['circle_name'])): ?>
                        <span class="badge bg-light text-dark border px-3 py-2 small">
                            <i class="bi bi-compass me-1 text-secondary"></i>Circle: <strong><?= htmlspecialchars($selectedCircle['circle_name']) ?></strong>
                        </span>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <h5 class="card-title m-0 fs-6 fw-bold text-dark">
                    <i class="bi bi-table text-success me-2"></i> Datewise Sector Details Data Breakdown
                </h5>
                <?php if (!empty($currentDate)): ?>
                    <div class="mt-2">
                        <span class="badge bg-white text-primary border border-primary-subtle px-3 py-2 fs-6 fw-bold shadow-sm date-display-badge">
                            <i class="bi bi-calendar-check me-2 text-primary"></i>Date: <span class="text-dark fw-bolder"><?= date('d-M-Y', strtotime($currentDate)) ?></span>
                        </span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($isSectorDatewise): ?>
                <span class="badge bg-success rounded-pill px-3 py-2 fs-6"><i class="bi bi-calendar-check me-1"></i><?= count($pageRows) ?> Date(s) Recorded</span>
                <span class="badge bg-primary rounded-pill px-3 py-2">Single Page View</span>
            <?php else: ?>
                <span class="badge bg-secondary rounded-pill px-3 py-2"><?= count($pageRows) ?> Sector(s) Found</span>
                <?php if ($totalPages > 1): ?>
                    <span class="badge bg-primary rounded-pill px-3 py-2">Page <?= $currentPage ?> of <?= $totalPages ?></span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap" id="datewiseReportTable">
                <thead class="table-light border-bottom">
                    <tr>
                        <th class="ps-3 py-3" style="min-width: 250px;">
                            <?php if ($isSectorDatewise): ?>
                                <i class="bi bi-calendar-date text-primary me-1"></i> Challan Date (Day)
                            <?php else: ?>
                                <i class="bi bi-geo-alt text-primary me-1"></i> Sector / Circle Name
                            <?php endif; ?>
                        </th>
                        <th class="text-center py-3" style="width: 200px;">
                            <i class="bi bi-receipt text-primary me-1"></i> Total PSIDs
                        </th>
                        <th class="text-center text-success py-3" style="width: 220px;">
                            <i class="bi bi-check-circle-fill text-success me-1"></i> Mapped PSIDs
                        </th>
                        <th class="text-center text-danger py-3" style="width: 220px;">
                            <i class="bi bi-x-circle-fill text-danger me-1"></i> Non Mapped PSIDs
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pageRows)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                No datewise records found matching the selected filters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pageRows as $r): ?>
                            <tr>
                                <td class="ps-3 py-3">
                                    <?php if ($isSectorDatewise): ?>
                                        <div class="fs-6 fw-bold text-dark mb-1">
                                            <i class="bi bi-calendar-event text-primary me-1"></i><?= date('d-M-Y', strtotime($r['challan_date'])) ?>
                                            <span class="badge bg-light text-secondary border ms-1 fw-semibold"><?= date('l', strtotime($r['challan_date'])) ?></span>
                                        </div>
                                        <div class="small fw-semibold" style="color: #94a3b8 !important; font-size: 0.78rem; letter-spacing: 0.3px;">
                                            <i class="bi bi-geo-alt me-1" style="opacity: 0.6;"></i><?= htmlspecialchars($r['sector_name'] ?? 'N/A') ?>
                                            <?php if (!empty($r['circle_name'])): ?>
                                                <span class="ms-1" style="opacity: 0.75;">(<?= htmlspecialchars($r['circle_name']) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="fs-6 fw-bold text-dark mb-1">
                                            <?= htmlspecialchars($r['sector_name'] ?? 'N/A') ?>
                                        </div>
                                        <div class="small fw-semibold" style="color: #94a3b8 !important; font-size: 0.78rem; letter-spacing: 0.3px;">
                                            <i class="bi bi-geo-alt me-1" style="opacity: 0.6;"></i><?= htmlspecialchars($r['circle_name'] ?? 'N/A') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge bg-primary text-white fw-bold fs-6 px-3 py-2 shadow-sm">
                                        <?= number_format($r['total_psid']) ?>
                                    </span>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge bg-success text-white fw-bold fs-6 px-3 py-2 shadow-sm">
                                        <i class="bi bi-check-circle-fill me-1"></i> <?= number_format($r['mapped_with_violation']) ?>
                                    </span>
                                    <?php if ($r['total_psid'] > 0): ?>
                                        <small class="d-block text-success fw-bold mt-1" style="font-size: 0.75rem;"><?= $r['mapped_percentage'] ?>%</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge bg-danger text-white fw-bold fs-6 px-3 py-2 shadow-sm">
                                        <i class="bi bi-x-circle-fill me-1"></i> <?= number_format($r['mapped_without_violation']) ?>
                                    </span>
                                    <?php if ($r['total_psid'] > 0): ?>
                                        <small class="d-block text-danger fw-bold mt-1" style="font-size: 0.75rem;"><?= $r['unmapped_percentage'] ?>%</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($pageRows)): ?>
                <tfoot class="border-top border-3 border-secondary" style="background-color: #f8fafc;">
                    <tr>
                        <th class="ps-3 py-3 fs-6 text-dark fw-bolder">
                            <i class="bi bi-calculator-fill text-primary me-2"></i>
                            <?php if ($isSectorDatewise): ?>
                                TOTAL (Across <?= count($pageRows) ?> Days for <?= htmlspecialchars($selectedSector['sector_name'] ?? 'Sector') ?>)
                            <?php else: ?>
                                TOTAL (For <?= date('d-M-Y', strtotime($currentDate)) ?>)
                            <?php endif; ?>
                        </th>
                        <th class="text-center align-middle">
                            <span class="badge bg-primary text-white fw-bold fs-6 px-3 py-2 shadow-sm">
                                <?= number_format($pageTotalPsid) ?>
                            </span>
                        </th>
                        <th class="text-center align-middle">
                            <span class="badge bg-success text-white fw-bold fs-6 px-3 py-2 shadow-sm">
                                <i class="bi bi-check-circle-fill me-1"></i> <?= number_format($pageMappedWith) ?>
                            </span>
                            <?php if ($pageTotalPsid > 0): ?>
                                <small class="d-block text-success fw-bold mt-1" style="font-size: 0.75rem;"><?= round(($pageMappedWith / $pageTotalPsid) * 100, 1) ?>%</small>
                            <?php endif; ?>
                        </th>
                        <th class="text-center align-middle">
                            <span class="badge bg-danger text-white fw-bold fs-6 px-3 py-2 shadow-sm">
                                <i class="bi bi-x-circle-fill me-1"></i> <?= number_format($pageMappedWithout) ?>
                            </span>
                            <?php if ($pageTotalPsid > 0): ?>
                                <small class="d-block text-danger fw-bold mt-1" style="font-size: 0.75rem;"><?= round(($pageMappedWithout / $pageTotalPsid) * 100, 1) ?>%</small>
                            <?php endif; ?>
                        </th>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <!-- Pagination Controls (Only when not in single-page sector datewise mode) -->
    <?php if ($totalPages > 1 && !$isSectorDatewise): ?>
    <div class="card-footer bg-white py-3 border-top">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-muted small">
                Showing Date Page <strong><?= $currentPage ?></strong> of <strong><?= $totalPages ?></strong> (Total <?= count($uniqueDates) ?> Date(s))
            </div>
            <nav aria-label="Date Report Pagination">
                <ul class="pagination pagination-sm mb-0">
                    <!-- Previous Button -->
                    <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= buildPaginationUrl(max(1, $currentPage - 1), $exportQueryParams, $appConfig['app_url']) ?>">
                            <i class="bi bi-chevron-left me-1"></i> Previous Date
                        </a>
                    </li>
                    
                    <!-- Page Numbers -->
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php 
                        if ($p == 1 || $p == $totalPages || abs($p - $currentPage) <= 2): 
                            $dateStr = isset($uniqueDates[$p - 1]) ? date('d-M', strtotime($uniqueDates[$p - 1])) : "Page $p";
                        ?>
                            <li class="page-item <?= ($p == $currentPage) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= buildPaginationUrl($p, $exportQueryParams, $appConfig['app_url']) ?>" title="<?= isset($uniqueDates[$p - 1]) ? date('d-M-Y', strtotime($uniqueDates[$p - 1])) : '' ?>">
                                    <?= $p ?> (<?= $dateStr ?>)
                                </a>
                            </li>
                        <?php elseif (abs($p - $currentPage) == 3): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <!-- Next Button -->
                    <li class="page-item <?= ($currentPage >= $totalPages) ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= buildPaginationUrl(min($totalPages, $currentPage + 1), $exportQueryParams, $appConfig['app_url']) ?>">
                            Next Date <i class="bi bi-chevron-right ms-1"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Precise Circle -> Sector Dropdown Filter
    const circleSelect = document.getElementById('circleSelect');
    const sectorSelect = document.getElementById('sectorSelect');

    if (circleSelect && sectorSelect) {
        const sectorOptions = Array.from(sectorSelect.querySelectorAll('option'));

        function updateSectorOptions() {
            const selectedCircleId = circleSelect.value;
            let currentSectorValid = false;

            sectorOptions.forEach(opt => {
                if (!opt.value) {
                    // Always show "-- All Sectors --"
                    opt.hidden = false;
                    opt.disabled = false;
                    opt.style.display = '';
                    return;
                }

                const circleId = opt.getAttribute('data-circle-id');
                if (!selectedCircleId || circleId === selectedCircleId) {
                    opt.hidden = false;
                    opt.disabled = false;
                    opt.style.display = '';
                    if (opt.selected) {
                        currentSectorValid = true;
                    }
                } else {
                    opt.hidden = true;
                    opt.disabled = true;
                    opt.style.display = 'none';
                    if (opt.selected) {
                        opt.selected = false;
                    }
                }
            });

            if (!currentSectorValid && sectorSelect.value !== '') {
                sectorSelect.value = '';
            }
        }

        circleSelect.addEventListener('change', updateSectorOptions);
        updateSectorOptions(); // Run on initial load
    }

    // 2. Client-side Search Input Filter
    const searchInput = document.getElementById('tableSearchInput');
    const table = document.getElementById('datewiseReportTable');
    if (searchInput && table) {
        searchInput.addEventListener('keyup', function() {
            const term = this.value.toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                if (row.cells.length < 2) return; // Skip empty row message
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
});
</script>
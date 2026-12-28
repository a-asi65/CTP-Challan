<?php
// app/Views/dashboard/index.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Executive Performance Dashboard</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb m-0 small text-muted">
                <li class="breadcrumb-item"><a href="<?= $appConfig['app_url'] ?>/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Executive Dashboard</li>
            </ol>
        </nav>
    </div>
</div>

<!-- Dashboard Filter Bar Custom Style (Scoped to search block only) -->
<style>
.dashboard-search-card {
    background-color: #f4f8f5 !important;
    border: 1px solid #cbdfe2 !important;
    border-radius: 10px;
    transition: all 0.2s ease !important;
}
.dashboard-search-card .form-label {
    color: #2c5234 !important;
    font-weight: 600;
    transition: all 0.2s ease !important;
}
.dashboard-search-card .form-label i {
    color: #2c5234 !important;
    transition: all 0.2s ease !important;
}
.dashboard-search-card .form-control,
.dashboard-search-card .form-select {
    background-color: #ffffff !important;
    border-color: #cbdfe2 !important;
    color: #2c5234 !important;
    transition: all 0.2s ease !important;
}
.dashboard-search-card .form-control:focus,
.dashboard-search-card .form-select:focus {
    border-color: #166534 !important;
    box-shadow: 0 0 0 3px rgba(22, 101, 52, 0.18) !important;
    outline: 0 !important;
}
.dashboard-search-card .btn-dashboard-primary {
    background-color: #166534 !important;
    border-color: #166534 !important;
    color: #ffffff !important;
    font-weight: 600;
    transition: all 0.2s ease !important;
}
.dashboard-search-card .btn-dashboard-primary:hover,
.dashboard-search-card .btn-dashboard-primary:focus {
    background-color: #14532d !important;
    border-color: #14532d !important;
    color: #ffffff !important;
    box-shadow: 0 0 0 3px rgba(22, 101, 52, 0.25) !important;
}
.dashboard-search-card .btn-dashboard-reset {
    background-color: #ffffff !important;
    border: 1px solid #cbdfe2 !important;
    color: #2c5234 !important;
    transition: all 0.2s ease !important;
}
.dashboard-search-card .btn-dashboard-reset:hover,
.dashboard-search-card .btn-dashboard-reset:focus {
    background-color: #e8f0ea !important;
    color: #166534 !important;
    border-color: #166534 !important;
    box-shadow: 0 0 0 3px rgba(22, 101, 52, 0.15) !important;
}
</style>

<!-- Dashboard Filter Bar Card -->
<div class="card dashboard-search-card shadow-sm mb-4">
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/dashboard" method="GET" class="row g-2 align-items-end m-0">
            <div class="col-md-3">
                <label class="form-label small mb-1"><i class="bi bi-geo-alt me-1"></i> Filter Sector:</label>
                <select name="sector_id" class="form-select form-select-sm">
                    <option value="">-- All Duty Sectors --</option>
                    <?php foreach ($allSectors as $sec): ?>
                        <option value="<?= $sec['id'] ?>" <?= ($filters['sector_id'] ?? '') == $sec['id'] ? 'selected' : '' ?>>
                            [<?= htmlspecialchars($sec['sector_code']) ?>] <?= htmlspecialchars($sec['sector_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1"><i class="bi bi-calendar-event me-1"></i> From Date:</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1"><i class="bi bi-calendar-event me-1"></i> To Date:</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2 mt-2 mt-md-0">
                <button type="submit" class="btn btn-sm btn-dashboard-primary w-100">
                    <i class="bi bi-funnel me-1"></i> Apply Filters
                </button>
                <?php if (!empty($filters)): ?>
                    <a href="<?= $appConfig['app_url'] ?>/dashboard" class="btn btn-sm btn-dashboard-reset" title="Reset Filters">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- KPI Cards Row -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 border-start border-4 border-success h-100 py-2 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Yesterday's Challans</div>
                        <div class="h3 mb-0 font-weight-bold text-gray-800"><?= number_format($summary['kpis']['yesterday_challans']) ?></div>
                        <small class="text-muted">PKR <?= number_format($summary['kpis']['yesterday_amount'], 2) ?></small>
                    </div>
                    <div class="bg-light-success p-3 rounded-circle text-success">
                        <i class="bi bi-ticket-perforated fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card border-0 border-start border-4 border-primary h-100 py-2 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">This Month Total</div>
                        <div class="h3 mb-0 font-weight-bold text-gray-800"><?= number_format($summary['kpis']['month_challans']) ?></div>
                        <small class="text-muted">PKR <?= number_format($summary['kpis']['month_amount'], 2) ?></small>
                    </div>
                    <div class="bg-light-primary p-3 rounded-circle text-primary">
                        <i class="bi bi-calendar-check fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card border-0 border-start border-4 border-warning h-100 py-2 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Active Wardens</div>
                        <div class="h3 mb-0 font-weight-bold text-gray-800"><?= number_format($summary['kpis']['active_officers']) ?></div>
                        <small class="text-muted">Active in Duty Sectors</small>
                    </div>
                    <div class="bg-light-warning p-3 rounded-circle text-warning">
                        <i class="bi bi-person-badge fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card border-0 border-start border-4 border-info h-100 py-2 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total of the Year</div>
                        <div class="h3 mb-0 font-weight-bold text-gray-800"><?= number_format($summary['kpis']['year_challans']) ?></div>
                        <small class="text-muted">PKR <?= number_format($summary['kpis']['year_amount'], 2) ?></small>
                    </div>
                    <div class="bg-light-info p-3 rounded-circle text-info">
                        <i class="bi bi-database fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0 fs-6"><i class="bi bi-graph-up text-success me-2"></i> Date-Wise Challan Volume Trend</h5>
                <?php
                if (!empty($filters['date_from'])) {
                    $trendBadgeTitle = date('F Y', strtotime($filters['date_from']));
                } elseif (!empty($filters['date_to'])) {
                    $trendBadgeTitle = date('F Y', strtotime($filters['date_to']));
                } else {
                    $trendBadgeTitle = date('F Y');
                }
                ?>
            </div>
            <div class="card-body p-3">
                <canvas id="trendChart" style="max-height: 300px;"></canvas>
                <div class="text-center mt-2">
                    <span class="badge bg-success-subtle text-success border border-success px-3 py-2">
                        <i class="bi bi-calendar-check me-1"></i> <?= htmlspecialchars($trendBadgeTitle) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0 fs-6"><i class="bi bi-pie-chart text-primary me-2"></i> Vehicle Type Distribution</h5>
            </div>
            <div class="card-body p-3 d-flex align-items-center justify-content-center">
                <canvas id="vehicleChart" style="max-height: 260px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Top Performers & Recent Batches Row -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100 border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title m-0 fs-6 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-shaded text-success"></i> Top 10 Performing Sector Incharges
                    <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace ms-1" id="inchargePeriodBadge">
                        <?= !empty($filters['date_from']) ? date('d M Y', strtotime($filters['date_from'])) . ' — ' . date('d M Y', strtotime($filters['date_to'] ?? date('Y-m-d'))) : 'Current Month (' . date('M Y') . ')' ?>
                    </span>
                </h5>
                <a href="<?= $appConfig['app_url'] ?>/reports/incharges" class="btn btn-sm btn-link text-success p-0 text-decoration-none">Full Ranking <i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="text-center" style="width: 50px;">Rank</th>
                                <th>Incharge Officer Name</th>
                                <th>Assigned Sector</th>
                                <th class="text-center">Total Challans</th>
                                <th class="text-end">Fine PKR</th>
                                <th class="text-center" style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="topInchargesBody">
                            <?php if (empty($topIncharges)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-info-circle fs-5 d-block mb-1 text-secondary"></i>
                                        No sector incharge performance data available for the selected filters.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($topIncharges as $idx => $inc): ?>
                                    <tr>
                                        <td class="text-center">
                                            <?php if ($idx === 0): ?>
                                                <span class="badge bg-warning text-dark rounded-circle px-2 py-1"><i class="bi bi-award-fill"></i> 1</span>
                                            <?php elseif ($idx === 1): ?>
                                                <span class="badge bg-secondary text-white rounded-circle px-2 py-1">2</span>
                                            <?php elseif ($idx === 2): ?>
                                                <span class="badge bg-danger-subtle text-danger rounded-circle px-2 py-1">3</span>
                                            <?php else: ?>
                                                <span class="fw-bold text-muted"><?= $idx + 1 ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($inc['officer_name'] ?? 'Vacant') ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($inc['sector_name'] ?? '-') ?></td>
                                        <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1"><?= number_format($inc['total_challans'] ?? 0) ?></span></td>
                                        <td class="text-end fw-semibold">PKR <?= number_format($inc['total_fine'] ?? 0, 2) ?></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-success btn-officer-detail py-1 px-2 text-nowrap"
                                                    data-officer-id="<?= $inc['officer_id'] ?? '' ?>"
                                                    data-officer-name="<?= htmlspecialchars($inc['officer_name'] ?? '') ?>"
                                                    data-belt-no="<?= htmlspecialchars($inc['belt_no'] ?? '') ?>"
                                                    data-sector-name="<?= htmlspecialchars($inc['sector_name'] ?? '') ?>">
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
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm h-100 border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0 fs-6"><i class="bi bi-car-front text-info me-2"></i> Vehicle Category Breakdown</h5>
                <span class="badge bg-light text-dark border">High to Low</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="text-center" style="width: 45px;">#</th>
                                <th>Vehicle Type</th>
                                <th class="text-center">Total Challans</th>
                                <th class="text-end">Fine PKR</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($summary['vehicle_distribution'])): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-info-circle fs-5 d-block mb-1 text-secondary"></i>
                                        No vehicle breakdown data available.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($summary['vehicle_distribution'] as $idx => $veh): ?>
                                    <tr>
                                        <td class="text-center fw-bold text-muted small"><?= $idx + 1 ?></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($veh['vehicle_type']) ?></td>
                                        <td class="text-center"><span class="badge bg-info rounded-pill px-3 py-1"><?= number_format($veh['total_challans']) ?></span></td>
                                        <td class="text-end fw-semibold">PKR <?= number_format($veh['total_amount'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Top 5 Performing Traffic Officers (Other than Sector Incharges) Card Row -->
<div class="row g-3 mt-1 mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title m-0 fs-6 fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
                    <span><i class="bi bi-person-badge text-primary me-2"></i> Top 5 Performing Traffic Officers (Other than Sector Incharges)</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace ms-1" id="nonInchargePeriodBadge">
                        <?= !empty($filters['date_from']) ? date('d M Y', strtotime($filters['date_from'])) . ' — ' . date('d M Y', strtotime($filters['date_to'] ?? date('Y-m-d'))) : 'Current Month (' . date('M Y') . ')' ?>
                    </span>
                </h5>
                <a href="<?= $appConfig['app_url'] ?>/reports/officers" class="btn btn-sm btn-outline-primary">
                    View Full Officers Report <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 50px;">Rank</th>
                                <th>Officer Name</th>
                                <th>Duty Sector</th>
                                <th class="text-center">Total Challans Issued</th>
                                <th class="text-end">Total Fine Amount (PKR)</th>
                                <th class="text-center" style="width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="topNonInchargeOfficersBody">
                            <?php if (empty($topOfficersNonIncharge)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-info-circle fs-5 d-block mb-1 text-secondary"></i>
                                        No non-incharge officer performance data available for selected filters.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($topOfficersNonIncharge as $idx => $off): ?>
                                    <tr>
                                        <td class="text-center">
                                            <?php if ($idx === 0): ?>
                                                <span class="badge bg-warning text-dark rounded-circle px-2 py-1"><i class="bi bi-award-fill"></i> 1</span>
                                            <?php elseif ($idx === 1): ?>
                                                <span class="badge bg-secondary text-white rounded-circle px-2 py-1">2</span>
                                            <?php elseif ($idx === 2): ?>
                                                <span class="badge bg-danger-subtle text-danger rounded-circle px-2 py-1">3</span>
                                            <?php else: ?>
                                                <span class="fw-bold text-muted"><?= $idx + 1 ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($off['officer_name']) ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($off['sector_name']) ?></td>
                                        <td class="text-center"><span class="badge bg-primary rounded-pill px-3 py-1"><?= number_format($off['total_challans']) ?></span></td>
                                        <td class="text-end fw-semibold text-primary">PKR <?= number_format($off['total_amount'], 2) ?></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-officer-detail py-1 px-2 text-nowrap"
                                                    data-officer-id="<?= $off['officer_id'] ?>"
                                                    data-officer-name="<?= htmlspecialchars($off['officer_name']) ?>"
                                                    data-belt-no="<?= htmlspecialchars($off['badge_number']) ?>"
                                                    data-sector-name="<?= htmlspecialchars($off['sector_name']) ?>">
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
        </div>
    </div>
</div>

<!-- Modal: Officer Detailed Vehicle Category Breakdown & Matrix Modal -->
<div class="modal fade" id="officerDetailModal" tabindex="-1" aria-labelledby="officerDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fs-6 fw-bold" id="officerDetailModalLabel">
                    <i class="bi bi-person-badge me-2"></i> Officer Performance Matrix — <span id="officerModalName"></span>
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
                            <small class="text-muted d-block">Period / Active Window</small>
                            <span class="fw-bold text-dark" id="officerModalPeriod"></span>
                        </div>
                    </div>
                </div>

                <!-- Nav Tabs for Matrix & Vehicle Breakdown -->
                <ul class="nav nav-tabs mb-3" id="officerModalTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold text-success py-2 px-3" id="matrix-tab" data-bs-toggle="tab" data-bs-target="#matrix-pane" type="button" role="tab">
                            <i class="bi bi-grid-3x3 me-1"></i> Violation-Vehicle Matrix
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-secondary py-2 px-3" id="vehicle-tab" data-bs-toggle="tab" data-bs-target="#vehicle-pane" type="button" role="tab">
                            <i class="bi bi-pie-chart me-1"></i> Vehicle Category Summary
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="officerModalTabContent">
                    <!-- Tab 1: Cross-Tabulation Matrix Pane -->
                    <div class="tab-pane fade show active" id="matrix-pane" role="tabpanel">
                        <div id="officerMatrixContainer" class="table-responsive border rounded" style="max-height: 480px; overflow-y: auto;">
                            <!-- Matrix table rendered dynamically -->
                        </div>
                    </div>

                    <!-- Tab 2: Vehicle Summary Pane -->
                    <div class="tab-pane fade" id="vehicle-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle m-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 45px;" class="text-center">#</th>
                                        <th>Vehicle Category / Type</th>
                                        <th class="text-center">Challans Issued</th>
                                        <th class="text-end">Fine Amount (PKR)</th>
                                    </tr>
                                </thead>
                                <tbody id="officerModalBody">
                                    <!-- Dynamically loaded -->
                                </tbody>
                                <tfoot class="table-light fw-bold" id="officerModalFooter">
                                    <!-- Dynamically loaded -->
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 justify-content-between">
                <div class="small text-muted" id="officerMatrixFootnote"><i class="bi bi-info-circle me-1 text-primary"></i> Cross-Tabulation Matrix of Traffic Violation Codes vs Vehicle Output Categories</div>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Helper function
    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    const dateFrom = '<?= urlencode((string)($filters['date_from'] ?? '')) ?>';
    const dateTo = '<?= urlencode((string)($filters['date_to'] ?? '')) ?>';
    const sectorId = '<?= urlencode((string)($filters['sector_id'] ?? '')) ?>';
    const baseUrl = '<?= $appConfig['app_url'] ?>';

    // 1. Date Trend Chart
    const trendData = <?= json_encode($summary['date_trend']) ?>;
    const trendLabels = trendData.map(item => item.challan_date);
    const trendCounts = trendData.map(item => item.total_challans);

    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: trendLabels.length ? trendLabels : ['No Data'],
            datasets: [{
                label: 'Challans Issued',
                data: trendCounts.length ? trendCounts : [0],
                borderColor: '#004b23',
                backgroundColor: 'rgba(0, 75, 35, 0.1)',
                fill: true,
                tension: 0.3,
                borderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: function(context) {
                            const rawDate = context[0].label;
                            if (!rawDate || rawDate === 'No Data') return rawDate;
                            const d = new Date(rawDate);
                            if (!isNaN(d.getTime())) {
                                return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                            }
                            return rawDate;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        autoSkip: false,
                        maxRotation: 45,
                        minRotation: 0,
                        callback: function(val, index) {
                            const label = this.getLabelForValue(val);
                            if (!label || label === 'No Data') return label;

                            const totalLabels = this.chart.data.labels.length;
                            if (totalLabels > 10 && index % 2 !== 0) {
                                return '';
                            }

                            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                            const parts = label.split('-');
                            if (parts.length === 3) {
                                const day = parts[2].padStart(2, '0');
                                const mIdx = parseInt(parts[1], 10) - 1;
                                if (mIdx >= 0 && mIdx < 12) {
                                    return `${day}-${months[mIdx]}`;
                                }
                            }
                            return label;
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });

    // 2. Vehicle Type Distribution Chart
    const vehicleData = <?= json_encode($summary['vehicle_distribution']) ?>;
    const vehicleLabels = vehicleData.map(item => item.vehicle_type);
    const vehicleCounts = vehicleData.map(item => item.total_challans);
    const colors = ['#004b23', '#2d6a4f', '#52b788', '#ffb703', '#fb8500', '#219ebc', '#023047'];

    new Chart(document.getElementById('vehicleChart'), {
        type: 'doughnut',
        data: {
            labels: vehicleLabels.length ? vehicleLabels : ['None'],
            datasets: [{
                data: vehicleCounts.length ? vehicleCounts : [1],
                backgroundColor: colors,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });

    // 3. Top 10 Sector Incharges Async Fetch
    fetch(`${baseUrl}/dashboard/ajax/top-incharges?date_from=${dateFrom}&date_to=${dateTo}&sector_id=${sectorId}&limit=10`)
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('topInchargesBody');
            if (!tbody) return;

            if (!data.success || !data.data || data.data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-info-circle me-1"></i> No sector incharge performance records found for this period.</td></tr>`;
                return;
            }

            let html = '';
            data.data.forEach((inc, idx) => {
                const count = parseInt(inc.total_challans || inc.total_sector_challans) || 0;
                const amt = parseFloat(inc.total_fine || inc.total_sector_amount) || 0;

                let rankBadge = `<span class="fw-bold text-muted">${idx + 1}</span>`;
                if (idx === 0) rankBadge = `<span class="badge bg-warning text-dark rounded-circle px-2 py-1"><i class="bi bi-award-fill"></i> 1</span>`;
                else if (idx === 1) rankBadge = `<span class="badge bg-secondary text-white rounded-circle px-2 py-1">2</span>`;
                else if (idx === 2) rankBadge = `<span class="badge bg-danger-subtle text-danger rounded-circle px-2 py-1">3</span>`;

                html += `
                    <tr>
                        <td class="text-center">${rankBadge}</td>
                        <td class="fw-semibold text-dark">${escapeHtml(inc.officer_name || 'Vacant')}</td>
                        <td class="small text-muted">${escapeHtml(inc.sector_name || '-')}</td>
                        <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1">${count.toLocaleString()}</span></td>
                        <td class="text-end fw-semibold">PKR ${amt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-success btn-officer-detail py-1 px-2 text-nowrap"
                                    data-officer-id="${inc.officer_id || ''}"
                                    data-officer-name="${escapeHtml(inc.officer_name || '')}"
                                    data-belt-no="${escapeHtml(inc.belt_no || '')}"
                                    data-sector-name="${escapeHtml(inc.sector_name || '')}">
                                <i class="bi bi-eye me-1"></i> Detailed View
                            </button>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        })
        .catch(err => {
            console.error("Top Incharges AJAX error:", err);
        });

    // 4. Top 5 Traffic Officers (Other than Sector Incharges) Async Fetch
    fetch(`${baseUrl}/dashboard/ajax/top-officers-non-incharge?date_from=${dateFrom}&date_to=${dateTo}&sector_id=${sectorId}&limit=5`)
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('topNonInchargeOfficersBody');
            if (!tbody) return;

            if (!data.success || !data.data || data.data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-info-circle me-1"></i> No officer performance records found for this period.</td></tr>`;
                return;
            }

            let html = '';
            data.data.forEach((off, idx) => {
                const count = parseInt(off.total_challans) || 0;
                const amt = parseFloat(off.total_amount) || 0;

                let rankBadge = `<span class="fw-bold text-muted">${idx + 1}</span>`;
                if (idx === 0) rankBadge = `<span class="badge bg-warning text-dark rounded-circle px-2 py-1"><i class="bi bi-award-fill"></i> 1</span>`;
                else if (idx === 1) rankBadge = `<span class="badge bg-secondary text-white rounded-circle px-2 py-1">2</span>`;
                else if (idx === 2) rankBadge = `<span class="badge bg-danger-subtle text-danger rounded-circle px-2 py-1">3</span>`;

                html += `
                    <tr>
                        <td class="text-center">${rankBadge}</td>
                        <td class="fw-semibold text-dark">${escapeHtml(off.officer_name)}</td>
                        <td class="small text-muted">${escapeHtml(off.sector_name || '-')}</td>
                        <td class="text-center"><span class="badge bg-primary rounded-pill px-3 py-1">${count.toLocaleString()}</span></td>
                        <td class="text-end fw-semibold text-primary">PKR ${amt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-officer-detail py-1 px-2 text-nowrap"
                                    data-officer-id="${off.officer_id || ''}"
                                    data-officer-name="${escapeHtml(off.officer_name || '')}"
                                    data-belt-no="${escapeHtml(off.badge_number || off.belt_no || '')}"
                                    data-sector-name="${escapeHtml(off.sector_name || '')}">
                                <i class="bi bi-eye me-1"></i> Detailed View
                            </button>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        })
        .catch(err => {
            console.error("Top Non-Incharge Officers AJAX error:", err);
        });

    // 5. Officer Detailed View Modal Click Listener
    document.addEventListener('click', function(e) {
        const officerBtn = e.target.closest('.btn-officer-detail');
        if (officerBtn) {
            const officerId = officerBtn.getAttribute('data-officer-id');
            const officerName = officerBtn.getAttribute('data-officer-name');
            const beltNo = officerBtn.getAttribute('data-belt-no');
            const sectorName = officerBtn.getAttribute('data-sector-name');

            if (!officerId) return;

            document.getElementById('officerModalName').textContent = officerName || 'Officer';
            document.getElementById('officerModalBelt').textContent = beltNo || 'N/A';
            document.getElementById('officerModalSector').textContent = sectorName || 'N/A';

            let periodText = 'Current Month';
            const rawFrom = decodeURIComponent(dateFrom || '');
            const rawTo = decodeURIComponent(dateTo || '');
            if (rawFrom && rawTo) periodText = `${rawFrom} to ${rawTo}`;
            else if (rawFrom) periodText = `From ${rawFrom}`;
            else if (rawTo) periodText = `Up to ${rawTo}`;
            document.getElementById('officerModalPeriod').textContent = periodText;

            document.getElementById('officerMatrixContainer').innerHTML = `<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>Loading cross-tabulation matrix...</div>`;
            document.getElementById('officerModalBody').innerHTML = `<tr><td colspan="4" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>Loading vehicle breakdown...</td></tr>`;
            document.getElementById('officerModalFooter').innerHTML = '';

            const modalEl = document.getElementById('officerDetailModal');
            let officerModal = bootstrap.Modal.getInstance(modalEl);
            if (!officerModal) {
                officerModal = new bootstrap.Modal(modalEl);
            }
            officerModal.show();

            fetch(`${baseUrl}/dashboard/ajax/officer-vehicle-detail?officer_id=${officerId}&date_from=${dateFrom}&date_to=${dateTo}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        if (data.period_display) {
                            document.getElementById('officerModalPeriod').textContent = data.period_display;
                        }

                        // 1. Render Violation-Vehicle Cross-Tabulation Matrix
                        if (data.matrix && data.matrix.codes && data.matrix.vehicles) {
                            const codes = data.matrix.codes;
                            const vehicles = data.matrix.vehicles;
                            const colTotals = data.matrix.col_totals || {};
                            const colFineTotals = data.matrix.col_fine_totals || {};
                            const grandChallans = data.matrix.grand_total_challans || 0;
                            const grandAmount = data.matrix.grand_total_amount || 0;

                            let mHtml = `<table class="table table-sm table-bordered align-middle text-center m-0" style="font-size: 0.8rem;">`;
                            mHtml += `<thead class="table-dark"><tr>`;
                            mHtml += `<th class="text-start bg-dark text-white" style="min-width: 150px;">Vehicle Category</th>`;
                            codes.forEach(c => {
                                mHtml += `<th style="min-width: 55px;" title="${escapeHtml(c.name)}">Code ${escapeHtml(c.code)}</th>`;
                            });
                            mHtml += `<th class="text-end bg-success text-white" style="min-width: 120px;">Total</th></tr></thead><tbody>`;

                            if (vehicles.length === 0) {
                                mHtml += `<tr><td colspan="${codes.length + 2}" class="text-center text-muted py-4">No performance matrix figures recorded for this officer during the period.</td></tr>`;
                            } else {
                                vehicles.forEach(v => {
                                    const rowTotChallans = parseInt(v.total_challans) || 0;
                                    const rowTotAmount = parseFloat(v.total_amount) || 0;

                                    mHtml += `<tr>`;
                                    mHtml += `<td class="text-start fw-semibold text-dark bg-light">${escapeHtml(v.vehicle_type)}</td>`;

                                    codes.forEach(c => {
                                        const cNum = parseInt(c.code);
                                        const count = (v.code_counts && v.code_counts[cNum]) ? parseInt(v.code_counts[cNum]) : 0;
                                        if (count > 0) {
                                            mHtml += `<td class="fw-bold text-dark bg-warning-subtle">${count.toLocaleString()}</td>`;
                                        } else {
                                            mHtml += `<td class="text-muted opacity-50">-</td>`;
                                        }
                                    });

                                    mHtml += `<td class="text-end fw-bold text-success bg-light">
                                        ${rowTotChallans.toLocaleString()}
                                        <div class="small text-muted font-monospace" style="font-size: 0.7rem;">PKR ${rowTotAmount.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 0})}</div>
                                    </td>`;
                                    mHtml += `</tr>`;
                                });

                                // Footer Totals Rows
                                mHtml += `<tr class="table-secondary fw-bold">`;
                                mHtml += `<td class="text-start">Total Challans</td>`;
                                codes.forEach(c => {
                                    const cNum = parseInt(c.code);
                                    const colTot = (colTotals[cNum]) ? parseInt(colTotals[cNum]) : 0;
                                    if (colTot > 0) {
                                        mHtml += `<td class="text-center text-primary fw-bold">${colTot.toLocaleString()}</td>`;
                                    } else {
                                        mHtml += `<td class="text-muted opacity-50">-</td>`;
                                    }
                                });

                                mHtml += `<td rowspan="2" class="text-end align-middle bg-success text-white fw-bold">
                                    ${grandChallans.toLocaleString()}
                                    <div class="small text-warning font-monospace" style="font-size: 0.72rem;">PKR ${grandAmount.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 0})}</div>
                                </td>`;
                                mHtml += `</tr>`;

                                mHtml += `<tr class="table-warning fw-bold">`;
                                mHtml += `<td class="text-start">Total Fine (PKR)</td>`;
                                codes.forEach(c => {
                                    const cNum = parseInt(c.code);
                                    const colFine = (colFineTotals[cNum]) ? parseFloat(colFineTotals[cNum]) : 0;
                                    if (colFine > 0) {
                                        mHtml += `<td class="text-center text-dark fw-bold" style="font-size: 0.72rem;">${colFine.toLocaleString(undefined, {maximumFractionDigits: 0})}</td>`;
                                    } else {
                                        mHtml += `<td class="text-muted opacity-50">-</td>`;
                                    }
                                });
                                mHtml += `</tr>`;
                            }

                            mHtml += `</tbody></table>`;
                            document.getElementById('officerMatrixContainer').innerHTML = mHtml;
                        } else {
                            document.getElementById('officerMatrixContainer').innerHTML = `<div class="text-center text-muted py-4">No matrix data available.</div>`;
                        }

                        // 2. Render Vehicle Summary Table
                        let tbodyHtml = '';
                        let totChallans = 0;
                        let totAmount = 0;

                        if (!data.vehicles || data.vehicles.length === 0) {
                            tbodyHtml = '<tr><td colspan="4" class="text-center text-muted py-3">No vehicle summary figures recorded for this officer.</td></tr>';
                        } else {
                            data.vehicles.forEach((veh, idx) => {
                                const count = parseInt(veh.total_challans) || 0;
                                const amt = parseFloat(veh.total_amount) || 0;
                                totChallans += count;
                                totAmount += amt;

                                tbodyHtml += `
                                    <tr>
                                        <td class="text-center text-muted small">${idx + 1}</td>
                                        <td class="fw-semibold text-dark">${escapeHtml(veh.vehicle_type)}</td>
                                        <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1">${count.toLocaleString()}</span></td>
                                        <td class="text-end fw-semibold">PKR ${amt.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                    </tr>
                                `;
                            });
                        }

                        document.getElementById('officerModalBody').innerHTML = tbodyHtml;
                        document.getElementById('officerModalFooter').innerHTML = `
                            <tr>
                                <td colspan="2" class="text-end fw-bold">Grand Total:</td>
                                <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-1">${totChallans.toLocaleString()}</span></td>
                                <td class="text-end text-success fw-bold">PKR ${totAmount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            </tr>
                        `;
                    } else {
                        document.getElementById('officerMatrixContainer').innerHTML = `<div class="text-center text-danger py-4">Failed to load matrix breakdown.</div>`;
                        document.getElementById('officerModalBody').innerHTML = `<tr><td colspan="4" class="text-center text-danger py-3">Failed to load officer breakdown figures.</td></tr>`;
                    }
                })
                .catch(err => {
                    console.error("Officer Detail AJAX Error:", err);
                    document.getElementById('officerMatrixContainer').innerHTML = `<div class="text-center text-danger py-4">Server error loading matrix.</div>`;
                    document.getElementById('officerModalBody').innerHTML = `<tr><td colspan="4" class="text-center text-danger py-3">Server error fetching officer breakdown.</td></tr>`;
                });
        }
    });
});
</script>

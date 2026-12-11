<?php
// app/Views/reports/monthly.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Monthly Performance Aggregation Report</h1>
        <p class="text-muted small m-0">Month: <strong><?= htmlspecialchars($report['month_name']) ?></strong></p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= $appConfig['app_url'] ?>/export/excel/monthly?year=<?= $year ?>&month=<?= $month ?>" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (.xlsx)
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/monthly?year=<?= $year ?>&month=<?= $month ?>" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF (.pdf)
        </a>
    </div>
</div>

<!-- Month & Year Selector -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/monthly" method="GET" class="row g-2 align-items-center m-0">
            <div class="col-12 col-sm-auto">
                <label class="form-label fw-semibold text-secondary m-0 small"><i class="bi bi-calendar-month me-1"></i> Select Month & Year:</label>
            </div>
            <div class="col-6 col-sm-auto">
                <select name="month" class="form-select form-select-sm">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-sm-auto">
                <select name="year" class="form-select form-select-sm">
                    <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12 col-sm-auto">
                <button type="submit" class="btn btn-sm btn-success w-100 px-3">
                    <i class="bi bi-filter me-1"></i> View Monthly Summary
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Monthly Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card bg-success text-white border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Monthly Total Challans</div>
                <div class="fs-3 fw-bold mt-1"><?= number_format($report['summary']['total_challans'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-5">
        <div class="card bg-primary text-white border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Monthly Total Fine</div>
                <div class="fs-3 fw-bold text-nowrap mt-1">PKR <?= number_format($report['summary']['total_amount'] ?? 0, 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card bg-warning text-dark border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-dark-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Daily Avg Challans</div>
                <div class="fs-3 fw-bold mt-1"><?= number_format($report['avg_daily_challans'] ?? 0, 1) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card bg-info text-white border-0 shadow-sm py-2 h-100">
            <div class="card-body p-3">
                <div class="small text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Active Days</div>
                <div class="fs-3 fw-bold mt-1"><?= number_format($report['summary']['active_days'] ?? 0) ?> / <?= $report['days_in_month'] ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Day-by-Day Table Card -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="card-title m-0 fs-6"><i class="bi bi-calendar-range text-success me-2"></i> Day-by-Day Monthly Performance Breakdown</h5>
        <a href="<?= $appConfig['app_url'] ?>/reports/matrix?year=<?= $year ?>&month=<?= $month ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-grid-3x3-gap me-1"></i> View 1..31 Matrix Grid
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0 datatable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th class="text-center">Active Officers</th>
                        <th class="text-center">Active Sectors</th>
                        <th class="text-center">Total Challans Issued</th>
                        <th class="text-end">Fine Collection (PKR)</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['daily_breakdown'] as $day): ?>
                        <tr>
                            <td class="fw-bold text-dark"><i class="bi bi-calendar3 me-2 text-success"></i><?= date('d M Y (D)', strtotime($day['challan_date'])) ?></td>
                            <td class="text-center"><?= number_format($day['officer_count']) ?></td>
                            <td class="text-center"><?= number_format($day['sector_count']) ?></td>
                            <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-2 fs-6"><?= number_format($day['total_challans']) ?></span></td>
                            <td class="text-end fw-bold text-success">PKR <?= number_format($day['total_amount'], 2) ?></td>
                            <td class="text-center">
                                <a href="<?= $appConfig['app_url'] ?>/reports/daily?date=<?= $day['challan_date'] ?>" class="btn btn-sm btn-light border text-nowrap">
                                    <i class="bi bi-eye text-primary"></i> Detailed View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

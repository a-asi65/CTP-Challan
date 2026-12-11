<?php
// app/Views/reports/matrix.php

$selectedSectorIds = $selectedSectorIds ?? [];
$allSectors = $allSectors ?? [];
$sortBy = $sortBy ?? 'challans';

$sectorQuery = '';
if (!empty($selectedSectorIds)) {
    foreach ($selectedSectorIds as $sId) {
        $sectorQuery .= '&sector_ids[]=' . $sId;
    }
}
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Monthly Performance Matrix (1..31 Grid)</h1>
        <p class="text-muted small m-0">Cross-Tabulation Performance Grid for <strong><?= htmlspecialchars($matrix['month_name']) ?></strong></p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= $appConfig['app_url'] ?>/export/excel/matrix?year=<?= $year ?>&month=<?= $month ?>&group_by=<?= $groupBy ?>&sort_by=<?= $sortBy ?><?= $sectorQuery ?>" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Matrix Excel (.xlsx)
        </a>
        <a href="<?= $appConfig['app_url'] ?>/export/pdf/matrix?year=<?= $year ?>&month=<?= $month ?>&group_by=<?= $groupBy ?>&sort_by=<?= $sortBy ?><?= $sectorQuery ?>" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i> Export Matrix PDF (.pdf)
        </a>
    </div>
</div>

<!-- Controls Form Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
        <span class="fw-bold small text-dark"><i class="bi bi-sliders me-1 text-success"></i> Matrix Controls & Filters</span>
        <span class="badge bg-success-subtle text-success border border-success-subtle">Active Matrix View</span>
    </div>
    <div class="card-body p-3">
        <form action="<?= $appConfig['app_url'] ?>/reports/matrix" method="GET" id="matrixFilterForm" class="row g-3 align-items-end m-0">
            
            <!-- 1. Matrix Grouping -->
            <div class="col-xl-2 col-lg-3 col-md-6">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-layers me-1"></i> Grouping:</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="group_by" id="group_officer" value="officer" <?= $groupBy === 'officer' ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="btn btn-outline-success btn-sm px-1 text-truncate" for="group_officer" title="Group by Officer"><i class="bi bi-person-badge me-1"></i> Officer</label>

                    <input type="radio" class="btn-check" name="group_by" id="group_sector" value="sector" <?= $groupBy === 'sector' ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="btn btn-outline-success btn-sm px-1 text-truncate" for="group_sector" title="Group by Sector"><i class="bi bi-geo-alt me-1"></i> Sector</label>
                </div>
            </div>

            <!-- 2. Sort Options -->
            <div class="col-xl-2 col-lg-3 col-md-6">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-sort-numeric-down-alt me-1"></i> Sort Order:</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="sort_by" id="sort_name" value="name" <?= $sortBy === 'name' ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="btn btn-outline-dark btn-sm px-2 text-truncate" for="sort_name" title="Sort Alphabetically by Name">
                        <i class="bi bi-sort-alpha-down me-1"></i> Name
                    </label>

                    <input type="radio" class="btn-check" name="sort_by" id="sort_challans" value="challans" <?= $sortBy === 'challans' ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="btn btn-outline-dark btn-sm px-2 text-truncate" for="sort_challans" title="Sort by Total Challans Issued (High to Low)">
                        <i class="bi bi-sort-numeric-down-alt me-1"></i> Challans
                    </label>
                </div>
            </div>

            <!-- 3. Select Month -->
            <div class="col-xl-2 col-lg-2 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-month me-1"></i> Month:</label>
                <select name="month" class="form-select form-select-sm">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- 4. Select Year -->
            <div class="col-xl-1 col-lg-2 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-event me-1"></i> Year:</label>
                <select name="year" class="form-select form-select-sm">
                    <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- 5. Select Sector (Multi-Select Filter - Expanded Space) -->
            <div class="col-xl-3 col-lg-3 col-md-6">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-geo-alt-fill me-1 text-success"></i> Duty Sectors Filter:
                </label>
                
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle w-100 text-start d-flex justify-content-between align-items-center" type="button" id="sectorDropdownMenu" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="text-truncate fw-semibold">
                            <?php if (empty($selectedSectorIds) || count($selectedSectorIds) === count($allSectors)): ?>
                                <i class="bi bi-check-all me-1 text-success"></i> All Duty Sectors (<?= count($allSectors) ?>)
                            <?php else: ?>
                                <i class="bi bi-funnel-fill me-1 text-primary"></i> <?= count($selectedSectorIds) ?> Sector<?= count($selectedSectorIds) > 1 ? 's' : '' ?> Selected
                            <?php endif; ?>
                        </span>
                    </button>
                    
                    <div class="dropdown-menu p-3 shadow-lg w-100" aria-labelledby="sectorDropdownMenu" style="max-height: 320px; overflow-y: auto; min-width: 260px;">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                            <span class="fw-bold small text-dark">Duty Sectors</span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-link text-success p-0 me-2 text-decoration-none" onclick="selectAllSectors(true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link text-danger p-0 text-decoration-none" onclick="selectAllSectors(false)">Clear All</button>
                            </div>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input sector-checkbox-all" type="checkbox" id="sec_all" <?= empty($selectedSectorIds) || count($selectedSectorIds) === count($allSectors) ? 'checked' : '' ?> onchange="toggleAllSectorsCheckbox(this)">
                            <label class="form-check-label small fw-bold text-dark" for="sec_all">
                                -- All Duty Sectors --
                            </label>
                        </div>

                        <hr class="my-1">

                        <?php foreach ($allSectors as $sec): ?>
                            <?php $isChecked = in_array((int)$sec['id'], $selectedSectorIds, true); ?>
                            <div class="form-check my-1">
                                <input class="form-check-input sector-checkbox-item" type="checkbox" name="sector_ids[]" value="<?= $sec['id'] ?>" id="sec_<?= $sec['id'] ?>" <?= $isChecked ? 'checked' : '' ?> onchange="updateSectorAllState()">
                                <label class="form-check-label small text-secondary" for="sec_<?= $sec['id'] ?>">
                                    [<?= htmlspecialchars($sec['sector_code']) ?>] <?= htmlspecialchars($sec['sector_name']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 6. Apply Filter Button -->
            <div class="col-xl-2 col-lg-3 col-md-6 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-success w-100 fw-bold shadow-sm">
                    <i class="bi bi-funnel-fill me-1"></i> Apply Filter
                </button>
                <?php if (!empty($selectedSectorIds)): ?>
                    <a href="<?= $appConfig['app_url'] ?>/reports/matrix?year=<?= $year ?>&month=<?= $month ?>&group_by=<?= $groupBy ?>&sort_by=<?= $sortBy ?>" class="btn btn-sm btn-outline-secondary" title="Reset Sector Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </div>

        </form>
    </div>
</div>

<!-- Active Sector Filter Badges -->
<?php if (!empty($selectedSectorIds)): ?>
    <div class="alert alert-light border shadow-sm p-2 px-3 mb-4 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-1">
            <span class="small fw-bold text-secondary me-2"><i class="bi bi-funnel me-1"></i> Filtered Duty Sectors:</span>
            <?php foreach ($allSectors as $sec): ?>
                <?php if (in_array((int)$sec['id'], $selectedSectorIds, true)): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                        <?= htmlspecialchars($sec['sector_name']) ?>
                    </span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <a href="<?= $appConfig['app_url'] ?>/reports/matrix?year=<?= $year ?>&month=<?= $month ?>&group_by=<?= $groupBy ?>&sort_by=<?= $sortBy ?>" class="btn btn-xs btn-outline-danger ms-2">
            Reset Sector Filter
        </a>
    </div>
<?php endif; ?>

<!-- Matrix Table Card -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="card-title m-0 fs-6">
            <i class="bi bi-grid-3x3-gap text-success me-2"></i> 
            <?= ucfirst($groupBy) ?>-Wise Daily Performance Matrix (Days 1 to <?= $matrix['days_in_month'] ?>)
        </h5>
        <div class="d-flex align-items-center gap-2">
            <div class="badge bg-light text-dark border fs-6">
                Grand Total: <strong class="text-success"><?= number_format($matrix['grand_total_count']) ?> Challans</strong> | 
                <strong class="text-primary">PKR <?= number_format($matrix['grand_total_amount'], 2) ?></strong>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="matrix-table-wrapper">
            <table class="table table-bordered table-striped matrix-table m-0">
                <thead class="table-dark">
                    <tr>
                        <th class="sticky-col" style="min-width: 40px; left: 0;">Sr#</th>
                        <th class="sticky-col" style="min-width: 180px; left: 40px;"><?= $groupBy === 'officer' ? 'Officer Name' : 'Sector Name' ?></th>
                        
                        <?php for ($d = 1; $d <= $matrix['days_in_month']; $d++): ?>
                            <th style="min-width: 32px;"><?= $d ?></th>
                        <?php endfor; ?>
                        
                        <th class="bg-success text-white" style="min-width: 90px;">Total Count</th>
                        <th class="bg-primary text-white" style="min-width: 120px;">Total Fine (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($groupBy === 'officer' && !empty($matrix['grouped_matrix'])): ?>
                        <?php $sr = 1; foreach ($matrix['grouped_matrix'] as $secGroup): ?>
                            <tr class="table-success border-top border-bottom border-2">
                                <td colspan="<?= 2 + $matrix['days_in_month'] + 2 ?>" class="fw-bold py-2 px-3 text-dark bg-success-subtle border-success-subtle text-start">
                                    <i class="bi bi-geo-alt-fill me-2 text-success"></i> 
                                    SECTOR: <?= htmlspecialchars($secGroup['sector_name']) ?>
                                    <?php if (!empty($secGroup['sector_code'])): ?>
                                        <span class="badge bg-secondary font-monospace ms-1">[<?= htmlspecialchars($secGroup['sector_code']) ?>]</span>
                                    <?php endif; ?>
                                    <span class="badge bg-success ms-2"><?= count($secGroup['officers']) ?> Officers Active</span>
                                    <span class="small text-muted float-end me-3">
                                        Sector Total: <strong><?= number_format($secGroup['sector_total_count']) ?> Challans</strong> | 
                                        <strong>PKR <?= number_format($secGroup['sector_total_amount'], 2) ?></strong>
                                    </span>
                                </td>
                            </tr>
                            <?php foreach ($secGroup['officers'] as $row): ?>
                                <tr>
                                    <td class="sticky-col text-muted" style="left: 0;"><?= $sr++ ?></td>
                                    <td class="sticky-col fw-bold text-dark ps-3" style="left: 40px;">
                                        <?= htmlspecialchars($row['entity_name']) ?>
                                        <?php if (!empty($row['entity_code'])): ?>
                                            <small class="text-muted font-monospace d-block" style="font-size: 0.72rem;">Belt #<?= htmlspecialchars($row['entity_code']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <?php for ($d = 1; $d <= $matrix['days_in_month']; $d++): ?>
                                        <?php $c = $row['days'][$d] ?? 0; ?>
                                        <td class="<?= $c > 0 ? 'fw-bold text-success bg-light-success' : 'text-muted opacity-50' ?>">
                                            <?= $c > 0 ? $c : '-' ?>
                                        </td>
                                    <?php endfor; ?>

                                    <td class="fw-bold bg-light-success text-success"><?= number_format($row['total_count']) ?></td>
                                    <td class="fw-bold bg-light-primary text-primary">PKR <?= number_format($row['total_amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php elseif (empty($matrix['matrix'])): ?>
                        <tr><td colspan="<?= 2 + $matrix['days_in_month'] + 2 ?>" class="text-center text-muted py-4">No records found for <?= htmlspecialchars($matrix['month_name']) ?>.</td></tr>
                    <?php else: ?>
                        <?php $sr = 1; foreach ($matrix['matrix'] as $row): ?>
                            <tr>
                                <td class="sticky-col text-muted" style="left: 0;"><?= $sr++ ?></td>
                                <td class="sticky-col fw-bold text-dark" style="left: 40px;"><?= htmlspecialchars($row['entity_name']) ?></td>
                                
                                <?php for ($d = 1; $d <= $matrix['days_in_month']; $d++): ?>
                                    <?php $c = $row['days'][$d] ?? 0; ?>
                                    <td class="<?= $c > 0 ? 'fw-bold text-success bg-light-success' : 'text-muted opacity-50' ?>">
                                        <?= $c > 0 ? $c : '-' ?>
                                    </td>
                                <?php endfor; ?>

                                <td class="fw-bold bg-light-success text-success"><?= number_format($row['total_count']) ?></td>
                                <td class="fw-bold bg-light-primary text-primary">PKR <?= number_format($row['total_amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-dark">
                    <tr>
                        <th colspan="2" class="text-end fw-bold sticky-col" style="left: 0;">DAILY TOTAL CHALLANS:</th>
                        <?php for ($d = 1; $d <= $matrix['days_in_month']; $d++): ?>
                            <th class="fw-bold text-warning"><?= $matrix['day_totals'][$d] ?? 0 ?></th>
                        <?php endfor; ?>
                        <th class="bg-success text-white fw-bold"><?= number_format($matrix['grand_total_count']) ?></th>
                        <th class="bg-primary text-white fw-bold">PKR <?= number_format($matrix['grand_total_amount'], 2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
function toggleAllSectorsCheckbox(allCb) {
    const items = document.querySelectorAll('.sector-checkbox-item');
    if (allCb.checked) {
        items.forEach(cb => cb.checked = false);
    }
}

function updateSectorAllState() {
    const allCb = document.getElementById('sec_all');
    const checkedItems = document.querySelectorAll('.sector-checkbox-item:checked');
    if (checkedItems.length > 0) {
        allCb.checked = false;
    } else {
        allCb.checked = true;
    }
}

function selectAllSectors(selectAll) {
    const items = document.querySelectorAll('.sector-checkbox-item');
    const allCb = document.getElementById('sec_all');
    if (selectAll) {
        items.forEach(cb => cb.checked = true);
        allCb.checked = false;
    } else {
        items.forEach(cb => cb.checked = false);
        allCb.checked = true;
    }
}
</script>

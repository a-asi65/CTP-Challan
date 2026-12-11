<?php
// app/Views/masters/violation_codes_preview.php

$summary = $analysis['summary'] ?? [];
$rows = $analysis['rows'] ?? [];
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold text-dark m-0 d-flex align-items-center">
                <i class="bi bi-eye-fill text-success me-2 fs-3"></i>
                Official Violation Codes Master Analysis & Preview
            </h4>
            <span class="text-muted small">Source File: <strong><?= htmlspecialchars($originalName ?? 'Spreadsheet') ?></strong></span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $appConfig['app_url'] ?>/masters/violation-codes/download-exceptions" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-file-earmark-arrow-down me-1"></i> Download Exception Report (CSV)
            </a>
            <a href="<?= $appConfig['app_url'] ?>/masters/violation-codes/import" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x-circle me-1"></i> Cancel
            </a>
        </div>
    </div>

    <!-- Database Initial State Alert -->
    <div class="alert alert-secondary border-0 shadow-sm d-flex justify-content-between align-items-center py-2 px-3 mb-4">
        <div class="d-flex align-items-center">
            <i class="bi bi-database-check text-success fs-4 me-2"></i>
            <span class="small text-dark">
                <strong>Current Database Master State:</strong> Existing Violation Codes: <span class="badge bg-dark font-monospace"><?= number_format($summary['initial_master_count'] ?? 0) ?></span>
            </span>
        </div>
        <div>
            <span class="badge bg-success py-2 px-3 text-uppercase" style="letter-spacing: 0.5px;">
                <i class="bi bi-shield-lock-fill me-1"></i> Non-Destructive Operation
            </span>
        </div>
    </div>

    <!-- Summary KPI Cards Grid -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-primary border-4 p-3 h-100">
                <div class="text-muted small text-uppercase fw-bold">Total Source Rows</div>
                <div class="fs-3 fw-bold text-dark mt-1"><?= number_format($summary['total_source_rows'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;">Parsed Data Rows</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-success border-4 p-3 h-100 bg-success-subtle">
                <div class="text-success small text-uppercase fw-bold">New Codes</div>
                <div class="fs-3 fw-bold text-success mt-1"><?= number_format($summary['new_codes_added'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;">Ready to Insert</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-info border-4 p-3 h-100">
                <div class="text-info small text-uppercase fw-bold">Already Existing</div>
                <div class="fs-3 fw-bold text-info mt-1"><?= number_format($summary['already_existing'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;">Matching Master</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-danger border-4 p-3 h-100">
                <div class="text-danger small text-uppercase fw-bold">Conflicts</div>
                <div class="fs-3 fw-bold text-danger mt-1"><?= number_format(($summary['source_conflicts'] ?? 0) + ($summary['db_conflicts'] ?? 0)) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;"><?= number_format($summary['source_conflicts'] ?? 0) ?> File | <?= number_format($summary['db_conflicts'] ?? 0) ?> DB</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-secondary border-4 p-3 h-100">
                <div class="text-secondary small text-uppercase fw-bold">Duplicates & Blank</div>
                <div class="fs-3 fw-bold text-secondary mt-1"><?= number_format(($summary['duplicate_source_rows'] ?? 0) + ($summary['invalid_rows'] ?? 0)) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;"><?= number_format($summary['duplicate_source_rows'] ?? 0) ?> Dupes</div>
            </div>
        </div>
    </div>

    <!-- Table Form & Controls -->
    <form action="<?= $appConfig['app_url'] ?>/masters/violation-codes/commit" method="POST" id="commitForm">
        <input type="hidden" name="_csrf_token" value="<?= \App\Core\Csrf::token() ?>">

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="m-0 fw-bold me-2"><i class="bi bi-list-check me-1"></i> Row Analysis Details</h6>
                    <div class="btn-group btn-group-sm" role="group" id="statusFilterGroup">
                        <button type="button" class="btn btn-outline-dark active" data-filter="ALL">All (<?= count($rows) ?>)</button>
                        <button type="button" class="btn btn-outline-success" data-filter="NEW">New Codes (<?= $summary['new_codes_added'] ?? 0 ?>)</button>
                        <button type="button" class="btn btn-outline-info" data-filter="ALREADY EXISTS">Already Existing (<?= $summary['already_existing'] ?? 0 ?>)</button>
                        <button type="button" class="btn btn-outline-danger" data-filter="CONFLICT">Conflicts (<?= ($summary['source_conflicts'] ?? 0) + ($summary['db_conflicts'] ?? 0) ?>)</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="ERROR">Errors / Dupes (<?= ($summary['duplicate_source_rows'] ?? 0) + ($summary['invalid_rows'] ?? 0) ?>)</button>
                    </div>
                </div>

                <div>
                    <?php if (($summary['new_codes_added'] ?? 0) > 0 || ($summary['db_conflicts'] ?? 0) > 0): ?>
                        <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow-sm" onclick="return confirm('Are you sure you want to commit these official violation code master updates?');">
                            <i class="bi bi-check-all me-1"></i> Apply Master Ingestion (<?= number_format($summary['new_codes_added'] ?? 0) ?> New Codes)
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary btn-sm px-4 fw-bold" disabled>
                            <i class="bi bi-slash-circle me-1"></i> No New Master Codes to Insert
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 550px;">
                    <table class="table table-hover table-striped align-middle mb-0 small">
                        <thead class="table-light sticky-top shadow-sm">
                            <tr>
                                <th class="text-center" style="width: 70px;">Excel Row</th>
                                <th class="text-center" style="width: 120px;">Code (Col 1)</th>
                                <th>Incoming Violation Description (Col 2)</th>
                                <th>Existing Master Description</th>
                                <th>Status Category</th>
                                <th>Reason / Issue Details</th>
                                <th class="text-center" style="width: 110px;">Update DB</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                    $status = $r['status'];
                                    $badgeClass = 'bg-secondary';
                                    if ($status === 'NEW') $badgeClass = 'bg-success';
                                    elseif ($status === 'ALREADY EXISTS') $badgeClass = 'bg-info text-dark';
                                    elseif ($status === 'CONFLICT' || $status === 'CONFLICT IN SOURCE') $badgeClass = 'bg-danger';
                                    elseif ($status === 'DUPLICATE') $badgeClass = 'bg-dark';
                                    elseif ($status === 'INVALID') $badgeClass = 'bg-danger text-white';

                                    $filterCategory = 'ALL';
                                    if ($status === 'NEW') $filterCategory = 'NEW';
                                    elseif ($status === 'ALREADY EXISTS') $filterCategory = 'ALREADY EXISTS';
                                    elseif (str_contains($status, 'CONFLICT')) $filterCategory = 'CONFLICT';
                                    else $filterCategory = 'ERROR';
                                ?>
                                <tr class="preview-row" data-category="<?= $filterCategory ?>">
                                    <td class="text-center fw-bold text-muted"><?= $r['source_row'] ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-dark font-monospace fs-6 px-3 py-1"><?= htmlspecialchars((string)$r['code_raw']) ?></span>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?= htmlspecialchars((string)$r['name_raw']) ?>
                                    </td>
                                    <td class="small">
                                        <?php if (!empty($r['existing_name'])): ?>
                                            <span class="text-muted"><?= htmlspecialchars((string)$r['existing_name']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">None (New)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
                                    </td>
                                    <td class="small text-muted">
                                        <?= htmlspecialchars($r['reason']) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($status === 'CONFLICT'): ?>
                                            <div class="form-check form-switch d-flex justify-content-center m-0" title="Check to force update existing description in database">
                                                <input class="form-check-input" type="checkbox" name="force_apply_conflict_codes[]" value="<?= (int)$r['code_int'] ?>" id="chk_vc_<?= $r['source_row'] ?>">
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer Action Controls -->
            <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Displaying <strong><?= count($rows) ?></strong> parsed source rows. All database modifications are executed safely inside a transaction.
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= $appConfig['app_url'] ?>/masters/violation-codes/import" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-lg me-1"></i> Discard Preview
                    </a>
                    <?php if (($summary['new_codes_added'] ?? 0) > 0 || ($summary['db_conflicts'] ?? 0) > 0): ?>
                        <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow-sm" onclick="return confirm('Are you sure you want to commit these official violation code master updates?');">
                            <i class="bi bi-check-all me-1"></i> Apply Master Ingestion
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Interactive Client-side Filter JS Script -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const filterButtons = document.querySelectorAll("#statusFilterGroup button");
    const tableRows = document.querySelectorAll(".preview-row");

    filterButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            filterButtons.forEach(b => b.classList.remove("active"));
            this.classList.add("active");

            const filter = this.getAttribute("data-filter");

            tableRows.forEach(row => {
                const category = row.getAttribute("data-category");
                if (filter === "ALL" || category === filter) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        });
    });
});
</script>

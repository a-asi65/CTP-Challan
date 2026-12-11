<?php
// app/Views/import/violation_mapping_preview.php

$summary = $analysis['summary'] ?? [];
$rows = $analysis['rows'] ?? [];
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold text-dark m-0 d-flex align-items-center">
                <i class="bi bi-eye-fill text-primary me-2 fs-3"></i>
                Violation Code Mapping Analysis & Preview
            </h4>
            <span class="text-muted small">Uploaded File: <strong><?= htmlspecialchars($originalName ?? 'Spreadsheet') ?></strong></span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $appConfig['app_url'] ?>/import/violation-mapping/download-exceptions" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-file-earmark-arrow-down me-1"></i> Download Exception Report (CSV)
            </a>
            <a href="<?= $appConfig['app_url'] ?>/import/violation-mapping" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x-circle me-1"></i> Cancel
            </a>
        </div>
    </div>

    <!-- Pre-Import Reconciliation Counter Alert -->
    <div class="alert alert-secondary border-0 shadow-sm d-flex justify-content-between align-items-center py-2 px-3 mb-4">
        <div class="d-flex align-items-center">
            <i class="bi bi-database-check text-success fs-4 me-2"></i>
            <span class="small text-dark">
                <strong>Pre-Import Database Reconciliation State:</strong> Total Challans: <span class="badge bg-dark font-monospace"><?= number_format($summary['pre_import_challan_count'] ?? 0) ?></span> | Unique PSIDs: <span class="badge bg-dark font-monospace"><?= number_format($summary['pre_import_psid_count'] ?? 0) ?></span>
            </span>
        </div>
        <div>
            <span class="badge bg-success py-2 px-3 text-uppercase" style="letter-spacing: 0.5px;">
                <i class="bi bi-shield-lock-fill me-1"></i> Delimited Multi-Code Support (4+2 / 2+4 Format)
            </span>
        </div>
    </div>

    <!-- Summary KPI Cards Grid -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-primary border-4 p-3 h-100">
                <div class="text-muted small text-uppercase fw-bold">Total Source Rows</div>
                <div class="fs-3 fw-bold text-dark mt-1"><?= number_format($summary['total_source_rows'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;">Unique PSIDs: <?= number_format($summary['unique_psids'] ?? 0) ?></div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-info border-4 p-3 h-100">
                <div class="text-info small text-uppercase fw-bold">Format Breakdown</div>
                <div class="fs-3 fw-bold text-info mt-1"><?= number_format($summary['multi_violation_rows'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;"><?= number_format($summary['single_violation_rows'] ?? 0) ?> Single | <?= number_format($summary['multi_violation_rows'] ?? 0) ?> Multi (4+2)</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-success border-4 p-3 h-100 bg-success-subtle">
                <div class="text-success small text-uppercase fw-bold">New Relationships</div>
                <div class="fs-3 fw-bold text-success mt-1"><?= number_format($summary['new_relationships'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;">Ready to Attach</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-secondary border-4 p-3 h-100">
                <div class="text-secondary small text-uppercase fw-bold">Already Attached</div>
                <div class="fs-3 fw-bold text-secondary mt-1"><?= number_format($summary['already_existing'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;">Codes Attached in DB</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-warning border-4 p-3 h-100">
                <div class="text-warning small text-uppercase fw-bold">PSIDs Not Found</div>
                <div class="fs-3 fw-bold text-dark mt-1"><?= number_format($summary['psids_not_found'] ?? 0) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;">No Insert Performed</div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-2">
            <div class="card shadow-sm border-0 border-start border-danger border-4 p-3 h-100">
                <div class="text-danger small text-uppercase fw-bold">Invalid / Dupes</div>
                <div class="fs-3 fw-bold text-danger mt-1"><?= number_format(($summary['invalid_format_rows'] ?? 0) + ($summary['invalid_violation_codes'] ?? 0) + ($summary['duplicate_source_relationships'] ?? 0)) ?></div>
                <div class="small text-muted" style="font-size: 0.72rem;"><?= number_format($summary['invalid_format_rows'] ?? 0) ?> Format Error | <?= number_format($summary['duplicate_source_relationships'] ?? 0) ?> Dupes</div>
            </div>
        </div>
    </div>

    <!-- Interactive Filters & Table Form -->
    <form action="<?= $appConfig['app_url'] ?>/import/violation-mapping/commit" method="POST" id="commitForm">
        <input type="hidden" name="_csrf_token" value="<?= \App\Core\Csrf::token() ?>">

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="m-0 fw-bold me-2"><i class="bi bi-list-check me-1"></i> Row Analysis Results</h6>
                    <div class="btn-group btn-group-sm" role="group" id="statusFilterGroup">
                        <button type="button" class="btn btn-outline-dark active" data-filter="ALL">All (<?= count($rows) ?>)</button>
                        <button type="button" class="btn btn-outline-success" data-filter="NEW RELATIONSHIP">New Relationships (<?= $summary['new_relationships'] ?? 0 ?>)</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="ALREADY EXISTS">Already Attached (<?= $summary['already_existing'] ?? 0 ?>)</button>
                        <button type="button" class="btn btn-outline-warning" data-filter="PSID NOT FOUND">Not Found (<?= $summary['psids_not_found'] ?? 0 ?>)</button>
                        <button type="button" class="btn btn-outline-danger" data-filter="ERROR">Errors / Format (<?= ($summary['invalid_format_rows'] ?? 0) + ($summary['invalid_violation_codes'] ?? 0) + ($summary['duplicate_source_relationships'] ?? 0) ?>)</button>
                    </div>
                </div>

                <div>
                    <?php if (($summary['new_relationships'] ?? 0) > 0): ?>
                        <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow-sm" onclick="return confirm('Are you sure you want to apply all valid violation code mapping updates to the production database?');">
                            <i class="bi bi-check-all me-1"></i> Apply Valid Mapping Updates (<?= number_format($summary['new_relationships'] ?? 0) ?> Relationships)
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary btn-sm px-4 fw-bold" disabled>
                            <i class="bi bi-slash-circle me-1"></i> No New Relationships to Apply
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 550px;">
                    <table class="table table-hover table-striped align-middle mb-0 small" id="previewTable">
                        <thead class="table-light sticky-top shadow-sm">
                            <tr>
                                <th class="text-center" style="width: 70px;">Excel Row</th>
                                <th class="font-monospace">Complete PSID (Col B)</th>
                                <th class="text-center bg-light">Violation Code (Col C)</th>
                                <th>Canonical Code Set</th>
                                <th>Status Category</th>
                                <th>Reason / Action Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                    $status = $r['status'];
                                    $badgeClass = 'bg-secondary';
                                    if ($status === 'NEW RELATIONSHIP') $badgeClass = 'bg-success';
                                    elseif ($status === 'ALREADY EXISTS') $badgeClass = 'bg-secondary';
                                    elseif ($status === 'PSID NOT FOUND') $badgeClass = 'bg-warning text-dark';
                                    elseif ($status === 'DUPLICATE SOURCE RELATIONSHIP') $badgeClass = 'bg-dark';
                                    elseif (str_contains($status, 'INVALID')) $badgeClass = 'bg-danger text-white';

                                    // Filter category grouping
                                    $filterCategory = 'ALL';
                                    if ($status === 'NEW RELATIONSHIP') $filterCategory = 'NEW RELATIONSHIP';
                                    elseif ($status === 'ALREADY EXISTS') $filterCategory = 'ALREADY EXISTS';
                                    elseif ($status === 'PSID NOT FOUND') $filterCategory = 'PSID NOT FOUND';
                                    else $filterCategory = 'ERROR';
                                ?>
                                <tr class="preview-row" data-category="<?= $filterCategory ?>">
                                    <td class="text-center fw-bold text-muted"><?= $r['source_row'] ?></td>
                                    <td class="font-monospace fw-bold text-primary"><?= htmlspecialchars($r['generated_psid']) ?></td>
                                    <td class="text-center fw-bold bg-light text-dark">
                                        <span class="badge bg-primary fs-6 px-3 py-1"><?= htmlspecialchars($r['violation_code_raw']) ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['parsed_codes'])): ?>
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php foreach ($r['parsed_codes'] as $vc): ?>
                                                    <span class="badge bg-dark font-monospace" title="<?= htmlspecialchars($vc['name']) ?>">
                                                        Code <?= htmlspecialchars((string)$vc['code']) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
                                    </td>
                                    <td class="small text-muted">
                                        <?= htmlspecialchars($r['reason']) ?>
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
                    Displaying <strong><?= count($rows) ?></strong> parsed source rows. All database updates will be wrapped in a safe transaction.
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= $appConfig['app_url'] ?>/import/violation-mapping" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-lg me-1"></i> Discard Preview
                    </a>
                    <?php if (($summary['new_relationships'] ?? 0) > 0): ?>
                        <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow-sm" onclick="return confirm('Are you sure you want to apply all valid violation code mapping updates to the production database?');">
                            <i class="bi bi-check-all me-1"></i> Apply Valid Mapping Updates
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

<?php
// app/Views/masters/violation_codes_index.php
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold text-dark m-0 d-flex align-items-center">
                <i class="bi bi-card-checklist text-success me-2 fs-3"></i>
                Official Violation Codes Master Registry
            </h4>
            <span class="text-muted small">City Traffic Police Faisalabad — Traffic Violation Codes & Official Descriptions</span>
        </div>
    </div>

    <!-- Master Registry Table Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-dark"><i class="bi bi-table me-1"></i> Registered Official Violation Codes</h6>
            <span class="badge bg-success-subtle text-success border border-success font-monospace">Total Registered: <?= count($violationCodes) ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 70px;">Sr.#</th>
                            <th class="text-center" style="width: 120px;">Code</th>
                            <th>Violation Description / Official Name</th>
                            <th class="text-center" style="width: 120px;">Status</th>
                            <th class="text-center" style="width: 150px;">Created Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($violationCodes)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-1 d-block text-secondary mb-2"></i>
                                    No official violation codes registered yet in master database.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $sr = 1; foreach ($violationCodes as $vc): ?>
                                <tr>
                                    <td class="text-center fw-bold text-muted"><?= $sr++ ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-dark font-monospace fs-6 px-3 py-1"><?= htmlspecialchars((string)$vc['code']) ?></span>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?= htmlspecialchars((string)$vc['name']) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (strtoupper((string)$vc['status']) === 'ACTIVE'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> ACTIVE</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?= htmlspecialchars((string)$vc['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-muted font-monospace">
                                        <?= htmlspecialchars(substr((string)($vc['created_at'] ?? ''), 0, 10)) ?>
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

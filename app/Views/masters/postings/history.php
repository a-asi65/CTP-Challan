<!-- app/Views/masters/postings/history.php -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark">
            <i class="bi bi-clock-history text-success me-2"></i>Officer Sector Posting History
        </h4>
        <p class="text-muted small mb-0">Detailed chronological record of sector assignments and historical performance for Warden / Officer.</p>
    </div>
    <div>
        <a href="<?= $appConfig['app_url'] ?>/masters/postings" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Posting Management
        </a>
    </div>
</div>

<!-- Officer Profile Summary Card -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="d-flex align-items-center mb-2">
                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($officer['officer_name']) ?></h5>
                        <div class="small text-muted">
                            <span class="badge bg-secondary font-monospace me-2"><?= htmlspecialchars($officer['badge_number']) ?></span>
                            <span><?= htmlspecialchars($officer['rank'] ?? 'Traffic Warden') ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-5 text-md-end mt-3 mt-md-0 border-start ps-4">
                <div class="small text-muted uppercase fw-semibold">Current Active Posting</div>
                <div class="fs-6 fw-bold text-success mt-1">
                    <i class="bi bi-geo-alt-fill me-1"></i><?= htmlspecialchars($officer['current_sector_name']) ?>
                </div>
                <div class="small text-secondary">
                    Circle: <strong><?= htmlspecialchars($officer['current_circle_name']) ?></strong>
                    <?php if (!empty($activePosting['posting_start_date'])): ?>
                        | Posted Since: <strong class="font-monospace"><?= date('d M Y', strtotime($activePosting['posting_start_date'])) ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Historical Data Protection Alert -->
<div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
    <i class="bi bi-shield-check fs-4 me-3 text-info"></i>
    <div class="small">
        <strong>Immutable Historical Performance:</strong> The challan counts below represent actual offenses recorded by <?= htmlspecialchars($officer['officer_name']) ?> strictly during each posting date interval. Transfers never re-attribute past challans to new sectors.
    </div>
</div>

<!-- Posting History Timeline Table -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="m-0 fw-bold text-dark"><i class="bi bi-list-columns-reverse me-2 text-success"></i> Posting Period Timeline</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="bg-light">
                    <tr>
                        <th width="40" class="text-center">#</th>
                        <th>Circle</th>
                        <th>Sector Assigned</th>
                        <th>Posting Start Date</th>
                        <th>Posting End Date</th>
                        <th class="text-center">Period Status</th>
                        <th class="text-end">Challans Issued</th>
                        <th class="text-end">Fine Collected</th>
                        <th>Remarks / Order Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($postingHistory)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i> No posting history records found for this officer.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($postingHistory as $idx => $ph): ?>
                            <tr class="<?= $ph['status'] === 'ACTIVE' ? 'table-success-subtle' : '' ?>">
                                <td class="text-center fw-bold text-secondary"><?= count($postingHistory) - $idx ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border"><i class="bi bi-diagram-3 me-1"></i><?= htmlspecialchars($ph['circle_name']) ?></span>
                                </td>
                                <td>
                                    <strong class="text-dark"><i class="bi bi-geo-alt me-1 text-success"></i><?= htmlspecialchars($ph['sector_name']) ?></strong>
                                    <small class="text-muted font-monospace d-block"><?= htmlspecialchars($ph['sector_code']) ?></small>
                                </td>
                                <td class="font-monospace text-dark fw-semibold">
                                    <?= date('d M Y', strtotime($ph['posting_start_date'])) ?>
                                </td>
                                <td class="font-monospace text-dark">
                                    <?php if ($ph['posting_end_date']): ?>
                                        <?= date('d M Y', strtotime($ph['posting_end_date'])) ?>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success">Present (Active)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($ph['status'] === 'ACTIVE'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> CURRENT ACTIVE</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">HISTORICAL</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    <?= number_format($ph['challan_count']) ?>
                                </td>
                                <td class="text-end font-monospace fw-semibold text-success">
                                    PKR <?= number_format($ph['total_fine'], 2) ?>
                                </td>
                                <td class="small text-muted">
                                    <?= htmlspecialchars($ph['remarks'] ?? '—') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

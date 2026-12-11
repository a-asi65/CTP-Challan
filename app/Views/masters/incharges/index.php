<?php
// app/Views/masters/incharges/index.php
$incharges = $incharges ?? $currentIncharges ?? [];
$allSectors = $allSectors ?? $sectors ?? [];
$allOfficers = $allOfficers ?? $officers ?? [];
$allCircles = $allCircles ?? $circles ?? [];

$activeInchargeMap = [];
if (!empty($incharges)) {
    foreach ($incharges as $inc) {
        if (!empty($inc['has_incharge']) && !empty($inc['officer_id'])) {
            $activeInchargeMap[(int)$inc['officer_id']] = [
                'sector_id' => (int)($inc['sector_id'] ?? 0),
                'sector_name' => $inc['sector_name'] ?? 'a sector',
                'officer_name' => $inc['officer_name'] ?? 'Officer',
                'effective_from' => $inc['effective_from'] ?? '',
            ];
        }
    }
}
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Sector Incharge Management</h1>
        <p class="text-muted small m-0">Declare, Manage & Audit Date-Effective Sector Incharge Assignments</p>
    </div>
    <?php if (\App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE'])): ?>
    <button class="btn btn-success btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#assignInchargeModal">
        <i class="bi bi-person-plus-fill me-1"></i> Declare Sector Incharge
    </button>
    <?php endif; ?>
</div>

<!-- Info Alert Callout -->
<div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
    <i class="bi bi-shield-check text-info fs-3 me-3"></i>
    <div>
        <strong class="d-block text-dark">Multi-Incharge Date-Effective Command System</strong>
        <span class="small text-secondary">
            Traffic sectors support <strong>multiple concurrent Sector Incharges</strong>. Declaring a new Sector Incharge adds an active assignment without restricting or auto-closing existing active incharges. Historical performance attribution is maintained for all active incharges across their designated command dates.
        </span>
    </div>
</div>

<!-- Current Incharges Grid / Table -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title m-0 fs-6 fw-bold text-dark">
            <i class="bi bi-geo-alt-fill text-success me-2"></i> Current Sector Incharge Assignments (<?= count($incharges) ?> Active)
        </h5>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-semibold">
            <i class="bi bi-check-circle me-1"></i> Date-Effective Sync Active
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0 datatable">
                <thead class="table-light">
                    <tr>
                        <th>Sector Name</th>
                        <th>Circle Jurisdiction</th>
                        <th>Current Incharge (Officer)</th>
                        <th>Belt # / Rank</th>
                        <th>Effective From</th>
                        <th>Effective To</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width: 160px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($incharges)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-person-x display-6 d-block mb-2 text-warning"></i>
                                No active Sector Incharge declarations found in the database.
                                <p class="small text-muted mb-0">Click <strong>"Declare Sector Incharge"</strong> above to assign incharge responsibility to an officer.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($incharges as $inc): ?>
                            <tr>
                                <td>
                                    <strong class="fw-bold text-dark fs-6 d-block"><?= htmlspecialchars((string)($inc['sector_name'] ?? 'N/A')) ?></strong>
                                </td>
                                <td class="small text-muted">
                                    <i class="bi bi-diagram-3 me-1 text-primary"></i> <?= htmlspecialchars((string)($inc['circle_name'] ?? 'N/A')) ?>
                                </td>
                                <td>
                                    <?php if (!empty($inc['officer_name'])): ?>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar me-2 bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; font-size: 0.85rem; font-weight: bold;">
                                                <?= strtoupper(substr((string)$inc['officer_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <strong class="text-dark d-block"><?= htmlspecialchars((string)$inc['officer_name']) ?></strong>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted italic"><i class="bi bi-exclamation-circle me-1 text-warning"></i> Vacant / Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($inc['rank'])): ?>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars((string)($inc['rank'] ?? 'Traffic Warden')) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-dark font-monospace">
                                    <?php if (!empty($inc['effective_from'])): ?>
                                        <i class="bi bi-calendar-check text-success me-1"></i> <?= date('d M Y', strtotime((string)$inc['effective_from'])) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-dark font-monospace">
                                    <?php if (!empty($inc['effective_to'])): ?>
                                        <i class="bi bi-calendar-x text-danger me-1"></i> <?= date('d M Y', strtotime((string)$inc['effective_to'])) ?>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Present (Active)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($inc['status']) && $inc['status'] === 'ACTIVE'): ?>
                                        <span class="badge bg-success px-3 py-1"><i class="bi bi-check-circle me-1"></i> ACTIVE</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary px-3 py-1">INACTIVE</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary btn-view-history" 
                                                data-sector-id="<?= (int)($inc['sector_id'] ?? $inc['id'] ?? 0) ?>" 
                                                data-sector-name="<?= htmlspecialchars((string)($inc['sector_name'] ?? 'Sector')) ?>"
                                                title="View Sector Incharge Timeline History">
                                            <i class="bi bi-clock-history"></i> History
                                        </button>
                                        <?php if (\App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE']) && !empty($inc['assignment_id']) && $inc['status'] === 'ACTIVE'): ?>
                                            <button type="button" class="btn btn-outline-warning text-dark btn-edit-assignment"
                                                    data-assignment-id="<?= (int)$inc['assignment_id'] ?>"
                                                    data-sector-id="<?= (int)($inc['sector_id'] ?? 0) ?>"
                                                    data-sector-name="<?= htmlspecialchars((string)($inc['sector_name'] ?? '')) ?>"
                                                    data-officer-id="<?= (int)($inc['officer_id'] ?? 0) ?>"
                                                    data-officer-name="<?= htmlspecialchars((string)($inc['officer_name'] ?? '')) ?>"
                                                    data-belt-no="<?= htmlspecialchars((string)($inc['belt_no'] ?? '')) ?>"
                                                    data-effective-from="<?= htmlspecialchars((string)($inc['effective_from'] ?? '')) ?>"
                                                    data-effective-to="<?= htmlspecialchars((string)($inc['effective_to'] ?? '')) ?>"
                                                    data-reason="<?= htmlspecialchars((string)($inc['reason'] ?? '')) ?>"
                                                    data-remarks="<?= htmlspecialchars((string)($inc['remarks'] ?? '')) ?>"
                                                    title="Edit Sector Incharge Assignment">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-close-assignment"
                                                    data-assignment-id="<?= (int)$inc['assignment_id'] ?>"
                                                    data-sector-name="<?= htmlspecialchars((string)$inc['sector_name']) ?>"
                                                    data-officer-name="<?= htmlspecialchars((string)$inc['officer_name']) ?>"
                                                    data-effective-from="<?= htmlspecialchars((string)$inc['effective_from']) ?>"
                                                    title="Close Active Assignment">
                                                <i class="bi bi-x-circle"></i> Close
                                            </button>
                                        <?php elseif (\App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE']) && (empty($inc['assignment_id']) || $inc['status'] !== 'ACTIVE')): ?>
                                            <button type="button" class="btn btn-outline-success btn-assign-sector"
                                                    data-sector-id="<?= (int)($inc['sector_id'] ?? $inc['id'] ?? 0) ?>"
                                                    data-sector-name="<?= htmlspecialchars((string)($inc['sector_name'] ?? 'Sector')) ?>"
                                                    title="Declare Incharge for this Sector">
                                                <i class="bi bi-person-plus"></i> Assign
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Declare New Sector Incharge -->
<div class="modal fade" id="assignInchargeModal" tabindex="-1" aria-labelledby="assignInchargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <form action="<?= $appConfig['app_url'] ?>/masters/incharges/assign" method="POST" id="assignInchargeForm">
                <?= $csrfField ?>
                <div class="modal-header bg-success text-white py-3">
                    <h5 class="modal-title fs-6 fw-bold" id="assignInchargeModalLabel">
                        <i class="bi bi-person-badge me-2"></i> Declare Sector Incharge
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Select Traffic Sector <span class="text-danger">*</span></label>
                            <select name="sector_id" id="modalSectorSelect" class="form-select" required>
                                <option value="">-- Choose Sector --</option>
                                <?php foreach ($allSectors as $sec): ?>
                                    <option value="<?= (int)$sec['id'] ?>" data-circle-id="<?= (int)($sec['circle_id'] ?? 0) ?>">
                                        [<?= htmlspecialchars((string)($sec['code'] ?? $sec['sector_code'] ?? 'SEC')) ?>] <?= htmlspecialchars((string)($sec['name'] ?? $sec['sector_name'] ?? 'Sector')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-person-search me-1 text-primary"></i> Select Officer / Warden <span class="text-danger">*</span>
                            </label>
                            
                            <!-- Hot Search Input Box -->
                            <div class="position-relative mb-2">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-search text-primary"></i></span>
                                    <input type="text" id="assignOfficerHotSearch" class="form-control border-start-0 ps-0" placeholder="Type Warden Name or Belt #..." autocomplete="off">
                                    <button type="button" class="btn btn-outline-secondary" id="clearAssignOfficerHotSearch" style="display: none;" title="Clear Search">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                                <div id="assignOfficerHotSearchStatus" class="form-text small text-success fw-semibold mt-1" style="display: none; font-size: 0.78rem;"></div>
                            </div>

                            <select name="officer_id" id="assignOfficerSelect" class="form-select form-select-sm" required>
                                <option value="">-- Choose Officer --</option>
                                <?php foreach ($allOfficers as $off): ?>
                                    <?php 
                                        $offId = (int)$off['id'];
                                        $name = $off['name'] ?? $off['officer_name'] ?? 'Officer';
                                        $belt = $off['belt_no'] ?? $off['badge_number'] ?? 'N/A';
                                        $secName = $off['current_sector_name'] ?? $off['sector_name'] ?? 'Unassigned';
                                        $isActiveIncharge = isset($activeInchargeMap[$offId]);
                                        $inchargeSectorName = $isActiveIncharge ? $activeInchargeMap[$offId]['sector_name'] : '';
                                    ?>
                                    <option value="<?= $offId ?>" 
                                            data-name="<?= htmlspecialchars($name) ?>" 
                                            data-belt="<?= htmlspecialchars($belt) ?>"
                                            data-sector="<?= htmlspecialchars($secName) ?>"
                                            data-sector-id="<?= (int)($off['current_sector_id'] ?? $off['sector_id'] ?? 0) ?>"
                                            data-circle-id="<?= (int)($off['circle_id'] ?? $off['current_circle_id'] ?? 0) ?>"
                                            data-is-incharge="<?= $isActiveIncharge ? '1' : '0' ?>"
                                            data-incharge-sector="<?= htmlspecialchars($inchargeSectorName) ?>">
                                        <?= htmlspecialchars($name) ?> (Belt #<?= htmlspecialchars($belt) ?>) <?= $isActiveIncharge ? '⚠️ [ACTIVE INCHARGE: ' . htmlspecialchars($inchargeSectorName) . ']' : '— [' . htmlspecialchars($secName) . ']' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Effective From Date <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            <small class="text-muted">Start date of incharge command</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Effective To Date (Optional)</label>
                            <input type="date" name="effective_to" class="form-control">
                            <small class="text-muted">Leave empty for open-ended active assignment</small>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-dark">Reason / Official Order Reference</label>
                            <input type="text" name="reason" class="form-control" placeholder="e.g. CTO Order No. 4521/CTP dated 11-Sep-2026">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-dark">Additional Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="Optional internal notes or remarks"></textarea>
                        </div>

                        <!-- Officer Conflict Alert Callout -->
                        <div class="col-md-12">
                            <div id="officerConflictAlert" class="alert alert-danger p-3 small mb-0 shadow-xs border-start border-4 border-danger" style="display: none;">
                                <div class="d-flex align-items-start">
                                    <i class="bi bi-exclamation-octagon-fill text-danger fs-5 me-2 mt-0"></i>
                                    <div>
                                        <strong class="d-block text-dark mb-1">Incharge Assignment Blocked</strong>
                                        <span id="officerConflictText">This officer is already an active Sector Incharge.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="submitDeclareBtn" class="btn btn-success btn-sm"><i class="bi bi-check-circle me-1"></i> Declare Incharge</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Close Active Assignment -->
<div class="modal fade" id="closeInchargeModal" tabindex="-1" aria-labelledby="closeInchargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <form action="<?= $appConfig['app_url'] ?>/masters/incharges/close" method="POST">
                <?= $csrfField ?>
                <input type="hidden" name="assignment_id" id="close_assignment_id" value="">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title fs-6 fw-bold" id="closeInchargeModalLabel">
                        <i class="bi bi-x-circle me-2"></i> Close Active Sector Incharge Assignment
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-warning border-0 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> This action will terminate the active incharge status on the specified end date.
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Sector Name</label>
                        <input type="text" id="close_sector_name" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Officer / Incharge</label>
                        <input type="text" id="close_officer_name" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Effective End Date <span class="text-danger">*</span></label>
                        <input type="date" name="effective_to" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Reason for Relieving</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="e.g. Transferred to another sector / Relieved of charge"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-check-circle me-1"></i> Close Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Sector Incharge Assignment -->
<div class="modal fade" id="editInchargeModal" tabindex="-1" aria-labelledby="editInchargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <form action="<?= $appConfig['app_url'] ?>/masters/incharges/update" method="POST" id="editInchargeForm">
                <?= $csrfField ?>
                <input type="hidden" name="assignment_id" id="edit_assignment_id" value="">
                <div class="modal-header bg-warning text-dark py-3">
                    <h5 class="modal-title fs-6 fw-bold" id="editInchargeModalLabel">
                        <i class="bi bi-pencil-square me-2"></i> Edit / Transfer Sector Incharge Assignment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Traffic Sector <span class="text-danger">*</span></label>
                            <select name="sector_id" id="editSectorSelect" class="form-select" required>
                                <option value="">-- Choose Sector --</option>
                                <?php foreach ($allSectors as $sec): ?>
                                    <option value="<?= (int)$sec['id'] ?>" data-circle-id="<?= (int)($sec['circle_id'] ?? 0) ?>">
                                        [<?= htmlspecialchars((string)($sec['code'] ?? $sec['sector_code'] ?? 'SEC')) ?>] <?= htmlspecialchars((string)($sec['name'] ?? $sec['sector_name'] ?? 'Sector')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-person-search me-1 text-primary"></i> Select Officer / Warden <span class="text-danger">*</span>
                            </label>
                            <select name="officer_id" id="editOfficerSelect" class="form-select" required>
                                <option value="">-- Choose Officer --</option>
                                <?php foreach ($allOfficers as $off): ?>
                                    <?php 
                                        $offId = (int)$off['id'];
                                        $name = $off['name'] ?? $off['officer_name'] ?? 'Officer';
                                        $belt = $off['belt_no'] ?? $off['badge_number'] ?? 'N/A';
                                        $secName = $off['current_sector_name'] ?? $off['sector_name'] ?? 'Unassigned';
                                    ?>
                                    <option value="<?= $offId ?>">
                                        <?= htmlspecialchars($name) ?> (Belt #<?= htmlspecialchars($belt) ?>) — [<?= htmlspecialchars($secName) ?>]
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Effective From Date <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" id="edit_effective_from" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Effective To Date (Optional)</label>
                            <input type="date" name="effective_to" id="edit_effective_to" class="form-control">
                            <small class="text-muted">Leave empty if assignment is ongoing</small>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-dark">Reason / Official Order Reference</label>
                            <input type="text" name="reason" id="edit_reason" class="form-control" placeholder="e.g. CTO Order No. 4521/CTP">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-dark">Additional Remarks</label>
                            <textarea name="remarks" id="edit_remarks" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold"><i class="bi bi-check-circle me-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Offcanvas / Modal: Sector Incharge History -->
<div class="modal fade" id="inchargeHistoryModal" tabindex="-1" aria-labelledby="inchargeHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fs-6 fw-bold" id="inchargeHistoryModalLabel">
                    <i class="bi bi-clock-history text-warning me-2"></i> Incharge Timeline History — <span id="historySectorName"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Officer / Warden</th>
                                <th>Belt No</th>
                                <th>Effective From</th>
                                <th>Effective To</th>
                                <th>Status</th>
                                <th>Order Ref / Reason</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody">
                            <!-- Populated via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Close assignment button handler
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-close-assignment');
        if (btn) {
            const assignmentId = btn.getAttribute('data-assignment-id');
            const sectorName = btn.getAttribute('data-sector-name');
            const officerName = btn.getAttribute('data-officer-name');

            document.getElementById('close_assignment_id').value = assignmentId;
            document.getElementById('close_sector_name').value = sectorName;
            document.getElementById('close_officer_name').value = officerName;

            const modal = new bootstrap.Modal(document.getElementById('closeInchargeModal'));
            modal.show();
        }
    });

    // Assign sector button handler (from row for vacant/unassigned sector)
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-assign-sector');
        if (btn) {
            const sectorId = btn.getAttribute('data-sector-id');
            const sectorSelect = document.getElementById('modalSectorSelect');
            if (sectorSelect && sectorId) {
                sectorSelect.value = sectorId;
                if (typeof filterAssignOfficers === 'function') {
                    filterAssignOfficers();
                }
            }
            const modal = new bootstrap.Modal(document.getElementById('assignInchargeModal'));
            modal.show();
        }
    });

    // Edit assignment button handler
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-edit-assignment');
        if (btn) {
            document.getElementById('edit_assignment_id').value = btn.getAttribute('data-assignment-id') || '';
            const secSelect = document.getElementById('editSectorSelect');
            if (secSelect) secSelect.value = btn.getAttribute('data-sector-id') || '';
            const offSelect = document.getElementById('editOfficerSelect');
            if (offSelect) offSelect.value = btn.getAttribute('data-officer-id') || '';
            document.getElementById('edit_effective_from').value = btn.getAttribute('data-effective-from') || '';
            document.getElementById('edit_effective_to').value = btn.getAttribute('data-effective-to') || '';
            document.getElementById('edit_reason').value = btn.getAttribute('data-reason') || '';
            document.getElementById('edit_remarks').value = btn.getAttribute('data-remarks') || '';

            const modal = new bootstrap.Modal(document.getElementById('editInchargeModal'));
            modal.show();
        }
    });

    // History button handler
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-view-history');
        if (btn) {
            const sectorId = btn.getAttribute('data-sector-id');
            const sectorName = btn.getAttribute('data-sector-name');

            document.getElementById('historySectorName').textContent = sectorName;
            const tbody = document.getElementById('historyTableBody');

            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Loading timeline history...
                    </td>
                </tr>
            `;

            const modal = new bootstrap.Modal(document.getElementById('inchargeHistoryModal'));
            modal.show();

            const baseUrl = '<?= $appConfig['app_url'] ?>';
            fetch(`${baseUrl}/masters/incharges/history?sector_id=${sectorId}`)
                .then(res => res.json())
                .then(data => {
                    if (!data.success && data.status !== 'success') {
                        tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-3">Failed to load history data.</td></tr>`;
                        return;
                    }

                    const history = data.data || data.history || [];
                    if (history.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-4"><i class="bi bi-info-circle me-1"></i> No incharge assignment history found for this sector.</td></tr>`;
                        return;
                    }

                    let html = '';
                    history.forEach((row, idx) => {
                        const statusBadge = (row.status === 'ACTIVE') 
                            ? `<span class="badge bg-success">ACTIVE</span>` 
                            : `<span class="badge bg-secondary">CLOSED</span>`;

                        const effectiveTo = row.effective_to ? escapeHtml(row.effective_to) : '<span class="text-success fw-bold">Present</span>';

                        html += `
                            <tr>
                                <td class="text-muted small">${idx + 1}</td>
                                <td><strong class="text-dark">${escapeHtml(row.officer_name)}</strong></td>
                                <td class="font-monospace small">${escapeHtml(row.belt_no || '-')}</td>
                                <td class="small font-monospace">${escapeHtml(row.effective_from)}</td>
                                <td class="small font-monospace">${effectiveTo}</td>
                                <td>${statusBadge}</td>
                                <td class="small text-muted">${escapeHtml(row.reason || row.remarks || '-')}</td>
                            </tr>
                        `;
                    });

                    tbody.innerHTML = html;
                })
                .catch(err => {
                    tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-3"><i class="bi bi-exclamation-triangle me-1"></i> Error connecting to server.</td></tr>`;
                });
        }
    });

    // Hot Search for Officer Selection & Pre-posting Conflict Validation
    const modalAssign = document.getElementById('assignInchargeModal');
    const assignForm = document.getElementById('assignInchargeForm');
    const hotSearchInput = document.getElementById('assignOfficerHotSearch');
    const clearHotSearchBtn = document.getElementById('clearAssignOfficerHotSearch');
    const officerSelect = document.getElementById('assignOfficerSelect');
    const statusText = document.getElementById('assignOfficerHotSearchStatus');
    const conflictAlert = document.getElementById('officerConflictAlert');
    const conflictText = document.getElementById('officerConflictText');
    const submitBtn = document.getElementById('submitDeclareBtn');

    function checkOfficerInchargeConflict() {
        if (!officerSelect) return true;

        const selectedOpt = officerSelect.options[officerSelect.selectedIndex];
        if (!selectedOpt || !selectedOpt.value) {
            if (conflictAlert) conflictAlert.style.display = 'none';
            if (submitBtn) submitBtn.disabled = false;
            return true;
        }

        const isIncharge = selectedOpt.getAttribute('data-is-incharge') === '1';
        const inchargeSector = selectedOpt.getAttribute('data-incharge-sector') || 'another sector';
        const officerName = selectedOpt.getAttribute('data-name') || 'This officer';

        if (isIncharge) {
            if (conflictAlert && conflictText) {
                conflictText.innerHTML = `<strong>${escapeHtml(officerName)}</strong> is currently active as Sector Incharge for <strong>${escapeHtml(inchargeSector)}</strong>. An officer cannot be declared as incharge of two sectors simultaneously. Please close his active assignment in ${escapeHtml(inchargeSector)} before declaring him as incharge of another sector.`;
                conflictAlert.style.display = 'block';
            }
            if (submitBtn) submitBtn.disabled = true;
            return false;
        } else {
            if (conflictAlert) conflictAlert.style.display = 'none';
            if (submitBtn) submitBtn.disabled = false;
            return true;
        }
    }

    const modalSectorSelect = document.getElementById('modalSectorSelect');

    function filterAssignOfficers() {
        if (!officerSelect) return;

        const query = hotSearchInput ? hotSearchInput.value.toLowerCase().trim() : '';
        const selectedSectorOpt = modalSectorSelect && modalSectorSelect.selectedIndex >= 0 ? modalSectorSelect.options[modalSectorSelect.selectedIndex] : null;
        const selectedSectorId = (selectedSectorOpt && selectedSectorOpt.value) ? selectedSectorOpt.value : '';
        const selectedCircleId = (selectedSectorOpt && selectedSectorOpt.getAttribute('data-circle-id')) ? selectedSectorOpt.getAttribute('data-circle-id') : '';

        const options = Array.from(officerSelect.options);
        let matchCount = 0;
        let lastMatchedVal = '';

        if (clearHotSearchBtn) {
            clearHotSearchBtn.style.display = query.length > 0 ? 'inline-block' : 'none';
        }

        options.forEach(opt => {
            if (!opt.value) {
                opt.style.display = '';
                opt.hidden = false;
                opt.disabled = false;
                return;
            }

            const name = (opt.getAttribute('data-name') || '').toLowerCase();
            const belt = (opt.getAttribute('data-belt') || '').toLowerCase();
            const sector = (opt.getAttribute('data-sector') || '').toLowerCase();
            const optSectorId = opt.getAttribute('data-sector-id') || '0';
            const optCircleId = opt.getAttribute('data-circle-id') || '0';
            const fullText = opt.textContent.toLowerCase();

            let matches = true;

            // Sector & Circle filtering
            if (selectedSectorId !== '') {
                if (optSectorId !== selectedSectorId) {
                    if (selectedCircleId !== '' && optCircleId !== selectedCircleId && optCircleId !== '0') {
                        matches = false;
                    }
                }
            }

            // Hot search filtering
            if (query !== '') {
                if (!name.includes(query) && !belt.includes(query) && !sector.includes(query) && !fullText.includes(query)) {
                    matches = false;
                }
            }

            if (matches) {
                opt.style.display = '';
                opt.hidden = false;
                opt.disabled = false;
                matchCount++;
                lastMatchedVal = opt.value;
            } else {
                opt.style.display = 'none';
                opt.hidden = true;
                opt.disabled = true;
                if (opt.selected) {
                    opt.selected = false;
                }
            }
        });

        if (statusText) {
            if (query.length > 0 || selectedSectorId !== '') {
                statusText.style.display = 'block';
                let statusMsg = `<i class="bi bi-funnel-fill me-1"></i> Found ${matchCount} matching officer(s)`;
                if (selectedSectorId !== '') {
                    const secLabel = selectedSectorOpt ? selectedSectorOpt.textContent.trim() : '';
                    statusMsg += ` for ${secLabel}`;
                }
                statusText.innerHTML = statusMsg;
            } else {
                statusText.style.display = 'none';
                statusText.innerHTML = '';
            }
        }

        if ((query.length > 0 || selectedSectorId !== '') && matchCount === 1 && lastMatchedVal) {
            officerSelect.value = lastMatchedVal;
        }

        checkOfficerInchargeConflict();
    }

    if (modalSectorSelect) {
        modalSectorSelect.addEventListener('change', filterAssignOfficers);
    }

    if (officerSelect) {
        officerSelect.addEventListener('change', checkOfficerInchargeConflict);
    }

    if (hotSearchInput) {
        hotSearchInput.addEventListener('input', filterAssignOfficers);
    }

    if (clearHotSearchBtn) {
        clearHotSearchBtn.addEventListener('click', function() {
            hotSearchInput.value = '';
            filterAssignOfficers();
            hotSearchInput.focus();
        });
    }

    if (assignForm) {
        assignForm.addEventListener('submit', function(e) {
            if (!checkOfficerInchargeConflict()) {
                e.preventDefault();
                e.stopPropagation();
                alert("Assignment Blocked: An officer cannot be declared as incharge of two sectors simultaneously. Please close the active assignment first.");
                return false;
            }
        });
    }

    if (modalAssign) {
        modalAssign.addEventListener('shown.bs.modal', function() {
            if (hotSearchInput) {
                hotSearchInput.focus();
            }
            checkOfficerInchargeConflict();
        });

        modalAssign.addEventListener('hidden.bs.modal', function() {
            if (hotSearchInput) {
                hotSearchInput.value = '';
                filterAssignOfficers();
            }
            if (conflictAlert) conflictAlert.style.display = 'none';
            if (submitBtn) submitBtn.disabled = false;
        });
    }
});
</script>

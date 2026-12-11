<?php
// app/Views/masters/officers.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Traffic Officers Master Registry</h1>
        <p class="text-muted small m-0">Manage Traffic Wardens & Duty Sector Assignments</p>
    </div>
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addOfficerModal">
        <i class="bi bi-person-plus me-1"></i> Register New Officer
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0 datatable">
                <thead class="table-light">
                    <tr>
                        <th>Officer ID</th>
                        <th>Belt #</th>
                        <th>Full Name</th>
                        <th>Rank / Designation</th>
                        <th>Current Assigned Sector</th>
                        <th>Status</th>
                        <th>Registered Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($officers as $off): ?>
                        <tr>
                            <td><span class="fw-bold text-muted">#<?= $off['id'] ?></span></td>
                            <td><span class="badge bg-dark font-monospace"><?= htmlspecialchars($off['belt_no']) ?></span></td>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($off['name']) ?></td>
                            <td><?= htmlspecialchars($off['rank']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($off['current_sector_name'] ?? 'Unassigned') ?></span></td>
                            <td><span class="badge bg-success"><?= htmlspecialchars($off['status']) ?></span></td>
                            <td class="small text-muted"><?= date('d M Y', strtotime($off['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Officer Modal -->
<div class="modal fade" id="addOfficerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= $appConfig['app_url'] ?>/masters/officers" method="POST">
                <?= $csrfField ?>
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fs-6"><i class="bi bi-person-plus me-2"></i> Register New Traffic Officer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Belt Number / ID</label>
                        <input type="text" name="belt_no" class="form-control" placeholder="e.g. TW-111" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Officer Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Muhammad Hassan" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Rank / Designation</label>
                        <select name="rank" class="form-select">
                            <option value="Traffic Warden">Traffic Warden</option>
                            <option value="Senior Traffic Warden">Senior Traffic Warden</option>
                            <option value="Sub-Inspector Traffic">Sub-Inspector Traffic</option>
                            <option value="Inspector Traffic">Inspector Traffic</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Duty Sector</label>
                        <select name="current_sector_id" class="form-select">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($sectors as $sec): ?>
                                <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Register Officer</button>
                </div>
            </form>
        </div>
    </div>
</div>

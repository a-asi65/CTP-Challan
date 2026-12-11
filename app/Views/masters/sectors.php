<?php
// app/Views/masters/sectors.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Sectors Master Registry</h1>
        <p class="text-muted small m-0">Manage Traffic Sectors & Circle Jurisdiction Boundaries</p>
    </div>
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addSectorModal">
        <i class="bi bi-plus-lg me-1"></i> Add New Sector
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0 datatable">
                <thead class="table-light">
                    <tr>
                        <th>Sector ID</th>
                        <th>Sector Code</th>
                        <th>Sector Name</th>
                        <th>Description / Jurisdiction</th>
                        <th class="text-center">Assigned Officers</th>
                        <th>Status</th>
                        <th>Created Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sectors as $sec): ?>
                        <tr>
                            <td><span class="fw-bold text-muted">#<?= $sec['id'] ?></span></td>
                            <td><span class="badge bg-secondary font-monospace"><?= htmlspecialchars($sec['code']) ?></span></td>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($sec['name']) ?></td>
                            <td class="small text-muted"><?= htmlspecialchars($sec['description'] ?? 'N/A') ?></td>
                            <td class="text-center"><span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-people me-1"></i> <?= number_format($sec['officer_count']) ?> Officers</span></td>
                            <td><span class="badge bg-success"><?= htmlspecialchars($sec['status']) ?></span></td>
                            <td class="small text-muted"><?= date('d M Y', strtotime($sec['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Sector Modal -->
<div class="modal fade" id="addSectorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= $appConfig['app_url'] ?>/masters/sectors" method="POST">
                <?= $csrfField ?>
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fs-6"><i class="bi bi-building me-2"></i> Add New Traffic Sector</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Sector Code</label>
                        <input type="text" name="code" class="form-control" placeholder="e.g. SEC-08" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Sector Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Jhang Road Sector" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description / Coverage Area</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Key landmarks & intersections covered"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Save Sector</button>
                </div>
            </form>
        </div>
    </div>
</div>

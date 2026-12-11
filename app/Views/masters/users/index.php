<?php
// app/Views/masters/users/index.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0"><i class="bi bi-people-fill text-success me-2"></i> User Account Management</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb m-0 small text-muted">
                <li class="breadcrumb-item"><a href="<?= $appConfig['app_url'] ?>/dashboard">Home</a></li>
                <li class="breadcrumb-item active">User Account Management</li>
            </ol>
        </nav>
    </div>
    <div>
        <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add New User Account
        </button>
    </div>
</div>

<!-- User Account Statistics Bar -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 border-start border-4 border-success shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase small text-muted fw-bold">Total Accounts</div>
                        <div class="h4 mb-0 fw-bold text-dark"><?= count($users) ?></div>
                    </div>
                    <div class="p-2 bg-success-subtle text-success rounded-circle">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 border-start border-4 border-primary shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase small text-muted fw-bold">Active Accounts</div>
                        <div class="h4 mb-0 fw-bold text-primary">
                            <?= count(array_filter($users, fn($u) => strtoupper($u['status'] ?? '') === 'ACTIVE')) ?>
                        </div>
                    </div>
                    <div class="p-2 bg-primary-subtle text-primary rounded-circle">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 border-start border-4 border-warning shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase small text-muted fw-bold">Admins & Executives</div>
                        <div class="h4 mb-0 fw-bold text-warning">
                            <?= count(array_filter($users, fn($u) => in_array(strtoupper($u['role_name'] ?? ''), ['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE']))) ?>
                        </div>
                    </div>
                    <div class="p-2 bg-warning-subtle text-warning rounded-circle">
                        <i class="bi bi-shield-lock-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 border-start border-4 border-info shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase small text-muted fw-bold">CTO & Operators</div>
                        <div class="h4 mb-0 fw-bold text-info">
                            <?= count(array_filter($users, fn($u) => in_array(strtoupper($u['role_name'] ?? ''), ['CTO', 'DATA_ENTRY', 'OPERATOR']))) ?>
                        </div>
                    </div>
                    <div class="p-2 bg-info-subtle text-info rounded-circle">
                        <i class="bi bi-person-badge-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- User Accounts Table Card -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title m-0 fs-6 fw-bold"><i class="bi bi-person-lines-fill text-success me-2"></i> System User Accounts Registry</h5>
        <span class="badge bg-light text-dark border">Authorized Admin Management</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">ID</th>
                        <th>User & Full Name</th>
                        <th>Email Address</th>
                        <th>Assigned Role</th>
                        <th class="text-center">Status</th>
                        <th>Created Date</th>
                        <th class="text-center" style="width: 220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No user accounts found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="text-center fw-bold text-muted"><?= $u['id'] ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($u['username']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($u['full_name']) ?></small>
                                </td>
                                <td>
                                    <span class="small font-monospace"><?= htmlspecialchars($u['email']) ?></span>
                                </td>
                                <td>
                                    <?php
                                        $roleUpper = strtoupper($u['role_name'] ?? '');
                                        $badgeClass = match ($roleUpper) {
                                            'SUPER_ADMIN', 'ADMIN' => 'bg-danger text-white',
                                            'EXECUTIVE'            => 'bg-success text-white',
                                            'CTO'                  => 'bg-info text-dark fw-bold',
                                            'DATA_ENTRY'           => 'bg-warning text-dark',
                                            default                => 'bg-secondary text-white',
                                        };
                                    ?>
                                    <span class="badge <?= $badgeClass ?> px-2 py-1 text-uppercase" title="<?= htmlspecialchars($u['role_description'] ?? '') ?>">
                                        <?= htmlspecialchars($u['role_name']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if (strtoupper($u['status'] ?? '') === 'ACTIVE'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle me-1"></i> ACTIVE</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-x-circle me-1"></i> INACTIVE</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted">
                                    <?= !empty($u['created_at']) ? date('d M Y, h:i A', strtotime($u['created_at'])) : '-' ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <!-- Edit Modal Trigger -->
                                        <button type="button" class="btn btn-outline-primary btn-edit-user"
                                                data-id="<?= $u['id'] ?>"
                                                data-username="<?= htmlspecialchars($u['username']) ?>"
                                                data-fullname="<?= htmlspecialchars($u['full_name']) ?>"
                                                data-email="<?= htmlspecialchars($u['email']) ?>"
                                                data-role-id="<?= $u['role_id'] ?>"
                                                data-status="<?= $u['status'] ?>"
                                                title="Edit Account Details">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        
                                        <!-- Reset Password Trigger -->
                                        <button type="button" class="btn btn-outline-warning btn-reset-password"
                                                data-id="<?= $u['id'] ?>"
                                                data-username="<?= htmlspecialchars($u['username']) ?>"
                                                title="Reset Password">
                                            <i class="bi bi-key-fill"></i>
                                        </button>

                                        <!-- Status Toggle -->
                                        <?php if ($u['id'] !== App\Core\Auth::id()): ?>
                                            <form action="<?= $appConfig['app_url'] ?>/masters/users/toggle-status" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to toggle status for <?= htmlspecialchars($u['username']) ?>?');">
                                                <?= $csrfField ?>
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn <?= strtoupper($u['status']) === 'ACTIVE' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= strtoupper($u['status']) === 'ACTIVE' ? 'Deactivate User' : 'Activate User' ?>">
                                                    <i class="bi <?= strtoupper($u['status']) === 'ACTIVE' ? 'bi-person-x' : 'bi-person-check' ?>"></i>
                                                </button>
                                            </form>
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

<!-- Modal: Create New User Account -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fs-6 fw-bold" id="createUserModalLabel"><i class="bi bi-person-plus-fill me-2"></i> Create New User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= $appConfig['app_url'] ?>/masters/users/store" method="POST">
                <?= $csrfField ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" placeholder="e.g. cto_faisalabad" required autocomplete="off">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" placeholder="e.g. Chief Traffic Officer" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="user@ctpfsd.gop.pk" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Assigned System Role <span class="text-danger">*</span></label>
                        <select name="role_id" class="form-select" required>
                            <option value="">-- Select Role --</option>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['role_name']) ?> — <?= htmlspecialchars($r['description'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Initial Account Status</label>
                        <select name="status" class="form-select">
                            <option value="ACTIVE" selected>ACTIVE</option>
                            <option value="INACTIVE">INACTIVE</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Initial Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-circle me-1"></i> Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit User Account -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fs-6 fw-bold" id="editUserModalLabel"><i class="bi bi-pencil-square me-2"></i> Edit User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= $appConfig['app_url'] ?>/masters/users/update" method="POST">
                <?= $csrfField ?>
                <input type="hidden" name="user_id" id="editUserId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Username</label>
                        <input type="text" id="editUsername" class="form-control bg-light" readonly disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" id="editFullName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="editEmail" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Assigned System Role <span class="text-danger">*</span></label>
                        <select name="role_id" id="editRoleId" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['role_name']) ?> — <?= htmlspecialchars($r['description'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Account Status</label>
                        <select name="status" id="editStatus" class="form-select">
                            <option value="ACTIVE">ACTIVE</option>
                            <option value="INACTIVE">INACTIVE</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-circle me-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Admin Reset Password -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fs-6 fw-bold" id="resetPasswordModalLabel"><i class="bi bi-key-fill me-2"></i> Reset User Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= $appConfig['app_url'] ?>/masters/users/reset-password" method="POST">
                <?= $csrfField ?>
                <input type="hidden" name="user_id" id="resetUserId">
                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 small mb-3">
                        Resetting password for account: <strong id="resetUsernameDisplay" class="font-monospace"></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">New Password <span class="text-danger">*</span></label>
                        <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-bold"><i class="bi bi-shield-check me-1"></i> Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Edit User Modal population
    const editBtns = document.querySelectorAll('.btn-edit-user');
    const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));

    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editUserId').value = this.dataset.id;
            document.getElementById('editUsername').value = this.dataset.username;
            document.getElementById('editFullName').value = this.dataset.fullname;
            document.getElementById('editEmail').value = this.dataset.email;
            document.getElementById('editRoleId').value = this.dataset.roleId;
            document.getElementById('editStatus').value = this.dataset.status;
            editModal.show();
        });
    });

    // Reset Password Modal population
    const resetBtns = document.querySelectorAll('.btn-reset-password');
    const resetModal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));

    resetBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('resetUserId').value = this.dataset.id;
            document.getElementById('resetUsernameDisplay').textContent = this.dataset.username;
            resetModal.show();
        });
    });
});
</script>

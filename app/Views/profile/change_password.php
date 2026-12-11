<?php
// app/Views/profile/change_password.php
?>
<!-- Page Title Header -->
<div class="pagetitle mb-4">
    <h1 class="h3 fw-bold text-dark m-0"><i class="bi bi-shield-lock-fill text-success me-2"></i> Account Security & Password Management</h1>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb m-0 small text-muted">
            <li class="breadcrumb-item"><a href="<?= $appConfig['app_url'] ?>/dashboard">Home</a></li>
            <li class="breadcrumb-item active">Security Settings</li>
        </ol>
    </nav>
</div>

<style>
/* Custom Aesthetic Graphic Styles for Change Password */
.security-hero-card {
    background: linear-gradient(135deg, #004b23 0%, #1b4332 60%, #2d6a4f 100%) !important;
    border-radius: 12px;
    border-bottom: 4px solid #ffb703 !important;
    box-shadow: 0 4px 20px rgba(0, 75, 35, 0.15);
    color: #ffffff;
    position: relative;
    overflow: hidden;
}
.security-hero-card::before {
    content: "";
    position: absolute;
    top: -50%;
    right: -20%;
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, rgba(255, 183, 3, 0.15) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.user-identity-box {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 10px;
    backdrop-filter: blur(4px);
}
.password-input-group {
    position: relative;
}
.password-toggle-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    color: #6c757d;
    cursor: pointer;
    z-index: 5;
    padding: 4px 8px;
    border-radius: 4px;
    transition: color 0.2s ease;
}
.password-toggle-btn:hover {
    color: #004b23;
}
.strength-bar-wrapper {
    height: 6px;
    background-color: #e9ecef;
    border-radius: 3px;
    overflow: hidden;
    margin-top: 6px;
}
.strength-bar {
    height: 100%;
    width: 0%;
    transition: width 0.3s ease, background-color 0.3s ease;
}
.req-item {
    font-size: 0.8rem;
    color: #6c757d;
    transition: color 0.2s ease;
}
.req-item.valid {
    color: #198754;
    font-weight: 600;
}
.req-item.valid i::before {
    content: "\F26B" !important; /* check-circle-fill */
}
</style>

<div class="row g-4 justify-content-center">
    <!-- Left Column: Security Hero Banner & Account Profile Summary -->
    <div class="col-lg-4 col-md-5">
        <!-- Hero Card -->
        <div class="card security-hero-card p-4 mb-4">
            <div class="d-flex align-items-center mb-3">
                <div class="p-3 bg-white bg-opacity-20 rounded-circle me-3 shadow-sm">
                    <i class="bi bi-shield-check fs-1 text-warning"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0 text-white">CTP Security Portal</h5>
                    <small class="text-white-50">Account Protection System</small>
                </div>
            </div>
            <p class="small text-white-50 mb-0">
                Regularly updating your password prevents unauthorized access and maintains audit compliance for the CTP Faisalabad Challan System.
            </p>
        </div>

        <!-- Account Profile Details Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="card-title m-0 fw-bold text-dark"><i class="bi bi-person-badge text-success me-2"></i> Account Information</h6>
            </div>
            <div class="card-body p-3">
                <div class="d-flex align-items-center mb-3 p-2 bg-light rounded border">
                    <div class="avatar-circle me-3 bg-success text-white fw-bold d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 50%; font-size: 1.2rem;">
                        <?= strtoupper(substr((string)($user['username'] ?? 'U'), 0, 1)) ?>
                    </div>
                    <div class="text-truncate">
                        <div class="fw-bold text-dark text-truncate"><?= htmlspecialchars((string)($user['name'] ?? 'User Account')) ?></div>
                        <small class="text-muted font-monospace d-block text-truncate">@<?= htmlspecialchars((string)($user['username'] ?? '')) ?></small>
                    </div>
                </div>

                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                        <span class="text-muted"><i class="bi bi-envelope me-1"></i> Email:</span>
                        <span class="fw-semibold text-dark font-monospace text-truncate ms-2"><?= htmlspecialchars((string)($user['email'] ?? '-')) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                        <span class="text-muted"><i class="bi bi-shield-lock me-1"></i> System Role:</span>
                        <span class="badge bg-warning text-dark text-uppercase"><?= htmlspecialchars((string)($user['role'] ?? 'USER')) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                        <span class="text-muted"><i class="bi bi-check-circle me-1 text-success"></i> Encryption:</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Bcrypt Hash</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Security Best Practices Card -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="card-title m-0 fw-bold text-dark"><i class="bi bi-lightbulb text-warning me-2"></i> Password Guidelines</h6>
            </div>
            <div class="card-body p-3 small text-muted">
                <ul class="mb-0 ps-3">
                    <li class="mb-2">Use at least 6 characters (8+ recommended).</li>
                    <li class="mb-2">Combine uppercase, lowercase, numbers, and symbols.</li>
                    <li class="mb-2">Do not reuse passwords across multiple systems.</li>
                    <li>Keep your credentials private and never share logins.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Right Column: Interactive Graphic Password Change Form -->
    <div class="col-lg-7 col-md-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-success text-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title m-0 fs-6 fw-bold"><i class="bi bi-key-fill me-2"></i> Update Your Security Password</h5>
                <span class="badge bg-white text-success fw-bold"><i class="bi bi-lock-fill me-1"></i> Encrypted Form</span>
            </div>
            <div class="card-body p-4">
                <form action="<?= $appConfig['app_url'] ?>/profile/change-password" method="POST" id="changePasswordForm">
                    <?= $csrfField ?>

                    <!-- Current Password -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-dark d-flex justify-content-between">
                            <span>Current Password <span class="text-danger">*</span></span>
                            <span class="text-muted small">Required for identity verification</span>
                        </label>
                        <div class="password-input-group">
                            <input type="password" name="current_password" id="current_password" class="form-control" placeholder="Enter your current password" required autocomplete="current-password">
                            <button type="button" class="password-toggle-btn" data-target="current_password" title="Toggle password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <hr class="my-4 text-muted opacity-25">

                    <!-- New Password -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark d-flex justify-content-between">
                            <span>New Password <span class="text-danger">*</span></span>
                            <span id="strengthText" class="fw-bold small text-muted">Strength: None</span>
                        </label>
                        <div class="password-input-group">
                            <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Minimum 6 characters" required minlength="6" autocomplete="new-password">
                            <button type="button" class="password-toggle-btn" data-target="new_password" title="Toggle password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="strength-bar-wrapper">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                    </div>

                    <!-- Confirm New Password -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-dark d-flex justify-content-between">
                            <span>Confirm New Password <span class="text-danger">*</span></span>
                            <span id="matchBadge" class="badge bg-secondary-subtle text-secondary small">Not Checked</span>
                        </label>
                        <div class="password-input-group">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat new password" required minlength="6" autocomplete="new-password">
                            <button type="button" class="password-toggle-btn" data-target="confirm_password" title="Toggle password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Live Password Checklist -->
                    <div class="p-3 bg-light rounded border mb-4">
                        <div class="fw-bold small text-dark mb-2"><i class="bi bi-check2-square text-success me-1"></i> Live Requirements Check</div>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <div class="req-item" id="reqMinLen"><i class="bi bi-circle me-1"></i> At least 6 characters</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="req-item" id="reqMatch"><i class="bi bi-circle me-1"></i> Passwords match</div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Action Bar -->
                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <a href="<?= $appConfig['app_url'] ?>/dashboard" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Cancel & Return to Dashboard
                        </a>
                        <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm" id="submitBtn">
                            <i class="bi bi-shield-check me-1"></i> Update My Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Interactive JavaScript for Graphic Password Toggles, Strength Meter & Realtime Match Validation -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Password Visibility Eye Toggle Buttons
    const toggleBtns = document.querySelectorAll(".password-toggle-btn");
    toggleBtns.forEach(btn => {
        btn.addEventListener("click", function() {
            const targetId = this.dataset.target;
            const input = document.getElementById(targetId);
            const icon = this.querySelector("i");
            if (input.type === "password") {
                input.type = "text";
                icon.className = "bi bi-eye-slash text-success";
            } else {
                input.type = "password";
                icon.className = "bi bi-eye";
            }
        });
    });

    // 2. Realtime Password Strength Meter & Live Validation
    const newPass = document.getElementById("new_password");
    const confirmPass = document.getElementById("confirm_password");
    const strengthBar = document.getElementById("strengthBar");
    const strengthText = document.getElementById("strengthText");
    const matchBadge = document.getElementById("matchBadge");
    const reqMinLen = document.getElementById("reqMinLen");
    const reqMatch = document.getElementById("reqMatch");

    function validatePassword() {
        const val = newPass.value;
        const confirmVal = confirmPass.value;

        // Length requirement check
        if (val.length >= 6) {
            reqMinLen.classList.add("valid");
            reqMinLen.querySelector("i").className = "bi bi-check-circle-fill me-1 text-success";
        } else {
            reqMinLen.classList.remove("valid");
            reqMinLen.querySelector("i").className = "bi bi-circle me-1";
        }

        // Match requirement check
        if (val.length > 0 && confirmVal.length > 0 && val === confirmVal) {
            reqMatch.classList.add("valid");
            reqMatch.querySelector("i").className = "bi bi-check-circle-fill me-1 text-success";
            matchBadge.className = "badge bg-success-subtle text-success border border-success-subtle";
            matchBadge.textContent = "Passwords Match";
        } else if (confirmVal.length > 0 && val !== confirmVal) {
            reqMatch.classList.remove("valid");
            reqMatch.querySelector("i").className = "bi bi-x-circle-fill me-1 text-danger";
            matchBadge.className = "badge bg-danger-subtle text-danger border border-danger-subtle";
            matchBadge.textContent = "Does Not Match";
        } else {
            reqMatch.classList.remove("valid");
            reqMatch.querySelector("i").className = "bi bi-circle me-1";
            matchBadge.className = "badge bg-secondary-subtle text-secondary";
            matchBadge.textContent = "Not Checked";
        }

        // Strength Calculation
        let score = 0;
        if (val.length >= 6) score += 25;
        if (val.length >= 10) score += 25;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score += 25;
        if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) score += 25;

        if (val.length === 0) {
            strengthBar.style.width = "0%";
            strengthText.textContent = "Strength: None";
            strengthText.className = "fw-bold small text-muted";
        } else if (score <= 25) {
            strengthBar.style.width = "25%";
            strengthBar.style.backgroundColor = "#dc3545"; // Red
            strengthText.textContent = "Strength: Weak";
            strengthText.className = "fw-bold small text-danger";
        } else if (score <= 50) {
            strengthBar.style.width = "50%";
            strengthBar.style.backgroundColor = "#ffc107"; // Yellow
            strengthText.textContent = "Strength: Medium";
            strengthText.className = "fw-bold small text-warning";
        } else if (score <= 75) {
            strengthBar.style.width = "75%";
            strengthBar.style.backgroundColor = "#0dcaf0"; // Info Blue
            strengthText.textContent = "Strength: Good";
            strengthText.className = "fw-bold small text-info";
        } else {
            strengthBar.style.width = "100%";
            strengthBar.style.backgroundColor = "#198754"; // Success Green
            strengthText.textContent = "Strength: Strong";
            strengthText.className = "fw-bold small text-success";
        }
    }

    newPass.addEventListener("input", validatePassword);
    confirmPass.addEventListener("input", validatePassword);
});
</script>

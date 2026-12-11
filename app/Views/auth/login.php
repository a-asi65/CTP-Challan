<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <!-- Favicon / App Icon -->
    <link rel="icon" type="image/png" href="<?= $appConfig['app_url'] ?>/assets/img/logo.png">
    <link rel="shortcut icon" type="image/png" href="<?= $appConfig['app_url'] ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= $appConfig['app_url'] ?>/assets/img/apple-touch-icon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #00381a 0%, #004b23 50%, #1b4332 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
        }
        .login-header {
            background-color: #00381a;
            border-bottom: 3px solid #ffb703;
            color: white;
            padding: 24px 16px;
            text-align: center;
        }
        .btn-ctp {
            background-color: #004b23;
            color: white;
            font-weight: 600;
            padding: 12px;
            border-radius: 8px;
            min-height: 46px;
        }
        .btn-ctp:hover {
            background-color: #00381a;
            color: white;
        }
        @media (max-width: 575.98px) {
            .form-control {
                font-size: 16px !important;
                min-height: 44px;
            }
            .input-group-text {
                min-height: 44px;
            }
        }
    </style>
</head>
<body>

<div class="container p-2 p-sm-3">
    <div class="card login-card mx-auto">
        <div class="login-header">
            <img src="<?= $appConfig['app_url'] ?>/assets/img/logo.png" alt="City Traffic Police Faisalabad Logo" class="mb-2" style="max-height: 75px; width: auto; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.4));">
            <h4 class="fw-bold m-0 fs-5">CITY TRAFFIC POLICE</h4>
            <div class="text-warning small fw-semibold text-uppercase tracking-wider">Faisalabad</div>
            <p class="small text-light m-0 mt-2" style="font-size: 0.8rem;">Challan Performance Reporting System</p>
        </div>

        <div class="card-body p-3 p-sm-4 bg-white">
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success alert-dismissible fade show small" role="alert">
                    <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($flashSuccess) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
                <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> <?= htmlspecialchars($flashError) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($flashInfo): ?>
                <div class="alert alert-info alert-dismissible fade show small" role="alert">
                    <i class="bi bi-info-circle me-1"></i> <?= htmlspecialchars($flashInfo) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form action="<?= $appConfig['app_url'] ?>/login" method="POST">
                <?= $csrfField ?>

                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary small">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person text-secondary"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Enter username (e.g. admin)" required autofocus autocomplete="username">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold text-secondary small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary"></i></span>
                        <input type="password" name="password" id="login-password-input" class="form-control" placeholder="Enter password" required autocomplete="current-password">
                        <button class="btn btn-outline-secondary px-3" type="button" id="toggle-password-btn" title="Show/Hide Password">
                            <i class="bi bi-eye-slash" id="toggle-password-icon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-ctp w-100 shadow-sm d-flex align-items-center justify-content-center">
                    <i class="bi bi-box-arrow-in-right me-2 fs-5"></i> Sign In to Portal
                </button>
            </form>
        </div>
    </div>
</div>

<script src="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const passwordInput = document.getElementById("login-password-input");
    const toggleBtn = document.getElementById("toggle-password-btn");
    const toggleIcon = document.getElementById("toggle-password-icon");

    if (toggleBtn && passwordInput && toggleIcon) {
        toggleBtn.addEventListener("click", function() {
            const isPassword = passwordInput.type === "password";
            passwordInput.type = isPassword ? "text" : "password";
            toggleIcon.className = isPassword ? "bi bi-eye" : "bi bi-eye-slash";
        });
    }
});
</script>
</body>
</html>

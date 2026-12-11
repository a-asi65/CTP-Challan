<?php
// app/Views/errors/404.php
?>
<div class="text-center py-5">
    <h1 class="display-1 fw-bold text-success">404</h1>
    <h3 class="fw-bold text-dark mb-3">Page Not Found</h3>
    <p class="text-muted mb-4">The page or report you requested could not be located on the server.</p>
    <a href="<?= $appConfig['app_url'] ?>/dashboard" class="btn btn-success px-4">
        <i class="bi bi-house me-1"></i> Return to Dashboard
    </a>
</div>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'CTP Faisalabad - Challan System') ?></title>
    
    <!-- Favicon / App Icon -->
    <link rel="icon" type="image/png" href="<?= $appConfig['app_url'] ?>/assets/img/logo.png">
    <link rel="shortcut icon" type="image/png" href="<?= $appConfig['app_url'] ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= $appConfig['app_url'] ?>/assets/img/apple-touch-icon.png">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Vendor CSS -->
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/vendor/simple-datatables/style.css">
    
    <!-- Main Application CSS -->
    <link rel="stylesheet" href="<?= $appConfig['app_url'] ?>/assets/css/main.css">
    
    <style>
        :root {
            --ctp-green: #004b23;
            --ctp-dark-green: #00381a;
            --ctp-light-green: #2d6a4f;
            --ctp-gold: #ffb703;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f4f6f9;
            overflow-x: hidden;
        }
        .header,
        body .header,
        body.sidebar-collapsed .header {
            background-color: var(--ctp-green) !important;
            border: none !important;
            border-bottom: 3px solid var(--ctp-gold) !important;
            border-radius: 0 !important;
            height: 65px !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            margin: 0 !important;
            z-index: 1035 !important;
            padding: 0 20px !important;
            transition: none !important;
        }
        .header .logo span {
            color: #ffffff;
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }
        .header .logo small {
            color: var(--ctp-gold);
            font-size: 0.72rem;
            display: block;
            margin-top: -3px;
        }
        .toggle-sidebar-btn {
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        .toggle-sidebar-btn:hover {
            background-color: rgba(255,255,255,0.15);
        }
        .sidebar {
            position: fixed;
            top: 65px;
            left: 0;
            bottom: 0;
            width: 260px;
            z-index: 1030;
            transition: all 0.3s ease-in-out;
            padding: 15px 0;
            overflow-y: auto;
            background: #ffffff;
            border-right: 1px solid #e9ecef;
            box-shadow: 2px 0 10px rgba(0,0,0,0.03);
        }
        .sidebar-nav {
            padding: 0;
            margin: 0;
            list-style: none;
        }
        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            color: #495057;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 10px 18px;
            border-radius: 8px;
            margin: 3px 12px;
            transition: all 0.2s ease-in-out;
            text-decoration: none;
        }
        .sidebar-nav .nav-link:hover {
            background-color: #f0fdf4;
            color: var(--ctp-green);
            transform: translateX(3px);
        }
        .sidebar-nav .nav-link.active {
            background-color: #e8f5e9;
            color: var(--ctp-green);
            font-weight: 600;
            border-left: 4px solid var(--ctp-green);
        }
        .sidebar-nav .nav-link i {
            color: var(--ctp-light-green);
            margin-right: 12px;
            font-size: 1.15rem;
            width: 22px;
            text-align: center;
        }
        .sidebar-nav .nav-heading {
            font-size: 0.72rem;
            text-transform: uppercase;
            color: #8d99ae;
            font-weight: 700;
            letter-spacing: 0.8px;
            margin: 18px 20px 6px 20px;
        }
        .sidebar-nav .nav-link.collapsed .toggle-icon {
            transform: rotate(-90deg);
        }

        /* Sub-List Tree Navigation Styles */
        .sidebar-nav .nav-dropdown {
            position: relative;
        }
        .sidebar-nav .nav-heading-toggle {
            cursor: pointer;
            user-select: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sidebar-nav .tree-sub-nav {
            position: relative;
            list-style: none;
            padding: 2px 0 6px 14px;
            margin: 2px 0 6px 16px;
        }
        /* Vertical tree stem connector line */
        .sidebar-nav .tree-sub-nav::before {
            content: "";
            position: absolute;
            top: 0;
            bottom: 16px;
            left: 12px;
            width: 2px;
            background-color: #cbd5e1;
            border-radius: 1px;
            transition: background-color 0.25s ease;
        }
        .sidebar-nav .tree-sub-nav.has-active::before,
        .sidebar-nav .tree-sub-nav:has(.tree-sub-link.active)::before {
            background-color: #86efac;
        }

        /* Sub-item wrapper & branch lines */
        .sidebar-nav .tree-sub-item {
            position: relative;
            margin-bottom: 3px;
        }
        /* Horizontal branch connector line */
        .sidebar-nav .tree-sub-item::before {
            content: "";
            position: absolute;
            top: 50%;
            left: -2px;
            width: 14px;
            height: 2px;
            background-color: #cbd5e1;
            transform: translateY(-50%);
            border-radius: 1px;
            transition: background-color 0.25s ease, height 0.2s ease;
        }
        /* Node dot at branch junction */
        .sidebar-nav .tree-sub-item::after {
            content: "";
            position: absolute;
            top: 50%;
            left: -5px;
            width: 6px;
            height: 6px;
            background-color: #94a3b8;
            border: 1.5px solid #ffffff;
            border-radius: 50%;
            transform: translateY(-50%);
            transition: all 0.25s ease;
            z-index: 1;
        }
        .sidebar-nav .tree-sub-item:hover::before,
        .sidebar-nav .tree-sub-item.active-item::before,
        .sidebar-nav .tree-sub-item:has(.tree-sub-link.active)::before {
            background-color: var(--ctp-green);
        }
        .sidebar-nav .tree-sub-item:hover::after,
        .sidebar-nav .tree-sub-item.active-item::after,
        .sidebar-nav .tree-sub-item:has(.tree-sub-link.active)::after {
            background-color: var(--ctp-green);
            border-color: #ffffff;
            transform: translateY(-50%) scale(1.3);
            box-shadow: 0 0 0 2px rgba(0, 75, 35, 0.15);
        }

        /* Sub-Link styling */
        .sidebar-nav .tree-sub-link {
            display: flex;
            align-items: center;
            color: #475569;
            font-weight: 500;
            font-size: 0.85rem;
            padding: 7px 12px;
            border-radius: 6px;
            margin-left: 12px;
            transition: all 0.2s ease-in-out;
            text-decoration: none;
        }
        .sidebar-nav .tree-sub-link i {
            color: #64748b;
            margin-right: 10px;
            font-size: 0.95rem;
            width: 18px;
            text-align: center;
            transition: color 0.2s ease;
        }
        .sidebar-nav .tree-sub-link:hover {
            background-color: #f0fdf4;
            color: var(--ctp-green);
            transform: translateX(3px);
        }
        .sidebar-nav .tree-sub-link:hover i {
            color: var(--ctp-green);
        }
        .sidebar-nav .tree-sub-link.active {
            background-color: #e8f5e9;
            color: var(--ctp-green);
            font-weight: 600;
            border-left: 3px solid var(--ctp-green);
        }
        .sidebar-nav .tree-sub-link.active i {
            color: var(--ctp-green);
        }
        #main {
            margin-top: 65px;
            margin-left: 260px;
            padding: 25px 30px;
            min-height: calc(100vh - 125px);
            transition: all 0.3s ease-in-out;
        }
        #footer {
            margin-left: 260px;
            padding: 15px 30px;
            background: #ffffff;
            border-top: 1px solid #e9ecef;
            transition: all 0.3s ease-in-out;
        }
        
        /* Desktop Collapsed Mini Rail Sidebar State (Icon-only mode) */
        @media (min-width: 1200px) {
            body.sidebar-collapsed .sidebar,
            body.sidebar-collapsed .sidebar:hover {
                width: 70px !important;
                left: 0 !important;
                overflow-x: hidden !important;
                padding: 12px 0 !important;
            }
            body.sidebar-collapsed #main,
            body.sidebar-collapsed #footer,
            body.sidebar-collapsed #main:hover,
            body.sidebar-collapsed #footer:hover {
                margin-left: 70px !important;
            }
            /* Hide ALL text captions, titles, sub-menu link text, headings & chevron arrows */
            body.sidebar-collapsed .sidebar span,
            body.sidebar-collapsed .sidebar small,
            body.sidebar-collapsed .sidebar .toggle-icon,
            body.sidebar-collapsed .sidebar .nav-heading,
            body.sidebar-collapsed .sidebar:hover span,
            body.sidebar-collapsed .sidebar:hover small,
            body.sidebar-collapsed .sidebar:hover .toggle-icon,
            body.sidebar-collapsed .sidebar:hover .nav-heading {
                display: none !important;
                opacity: 0 !important;
                visibility: hidden !important;
                width: 0 !important;
                height: 0 !important;
                overflow: hidden !important;
                white-space: nowrap !important;
            }
            /* Align primary nav links centered */
            body.sidebar-collapsed .sidebar .nav-link,
            body.sidebar-collapsed .sidebar:hover .nav-link,
            body.sidebar-collapsed .sidebar .nav-heading-toggle,
            body.sidebar-collapsed .sidebar:hover .nav-heading-toggle {
                display: flex !important;
                justify-content: center !important;
                align-items: center !important;
                text-align: center !important;
                padding: 0 !important;
                margin: 5px auto !important;
                width: 48px !important;
                height: 44px !important;
                border-radius: 10px !important;
                border: none !important;
                border-left: none !important;
                position: relative !important;
                box-sizing: border-box !important;
            }
            /* Remove horizontal shift on hover in squeezed mode */
            body.sidebar-collapsed .sidebar .nav-link:hover,
            body.sidebar-collapsed .sidebar .tree-sub-link:hover {
                transform: scale(1.06) !important;
            }
            /* Symmetrical Active State pill without border offset */
            body.sidebar-collapsed .sidebar .nav-link.active,
            body.sidebar-collapsed .sidebar .tree-sub-link.active {
                border: none !important;
                border-left: none !important;
                background-color: #e8f5e9 !important;
                color: var(--ctp-green) !important;
            }
            /* Absolute floating left active indicator bar */
            body.sidebar-collapsed .sidebar .nav-link.active::after,
            body.sidebar-collapsed .sidebar .tree-sub-link.active::after {
                content: "" !important;
                position: absolute !important;
                left: -11px !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                width: 4px !important;
                height: 22px !important;
                background-color: var(--ctp-green) !important;
                border-top-right-radius: 4px !important;
                border-bottom-right-radius: 4px !important;
            }
            /* Perfect icon box alignment */
            body.sidebar-collapsed .sidebar .nav-link i,
            body.sidebar-collapsed .sidebar:hover .nav-link i,
            body.sidebar-collapsed .sidebar .nav-heading-toggle i,
            body.sidebar-collapsed .sidebar:hover .nav-heading-toggle i {
                margin: 0 !important;
                padding: 0 !important;
                font-size: 1.25rem !important;
                width: 24px !important;
                height: 24px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                text-align: center !important;
                flex-shrink: 0 !important;
            }
            /* Mini sub-navigation container & item resets */
            body.sidebar-collapsed .sidebar .nav-dropdown {
                border-top: 1px solid #f1f5f9 !important;
                margin-top: 6px !important;
                padding-top: 6px !important;
            }
            body.sidebar-collapsed .sidebar .tree-sub-nav {
                padding: 0 !important;
                margin: 0 !important;
                list-style: none !important;
            }
            body.sidebar-collapsed .sidebar .tree-sub-item {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                display: flex !important;
                justify-content: center !important;
            }
            body.sidebar-collapsed .sidebar .tree-sub-nav::before,
            body.sidebar-collapsed .sidebar .tree-sub-item::before,
            body.sidebar-collapsed .sidebar .tree-sub-item::after {
                display: none !important;
            }
            /* Mini sub-navigation links */
            body.sidebar-collapsed .sidebar .tree-sub-link,
            body.sidebar-collapsed .sidebar:hover .tree-sub-link {
                display: flex !important;
                justify-content: center !important;
                align-items: center !important;
                text-align: center !important;
                padding: 0 !important;
                margin: 4px auto !important;
                width: 48px !important;
                height: 40px !important;
                border-radius: 10px !important;
                border: none !important;
                border-left: none !important;
                position: relative !important;
                box-sizing: border-box !important;
            }
            body.sidebar-collapsed .sidebar .tree-sub-link i,
            body.sidebar-collapsed .sidebar:hover .tree-sub-link i {
                margin: 0 !important;
                padding: 0 !important;
                font-size: 1.15rem !important;
                width: 24px !important;
                height: 24px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                text-align: center !important;
                flex-shrink: 0 !important;
            }
        }
        
        /* Mobile Responsive Sidebar & Header Styles */
        @media (max-width: 1199.98px) {
            .sidebar {
                left: -260px;
                -webkit-overflow-scrolling: touch;
            }
            #main, #footer {
                margin-left: 0;
                padding: 15px;
            }
            body.sidebar-open .sidebar {
                left: 0;
                box-shadow: 5px 0 25px rgba(0,0,0,0.15);
            }
            body.sidebar-open .sidebar-overlay {
                display: block;
            }
        }

        /* Smartphone Specific Adjustments (320px - 575px) */
        @media (max-width: 575.98px) {
            .header {
                padding: 0 10px !important;
            }
            .header .logo img {
                height: 36px !important;
            }
            .header .logo span {
                font-size: clamp(0.78rem, 3.6vw, 1rem) !important;
                letter-spacing: 0 !important;
            }
            .header .logo small {
                font-size: 0.62rem !important;
            }
            #main {
                padding: 12px 10px !important;
            }
            #footer {
                padding: 12px 10px !important;
            }
            .footer-content-wrapper {
                flex-direction: column !important;
                gap: 8px !important;
                text-align: center !important;
            }
            .pagetitle {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 10px !important;
            }
            .pagetitle .btn, .pagetitle .d-flex {
                width: 100% !important;
            }
            .pagetitle .d-flex.gap-2 {
                flex-wrap: wrap !important;
            }
            .modal-dialog {
                margin: 0.5rem !important;
            }
        }

        /* iOS Safari & Android Auto-Zoom Prevention (Input size >= 16px) */
        @media (max-width: 767.98px) {
            .form-control, .form-select {
                font-size: 16px !important;
            }
            .dropdown-menu {
                max-width: 92vw !important;
            }
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 65px;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.4);
            z-index: 995;
            backdrop-filter: blur(2px);
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            margin-bottom: 25px;
        }
        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid #f1f1f1;
            font-weight: 600;
            padding: 15px 20px;
            border-top-left-radius: 10px !important;
            border-top-right-radius: 10px !important;
        }
        .table-responsive {
            -webkit-overflow-scrolling: touch;
        }
        .matrix-table-wrapper {
            overflow-x: auto;
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }
        .matrix-table th, .matrix-table td {
            font-size: 0.82rem;
            padding: 6px 8px;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }
        .matrix-table th.sticky-col, .matrix-table td.sticky-col {
            position: sticky;
            left: 0;
            background: #f8f9fa;
            z-index: 2;
            text-align: left;
            font-weight: 600;
        }
        .matrix-table tr:hover td {
            background-color: #e8f5e9 !important;
        }
    </style>
</head>
<body>
    <!-- Immediate Synchronous Early Collapsed State Script to Prevent Flash/Flicker on Navigation -->
    <script>
        if (localStorage.getItem("sidebar-collapsed") === "true" && window.innerWidth >= 1200) {
            document.body.classList.add("sidebar-collapsed");
        }
    </script>

    <!-- ======= Header ======= -->
    <header id="header" class="header fixed-top d-flex align-items-center">
        <div class="d-flex align-items-center justify-content-between">
            <a href="<?= $appConfig['app_url'] ?>/dashboard" class="logo d-flex align-items-center text-decoration-none">
                <img src="<?= $appConfig['app_url'] ?>/assets/img/logo.png" alt="CTP Faisalabad Logo" class="me-2" style="height: 44px; width: auto; object-fit: contain; filter: drop-shadow(0 1px 2px rgba(0,0,0,0.3));">
                <div>
                    <span>CTP FAISALABAD</span>
                    <small>Challan Performance System</small>
                </div>
            </a>
            <i class="bi bi-list toggle-sidebar-btn ms-3 text-white fs-4" id="sidebar-toggle-btn" title="Toggle Navigation Sidebar"></i>
        </div>

        <nav class="header-nav ms-auto pe-2">
            <ul class="d-flex align-items-center m-0 list-unstyled">
                <?php if ($currentUser): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-4 me-2"></i>
                        <span class="d-none d-md-inline text-white fw-semibold me-2"><?= htmlspecialchars((string)($currentUser['name'] ?? 'User')) ?></span>
                        <span class="badge bg-warning text-dark text-uppercase"><?= htmlspecialchars((string)($currentUser['role'] ?? 'USER')) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li class="dropdown-header">
                            <h6 class="m-0 fw-bold"><?= htmlspecialchars((string)($currentUser['name'] ?? 'User')) ?></h6>
                            <small class="text-muted"><?= htmlspecialchars((string)($currentUser['email'] ?? '')) ?></small>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN'])): ?>
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="<?= $appConfig['app_url'] ?>/masters/users">
                                <i class="bi bi-people me-2 text-primary"></i> User Management
                            </a>
                        </li>
                        <?php endif; ?>
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="<?= $appConfig['app_url'] ?>/profile/change-password">
                                <i class="bi bi-key me-2 text-success"></i> Change Password
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center text-danger" href="<?= $appConfig['app_url'] ?>/logout">
                                <i class="bi bi-box-arrow-right me-2"></i> Sign Out
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- ======= Sidebar Backdrop Overlay ======= -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- ======= Sidebar ======= -->
    <aside id="sidebar" class="sidebar">
        <?php
            $currentReqUri = (new \App\Core\Request())->getUri();
            $currentPath = $currentReqUri;
            $appUrl = $appConfig['app_url'] ?? '';
            if (!function_exists('checkActive')) {
                function checkActive($targetPath, $currentPath = null, $appUrl = null) {
                    $reqUri = (new \App\Core\Request())->getUri();
                    $target = rtrim($targetPath, '/');
                    $current = rtrim($reqUri, '/');
                    return ($target === $current || ($target === '' && $current === '/')) ? 'active' : '';
                }
            }
        ?>
        <ul class="sidebar-nav" id="sidebar-nav">
            <li class="nav-item">
                <a class="nav-link <?= checkActive('/dashboard') ?: (checkActive('/') ? 'active' : '') ?>" href="<?= $appUrl ?>/dashboard" title="Dashboard">
                    <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                </a>
            </li>



            <?php if ($currentUser && App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE', 'DATA_ENTRY', 'OPERATOR'])): ?>
            <li class="nav-item">
                <a class="nav-link <?= checkActive('/import') ?>" href="<?= $appUrl ?>/import" title="Import Excel File">
                    <i class="bi bi-file-earmark-spreadsheet"></i> <span>Import Excel File</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= checkActive('/import/violation-mapping') ?>" href="<?= $appUrl ?>/import/violation-mapping" title="Violation Code Mapping">
                    <i class="bi bi-tag-fill"></i> <span>Violation Code Mapping</span>
                </a>
            </li>
            <?php endif; ?>

            <?php 
                $isReportsActive = (
                    checkActive('/reports/daily') ||
                    checkActive('/reports/monthly') ||
                    checkActive('/reports/matrix') ||
                    checkActive('/reports/officers') ||
                    checkActive('/reports/sectors') ||
                    checkActive('/reports/datewise-sector-violations') ||
                    checkActive('/reports/incharges') ||
                    checkActive('/reports/violation-vehicle') ||
                    checkActive('/reports/challans')
                );
            ?>

            <li class="nav-item nav-dropdown mt-2">
                <a class="nav-link nav-heading-toggle <?= $isReportsActive ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#reportsAnalyticsCollapse" role="button" aria-expanded="<?= $isReportsActive ? 'true' : 'false' ?>" aria-controls="reportsAnalyticsCollapse" title="Reports & Analytics">
                    <i class="bi bi-bar-chart-line-fill text-info"></i>
                    <span class="text-uppercase small fw-bold ms-2" style="font-size: 0.73rem; letter-spacing: 0.5px;">Reports & Analytics</span>
                    <i class="bi bi-chevron-down toggle-icon text-muted ms-auto" style="font-size: 0.8rem; transition: transform 0.2s ease;"></i>
                </a>

                <div class="collapse <?= $isReportsActive ? 'show' : '' ?>" id="reportsAnalyticsCollapse">
                    <ul class="tree-sub-nav <?= $isReportsActive ? 'has-active' : '' ?>">
                        <li class="tree-sub-item <?= checkActive('/reports/daily') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/daily') ?>" href="<?= $appUrl ?>/reports/daily" title="Daily Report">
                                <i class="bi bi-calendar-day"></i> <span>Daily Report</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/monthly') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/monthly') ?>" href="<?= $appUrl ?>/reports/monthly" title="Monthly Summary">
                                <i class="bi bi-calendar-month"></i> <span>Monthly Summary</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/matrix') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/matrix') ?>" href="<?= $appUrl ?>/reports/matrix" title="Performance Matrix">
                                <i class="bi bi-grid-3x3-gap"></i> <span>Performance Matrix</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/officers') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/officers') ?>" href="<?= $appUrl ?>/reports/officers" title="Officer Performance">
                                <i class="bi bi-person-badge"></i> <span>Officer Performance</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/sectors') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/sectors') ?>" href="<?= $appUrl ?>/reports/sectors" title="Sector Performance">
                                <i class="bi bi-geo-alt"></i> <span>Sector Performance</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/datewise-sector-violations') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/datewise-sector-violations') ?>" href="<?= $appUrl ?>/reports/datewise-sector-violations" title="Code Mapping Report">
                                <i class="bi bi-ui-checks"></i> <span>Code Mapping Report</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/incharges') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/incharges') ?>" href="<?= $appUrl ?>/reports/incharges" title="Sector Incharge Report">
                                <i class="bi bi-award-fill"></i> <span>Sector Incharge Report</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/violation-vehicle') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/violation-vehicle') ?>" href="<?= $appUrl ?>/reports/violation-vehicle" title="Violation-Vehicle Report">
                                <i class="bi bi-grid-1x2"></i> <span>Violation-Vehicle Report</span>
                            </a>
                        </li>

                        <li class="tree-sub-item <?= checkActive('/reports/challans') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/challans') ?>" href="<?= $appUrl ?>/reports/challans" title="Challan Explorer">
                                <i class="bi bi-table"></i> <span>Challan Explorer</span>
                            </a>
                        </li>

                        
                    </ul>
                </div>
            </li>

            <?php 
                $isMasterActive = (
                    checkActive('/masters/violation-codes') ||
                    checkActive('/masters/incharges') ||
                    checkActive('/masters/postings') ||
                    checkActive('/masters/officers') ||
                    checkActive('/masters/sectors') ||
                    checkActive('/masters/users') ||
                    checkActive('/reports/posting-mismatches')
                );
            ?>

            <?php if ($currentUser && App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER'])): ?>
            <li class="nav-item nav-dropdown mt-2">
                <a class="nav-link nav-heading-toggle <?= $isMasterActive ? '' : 'collapsed' ?>" data-bs-toggle="collapse" href="#masterManagementCollapse" role="button" aria-expanded="<?= $isMasterActive ? 'true' : 'false' ?>" aria-controls="masterManagementCollapse" title="Master Management">
                    <i class="bi bi-gear-fill text-warning"></i>
                    <span class="text-uppercase small fw-bold ms-2" style="font-size: 0.73rem; letter-spacing: 0.5px;">Master Management</span>
                    <i class="bi bi-chevron-down toggle-icon text-muted ms-auto" style="font-size: 0.8rem; transition: transform 0.2s ease;"></i>
                </a>

                <div class="collapse <?= $isMasterActive ? 'show' : '' ?>" id="masterManagementCollapse">
                    <ul class="tree-sub-nav <?= $isMasterActive ? 'has-active' : '' ?>">
                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN'])): ?>
                        <li class="tree-sub-item <?= checkActive('/masters/users') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/masters/users') ?>" href="<?= $appUrl ?>/masters/users" title="User Account Management">
                                <i class="bi bi-people-fill text-success"></i> <span>User Accounts</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN'])): ?>
                        <li class="tree-sub-item <?= checkActive('/masters/violation-codes') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/masters/violation-codes') ?>" href="<?= $appUrl ?>/masters/violation-codes" title="Violation Codes Master">
                                <i class="bi bi-card-checklist"></i> <span>Violation Codes Master</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE'])): ?>
                        <li class="tree-sub-item <?= checkActive('/masters/incharges') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/masters/incharges') ?>" href="<?= $appUrl ?>/masters/incharges" title="Sector Incharge Master">
                                <i class="bi bi-person-check-fill"></i> <span>Sector Incharge Master</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE'])): ?>
                        <li class="tree-sub-item <?= checkActive('/masters/postings') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/masters/postings') ?>" href="<?= $appUrl ?>/masters/postings" title="Posting Management">
                                <i class="bi bi-person-workspace"></i> <span>Posting Management</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE'])): ?>
                        <li class="tree-sub-item <?= checkActive('/reports/posting-mismatches') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/reports/posting-mismatches') ?>" href="<?= $appUrl ?>/reports/posting-mismatches" title="Posting Mismatches">
                                <i class="bi bi-exclamation-triangle text-danger"></i> <span>Posting Mismatches</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN'])): ?>
                        <li class="tree-sub-item <?= checkActive('/masters/officers') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/masters/officers') ?>" href="<?= $appUrl ?>/masters/officers" title="Officers Master">
                                <i class="bi bi-people"></i> <span>Officers Master</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN'])): ?>
                        <li class="tree-sub-item <?= checkActive('/masters/sectors') ? 'active-item' : '' ?>">
                            <a class="tree-sub-link <?= checkActive('/masters/sectors') ?>" href="<?= $appUrl ?>/masters/sectors" title="Sectors Master">
                                <i class="bi bi-building"></i> <span>Sectors Master</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if ($currentUser && App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN'])): ?>
            <li class="nav-item">
                <a class="nav-link <?= (checkActive('/backup') || checkActive('/backup/history') || checkActive('/backup/settings')) ? 'active' : '' ?>" href="<?= $appUrl ?>/backup" title="Backup & Disaster Recovery">
                    <i class="bi bi-shield-check text-success"></i> <span>Backup & Recovery</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($currentUser && App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE'])): ?>
            <li class="nav-item">
                <a class="nav-link <?= checkActive('/audit/logs') ?>" href="<?= $appUrl ?>/audit/logs" title="Audit Logs">
                    <i class="bi bi-journal-text"></i> <span>Audit Logs</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item mt-2">
                <a class="nav-link <?= checkActive('/profile/change-password') ?>" href="<?= $appUrl ?>/profile/change-password" title="Change Password">
                    <i class="bi bi-key-fill text-warning"></i> <span>Change Password</span>
                </a>
            </li>

            <li class="nav-item mt-2">
                <a class="nav-link text-danger <?= checkActive('/logout') ?>" href="<?= $appUrl ?>/logout" title="Logout">
                    <i class="bi bi-box-arrow-right text-danger"></i> <span>Logout</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- ======= Main Content ======= -->
    <main id="main" class="main">

        <!-- Flash Alerts -->
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($flashSuccess) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($flashError) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($flashInfo): ?>
            <div class="alert alert-info alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($flashInfo) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?= $content ?>

    </main>

    <!-- ======= Footer ======= -->
    <footer id="footer" class="footer text-center text-muted small">
        <div class="d-flex justify-content-center align-items-center footer-content-wrapper">
            <div>
                &copy; <?= date('Y') ?> <strong>City Traffic Police Faisalabad</strong>. All Rights Reserved. | Challan System v1.0
            </div>
            
        </div>
    </footer>

    

    <!-- Vendor JS -->
    <script src="<?= $appConfig['app_url'] ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?= $appConfig['app_url'] ?>/assets/vendor/chart.js/chart.umd.js"></script>
    <script src="<?= $appConfig['app_url'] ?>/assets/vendor/simple-datatables/simple-datatables.js"></script>
    
    <!-- Custom Layout & Sidebar Toggle JS Script -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const toggleBtn = document.getElementById("sidebar-toggle-btn");
        const overlay = document.getElementById("sidebar-overlay");
        const body = document.body;

        if (toggleBtn) {
            toggleBtn.addEventListener("click", function(e) {
                e.preventDefault();
                if (window.innerWidth >= 1200) {
                    body.classList.toggle("sidebar-collapsed");
                    localStorage.setItem("sidebar-collapsed", body.classList.contains("sidebar-collapsed"));
                } else {
                    body.classList.toggle("sidebar-open");
                }
            });
        }

        if (overlay) {
            overlay.addEventListener("click", function() {
                body.classList.remove("sidebar-open");
            });
        }

        // Keyboard ESC key listener to close mobile menu
        document.addEventListener("keydown", function(e) {
            if (e.key === "Escape" && body.classList.contains("sidebar-open")) {
                body.classList.remove("sidebar-open");
            }
        });

        // Auto-close sidebar on mobile when navigating links
        const navLinks = document.querySelectorAll("#sidebar a.nav-link:not([data-bs-toggle]), #sidebar a.tree-sub-link");
        navLinks.forEach(function(link) {
            link.addEventListener("click", function() {
                if (window.innerWidth < 1200) {
                    body.classList.remove("sidebar-open");
                }
            });
        });

        // Restore desktop collapsed state from localStorage
        if (localStorage.getItem("sidebar-collapsed") === "true" && window.innerWidth >= 1200) {
            body.classList.add("sidebar-collapsed");
        }

        // Initialize Bootstrap tooltips for sidebar links
        const sidebarTooltipTriggerList = [].slice.call(document.querySelectorAll('.sidebar [title]'));
        sidebarTooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl, {
                placement: 'right',
                trigger: 'hover',
                boundary: 'window'
            });
        });
    });
    </script>

</body>
</html>

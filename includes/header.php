<?php require_once __DIR__ . '/../config/db.php'; ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <!-- viewport: prevent iOS auto-zoom; allow user scaling for accessibility -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?= $page_title ?? 'ระบบร้านทอง | GOLD SHOP' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '' ?>assets/css/style.css?v=<?= time() ?>">
</head>
<body class="text-white">

<nav class="navbar navbar-expand-lg navbar-dark sticky-top glass-navbar mb-3 mb-lg-4 py-2 py-lg-3" style="background: rgba(9, 9, 11, 0.95) !important; backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '' ?>index.php">
            <i class="fas fa-gem text-gold me-2 fs-4"></i>
            <span class="text-white fw-bold" style="font-size:1.15rem;">GOLD SHOP</span>
        </a>

        <!-- Hamburger: shown on mobile and tablet, hidden on desktop (lg+) -->
        <button class="navbar-toggler border-0 shadow-none d-flex d-lg-none align-items-center justify-content-center"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-controls="mainNav"
                aria-expanded="false"
                aria-label="เปิดเมนู"
                style="width:44px;height:44px;color:var(--gold-primary);background:rgba(196,140,52,0.1);border-radius:12px;">
            <i class="fas fa-bars fs-5"></i>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1 mt-3 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'index.php') !== false) ? 'active' : '' ?>"
                       href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '' ?>index.php">
                        <i class="fas fa-th-large nav-icon"></i> แดชบอร์ด
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'pawn_system.php') !== false) ? 'active' : '' ?>"
                       href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '' : 'pages/' ?>pawn_system.php">
                        <i class="fas fa-hand-holding-usd nav-icon"></i> จัดการจำนำ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'daily_finance.php') !== false) ? 'active' : '' ?>"
                       href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '' : 'pages/' ?>daily_finance.php">
                        <i class="fas fa-calculator nav-icon"></i> ลงงานรายวัน
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ((strpos($_SERVER['PHP_SELF'], 'pawn_daily_entry.php') !== false) || (strpos($_SERVER['PHP_SELF'], 'pawn_report.php') !== false)) ? 'active' : '' ?>"
                       href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '' : 'pages/' ?>pawn_daily_entry.php">
                        <i class="fas fa-clipboard-list nav-icon"></i> แจงยอดจำนำ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'report_system.php') !== false) ? 'active' : '' ?>"
                       href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '' : 'pages/' ?>report_system.php">
                        <i class="fas fa-chart-line nav-icon"></i> รายงาน
                    </a>
                </li>
            </ul>

            <?php if (isLoggedIn()): ?>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0 mb-2 mb-lg-0">
                <div class="user-chip d-flex align-items-center gap-2">
                    <i class="fas fa-user-circle text-gold"></i>
                    <span><?= htmlspecialchars($_SESSION['username']) ?></span>
                </div>
                <a href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '' ?>logout.php"
                   class="btn btn-sm rounded-pill px-3 border border-danger border-opacity-50 text-danger">
                    <i class="fas fa-sign-out-alt me-1"></i>ออก
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container py-4 py-lg-5 fade-in">

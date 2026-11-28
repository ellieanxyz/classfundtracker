<?php
// includes/header.php
require_once __DIR__ . '/auth.php';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

$pdo = getPDO();
$avatarRow = $pdo->prepare("SELECT avatar FROM users WHERE id=?");
$avatarRow->execute([$_SESSION['user_id']]);
$avatarFile = $avatarRow->fetchColumn();
$avatarUrl  = $avatarFile ? SITE_URL . '/assets/images/avatars/' . $avatarFile : '';

function renderAvatar(string $name, string $url, string $size='36px', string $fontSize='15px'): string {
    if ($url) {
        return '<div style="width:'.$size.';height:'.$size.';border-radius:50%;overflow:hidden;flex-shrink:0;background:linear-gradient(135deg,#3b82f6,#8b5cf6)">
                    <img src="'.$url.'?v='.time().'" style="width:100%;height:100%;object-fit:cover" alt="avatar">
                </div>';
    }
    return '<div style="width:'.$size.';height:'.$size.';border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:white;font-weight:700;font-size:'.$fontSize.';display:flex;align-items:center;justify-content:center;flex-shrink:0">'.strtoupper(substr($name,0,1)).'</div>';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Class Fund Tracker') ?> | <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-peso-sign"></i></div>
        <div>
            <div class="brand-name"><?= SITE_NAME ?></div>
            <div style="font-size:9px;color:var(--text-muted);line-height:1.2;margin-top:1px">BS Information Technology - 3</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= SITE_URL ?>/pages/dashboard.php" class="nav-item <?= $currentPage==='dashboard'?'active':'' ?>">
            <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
        <a href="<?= SITE_URL ?>/pages/students.php" class="nav-item <?= $currentPage==='students'?'active':'' ?>">
            <i class="fas fa-user-graduate"></i><span>Students</span>
        </a>
        <div class="nav-group <?= in_array($currentPage,['add_payment','payment_history'])?'open':'' ?>">
            <a href="#" class="nav-item <?= in_array($currentPage,['add_payment','payment_history'])?'active':'' ?>">
                <i class="fas fa-money-bill-wave"></i><span>Payments</span>
                <i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <div class="nav-sub">
                <?php if (isAdmin()): ?>
                <a href="<?= SITE_URL ?>/pages/add_payment.php" class="nav-sub-item <?= $currentPage==='add_payment'?'active':'' ?>">
                    <i class="fas fa-plus-circle"></i><span>Add Payment</span>
                </a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/pages/payment_history.php" class="nav-sub-item <?= $currentPage==='payment_history'?'active':'' ?>">
                    <i class="fas fa-history"></i><span>Payment History</span>
                </a>
            </div>
        </div>
        <a href="<?= SITE_URL ?>/pages/expenses.php" class="nav-item <?= $currentPage==='expenses'?'active':'' ?>">
            <i class="fas fa-receipt"></i><span>Expenses</span>
        </a>
        <a href="<?= SITE_URL ?>/pages/reports.php" class="nav-item <?= $currentPage==='reports'?'active':'' ?>">
            <i class="fas fa-chart-bar"></i><span>Reports</span>
        </a>
        <?php if (isAdmin()): ?>
        <a href="<?= SITE_URL ?>/pages/users.php" class="nav-item <?= $currentPage==='users'?'active':'' ?>">
            <i class="fas fa-users-cog"></i><span>User Management</span>
        </a>
        <?php endif; ?>
        <a href="<?= SITE_URL ?>/pages/profile.php" class="nav-item <?= $currentPage==='profile'?'active':'' ?>">
            <i class="fas fa-user-circle"></i><span>Profile</span>
        </a>
        <a href="<?= SITE_URL ?>/pages/settings.php" class="nav-item <?= $currentPage==='settings'?'active':'' ?>">
            <i class="fas fa-cog"></i><span>Settings</span>
        </a>
    </nav>

    <!-- Sidebar footer — shows avatar photo if set -->
    <div class="sidebar-footer">
        <div class="user-info">
            <?= renderAvatar($_SESSION['user_name'], $avatarUrl, '34px', '14px') ?>
            <div>
                <div class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                <div class="user-role"><?= ucfirst($_SESSION['user_role']) ?></div>
            </div>
        </div>
        <div class="user-status"><span class="status-dot"></span>Online</div>
        <a href="<?= SITE_URL ?>/pages/logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</aside>

<!-- Main Wrapper -->
<div class="main-wrapper">
    <header class="topbar">
        <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>

        <!-- Global Live Search -->
        <div class="topbar-search">
            <i class="fas fa-search"></i>
            <input type="text" id="globalSearch" placeholder="Search students, payments..." autocomplete="off">
            <div class="search-results" id="searchResults"></div>
        </div>

        <div class="topbar-actions">
            <button class="icon-btn" id="themeToggle"><i class="fas fa-sun" id="themeIcon"></i></button>
            <div class="theme-switch">
                <label class="switch">
                    <input type="checkbox" id="themeCheckbox">
                    <span class="slider"></span>
                </label>
            </div>
            <button class="icon-btn"><i class="fas fa-moon"></i></button>

            <!-- Topbar user dropdown — shows avatar photo if set -->
            <div class="user-dropdown">
                <button class="user-btn">
                    <?= renderAvatar($_SESSION['user_name'], $avatarUrl, '28px', '12px') ?>
                    <span style="margin-left:6px"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    <i class="fas fa-chevron-down" style="margin-left:4px;font-size:11px"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="<?= SITE_URL ?>/pages/profile.php"><i class="fas fa-user"></i> Profile</a>
                    <a href="<?= SITE_URL ?>/pages/settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <hr>
                    <a href="<?= SITE_URL ?>/pages/logout.php" class="text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main class="page-content">
        <div class="breadcrumb">
            <a href="<?= SITE_URL ?>/pages/dashboard.php">Home</a>
            <span>/</span>
            <span><?= htmlspecialchars($pageTitle ?? 'Page') ?></span>
        </div>

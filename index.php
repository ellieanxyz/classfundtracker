<?php
// index.php — Landing / Home Page
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/pages/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Fund Tracker — Manage Your Class Funds</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <style>
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 100px 20px 40px;
        }
        .hero-inner { max-width: 700px; width: 100%; margin: 0 auto; }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(34,197,94,.1); border: 1px solid rgba(34,197,94,.3);
            padding: 6px 16px; border-radius: 20px;
            font-size: 13px; color: var(--accent-green); font-weight: 500;
            margin-bottom: 28px;
        }
        .hero h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(32px, 5vw, 56px);
            font-weight: 700;
            line-height: 1.15;
            margin-bottom: 20px;
        }
        .hero h1 span { color: var(--accent-green); }
        .hero p { font-size: 17px; color: var(--text-secondary); max-width: 520px; margin: 0 auto 36px; line-height: 1.6; }
        .hero-actions {
            display: flex; gap: 14px; justify-content: center;
            flex-wrap: wrap; margin-bottom: 60px;
        }
        .hero-features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            max-width: 600px;
            margin: 0 auto;
        }
        @media (max-width: 500px) {
            .hero-features { grid-template-columns: repeat(2, 1fr); }
        }
        .feature-pill {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-md); padding: 20px 12px;
            display: flex; flex-direction: column; align-items: center;
            gap: 10px; font-size: 12px; font-weight: 500;
            color: var(--text-secondary);
        }
        .feature-pill i { font-size: 24px; color: var(--accent-green); }
        .topnav {
            position: fixed; top: 0; left: 0; right: 0;
            height: 60px; display: flex; align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            background: rgba(15,17,23,.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            z-index: 100;
        }
        .topnav-brand {
            display: flex; align-items: center; gap: 10px;
            font-family: 'Space Grotesk', sans-serif; font-weight: 700;
        }
        .topnav-brand .brand-icon {
            width: 32px; height: 32px;
            background: linear-gradient(135deg,#22c55e,#16a34a);
            border-radius: 8px; display: flex; align-items: center;
            justify-content: center; color: white; font-size: 14px;
        }
        .topnav-actions { display: flex; gap: 10px; }
    </style>
</head>
<body class="auth-body">
<nav class="topnav">
    <div class="topnav-brand">
        <div class="brand-icon"><i class="fas fa-peso-sign"></i></div>
        <span>Class Fund Tracker</span>
    </div>
    <div class="topnav-actions">
        <a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-ghost">Login</a>
        <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-primary">Get Started</a>
    </div>
</nav>

<section class="hero">
    <div class="hero-inner">
        <div style="font-size:13px;color:var(--text-muted);margin-bottom:12px;font-weight:500">BS Information Technology - 3</div>
        <div class="hero-badge">
            <i class="fas fa-shield-alt"></i>
            Secure &bull; Real-Time &bull; Open Source
        </div>
        <h1>Track Your <span>Class Funds</span><br>with Confidence</h1>
        <div style="display:inline-flex;align-items:center;gap:6px;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.3);color:#60a5fa;padding:5px 14px;border-radius:20px;font-size:12px;font-weight:600;margin-bottom:16px"><i class="fas fa-graduation-cap"></i> BS Information Technology - 3</div>
        <p>A full-stack financial management system for classroom treasurers. Manage contributions, expenses, and generate reports in real time.</p>
        <div class="hero-actions">
            <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-primary" style="padding:12px 28px;font-size:15px">
                <i class="fas fa-rocket"></i> Get Started Free
            </a>
            <a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-ghost" style="padding:12px 28px;font-size:15px">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </a>
        </div>
        <div class="hero-features">
            <div class="feature-pill"><i class="fas fa-chart-line"></i>Live Dashboard</div>
            <div class="feature-pill"><i class="fas fa-users"></i>Student Tracking</div>
            <div class="feature-pill"><i class="fas fa-file-pdf"></i>PDF Reports</div>
            <div class="feature-pill"><i class="fas fa-lock"></i>Role-Based Access</div>
            <div class="feature-pill"><i class="fas fa-moon"></i>Dark / Light Mode</div>
            <div class="feature-pill"><i class="fas fa-bolt"></i>AJAX-Powered</div>
        </div>
    </div>
</section>

<footer style="text-align:center;padding:20px;font-size:12px;color:var(--text-muted);border-top:1px solid var(--border);">
    &copy; 2025 Class Fund Tracker. All rights reserved. &nbsp;|&nbsp; Made with <span style="color:#ef4444">&#9829;</span> for our class
</footer>
<script src="<?= SITE_URL ?>/assets/js/app.js"></script>
</body>
</html>

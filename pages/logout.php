<?php
// pages/logout.php — Shows confirmation page before destroying session
require_once __DIR__ . '/../includes/auth.php';

// If not logged in, just go to login
if (empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/pages/login.php');
    exit;
}

// If confirmed via POST, actually logout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    logout(); // destroys session, redirects to login
}

// Otherwise show the confirmation page
$userName = $_SESSION['user_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Out | <?= SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; background:var(--bg-primary); }
        .logout-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 40px 36px;
            max-width: 380px;
            width: 90%;
            text-align: center;
            box-shadow: var(--shadow-lg);
        }
        .logout-icon {
            width: 64px; height: 64px;
            background: rgba(239,68,68,.12);
            border: 2px solid rgba(239,68,68,.25);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
            font-size: 26px;
            color: var(--accent-red);
        }
        .logout-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 20px; font-weight: 700;
            margin-bottom: 8px;
        }
        .logout-sub {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 28px;
            line-height: 1.5;
        }
        .logout-sub strong { color: var(--text-primary); }
        .btn-row { display: flex; gap: 12px; }
        .btn-row .btn { flex: 1; justify-content: center; padding: 10px; font-size: 14px; }
    </style>
</head>
<body class="auth-body" style="display:flex">
    <div class="logout-card">
        <div class="logout-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h2 class="logout-title">Log out of your account?</h2>
        <p class="logout-sub">
            You are signed in as <strong><?= htmlspecialchars($userName) ?></strong>.<br>
            You will need to sign in again to access the system.
        </p>
        <div class="btn-row">
            <!-- Cancel: go back to previous page -->
            <a href="javascript:history.back()" class="btn btn-ghost">
                <i class="fas fa-times"></i> Cancel
            </a>
            <!-- Confirm logout -->
            <form method="POST" action="" style="flex:1">
                <input type="hidden" name="confirm" value="yes">
                <button type="submit" class="btn btn-danger" style="width:100%;justify-content:center;padding:10px;font-size:14px">
                    <i class="fas fa-sign-out-alt"></i> Log Out
                </button>
            </form>
        </div>
    </div>
<script src="<?= SITE_URL ?>/assets/js/app.js"></script>
</body>
</html>

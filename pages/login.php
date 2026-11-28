<?php
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
$clearFields = false; // when true, both username & password inputs start empty

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) { $error = 'Invalid request. Please try again.'; }
    else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!$username || !$password) {
            $error = 'Please fill in all fields.';
        } else {
            $user = attemptLogin($username, $password);
            if ($user) {
                header('Location: ' . SITE_URL . '/pages/dashboard.php');
                exit;
            } else {
                $error = 'Invalid username/email or password.';
                $clearFields = true; // ← both fields will be empty on error
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-page">
    <div class="auth-card">
        <!-- Brand -->
        <div class="auth-logo">
            <div class="brand-icon"><i class="fas fa-peso-sign"></i></div>
            <span class="brand-name"><?= SITE_NAME ?></span>
        </div>
        <!-- Class label -->
        <div style="text-align:center;margin-bottom:20px">
            <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.3);color:#60a5fa;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:600">
                <i class="fas fa-graduation-cap"></i> BS Information Technology - 3
            </span>
        </div>

        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-subtitle">Sign in to your account to continue.</p>

        <?php if ($error): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="form-group">
                <label class="form-label">Username or Email <span class="required">*</span></label>
                <!-- FIXED: value is empty when $clearFields=true (on login error) -->
                <input type="text" name="username" class="form-control"
                    placeholder="Enter your username or email"
                    value="<?= $clearFields ? '' : htmlspecialchars($_POST['username'] ?? '') ?>"
                    required autocomplete="off">
            </div>

            <div class="form-group">
                <label class="form-label">Password <span class="required">*</span></label>
                <div style="position:relative">
                    <!-- Password always starts empty (no autocomplete on error) -->
                    <input type="password" name="password" id="passwordInput" class="form-control"
                        placeholder="Enter your password" required autocomplete="new-password"
                        style="padding-right:40px">
                    <button type="button" onclick="togglePassword()"
                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:14px;background:none;border:none;cursor:pointer">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary"
                style="width:100%;padding:10px;font-size:14px;justify-content:center;margin-top:8px">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="<?= SITE_URL ?>/pages/register.php">Create one</a>
        </div>
        <div class="auth-footer" style="margin-top:8px">
            <a href="<?= SITE_URL ?>/index.php" style="color:var(--text-muted)">
                <i class="fas fa-arrow-left" style="font-size:11px"></i> Back to Home
            </a>
        </div>
    </div>
</div>
<script src="<?= SITE_URL ?>/assets/js/app.js"></script>
<script>
function togglePassword() {
    const input = document.getElementById('passwordInput');
    const icon  = document.getElementById('eyeIcon');
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>
</body>
</html>

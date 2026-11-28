<?php
// pages/register.php
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/pages/dashboard.php');
    exit;
}

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) { $error = 'Invalid request.'; }
    else {
        $data = [
            'username'  => trim($_POST['username'] ?? ''),
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email'     => trim($_POST['email'] ?? ''),
            'password'  => $_POST['password'] ?? '',
        ];
        $confirm = $_POST['confirm_password'] ?? '';

        if (!$data['username'] || !$data['full_name'] || !$data['email'] || !$data['password']) {
            $error = 'All fields are required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($data['password']) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($data['password'] !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $error = 'Username may only contain letters, numbers, and underscores.';
        } else {
            $result = registerUser($data);
            if (isset($result['success'])) {
                $success = 'Account created! You can now <a href="' . SITE_URL . '/pages/login.php">sign in</a>.';
            } else {
                $error = $result['error'];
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
    <title>Register | <?= SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <style>
        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 40px; }
        .pw-eye {
            position: absolute; right: 10px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: var(--text-muted); font-size: 14px; padding: 0;
        }
        .pw-eye:hover { color: var(--text-primary); }
    </style>
</head>
<body class="auth-body">
<div class="auth-page">
    <div class="auth-card" style="max-width:480px">
        <div class="auth-logo">
            <div class="brand-icon"><i class="fas fa-peso-sign"></i></div>
            <span class="brand-name"><?= SITE_NAME ?></span>
        </div>
        <div style="text-align:center;margin-bottom:20px">
            <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.3);color:#60a5fa;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:600">
                <i class="fas fa-graduation-cap"></i> BS Information Technology - 3
            </span>
        </div>

        <h1 class="auth-title">Create Account</h1>
        <p class="auth-subtitle">Join as a member to access the system.</p>

        <?php if ($error): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i><?= $success ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" name="full_name" class="form-control" placeholder="Juan Dela Cruz"
                        value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Username <span class="required">*</span></label>
                    <input type="text" name="username" class="form-control" placeholder="juandelacruz"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autocomplete="off">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" name="email" class="form-control" placeholder="juan@example.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Password <span class="required">*</span></label>
                    <div class="pw-wrap">
                        <input type="password" name="password" id="pw1" class="form-control"
                            placeholder="Min. 6 characters" required autocomplete="new-password">
                        <button type="button" class="pw-eye" onclick="togglePw('pw1','eye1')">
                            <i class="fas fa-eye" id="eye1"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password <span class="required">*</span></label>
                    <div class="pw-wrap">
                        <input type="password" name="confirm_password" id="pw2" class="form-control"
                            placeholder="Repeat password" required autocomplete="new-password">
                        <button type="button" class="pw-eye" onclick="togglePw('pw2','eye2')">
                            <i class="fas fa-eye" id="eye2"></i>
                        </button>
                    </div>
                </div>
            </div>

            <p style="font-size:12px;color:var(--text-muted);margin-bottom:14px">
                <i class="fas fa-info-circle"></i> New accounts are registered as <strong>Members</strong>.
                Contact an admin to upgrade your role.
            </p>

            <button type="submit" class="btn btn-primary"
                style="width:100%;padding:10px;font-size:14px;justify-content:center">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>
        <?php endif; ?>

        <div class="auth-footer">Already have an account? <a href="<?= SITE_URL ?>/pages/login.php">Sign in</a></div>
    </div>
</div>
<script src="<?= SITE_URL ?>/assets/js/app.js"></script>
<script>
function togglePw(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>
</body>
</html>

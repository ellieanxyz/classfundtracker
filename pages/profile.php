<?php
// pages/profile.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pdo = getPDO();
$pageTitle = 'Profile';

$formError = ''; $formSuccess = '';
$user = $pdo->prepare("SELECT * FROM users WHERE id=?");
$user->execute([$_SESSION['user_id']]);
$user = $user->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    $action = $_POST['action'] ?? '';

    // ── Update Profile ──────────────────────────────────────
    if ($action === 'update_profile') {
        $fullName = sanitize($_POST['full_name'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        if (!$fullName || !$email)                      { $formError = 'Name and email are required.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $formError = 'Invalid email address.'; }
        else {
            $check = $pdo->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $check->execute([$email, $_SESSION['user_id']]);
            if ($check->fetch()) { $formError = 'Email already in use by another account.'; }
            else {
                $pdo->prepare("UPDATE users SET full_name=?, email=? WHERE id=?")
                    ->execute([$fullName, $email, $_SESSION['user_id']]);
                $_SESSION['user_name']  = $fullName;
                $_SESSION['user_email'] = $email;
                $user['full_name'] = $fullName;
                $user['email']     = $email;
                logActivity($_SESSION['user_id'], 'UPDATE_PROFILE', 'Profile updated');
                $formSuccess = 'Profile updated successfully!';
            }
        }
    }

    // ── Upload Photo ────────────────────────────────────────
    elseif ($action === 'upload_photo') {
        if (!empty($_FILES['avatar']['name'])) {
            $file     = $_FILES['avatar'];
            $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed  = ['jpg','jpeg','png','gif','webp'];
            $maxSize  = 2 * 1024 * 1024; // 2 MB

            if (!in_array($ext, $allowed))         { $formError = 'Only JPG, PNG, GIF, WEBP allowed.'; }
            elseif ($file['size'] > $maxSize)      { $formError = 'File too large. Max 2MB.'; }
            elseif ($file['error'] !== UPLOAD_ERR_OK) { $formError = 'Upload failed. Try again.'; }
            else {
                $uploadDir = __DIR__ . '/../assets/images/avatars/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                // Delete old avatar if it exists
                if (!empty($user['avatar']) && file_exists($uploadDir . $user['avatar'])) {
                    unlink($uploadDir . $user['avatar']);
                }

                $newName = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
                    $pdo->prepare("UPDATE users SET avatar=? WHERE id=?")->execute([$newName, $_SESSION['user_id']]);
                    $user['avatar'] = $newName;
                    logActivity($_SESSION['user_id'], 'UPDATE_AVATAR', 'Profile photo updated');
                    $formSuccess = 'Profile photo updated!';
                } else {
                    $formError = 'Could not save file. Check folder permissions.';
                }
            }
        } else {
            $formError = 'No file selected.';
        }
    }

    // ── Change Password ─────────────────────────────────────
    elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) { $formError = 'Current password is incorrect.'; }
        elseif (strlen($new) < 6)                          { $formError = 'New password must be at least 6 characters.'; }
        elseif ($new !== $confirm)                         { $formError = 'New passwords do not match.'; }
        else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")
                ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            logActivity($_SESSION['user_id'], 'CHANGE_PASSWORD', 'Password changed');
            $formSuccess = 'Password changed successfully!';
        }
    }
}

// Avatar URL helper
$avatarUrl = '';
if (!empty($user['avatar'])) {
    $avatarUrl = SITE_URL . '/assets/images/avatars/' . $user['avatar'];
}

// Only load payment stats for admins (members can't record payments)
$myPayCount = 0; $myPayTotal = 0;
if (isAdmin()) {
    $st = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(amount),0) FROM payments WHERE recorded_by=?");
    $st->execute([$_SESSION['user_id']]);
    [$myPayCount, $myPayTotal] = $st->fetch(PDO::FETCH_NUM);
}

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>
<style>
    .pw-wrap { position:relative; }
    .pw-wrap input { padding-right:40px; }
    .pw-eye {
        position:absolute; right:10px; top:50%;
        transform:translateY(-50%);
        background:none; border:none; cursor:pointer;
        color:var(--text-muted); font-size:14px; padding:0;
    }
    .pw-eye:hover { color:var(--text-primary); }
    .avatar-circle {
        width:80px; height:80px; border-radius:50%;
        display:flex; align-items:center; justify-content:center;
        margin:0 auto 6px;
        font-size:32px; font-weight:700; color:white;
        background:linear-gradient(135deg,#3b82f6,#8b5cf6);
        overflow:hidden; cursor:pointer;
        border:3px solid var(--border);
        transition:opacity .2s;
        position:relative;
    }
    .avatar-circle:hover { opacity:.85; }
    .avatar-circle img { width:100%; height:100%; object-fit:cover; }
    .avatar-overlay {
        position:absolute; inset:0;
        background:rgba(0,0,0,.45);
        display:flex; align-items:center; justify-content:center;
        opacity:0; transition:opacity .2s; border-radius:50%;
        font-size:18px; color:white;
    }
    .avatar-circle:hover .avatar-overlay { opacity:1; }
</style>

<div class="page-header">
    <h1 class="page-title">My Profile</h1>
    <p class="page-subtitle">Manage your account information and security.</p>
</div>

<?php if ($formError): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($formError) ?></div>
<?php endif; ?>
<?php if ($formSuccess): ?>
<div id="flashMessage" data-message="<?= htmlspecialchars($formSuccess) ?>" data-type="success"></div>
<?php endif; ?>

<div class="grid-2">

    <!-- Left Column -->
    <div>
        <!-- Avatar + Info Card -->
        <div class="card" style="margin-bottom:16px">
            <div class="card-body" style="text-align:center;padding:28px">

                <!-- Clickable avatar — opens file picker -->
                <form method="POST" enctype="multipart/form-data" id="avatarForm">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="upload_photo">
                    <input type="file" name="avatar" id="avatarInput" accept="image/*"
                        style="display:none" onchange="document.getElementById('avatarForm').submit()">

                    <div class="avatar-circle" onclick="document.getElementById('avatarInput').click()" title="Click to change photo">
                        <?php if ($avatarUrl): ?>
                            <img src="<?= $avatarUrl ?>?v=<?= time() ?>" alt="Avatar">
                        <?php else: ?>
                            <?= strtoupper(substr($user['full_name'],0,1)) ?>
                        <?php endif; ?>
                        <div class="avatar-overlay"><i class="fas fa-camera"></i></div>
                    </div>
                </form>

                <p style="font-size:11px;color:var(--text-muted);margin-bottom:16px">
                    Click the photo to change it<br>
                    <span style="font-size:10px">(JPG, PNG, GIF, WEBP — max 2MB)</span>
                </p>

                <h3 style="font-family:'Space Grotesk',sans-serif;font-size:17px;margin-bottom:3px">
                    <?= htmlspecialchars($user['full_name']) ?>
                </h3>
                <p style="color:var(--text-muted);font-size:13px;margin-bottom:10px">
                    @<?= htmlspecialchars($user['username']) ?>
                </p>
                <span class="badge <?= isAdmin()?'badge-purple':'badge-blue' ?>" style="font-size:12px">
                    <i class="fas fa-<?= isAdmin()?'crown':'user' ?>" style="font-size:10px;margin-right:4px"></i>
                    <?= ucfirst($user['role']) ?>
                </span>

                <!-- Only show payment stats for admins -->
                <?php if (isAdmin()): ?>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:20px">
                    <div style="background:var(--bg-input);border-radius:8px;padding:12px;text-align:center">
                        <div style="font-family:'Space Grotesk',sans-serif;font-size:20px;font-weight:700;color:var(--accent-green)"><?= $myPayCount ?></div>
                        <div style="font-size:11px;color:var(--text-muted)">Payments Recorded</div>
                    </div>
                    <div style="background:var(--bg-input);border-radius:8px;padding:12px;text-align:center">
                        <div style="font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;color:var(--accent-blue)"><?= peso($myPayTotal) ?></div>
                        <div style="font-size:11px;color:var(--text-muted)">Total Recorded</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Edit Profile -->
        <div class="card">
            <div class="card-header"><span class="card-title">Edit Profile</span></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-group">
                        <label class="form-label">Full Name <span class="required">*</span></label>
                        <input type="text" name="full_name" class="form-control"
                            value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control"
                            value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control"
                            value="<?= htmlspecialchars($user['username']) ?>"
                            disabled style="opacity:.6;cursor:not-allowed">
                        <span class="form-hint">Username cannot be changed.</span>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Change Password -->
    <div class="card" style="align-self:start">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-lock" style="color:var(--accent-blue);margin-right:8px"></i>Change Password
            </span>
        </div>
        <div class="card-body">
            <form method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label class="form-label">Current Password <span class="required">*</span></label>
                    <div class="pw-wrap">
                        <input type="password" name="current_password" id="pwCur" class="form-control"
                            placeholder="Your current password" required autocomplete="current-password">
                        <button type="button" class="pw-eye" onclick="togglePw('pwCur','eyeCur')">
                            <i class="fas fa-eye" id="eyeCur"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">New Password <span class="required">*</span></label>
                    <div class="pw-wrap">
                        <input type="password" name="new_password" id="pwNew" class="form-control"
                            placeholder="Min. 6 characters" required autocomplete="new-password">
                        <button type="button" class="pw-eye" onclick="togglePw('pwNew','eyeNew')">
                            <i class="fas fa-eye" id="eyeNew"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password <span class="required">*</span></label>
                    <div class="pw-wrap">
                        <input type="password" name="confirm_password" id="pwCon" class="form-control"
                            placeholder="Repeat new password" required autocomplete="new-password">
                        <button type="button" class="pw-eye" onclick="togglePw('pwCon','eyeCon')">
                            <i class="fas fa-eye" id="eyeCon"></i>
                        </button>
                    </div>
                </div>

                <div class="alert alert-info" style="font-size:12px;padding:10px 14px;margin-bottom:14px">
                    <i class="fas fa-shield-alt"></i>
                    Passwords are stored using bcrypt hashing. Use at least 8 characters with mixed case and numbers.
                </div>

                <button type="submit" class="btn btn-blue">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>
    </div>

</div>

<script>
function togglePw(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

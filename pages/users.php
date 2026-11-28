<?php
// pages/users.php — Admin only
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = getPDO();
$pageTitle = 'User Management';

$formError = ''; $formSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_role') {
        $uid  = (int)($_POST['uid'] ?? 0);
        $role = in_array($_POST['role'],['admin','member']) ? $_POST['role'] : 'member';
        if ($uid === $_SESSION['user_id']) { $formError = 'You cannot change your own role.'; }
        else {
            $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $uid]);
            logActivity($_SESSION['user_id'], 'UPDATE_ROLE', "Changed user ID $uid to $role");
            $formSuccess = 'User role updated.';
        }
    } elseif ($action === 'toggle_status') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid === $_SESSION['user_id']) { $formError = 'You cannot deactivate yourself.'; }
        else {
            $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id=?")->execute([$uid]);
            logActivity($_SESSION['user_id'], 'TOGGLE_USER', "Toggled status for user ID $uid");
            $formSuccess = 'User status updated.';
        }
    } elseif ($action === 'reset_password') {
        $uid  = (int)($_POST['uid'] ?? 0);
        $np   = $_POST['new_password'] ?? '';
        if (strlen($np) < 6) { $formError = 'New password must be at least 6 characters.'; }
        else {
            $hash = password_hash($np, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $uid]);
            logActivity($_SESSION['user_id'], 'RESET_PASSWORD', "Reset password for user ID $uid");
            $formSuccess = 'Password reset successfully.';
        }
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header">
    <h1 class="page-title">User Management</h1>
    <p class="page-subtitle">Manage system users, roles, and access control.</p>
</div>

<?php if ($formError): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($formError) ?></div>
<?php endif; ?>
<?php if ($formSuccess): ?>
<div id="flashMessage" data-message="<?= htmlspecialchars($formSuccess) ?>" data-type="success"></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">All Users <span class="badge badge-blue" style="margin-left:8px"><?= count($users) ?></span></span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div class="user-avatar" style="width:28px;height:28px;font-size:12px"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                        <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                        <?php if ($u['id'] === (int)$_SESSION['user_id']): ?>
                        <span class="badge badge-green" style="font-size:10px">You</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td><code style="font-size:12px"><?= htmlspecialchars($u['username']) ?></code></td>
                <td style="color:var(--text-secondary)"><?= htmlspecialchars($u['email']) ?></td>
                <td>
                    <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="action" value="update_role">
                        <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                        <select name="role" class="form-control" style="padding:4px 8px;font-size:12px;width:auto"
                            onchange="this.form.submit()">
                            <option value="member" <?= $u['role']==='member'?'selected':'' ?>>Member</option>
                            <option value="admin"  <?= $u['role']==='admin' ?'selected':'' ?>>Admin</option>
                        </select>
                    </form>
                    <?php else: ?>
                    <span class="badge badge-purple"><?= ucfirst($u['role']) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($u['is_active']): ?>
                    <span class="badge badge-green">Active</span>
                    <?php else: ?>
                    <span class="badge badge-red">Inactive</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:12px;color:var(--text-muted)"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <div class="btn-group">
                        <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-<?= $u['is_active']?'amber':'primary' ?> btn-sm" title="<?= $u['is_active']?'Deactivate':'Activate' ?>">
                                <i class="fas fa-<?= $u['is_active']?'ban':'check' ?>"></i>
                            </button>
                        </form>
                        <button class="btn btn-blue btn-sm" onclick="openResetPwd(<?= $u['id'] ?>, '<?= htmlspecialchars($u['full_name']) ?>')" title="Reset Password">
                            <i class="fas fa-key"></i>
                        </button>
                        <?php else: ?>
                        <span class="text-muted" style="font-size:11px">—</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="resetPwdModal">
    <div class="modal" style="max-width:400px">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-key" style="color:var(--accent-blue);margin-right:8px"></i>Reset Password</span>
            <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="uid" id="resetUid">
            <div class="modal-body">
                <p style="font-size:13px;color:var(--text-secondary);margin-bottom:16px">
                    Resetting password for: <strong id="resetUserName"></strong>
                </p>
                <div class="form-group">
                    <label class="form-label">New Password <span class="required">*</span></label>
                    <input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-blue"><i class="fas fa-save"></i> Reset</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetPwd(uid, name) {
    document.getElementById('resetUid').value = uid;
    document.getElementById('resetUserName').textContent = name;
    Modal.open('resetPwdModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

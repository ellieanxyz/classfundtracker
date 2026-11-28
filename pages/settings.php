<?php
// pages/settings.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pdo = getPDO();
$pageTitle = 'Settings';

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header">
    <h1 class="page-title">Settings</h1>
    <p class="page-subtitle">Customize your experience and system preferences.</p>
</div>

<div style="max-width:600px">
    <!-- Appearance -->
    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><span class="card-title"><i class="fas fa-palette" style="color:var(--accent-purple);margin-right:8px"></i>Appearance</span></div>
        <div class="card-body">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
                <div>
                    <div style="font-weight:600;font-size:14px">Dark Mode</div>
                    <div style="font-size:12px;color:var(--text-muted)">Toggle between dark and light interface.</div>
                </div>
                <label class="switch" style="position:relative;display:inline-block;width:44px;height:24px">
                    <input type="checkbox" id="settingsThemeToggle">
                    <span class="slider" style="position:absolute;inset:0;background:var(--bg-input);border:1px solid var(--border);border-radius:24px;cursor:pointer;transition:background 0.2s">
                        <span style="position:absolute;width:18px;height:18px;left:2px;top:2px;background:var(--text-secondary);border-radius:50%;transition:transform 0.2s,background 0.2s"></span>
                    </span>
                </label>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0">
                <div>
                    <div style="font-weight:600;font-size:14px">Theme Preference</div>
                    <div style="font-size:12px;color:var(--text-muted)">Saved automatically to your browser.</div>
                </div>
                <span id="currentThemeLabel" class="badge badge-blue">Dark</span>
            </div>
        </div>
    </div>

    <!-- System Info -->
    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><span class="card-title"><i class="fas fa-info-circle" style="color:var(--accent-blue);margin-right:8px"></i>System Information</span></div>
        <div class="card-body">
            <?php
            $sysInfo = [
                'System Name'       => SITE_NAME,
                'Weekly Contribution'=> '₱' . WEEKLY_CONTRIBUTION . ' per student',
                'PHP Version'       => PHP_VERSION,
                'Database'          => DB_NAME,
                'Your Role'         => ucfirst($_SESSION['user_role']),
                'Session User'      => $_SESSION['user_username'],
            ];
            ?>
            <?php foreach ($sysInfo as $label => $value): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border);font-size:13px">
                <span style="color:var(--text-secondary)"><?= $label ?></span>
                <span style="font-weight:500;color:var(--text-primary)"><?= htmlspecialchars($value) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Danger Zone (Admin) -->
    <?php if (isAdmin()): ?>
    <div class="card" style="border-color:rgba(239,68,68,0.3)">
        <div class="card-header" style="border-color:rgba(239,68,68,0.3)">
            <span class="card-title text-red"><i class="fas fa-exclamation-triangle" style="margin-right:8px"></i>Danger Zone</span>
        </div>
        <div class="card-body">
            <p style="font-size:13px;color:var(--text-secondary);margin-bottom:16px">
                These actions are irreversible. Proceed with extreme caution.
            </p>
            <a href="<?= SITE_URL ?>/api/export_sql.php" class="btn btn-ghost" style="margin-right:10px">
                <i class="fas fa-database"></i> Export Database (.sql)
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('settingsThemeToggle');
    const label  = document.getElementById('currentThemeLabel');
    const current = document.documentElement.getAttribute('data-theme');

    const update = (theme) => {
        toggle.checked = theme === 'light';
        label.textContent = theme === 'dark' ? 'Dark' : 'Light';
        label.className = theme === 'dark' ? 'badge badge-blue' : 'badge badge-amber';
    };

    update(current || 'dark');

    toggle.addEventListener('change', () => {
        const theme = toggle.checked ? 'light' : 'dark';
        ThemeManager.apply(theme);
        update(theme);
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

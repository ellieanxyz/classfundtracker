<?php
// pages/add_payment.php — FIXES: simple dropdown select (no typing needed), PRG, no future dates, no payment type
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
if (!isAdmin()) {
    header('Location: ' . SITE_URL . '/pages/payment_history.php');
    exit;
}
$pdo = getPDO();
$pageTitle = 'Add Payment';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $amount    = (float)($_POST['amount'] ?? 0);
    $payDate   = sanitize($_POST['payment_date'] ?? '');
    $notes     = sanitize($_POST['notes'] ?? '');

    $errors = [];
    if (!$studentId)              $errors[] = 'Please select a student.';
    if ($amount <= 0)             $errors[] = 'Amount must be greater than ₱0.';
    if (!$payDate)                $errors[] = 'Payment date is required.';
    if ($payDate > date('Y-m-d')) $errors[] = 'Payment date cannot be a future date.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, payment_date, notes, recorded_by) VALUES (?,?,?,?,?)");
        $stmt->execute([$studentId, $amount, $payDate, $notes, $_SESSION['user_id']]);

        $sname = $pdo->prepare("SELECT full_name FROM students WHERE id=?");
        $sname->execute([$studentId]);
        $sname = $sname->fetchColumn();
        logActivity($_SESSION['user_id'], 'ADD_PAYMENT', "Payment ₱{$amount} by {$sname}");

        // PRG: redirect so refreshing won't double-submit
        header('Location: ' . SITE_URL . '/pages/add_payment.php?success=1&name=' . urlencode($sname) . '&amount=' . $amount);
        exit;
    }
}

$students = $pdo->query("SELECT id, student_id, full_name FROM students WHERE is_active=1 ORDER BY full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header">
    <h1 class="page-title">Add Payment</h1>
    <p class="page-subtitle">Record a new student class fund payment.</p>
</div>

<div style="max-width:540px">

<?php if (!empty($_GET['success'])): ?>
<div class="alert alert-success" style="margin-bottom:16px">
    <i class="fas fa-check-circle"></i>
    Payment of <strong>₱<?= number_format((float)$_GET['amount'],2) ?></strong> for
    <strong><?= htmlspecialchars($_GET['name'] ?? '') ?></strong> saved!
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-error">
    <i class="fas fa-exclamation-circle"></i>
    <ul style="margin:0;padding-left:16px"><?php foreach($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-money-bill-wave" style="color:var(--accent-green);margin-right:8px"></i>Payment Form</span>
    </div>
    <div class="card-body">
        <form method="POST" action="" id="paymentForm" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <!-- Simple dropdown select — no typing required -->
            <div class="form-group">
                <label class="form-label">Student <span class="required">*</span></label>
                <select name="student_id" id="studentSelect" class="form-control" required onchange="loadBalance(this.value)">
                    <option value="">— Select Student —</option>
                    <?php foreach ($students as $s): ?>
                    <option value="<?= $s['id'] ?>">
                        <?= htmlspecialchars($s['student_id'] . ' — ' . $s['full_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Balance info (shown after selecting a student) -->
            <div id="balanceBox" style="display:none;margin-bottom:16px">
                <div style="background:var(--bg-input);border:1px solid var(--border);border-radius:8px;padding:10px 14px;font-size:13px">
                    <span id="balanceText" style="color:var(--text-secondary)"></span>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Amount (₱) <span class="required">*</span></label>
                    <input type="number" name="amount" id="amountInput" class="form-control"
                           placeholder="0.00" step="0.01" min="0.01" required>
                    <span class="form-hint">Weekly rate: ₱<?= WEEKLY_CONTRIBUTION ?>.00</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Date <span class="required">*</span></label>
                    <input type="date" name="payment_date" class="form-control"
                           value="<?= date('Y-m-d') ?>"
                           max="<?= date('Y-m-d') ?>"
                           required>
                    <span class="form-hint">Past or today only.</span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Notes <span style="font-weight:400;color:var(--text-muted)">(optional)</span></label>
                <textarea name="notes" class="form-control" rows="2"
                    placeholder="e.g. Late payment for Week 3"></textarea>
            </div>

            <div class="d-flex gap-2" style="margin-top:4px">
                <button type="submit" id="submitBtn" class="btn btn-primary"
                    style="flex:1;justify-content:center;padding:10px">
                    <i class="fas fa-save"></i> Save Payment
                </button>
                <a href="<?= SITE_URL ?>/pages/payment_history.php"
                   class="btn btn-ghost" style="flex:1;justify-content:center;padding:10px">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
</div>

<script>
// Load balance info when a student is selected
async function loadBalance(id) {
    const box  = document.getElementById('balanceBox');
    const text = document.getElementById('balanceText');
    if (!id) { box.style.display = 'none'; return; }
    try {
        const res  = await fetch(`${siteUrl}/api/student_balance.php?id=${id}`);
        const data = await res.json();
        if (data.error) { box.style.display = 'none'; return; }
        const paid = parseFloat(data.total_paid).toFixed(2);
        const due  = parseFloat(data.balance_due).toFixed(2);
        const wks  = data.weeks_covered;
        const dueColor = parseFloat(due) > 0 ? 'var(--accent-red)' : 'var(--accent-green)';
        text.innerHTML = `<strong>${data.full_name}</strong> &nbsp;|&nbsp;
            Total Paid: <strong style="color:var(--accent-green)">₱${paid}</strong> &nbsp;|&nbsp;
            Balance Due: <strong style="color:${dueColor}">₱${due}</strong> &nbsp;|&nbsp;
            Weeks Covered: <strong>${wks}</strong>`;
        box.style.display = 'block';
    } catch(e) { box.style.display = 'none'; }
}

// Prevent double-submit
document.getElementById('paymentForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

try {
    $pdo = getPDO();
    $pdo->query("SELECT 1 FROM payments LIMIT 1");
} catch (PDOException $e) {
    header('Location: ' . SITE_URL . '/setup.php');
    exit;
}

$pageTitle = 'Dashboard';

// ── Totals ──────────────────────────────────────────────────
$totalCollected = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
$totalExpenses  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
$remaining      = $totalCollected - $totalExpenses;
$totalStudents  = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetchColumn();

// ── Real % change vs last month ─────────────────────────────
$thisM  = date('Y-m');
$lastM  = date('Y-m', strtotime('first day of last month'));

$thisCollected = (float)$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m')=?")->execute([$thisM]) ? $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m')='$thisM'")->fetchColumn() : 0;
$lastCollected = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m')='$lastM'")->fetchColumn();
$thisCollected = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m')='$thisM'")->fetchColumn();

$thisExpenses = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')='$thisM'")->fetchColumn();
$lastExpenses = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')='$lastM'")->fetchColumn();

$thisRemaining = $thisCollected - $thisExpenses;
$lastRemaining = $lastCollected - $lastExpenses;

function pctChange(float $now, float $prev): array {
    if ($prev == 0) return $now > 0 ? ['up', '+100'] : ['flat', '0'];
    $pct = round((($now - $prev) / abs($prev)) * 100, 1);
    if ($pct > 0)  return ['up',   '+' . $pct];
    if ($pct < 0)  return ['down', (string)$pct];
    return ['flat', '0'];
}
[$colDir, $colPct] = pctChange($thisCollected, $lastCollected);
[$expDir, $expPct] = pctChange($thisExpenses, $lastExpenses);
[$remDir, $remPct] = pctChange($thisRemaining, $lastRemaining);

// ── Students with balance due (dynamic) ─────────────────────
$expected = expectedContribution();
$pendingCount = $pdo->prepare("
    SELECT COUNT(*) FROM (
        SELECT s.id FROM students s
        LEFT JOIN (SELECT student_id, SUM(amount) total FROM payments GROUP BY student_id) p ON p.student_id=s.id
        WHERE s.is_active=1 AND GREATEST(0, ? - COALESCE(p.total,0)) > 0
    ) sub
")->execute([$expected]) ? 0 : 0;
$pc = $pdo->prepare("SELECT COUNT(*) FROM (SELECT s.id FROM students s LEFT JOIN (SELECT student_id, SUM(amount) total FROM payments GROUP BY student_id) p ON p.student_id=s.id WHERE s.is_active=1 AND GREATEST(0, ? - COALESCE(p.total,0)) > 0) sub");
$pc->execute([$expected]); $pendingCount = (int)$pc->fetchColumn();

// ── Recent Payments ──────────────────────────────────────────
$recentPayments = $pdo->query("
    SELECT p.amount, p.payment_date, s.full_name
    FROM payments p JOIN students s ON p.student_id=s.id
    ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();

// ── Students with pending balance ────────────────────────────
$pendingStudents = $pdo->prepare("
    SELECT s.full_name,
           COALESCE(SUM(p.amount),0) total_paid,
           GREATEST(0, ? - COALESCE(SUM(p.amount),0)) balance_due
    FROM students s
    LEFT JOIN payments p ON p.student_id=s.id
    WHERE s.is_active=1
    GROUP BY s.id HAVING balance_due > 0
    ORDER BY balance_due DESC LIMIT 5
");
$pendingStudents->execute([$expected]);
$pendingStudents = $pendingStudents->fetchAll();

// ── 6-month line chart ───────────────────────────────────────
$chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $m     = date('Y-m', strtotime("-$i months"));
    $label = date('M', strtotime("-$i months"));
    $c = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m')='$m'")->fetchColumn();
    $e = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')='$m'")->fetchColumn();
    $chartData[] = ['label'=>$label,'collections'=>$c,'expenses'=>$e];
}

// ── This Month daily breakdown ─
$daysInMonth = (int)date('t');
$dailyCollect = []; $dailyExpense = [];
for ($d = 1; $d <= $daysInMonth; $d++) {
    $date = date('Y-m-') . str_pad($d, 2, '0', STR_PAD_LEFT);
    $dc = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_date='$date'")->fetchColumn();
    $de = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date='$date'")->fetchColumn();
    $dailyCollect[] = $dc;
    $dailyExpense[] = $de;
}
$dayLabels = range(1, $daysInMonth);

// ── Expense categories (for donut) ───────────────────────────
$expCats = $pdo->query("SELECT category, SUM(amount) total FROM expenses GROUP BY category ORDER BY total DESC")->fetchAll();

// ── Recent Activity ──────────────────────────────────────────
$activities = $pdo->query("SELECT action, description, created_at FROM activity_log ORDER BY created_at DESC LIMIT 6")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header">
    <div>
        <h1 class="page-title">Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?>! 👋</h1>
        <p class="page-subtitle" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            Here's the overview of your class fund.
            <span style="background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:var(--accent-green);padding:2px 10px;border-radius:20px;font-size:12px;font-weight:600">
                BS Information Technology - 3
            </span>
        </p>
    </div>
</div>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-header"><span class="stat-label">Total Students</span><div class="stat-icon green"><i class="fas fa-user-graduate"></i></div></div>
        <div class="stat-value"><?= $totalStudents ?></div>
        <div class="stat-change flat"><i class="fas fa-minus"></i> No change</div>
    </div>
    <div class="stat-card green">
        <div class="stat-header"><span class="stat-label">Total Collected</span><div class="stat-icon green"><i class="fas fa-peso-sign"></i></div></div>
        <div class="stat-value"><?= peso($totalCollected) ?></div>
        <div class="stat-change <?= $colDir ?>">
            <i class="fas fa-arrow-<?= $colDir === 'flat' ? 'right' : $colDir ?>"></i>
            <?= $colPct ?>% <?= $lastCollected == 0 ? '(no last month data)' : 'from last month' ?>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-header"><span class="stat-label">Total Expenses</span><div class="stat-icon red"><i class="fas fa-receipt"></i></div></div>
        <div class="stat-value"><?= peso($totalExpenses) ?></div>
        <div class="stat-change <?= $expDir ?>">
            <i class="fas fa-arrow-<?= $expDir === 'flat' ? 'right' : $expDir ?>"></i>
            <?= $expPct ?>% <?= $lastExpenses == 0 ? '(no last month data)' : 'from last month' ?>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-header"><span class="stat-label">Remaining Balance</span><div class="stat-icon blue"><i class="fas fa-wallet"></i></div></div>
        <div class="stat-value"><?= peso($remaining) ?></div>
        <div class="stat-change <?= $remDir ?>">
            <i class="fas fa-arrow-<?= $remDir === 'flat' ? 'right' : $remDir ?>"></i>
            <?= $remPct ?>% <?= $lastRemaining == 0 ? '(no last month data)' : 'from last month' ?>
        </div>
    </div>
    <div class="stat-card amber">
        <div class="stat-header"><span class="stat-label">Students w/ Balance Due</span><div class="stat-icon amber"><i class="fas fa-exclamation-triangle"></i></div></div>
        <div class="stat-value"><?= $pendingCount ?></div>
        <div class="stat-change flat">
            <?= weeksElapsed() ?> week(s) elapsed · ₱<?= number_format($expected,2) ?> expected
        </div>
    </div>
</div>

<!-- Tables Row -->
<div class="grid-2" style="margin-bottom:16px">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Recent Payments</span>
            <a href="<?= SITE_URL ?>/pages/payment_history.php" class="btn btn-blue btn-sm">View All</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>#</th><th>Student</th><th>Amount</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($recentPayments as $i => $p): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><strong><?= htmlspecialchars($p['full_name']) ?></strong></td>
                    <td class="amount-positive" style="font-family:'Space Grotesk',sans-serif"><?= peso($p['amount']) ?></td>
                    <td class="text-muted"><?= date('M d, Y', strtotime($p['payment_date'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recentPayments)): ?><tr><td colspan="4" class="text-center text-muted" style="padding:20px">No payments yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Students with Pending Balance</span>
            <a href="<?= SITE_URL ?>/pages/students.php" class="btn btn-blue btn-sm">View All</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Student</th><th>Total Paid</th><th>Balance Due</th></tr></thead>
                <tbody>
                <?php foreach ($pendingStudents as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                    <td class="amount-positive"><?= peso($s['total_paid']) ?></td>
                    <td class="amount-negative"><?= peso($s['balance_due']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($pendingStudents)): ?><tr><td colspan="3" class="text-center" style="padding:20px;color:var(--accent-green)"><i class="fas fa-check-circle"></i> All students up to date!</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid-2" style="margin-bottom:16px">
    <!-- 6-Month Line Chart -->
    <div class="card">
        <div class="card-header"><span class="card-title">Collection vs Expenses (6 Months)</span></div>
        <div class="card-body"><canvas id="overviewChart" height="200"></canvas></div>
    </div>

    <!-- THIS MONTH daily bar — replaces Payment Type Distribution -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Collection vs Expenses — <?= date('F Y') ?></span>
        </div>
        <div class="card-body"><canvas id="monthlyChart" height="200"></canvas></div>
    </div>
</div>

<!-- Bottom Row -->
<div class="grid-2">
    <!-- Export -->
    <div class="export-card">
        <div class="export-title"><i class="fas fa-file-pdf" style="margin-right:6px"></i> Export Report (PDF)</div>
        <div class="export-sub">Download the full financial report.</div>
        <a href="<?= SITE_URL ?>/reports/generate_pdf.php" target="_blank" class="btn-export">
            <i class="fas fa-download"></i> Export PDF
        </a>
    </div>

    <!-- Role Card -->
    <div class="role-card">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
            <i class="fas fa-shield-alt" style="font-size:20px;color:#8b5cf6"></i>
            <span style="font-size:14px;font-weight:600">Your Role</span>
            <span class="role-badge"><i class="fas fa-<?= isAdmin()?'crown':'user' ?>" style="font-size:10px"></i> <?= ucfirst($_SESSION['user_role']) ?></span>
        </div>
        <p style="font-size:12px;opacity:.8">
            <?= isAdmin() ? 'You have full access to all features including adding/editing/deleting payments and expenses.' : 'You can view all records. Only administrators can add, edit or delete payments and expenses.' ?>
        </p>
    </div>

    <!-- Activity Feed -->
    <div class="card" style="grid-column:1/-1">
        <div class="card-header"><span class="card-title">Recent Activity</span></div>
        <div class="card-body" style="padding:0 20px">
            <div class="activity-feed">
                <?php foreach ($activities as $act):
                    $iconClass='blue'; $icon='fa-info-circle';
                    if (str_contains($act['action'],'PAYMENT'))  { $iconClass='green'; $icon='fa-money-bill'; }
                    if (str_contains($act['action'],'EXPENSE'))  { $iconClass='red';   $icon='fa-receipt'; }
                    if (str_contains($act['action'],'DELETE'))   { $iconClass='red';   $icon='fa-trash'; }
                    if (str_contains($act['action'],'LOGIN'))    { $iconClass='blue';  $icon='fa-sign-in-alt'; }
                    if (str_contains($act['action'],'STUDENT'))  { $iconClass='blue';  $icon='fa-user-graduate'; }
                ?>
                <div class="activity-item">
                    <div class="activity-icon <?= $iconClass ?>"><i class="fas <?= $icon ?>"></i></div>
                    <div class="activity-body">
                        <div class="activity-text"><?= htmlspecialchars($act['description']) ?></div>
                        <div class="activity-time"><?= date('M d, Y h:i A', strtotime($act['created_at'])) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($activities)): ?><div class="empty-state"><p>No recent activity.</p></div><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const chartLabels   = <?= json_encode(array_column($chartData,'label')) ?>;
const chartCollect  = <?= json_encode(array_column($chartData,'collections')) ?>;
const chartExpenses = <?= json_encode(array_column($chartData,'expenses')) ?>;
const dayLabels     = <?= json_encode($dayLabels) ?>;
const dailyCollect  = <?= json_encode($dailyCollect) ?>;
const dailyExpense  = <?= json_encode($dailyExpense) ?>;

document.addEventListener('DOMContentLoaded', () => {
    const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
    const grid   = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
    const text   = isDark ? '#8891aa' : '#4a5578';
    const tickCb = v => '₱' + v.toLocaleString();

    // 6-month line chart
    new Chart(document.getElementById('overviewChart'), {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [
                { label:'Collection', data:chartCollect, borderColor:'#22c55e', backgroundColor:'rgba(34,197,94,.08)', tension:.4, fill:true, pointRadius:4, pointBackgroundColor:'#22c55e' },
                { label:'Expenses',   data:chartExpenses, borderColor:'#ef4444', backgroundColor:'rgba(239,68,68,.08)', tension:.4, fill:true, pointRadius:4, pointBackgroundColor:'#ef4444' }
            ]
        },
        options: { responsive:true, plugins:{legend:{labels:{color:text,font:{size:12}}}}, scales:{ x:{grid:{color:grid},ticks:{color:text}}, y:{grid:{color:grid},ticks:{color:text,callback:tickCb}} } }
    });

    // This month daily bar chart (replaces payment type donut)
    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',
        data: {
            labels: dayLabels,
            datasets: [
                { label:'Collection', data:dailyCollect, backgroundColor:'rgba(34,197,94,.7)', borderRadius:3 },
                { label:'Expenses',   data:dailyExpense, backgroundColor:'rgba(239,68,68,.7)', borderRadius:3 }
            ]
        },
        options: {
            responsive:true,
            plugins:{ legend:{labels:{color:text,font:{size:12}}} },
            scales:{
                x:{ grid:{color:grid}, ticks:{color:text, maxTicksLimit:10} },
                y:{ grid:{color:grid}, ticks:{color:text, callback:tickCb} }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

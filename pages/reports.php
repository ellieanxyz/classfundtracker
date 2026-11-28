<?php
// pages/reports.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pdo = getPDO();
$pageTitle = 'Reports';

// Totals
$totalCollected = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
$totalExpenses  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
$remaining      = $totalCollected - $totalExpenses;
$totalStudents  = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetchColumn();

// Last 5 months breakdown (per sem)
$monthly = [];
for ($i = 4; $i >= 0; $i--) {
    $m     = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $c = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m')='$m'")->fetchColumn();
    $e = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')='$m'")->fetchColumn();
    $monthly[] = ['label'=>$label,'collected'=>$c,'expenses'=>$e,'net'=>$c-$e];
}

// Top paying students
$topStudents = $pdo->query("
    SELECT s.full_name, s.student_id, SUM(p.amount) total
    FROM payments p JOIN students s ON p.student_id=s.id
    GROUP BY s.id ORDER BY total DESC LIMIT 10
")->fetchAll();

// Outstanding balances
$expected = expectedContribution();
$outstanding = $pdo->prepare("
    SELECT s.student_id, s.full_name,
           COALESCE(SUM(p.amount),0) total_paid,
           GREATEST(0, ? - COALESCE(SUM(p.amount),0)) balance_due
    FROM students s
    LEFT JOIN payments p ON p.student_id=s.id
    WHERE s.is_active=1
    GROUP BY s.id HAVING balance_due > 0
    ORDER BY balance_due DESC
");
$outstanding->execute([$expected]);
$outstanding = $outstanding->fetchAll();

// All expenses (for scrollable breakdown — no category)
$allExpenses = $pdo->query("SELECT description, amount, expense_date, notes FROM expenses ORDER BY expense_date DESC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header d-flex justify-between align-center">
    <div>
        <h1 class="page-title">Reports &amp; Analytics</h1>
        <p class="page-subtitle">Financial overview — BS Information Technology - 3</p>
    </div>
    <a href="<?= SITE_URL ?>/reports/generate_pdf.php" target="_blank" class="btn btn-primary">
        <i class="fas fa-file-pdf"></i> Export PDF
    </a>
</div>

<!-- Summary Cards -->
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card green">
        <div class="stat-header"><span class="stat-label">Total Collected</span><div class="stat-icon green"><i class="fas fa-peso-sign"></i></div></div>
        <div class="stat-value"><?= peso($totalCollected) ?></div>
        <div class="stat-change flat"><?= $totalStudents ?> active students</div>
    </div>
    <div class="stat-card red">
        <div class="stat-header"><span class="stat-label">Total Expenses</span><div class="stat-icon red"><i class="fas fa-receipt"></i></div></div>
        <div class="stat-value"><?= peso($totalExpenses) ?></div>
        <div class="stat-change flat"><?= count($allExpenses) ?> records</div>
    </div>
    <div class="stat-card <?= $remaining >= 0 ? 'blue' : 'red' ?>">
        <div class="stat-header"><span class="stat-label">Net Balance</span><div class="stat-icon blue"><i class="fas fa-wallet"></i></div></div>
        <div class="stat-value"><?= peso($remaining) ?></div>
        <div class="stat-change <?= $remaining >= 0 ? 'up' : 'down' ?>"><i class="fas fa-arrow-<?= $remaining >= 0 ? 'up' : 'down' ?>"></i> <?= $remaining >= 0 ? 'Surplus' : 'Deficit' ?></div>
    </div>
    <div class="stat-card amber">
        <div class="stat-header"><span class="stat-label">Collection Rate</span><div class="stat-icon amber"><i class="fas fa-percent"></i></div></div>
        <div class="stat-value"><?= $totalExpenses > 0 ? round(($totalCollected / max($totalExpenses,1)) * 100) : 100 ?>%</div>
        <div class="stat-change flat">Collections vs Expenses</div>
    </div>
</div>

<!-- Monthly Bar Chart — Last 5 Months -->
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <span class="card-title">Monthly Financial Overview (Last 5 Months)</span>
        <span style="font-size:12px;color:var(--text-muted)">Per semester view</span>
    </div>
    <div class="card-body"><canvas id="monthlyChart" height="100"></canvas></div>
</div>

<!-- Two column: top students + outstanding -->
<div class="grid-2" style="margin-bottom:16px">
    <div class="card">
        <div class="card-header"><span class="card-title">Top Contributing Students</span></div>
        <!-- Scrollable -->
        <div style="max-height:340px;overflow-y:auto">
            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <thead style="position:sticky;top:0;background:var(--bg-card)">
                    <tr>
                        <th style="padding:9px 14px;text-align:left;font-size:11px;color:var(--text-muted);border-bottom:1px solid var(--border)">#</th>
                        <th style="padding:9px 14px;text-align:left;font-size:11px;color:var(--text-muted);border-bottom:1px solid var(--border)">Student</th>
                        <th style="padding:9px 14px;text-align:left;font-size:11px;color:var(--text-muted);border-bottom:1px solid var(--border)">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($topStudents as $i => $s): ?>
                <tr style="border-bottom:1px solid var(--border)">
                    <td style="padding:9px 14px;color:var(--text-muted)"><?= $i+1 ?></td>
                    <td style="padding:9px 14px">
                        <strong><?= htmlspecialchars($s['full_name']) ?></strong>
                        <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($s['student_id']) ?></div>
                    </td>
                    <td style="padding:9px 14px;color:var(--accent-green);font-weight:600;font-family:'Space Grotesk',sans-serif"><?= peso($s['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($topStudents)): ?><tr><td colspan="3" style="padding:20px;text-align:center;color:var(--text-muted)">No data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Outstanding Balances</span>
            <span class="badge badge-amber"><?= count($outstanding) ?></span>
        </div>
        <!-- Scrollable -->
        <div style="max-height:340px;overflow-y:auto">
            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <thead style="position:sticky;top:0;background:var(--bg-card)">
                    <tr>
                        <th style="padding:9px 14px;text-align:left;font-size:11px;color:var(--text-muted);border-bottom:1px solid var(--border)">Student</th>
                        <th style="padding:9px 14px;text-align:left;font-size:11px;color:var(--text-muted);border-bottom:1px solid var(--border)">Paid</th>
                        <th style="padding:9px 14px;text-align:left;font-size:11px;color:var(--text-muted);border-bottom:1px solid var(--border)">Owed</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($outstanding as $s): ?>
                <tr style="border-bottom:1px solid var(--border)">
                    <td style="padding:9px 14px">
                        <strong><?= htmlspecialchars($s['full_name']) ?></strong>
                        <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($s['student_id']) ?></div>
                    </td>
                    <td style="padding:9px 14px;color:var(--accent-green);font-weight:600"><?= peso($s['total_paid']) ?></td>
                    <td style="padding:9px 14px;color:var(--accent-red);font-weight:600"><?= peso($s['balance_due']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($outstanding)): ?>
                <tr><td colspan="3" style="padding:20px;text-align:center;color:var(--accent-green)">
                    <i class="fas fa-check-circle"></i> All students up to date!
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Expense Breakdown -->
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <span class="card-title">Expense Breakdown</span>
        <span style="font-size:12px;color:var(--text-muted)"><?= count($allExpenses) ?> records · Total: <?= peso($totalExpenses) ?></span>
    </div>
    <!-- Scrollable table — no pagination buttons needed -->
    <div style="max-height:440px;overflow-y:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead style="position:sticky;top:0;background:var(--bg-card);z-index:2">
                <tr>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">#</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Description</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Amount</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Date</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">% of Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allExpenses as $i => $e):
                $pct = $totalExpenses > 0 ? round(($e['amount']/$totalExpenses)*100, 1) : 0;
            ?>
            <tr style="border-bottom:1px solid var(--border)">
                <td style="padding:10px 14px;color:var(--text-muted)"><?= $i+1 ?></td>
                <td style="padding:10px 14px">
                    <strong><?= htmlspecialchars($e['description']) ?></strong>
                    <?php if ($e['notes']): ?><div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($e['notes']) ?></div><?php endif; ?>
                </td>
                <td style="padding:10px 14px;color:var(--accent-red);font-weight:600;font-family:'Space Grotesk',sans-serif"><?= peso($e['amount']) ?></td>
                <td style="padding:10px 14px;color:var(--text-secondary)"><?= date('M d, Y', strtotime($e['expense_date'])) ?></td>
                <td style="padding:10px 14px">
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="flex:1;height:6px;background:var(--bg-input);border-radius:3px;min-width:60px">
                            <div style="width:<?= $pct ?>%;height:100%;background:var(--accent-red);border-radius:3px"></div>
                        </div>
                        <span style="font-size:12px;color:var(--text-muted);width:36px;text-align:right"><?= $pct ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($allExpenses)): ?>
            <tr><td colspan="5" style="padding:30px;text-align:center;color:var(--text-muted)">No expenses yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const mLabels  = <?= json_encode(array_column($monthly,'label')) ?>;
const mCollect = <?= json_encode(array_column($monthly,'collected')) ?>;
const mExpense = <?= json_encode(array_column($monthly,'expenses')) ?>;
const mNet     = <?= json_encode(array_column($monthly,'net')) ?>;

document.addEventListener('DOMContentLoaded', () => {
    const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
    const grid   = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
    const text   = isDark ? '#8891aa' : '#4a5578';
    const tickCb = v => '₱' + v.toLocaleString();

    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',
        data: {
            labels: mLabels,
            datasets: [
                { label:'Collections', data:mCollect, backgroundColor:'rgba(34,197,94,0.75)', borderRadius:5 },
                { label:'Expenses',    data:mExpense, backgroundColor:'rgba(239,68,68,0.75)',  borderRadius:5 },
                { label:'Net',         data:mNet, type:'line', borderColor:'#3b82f6', backgroundColor:'transparent', tension:.4, pointRadius:4, pointBackgroundColor:'#3b82f6' }
            ]
        },
        options: {
            responsive:true,
            plugins:{ legend:{ labels:{ color:text, font:{size:12} } } },
            scales:{
                x:{ grid:{color:grid}, ticks:{color:text} },
                y:{ grid:{color:grid}, ticks:{color:text, callback:tickCb} }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

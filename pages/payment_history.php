<?php
// pages/payment_history.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pdo = getPDO();
$pageTitle = 'Payment History';

// Load all payments for initial render
$payments = $pdo->query("
    SELECT p.id, p.amount, p.payment_date, p.notes, p.created_at,
           s.full_name, s.student_id as sid, s.id as student_pk
    FROM payments p JOIN students s ON p.student_id=s.id
    ORDER BY p.payment_date DESC, p.created_at DESC
")->fetchAll();

$students = $pdo->query("SELECT id, full_name FROM students WHERE is_active=1 ORDER BY full_name")->fetchAll();
$total    = count($payments);

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header d-flex justify-between align-center">
    <div>
        <h1 class="page-title">Payment History</h1>
        <p class="page-subtitle">All class fund payment records.</p>
    </div>
    <?php if (isAdmin()): ?>
    <a href="<?= SITE_URL ?>/pages/add_payment.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Payment
    </a>
    <?php endif; ?>
</div>

<!-- Live Search -->
<div class="card" style="margin-bottom:16px">
    <div class="card-body" style="padding:12px 16px">
        <div class="filter-bar" style="gap:10px;flex-wrap:wrap">
            <div class="search-input-wrap" style="flex:2;min-width:200px">
                <i class="fas fa-search"></i>
                <input type="text" id="livePaySearch"
                    placeholder="Type student name to filter instantly..." autocomplete="off">
            </div>
            <select id="studentFilter" class="form-control" style="flex:1;min-width:160px">
                <option value="">All Students</option>
                <?php foreach ($students as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button onclick="clearFilters()" class="btn btn-ghost btn-sm">
                <i class="fas fa-times"></i> Reset
            </button>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">
            Payments <span class="badge badge-blue" id="payCount" style="margin-left:8px"><?= $total ?></span>
        </span>
        <a href="<?= SITE_URL ?>/reports/generate_pdf.php" class="btn btn-ghost btn-sm" target="_blank">
            <i class="fas fa-download"></i> Export PDF
        </a>
    </div>
    <div style="max-height:520px;overflow-y:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead style="position:sticky;top:0;background:var(--bg-card);z-index:2">
                <tr>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">#</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Student</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Amount</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Date</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Notes</th>
                    <?php if (isAdmin()): ?>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="payBody">
            <?php foreach ($payments as $i => $p): ?>
            <tr data-name="<?= htmlspecialchars(strtolower($p['full_name'])) ?>"
                data-sid="<?= htmlspecialchars(strtolower($p['sid'])) ?>"
                data-student-pk="<?= $p['student_pk'] ?>"
                style="border-bottom:1px solid var(--border)">
                <td style="padding:11px 14px;color:var(--text-muted)"><?= $i+1 ?></td>
                <td style="padding:11px 14px">
                    <strong><?= htmlspecialchars($p['full_name']) ?></strong>
                    <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($p['sid']) ?></div>
                </td>
                <td style="padding:11px 14px;color:var(--accent-green);font-weight:600;font-family:'Space Grotesk',sans-serif">
                    <?= peso($p['amount']) ?>
                </td>
                <td style="padding:11px 14px;color:var(--text-secondary)">
                    <?= date('M d, Y', strtotime($p['payment_date'])) ?>
                </td>
                <td style="padding:11px 14px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:var(--text-muted)">
                    <?= htmlspecialchars($p['notes'] ?: '—') ?>
                </td>
                <?php if (isAdmin()): ?>
                <td style="padding:11px 14px">
                    <div class="btn-group">
                        <button class="btn btn-amber btn-icon btn-sm"
                            onclick='openEditPayment(<?= json_encode($p) ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-danger btn-icon btn-sm"
                            onclick="confirmDelete('<?= SITE_URL ?>/api/delete.php?type=payment&id=<?= $p['id'] ?>&csrf=<?= csrfToken() ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($payments)): ?>
            <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--text-muted)">
                <i class="fas fa-history" style="font-size:32px;display:block;margin-bottom:10px;opacity:.4"></i>
                No payment records yet.
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div id="tableFooter" style="padding:10px 16px;font-size:12px;color:var(--text-muted);border-top:1px solid var(--border)">
        Showing <?= $total ?> record(s)
    </div>
</div>

<?php if (isAdmin()): ?>
<!-- Edit Modal -->
<div class="modal-overlay" id="editPaymentModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-edit" style="color:var(--accent-amber);margin-right:8px"></i>Edit Payment</span>
            <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?= SITE_URL ?>/api/update_payment.php">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" id="editPayId">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Amount (₱) <span class="required">*</span></label>
                        <input type="number" name="amount" id="editPayAmount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date <span class="required">*</span></label>
                        <input type="date" name="payment_date" id="editPayDate" class="form-control" max="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" id="editPayNotes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-amber"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>
<script>
function openEditPayment(data) {
    document.getElementById('editPayId').value     = data.id;
    document.getElementById('editPayAmount').value = data.amount;
    document.getElementById('editPayDate').value   = data.payment_date;
    document.getElementById('editPayNotes').value  = data.notes || '';
    Modal.open('editPaymentModal');
}
</script>
<?php endif; ?>

<script>
// ── TRUE LIVE FILTER — no page reload, instant, highlights matches ──
let payTimer = null;
const allRows = Array.from(document.querySelectorAll('#payBody tr[data-name]'));

function applyFilters() {
    const q        = document.getElementById('livePaySearch').value.trim().toLowerCase();
    const selSid   = document.getElementById('studentFilter').value;
    let   visible  = 0;

    allRows.forEach((row, idx) => {
        const name = row.dataset.name || '';
        const sid  = row.dataset.sid  || '';
        const spk  = row.dataset.studentPk || '';

        const matchQ  = !q   || name.includes(q) || sid.includes(q);
        const matchSel = !selSid || spk === selSid;

        if (matchQ && matchSel) {
            row.style.display = '';
            visible++;
            // Highlight matching text in name cell
            if (q) {
                const nameCell = row.querySelector('td:nth-child(2) strong');
                if (nameCell) {
                    const orig  = nameCell.textContent;
                    const regex = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + ')', 'gi');
                    nameCell.innerHTML = orig.replace(regex, '<mark style="background:rgba(34,197,94,.25);color:inherit;border-radius:2px">$1</mark>');
                }
            } else {
                const nameCell = row.querySelector('td:nth-child(2) strong');
                if (nameCell) nameCell.innerHTML = nameCell.textContent; // clear highlight
            }
        } else {
            row.style.display = 'none';
        }
    });

    // Re-number visible rows
    let n = 1;
    allRows.forEach(row => {
        if (row.style.display !== 'none') {
            row.querySelector('td:first-child').textContent = n++;
        }
    });

    document.getElementById('payCount').textContent = visible;
    document.getElementById('tableFooter').textContent = 'Showing ' + visible + ' record(s)' + (q ? ' matching "' + q + '"' : '');
}

document.getElementById('livePaySearch').addEventListener('input', function() {
    clearTimeout(payTimer);
    payTimer = setTimeout(applyFilters, 150);
});

document.getElementById('studentFilter').addEventListener('change', applyFilters);

function clearFilters() {
    document.getElementById('livePaySearch').value = '';
    document.getElementById('studentFilter').value = '';
    applyFilters();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pdo = getPDO();
$pageTitle = 'Expenses';

$formError = ''; $formSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    if (!isAdmin()) { $formError = 'Only administrators can manage expenses.'; }
    else {
        $action = $_POST['action'] ?? '';
        $desc   = sanitize($_POST['description'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $date   = sanitize($_POST['expense_date'] ?? date('Y-m-d'));
        $notes  = sanitize($_POST['notes'] ?? '');

        if (!$desc)           { $formError = 'Description is required.'; }
        elseif ($amount <= 0) { $formError = 'Amount must be greater than ₱0.'; }
        else {
            if ($action === 'add') {
                $pdo->prepare("INSERT INTO expenses (description, amount, expense_date, notes, recorded_by) VALUES (?,?,?,?,?)")
                    ->execute([$desc, $amount, $date, $notes, $_SESSION['user_id']]);
                logActivity($_SESSION['user_id'], 'ADD_EXPENSE', "Expense: $desc ₱$amount");
                $formSuccess = 'Expense added!';
            } elseif ($action === 'edit') {
                $id = (int)($_POST['expense_id'] ?? 0);
                $pdo->prepare("UPDATE expenses SET description=?, amount=?, expense_date=?, notes=? WHERE id=?")
                    ->execute([$desc, $amount, $date, $notes, $id]);
                logActivity($_SESSION['user_id'], 'EDIT_EXPENSE', "Updated expense ID: $id");
                $formSuccess = 'Expense updated!';
            }
        }
    }
}

// Load ALL expenses
$expenses = $pdo->query("SELECT * FROM expenses ORDER BY expense_date DESC, created_at DESC")->fetchAll();
$totalAmt = array_sum(array_column($expenses, 'amount'));

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header d-flex justify-between align-center">
    <div>
        <h1 class="page-title">Expenses</h1>
        <p class="page-subtitle">Track all class fund expenditures.</p>
    </div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-primary" data-modal-open="addExpenseModal">
        <i class="fas fa-plus"></i> Add Expense
    </button>
    <?php endif; ?>
</div>

<?php if ($formError): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($formError) ?></div>
<?php endif; ?>
<?php if ($formSuccess): ?>
<div id="flashMessage" data-message="<?= htmlspecialchars($formSuccess) ?>" data-type="success"></div>
<?php endif; ?>

<!-- Summary -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:16px">
    <div class="stat-card red">
        <div class="stat-header">
            <span class="stat-label">Total Expenses</span>
            <div class="stat-icon red"><i class="fas fa-receipt"></i></div>
        </div>
        <div class="stat-value" style="font-size:22px"><?= peso($totalAmt) ?></div>
        <div class="stat-change flat" id="recordCount"><?= count($expenses) ?> records</div>
    </div>
</div>

<!-- Live Search Bar -->
<div class="card" style="margin-bottom:16px">
    <div class="card-body" style="padding:12px 16px">
        <div class="filter-bar">
            <div class="search-input-wrap" style="flex:1">
                <i class="fas fa-search"></i>
                <input type="text" id="liveExpSearch"
                    placeholder="Type to search expenses instantly..."
                    autocomplete="off">
            </div>
            <button onclick="clearExpSearch()" id="expClearBtn"
                class="btn btn-ghost btn-sm" style="display:none">
                <i class="fas fa-times"></i> Clear
            </button>
            <span id="expSearchStatus" style="font-size:12px;color:var(--text-muted)"></span>
        </div>
    </div>
</div>

<!-- Expenses Table — fully scrollable -->
<div class="card">
    <div class="card-header">
        <span class="card-title">
            Expense Records
            <span class="badge badge-red" id="expCount" style="margin-left:8px"><?= count($expenses) ?></span>
        </span>
    </div>
    <div style="max-height:520px;overflow-y:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead style="position:sticky;top:0;z-index:2;background:var(--bg-card)">
                <tr>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">#</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Description</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Amount</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Date</th>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Notes</th>
                    <?php if (isAdmin()): ?>
                    <th style="padding:10px 14px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);border-bottom:1px solid var(--border)">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="expenseBody">
            <?php foreach ($expenses as $i => $e): ?>
            <!-- data-desc is used by JS live filter — lowercase description -->
            <tr data-desc="<?= strtolower(htmlspecialchars($e['description'])) ?>"
                data-notes="<?= strtolower(htmlspecialchars($e['notes'] ?? '')) ?>"
                style="border-bottom:1px solid var(--border)">
                <td style="padding:11px 14px;color:var(--text-muted)" class="row-num"><?= $i+1 ?></td>
                <td style="padding:11px 14px">
                    <strong class="exp-desc"><?= htmlspecialchars($e['description']) ?></strong>
                </td>
                <td style="padding:11px 14px;color:var(--accent-red);font-weight:600;font-family:'Space Grotesk',sans-serif">
                    <?= peso($e['amount']) ?>
                </td>
                <td style="padding:11px 14px;color:var(--text-secondary)">
                    <?= date('M d, Y', strtotime($e['expense_date'])) ?>
                </td>
                <td style="padding:11px 14px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:var(--text-muted)">
                    <?= htmlspecialchars($e['notes'] ?: '—') ?>
                </td>
                <?php if (isAdmin()): ?>
                <td style="padding:11px 14px">
                    <div class="btn-group">
                        <button class="btn btn-amber btn-icon btn-sm"
                            onclick='openEditExpense(<?= json_encode($e) ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-danger btn-icon btn-sm"
                            onclick="confirmDelete('<?= SITE_URL ?>/api/delete.php?type=expense&id=<?= $e['id'] ?>&csrf=<?= csrfToken() ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>

            <!-- Empty state (hidden by default, shown by JS when nothing matches) -->
            <tr id="expEmptyRow" style="display:none">
                <td colspan="6" style="padding:40px;text-align:center;color:var(--text-muted)">
                    <i class="fas fa-search" style="font-size:28px;display:block;margin-bottom:10px;opacity:.4"></i>
                    No expenses match your search.
                </td>
            </tr>

            <?php if (empty($expenses)): ?>
            <tr>
                <td colspan="6" style="padding:40px;text-align:center;color:var(--text-muted)">
                    <i class="fas fa-receipt" style="font-size:32px;display:block;margin-bottom:10px;opacity:.4"></i>
                    No expenses recorded yet.
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div id="expFooter" style="padding:10px 16px;font-size:12px;color:var(--text-muted);border-top:1px solid var(--border)">
        <?= count($expenses) ?> record(s) · Total: <?= peso($totalAmt) ?>
    </div>
</div>

<?php if (isAdmin()): ?>
<!-- Add Expense Modal -->
<div class="modal-overlay" id="addExpenseModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-plus-circle" style="color:var(--accent-green);margin-right:8px"></i>Add Expense</span>
            <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Description <span class="required">*</span></label>
                    <input type="text" name="description" class="form-control"
                        placeholder="e.g. Venue Reservation" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Amount (₱) <span class="required">*</span></label>
                        <input type="number" name="amount" class="form-control"
                            placeholder="0.00" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date <span class="required">*</span></label>
                        <input type="date" name="expense_date" class="form-control"
                            value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes <span style="font-weight:400;color:var(--text-muted)">(optional)</span></label>
                    <textarea name="notes" class="form-control" rows="2"
                        placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Expense
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Expense Modal -->
<div class="modal-overlay" id="editExpenseModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-edit" style="color:var(--accent-amber);margin-right:8px"></i>Edit Expense</span>
            <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="expense_id" id="editExpId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Description <span class="required">*</span></label>
                    <input type="text" name="description" id="editExpDesc" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Amount (₱) <span class="required">*</span></label>
                        <input type="number" name="amount" id="editExpAmt" class="form-control"
                            step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="expense_date" id="editExpDate" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" id="editExpNotes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-amber">
                    <i class="fas fa-save"></i> Update
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditExpense(data) {
    document.getElementById('editExpId').value    = data.id;
    document.getElementById('editExpDesc').value  = data.description;
    document.getElementById('editExpAmt').value   = data.amount;
    document.getElementById('editExpDate').value  = data.expense_date;
    document.getElementById('editExpNotes').value = data.notes || '';
    Modal.open('editExpenseModal');
}
</script>
<?php endif; ?>

<!-- ── LIVE SEARCH SCRIPT ────────────────────────────── -->
<script>
(function() {
    const input     = document.getElementById('liveExpSearch');
    const clearBtn  = document.getElementById('expClearBtn');
    const statusEl  = document.getElementById('expSearchStatus');
    const countEl   = document.getElementById('expCount');
    const footerEl  = document.getElementById('expFooter');
    const emptyRow  = document.getElementById('expEmptyRow');

    // Grab every real data row (has data-desc attribute)
    const allRows = Array.from(document.querySelectorAll('#expenseBody tr[data-desc]'));
    const totalRows = allRows.length;

    function doFilter() {
        const q = input.value.trim().toLowerCase();
        clearBtn.style.display = q ? 'inline-flex' : 'none';

        let visible = 0;

        allRows.forEach(row => {
            const desc  = row.dataset.desc  || '';
            const notes = row.dataset.notes || '';
            const match = !q || desc.includes(q) || notes.includes(q);

            row.style.display = match ? '' : 'none';

            if (match) {
                visible++;
                // Highlight matched text inside the description cell
                const cell = row.querySelector('.exp-desc');
                if (cell) {
                    const original = cell.dataset.original || cell.textContent;
                    cell.dataset.original = original; // cache original text
                    if (q) {
                        const re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + ')', 'gi');
                        cell.innerHTML = original.replace(re, '<mark style="background:rgba(34,197,94,.28);color:inherit;border-radius:2px;padding:0 1px">$1</mark>');
                    } else {
                        cell.textContent = original; // restore plain text
                    }
                }
            }
        });

        // Re-number visible rows
        let n = 1;
        allRows.forEach(row => {
            if (row.style.display !== 'none') {
                const numCell = row.querySelector('.row-num');
                if (numCell) numCell.textContent = n++;
            }
        });

        // Show/hide empty state
        if (emptyRow) emptyRow.style.display = (visible === 0 && q) ? '' : 'none';

        // Update counters
        countEl.textContent  = visible;
        statusEl.textContent = q ? visible + ' result(s)' : '';
        footerEl.textContent = visible + ' record(s)' + (q ? ' matching "' + q + '"' : '');
    }

    // Fire on every keystroke — instant, no debounce needed (client-side)
    input.addEventListener('input', doFilter);

    window.clearExpSearch = function() {
        input.value = '';
        doFilter();
        input.focus();
    };
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

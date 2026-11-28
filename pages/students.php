<?php
// pages/students.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pdo = getPDO();
$pageTitle = 'Students';

$formError = ''; $formSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    if (!isAdmin()) { $formError = 'Only administrators can manage students.'; }
    else {
        $action   = $_POST['action'] ?? '';
        $fullName = sanitize($_POST['full_name'] ?? '');
        $gender   = sanitize($_POST['gender'] ?? 'Male');
        $contact  = sanitize($_POST['contact_number'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');

        if (!$fullName) { $formError = 'Full name is required.'; }
        elseif ($action === 'add') {
            $year  = date('Y');
            $count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
            $sid   = $year . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO students (student_id, full_name, gender, contact_number, email) VALUES (?,?,?,?,?)")
                ->execute([$sid, $fullName, $gender, $contact, $email]);
            logActivity($_SESSION['user_id'], 'ADD_STUDENT', "Added student: $fullName");
            $formSuccess = 'Student added successfully!';
        } elseif ($action === 'edit') {
            $id = (int)($_POST['student_id_pk'] ?? 0);
            $pdo->prepare("UPDATE students SET full_name=?, gender=?, contact_number=?, email=? WHERE id=?")
                ->execute([$fullName, $gender, $contact, $email, $id]);
            logActivity($_SESSION['user_id'], 'EDIT_STUDENT', "Updated student ID: $id");
            $formSuccess = 'Student updated!';
        }
    }
}

// Initial load: show all students
$expected = expectedContribution();
$stmt = $pdo->prepare("
    SELECT s.*, COALESCE(SUM(p.amount),0) total_paid,
           GREATEST(0, ? - COALESCE(SUM(p.amount),0)) balance_due
    FROM students s
    LEFT JOIN payments p ON p.student_id = s.id
    WHERE s.is_active = 1
    GROUP BY s.id ORDER BY s.full_name
");
$stmt->execute([$expected]);
$students = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<script>const siteUrl = '<?= SITE_URL ?>';</script>

<div class="page-header d-flex justify-between align-center">
    <div>
        <h1 class="page-title">Students</h1>
        <p class="page-subtitle">
            Manage enrolled students. Balance based on
            <strong><?= weeksElapsed() ?> week(s)</strong> elapsed × ₱<?= WEEKLY_CONTRIBUTION ?>/week
            = <strong>₱<?= number_format(expectedContribution(), 2) ?> expected</strong> per student.
        </p>
    </div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-primary" data-modal-open="addStudentModal">
        <i class="fas fa-plus"></i> Add Student
    </button>
    <?php endif; ?>
</div>

<?php if ($formError): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($formError) ?></div>
<?php endif; ?>
<?php if ($formSuccess): ?>
<div id="flashMessage" data-message="<?= htmlspecialchars($formSuccess) ?>" data-type="success"></div>
<?php endif; ?>

<!-- Live Search Bar -->
<div class="card" style="margin-bottom:16px">
    <div class="card-body" style="padding:12px 16px">
        <div class="filter-bar">
            <div class="search-input-wrap" style="flex:1">
                <i class="fas fa-search"></i>
                <input type="text" id="liveStudentSearch" placeholder="Type to search students instantly..." autocomplete="off">
            </div>
            <span id="searchStatus" style="font-size:12px;color:var(--text-muted)"></span>
            <button type="button" onclick="clearSearch()" id="clearBtn" class="btn btn-ghost btn-sm" style="display:none">Clear</button>
        </div>
    </div>
</div>

<!-- Students Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">All Students <span class="badge badge-blue" id="studentCount" style="margin-left:8px"><?= count($students) ?></span></span>
    </div>
    <div style="max-height:520px;overflow-y:auto">
        <table id="studentsTable">
            <thead style="position:sticky;top:0;background:var(--bg-card);z-index:2">
                <tr>
                    <th>Student ID</th>
                    <th>Student Name</th>
                    <th>Contact No.</th>
                    <th>Total Paid</th>
                    <th>Balance Due</th>
                    <th>Status</th>
                    <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody id="studentsBody">
            <?php foreach ($students as $s): ?>
            <tr>
                <td><code style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($s['student_id']) ?></code></td>
                <td><strong><?= htmlspecialchars($s['full_name']) ?></strong><?php if($s['email']): ?><div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($s['email']) ?></div><?php endif; ?></td>
                <td><?= htmlspecialchars($s['contact_number'] ?: '—') ?></td>
                <td class="amount-positive"><?= peso($s['total_paid']) ?></td>
                <td class="<?= $s['balance_due'] > 0 ? 'amount-negative' : 'amount-positive' ?>"><?= peso($s['balance_due']) ?></td>
                <td><span class="badge <?= $s['balance_due'] > 0 ? 'badge-amber' : 'badge-green' ?>"><?= $s['balance_due'] > 0 ? 'Pending' : 'Paid' ?></span></td>
                <?php if (isAdmin()): ?>
                <td>
                    <div class="btn-group">
                        <button class="btn btn-amber btn-icon btn-sm" onclick='openEditStudent(<?= json_encode($s) ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-danger btn-icon btn-sm" onclick="confirmDelete('<?= SITE_URL ?>/api/delete.php?type=student&id=<?= $s['id'] ?>&csrf=<?= csrfToken() ?>')" title="Delete"><i class="fas fa-trash"></i></button>
                        <a class="btn btn-blue btn-icon btn-sm" href="<?= SITE_URL ?>/pages/payment_history.php?student_id=<?= $s['id'] ?>" title="Payments"><i class="fas fa-history"></i></a>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($students)): ?>
            <tr><td colspan="7"><div class="empty-state"><i class="fas fa-user-graduate"></i><p>No students yet.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div id="tableFooter" style="padding:10px 16px;font-size:12px;color:var(--text-muted);border-top:1px solid var(--border)">
        Showing <?= count($students) ?> student(s)
    </div>
</div>

<?php if (isAdmin()): ?>
<!-- Add Student Modal -->
<div class="modal-overlay" id="addStudentModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-user-plus" style="color:var(--accent-green);margin-right:8px"></i>Add Student</span>
            <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Full Name <span class="required">*</span></label><input type="text" name="full_name" class="form-control" placeholder="e.g. Juan Dela Cruz" required></div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Gender</label><select name="gender" class="form-control"><option>Male</option><option>Female</option><option>Other</option></select></div>
                    <div class="form-group"><label class="form-label">Contact Number</label><input type="text" name="contact_number" class="form-control" placeholder="0912-345-6789"></div>
                </div>
                <div class="form-group"><label class="form-label">Email <span style="color:var(--text-muted);font-weight:400">(optional)</span></label><input type="email" name="email" class="form-control" placeholder="juan@example.com"></div>
                <p class="form-hint"><i class="fas fa-info-circle"></i> Student ID auto-generated (e.g. 2026-001)</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<!-- Edit Student Modal -->
<div class="modal-overlay" id="editStudentModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-user-edit" style="color:var(--accent-amber);margin-right:8px"></i>Edit Student</span>
            <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="student_id_pk" id="editStudentId">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Full Name <span class="required">*</span></label><input type="text" name="full_name" id="editFullName" class="form-control" required></div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Gender</label><select name="gender" id="editGender" class="form-control"><option>Male</option><option>Female</option><option>Other</option></select></div>
                    <div class="form-group"><label class="form-label">Contact Number</label><input type="text" name="contact_number" id="editContact" class="form-control"></div>
                </div>
                <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" id="editEmail" class="form-control"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-amber"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
let searchTimer = null;
const isAdmin = <?= isAdmin() ? 'true' : 'false' ?>;
const csrfToken = '<?= csrfToken() ?>';

// ── Live search ──────────────────────────────────────────────
document.getElementById('liveStudentSearch').addEventListener('input', function() {
    const q = this.value.trim();
    clearTimeout(searchTimer);
    document.getElementById('clearBtn').style.display = q ? 'inline-flex' : 'none';
    if (!q) { resetTable(); return; }
    document.getElementById('searchStatus').textContent = 'Searching...';
    searchTimer = setTimeout(() => doSearch(q), 180);
});

async function doSearch(q) {
    try {
        const res  = await fetch(`${siteUrl}/api/live_search.php?type=student&q=${encodeURIComponent(q)}`);
        const data = await res.json();
        renderTable(data, q);
    } catch(e) {
        document.getElementById('searchStatus').textContent = 'Search error.';
    }
}

function renderTable(students, q) {
    const tbody  = document.getElementById('studentsBody');
    const count  = document.getElementById('studentCount');
    const footer = document.getElementById('tableFooter');

    document.getElementById('searchStatus').textContent = students.length + ' result(s)';
    count.textContent = students.length;
    footer.textContent = 'Showing ' + students.length + ' student(s) matching "' + q + '"';

    if (!students.length) {
        tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-search"></i><p>No students match "' + escHtml(q) + '"</p></div></td></tr>';
        return;
    }

    tbody.innerHTML = students.map(s => {
        const paid  = parseFloat(s.total_paid);
        const due   = parseFloat(s.balance_due);
        const actionsHtml = isAdmin ? `
            <td><div class="btn-group">
                <button class="btn btn-amber btn-icon btn-sm" onclick='openEditStudent(${JSON.stringify(s)})'><i class="fas fa-edit"></i></button>
                <button class="btn btn-danger btn-icon btn-sm" onclick="confirmDelete('${siteUrl}/api/delete.php?type=student&id=${s.id}&csrf=${csrfToken}')"><i class="fas fa-trash"></i></button>
                <a class="btn btn-blue btn-icon btn-sm" href="${siteUrl}/pages/payment_history.php?student_id=${s.id}"><i class="fas fa-history"></i></a>
            </div></td>` : '';

        return `<tr>
            <td><code style="font-size:12px;color:var(--text-muted)">${escHtml(s.student_id)}</code></td>
            <td><strong>${highlight(s.full_name, q)}</strong></td>
            <td>${escHtml(s.contact_number || '—')}</td>
            <td class="amount-positive">₱${paid.toFixed(2)}</td>
            <td class="${due > 0 ? 'amount-negative' : 'amount-positive'}">₱${due.toFixed(2)}</td>
            <td><span class="badge ${due > 0 ? 'badge-amber' : 'badge-green'}">${due > 0 ? 'Pending' : 'Paid'}</span></td>
            ${actionsHtml}
        </tr>`;
    }).join('');
}

function highlight(text, q) {
    if (!q) return escHtml(text);
    const regex = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + ')', 'gi');
    return escHtml(text).replace(regex, '<mark style="background:rgba(34,197,94,.25);color:inherit;border-radius:2px">$1</mark>');
}

function resetTable() {
    location.reload();
}
function clearSearch() {
    document.getElementById('liveStudentSearch').value = '';
    document.getElementById('clearBtn').style.display  = 'none';
    document.getElementById('searchStatus').textContent = '';
    resetTable();
}
function escHtml(str) {
    return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

<?php if (isAdmin()): ?>
function openEditStudent(data) {
    document.getElementById('editStudentId').value = data.id;
    document.getElementById('editFullName').value  = data.full_name;
    document.getElementById('editGender').value    = data.gender;
    document.getElementById('editContact').value   = data.contact_number || '';
    document.getElementById('editEmail').value     = data.email || '';
    Modal.open('editStudentModal');
}
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

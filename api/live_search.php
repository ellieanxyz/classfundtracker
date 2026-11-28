<?php
// api/live_search.php — Live AJAX search for students/payments/expenses
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json');
$pdo = getPDO();

$q    = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'student'; // student | payment | expense

if (strlen($q) < 1) { echo json_encode([]); exit; }

$results = [];

if ($type === 'student') {
    // Live search for student names — used in Students page table
    $expected = expectedContribution();
    $stmt = $pdo->prepare("
        SELECT s.id, s.student_id, s.full_name, s.gender, s.contact_number,
               COALESCE(SUM(p.amount),0) total_paid,
               GREATEST(0, ? - COALESCE(SUM(p.amount),0)) balance_due
        FROM students s
        LEFT JOIN payments p ON p.student_id = s.id
        WHERE s.is_active = 1
          AND (s.full_name LIKE ? OR s.student_id LIKE ? OR s.contact_number LIKE ?)
        GROUP BY s.id
        ORDER BY s.full_name
        LIMIT 20
    ");
    $like = "%$q%";
    $stmt->execute([$expected, $like, $like, $like]);
    $results = $stmt->fetchAll();

} elseif ($type === 'payment') {
    // Live search for payment history
    $stmt = $pdo->prepare("
        SELECT p.id, s.full_name, s.student_id as sid, p.amount, p.payment_date, p.notes
        FROM payments p JOIN students s ON p.student_id = s.id
        WHERE s.full_name LIKE ? OR s.student_id LIKE ?
        ORDER BY p.payment_date DESC
        LIMIT 20
    ");
    $like = "%$q%";
    $stmt->execute([$like, $like]);
    $results = $stmt->fetchAll();

} elseif ($type === 'expense') {
    $stmt = $pdo->prepare("
        SELECT * FROM expenses
        WHERE description LIKE ? OR category LIKE ?
        ORDER BY expense_date DESC LIMIT 20
    ");
    $like = "%$q%";
    $stmt->execute([$like, $like]);
    $results = $stmt->fetchAll();

} elseif ($type === 'global') {
    // Topbar global search
    $like = "%$q%";
    $st = $pdo->prepare("SELECT id, student_id, full_name FROM students WHERE (full_name LIKE ? OR student_id LIKE ?) AND is_active=1 LIMIT 4");
    $st->execute([$like, $like]);
    foreach ($st->fetchAll() as $s) {
        $results[] = ['label' => htmlspecialchars($s['full_name']), 'sub' => 'Student · ' . $s['student_id'], 'url' => SITE_URL . '/pages/payment_history.php?student_id=' . $s['id']];
    }
    $ex = $pdo->prepare("SELECT id, description, amount FROM expenses WHERE description LIKE ? LIMIT 3");
    $ex->execute([$like]);
    foreach ($ex->fetchAll() as $e) {
        $results[] = ['label' => htmlspecialchars($e['description']), 'sub' => 'Expense · ₱' . number_format($e['amount'],2), 'url' => SITE_URL . '/pages/expenses.php'];
    }
}

echo json_encode($results);

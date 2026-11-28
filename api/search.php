<?php
// api/search.php — AJAX global search
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');
$pdo = getPDO();
$q = sanitize($_GET['q'] ?? '');

if (strlen($q) < 2) { echo json_encode([]); exit; }

$results = [];

// Search students
$stmt = $pdo->prepare("SELECT id, student_id, full_name FROM students WHERE (full_name LIKE ? OR student_id LIKE ?) AND is_active=1 LIMIT 4");
$stmt->execute(["%$q%", "%$q%"]);
foreach ($stmt->fetchAll() as $s) {
    $results[] = [
        'label' => htmlspecialchars($s['full_name']),
        'sub'   => 'Student · ' . $s['student_id'],
        'url'   => SITE_URL . '/pages/payment_history.php?student_id=' . $s['id']
    ];
}

// Search payments (by student name)
$stmt = $pdo->prepare("
    SELECT p.id, s.full_name, p.payment_type, p.amount, p.payment_date
    FROM payments p JOIN students s ON p.student_id=s.id
    WHERE s.full_name LIKE ? LIMIT 3
");
$stmt->execute(["%$q%"]);
foreach ($stmt->fetchAll() as $p) {
    $results[] = [
        'label' => '₱' . number_format($p['amount'],2) . ' — ' . htmlspecialchars($p['full_name']),
        'sub'   => 'Payment · ' . $p['payment_type'] . ' · ' . date('M d, Y', strtotime($p['payment_date'])),
        'url'   => SITE_URL . '/pages/payment_history.php'
    ];
}

// Search expenses
$stmt = $pdo->prepare("SELECT id, description, amount FROM expenses WHERE description LIKE ? LIMIT 3");
$stmt->execute(["%$q%"]);
foreach ($stmt->fetchAll() as $e) {
    $results[] = [
        'label' => htmlspecialchars($e['description']),
        'sub'   => 'Expense · ₱' . number_format($e['amount'],2),
        'url'   => SITE_URL . '/pages/expenses.php'
    ];
}

echo json_encode(array_slice($results, 0, 8));

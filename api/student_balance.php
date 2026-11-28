<?php
// api/student_balance.php — returns student payment summary
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');
$pdo = getPDO();
$id  = (int)($_GET['id'] ?? 0);

if (!$id) { echo json_encode(['error'=>'Invalid ID']); exit; }

$stmt = $pdo->prepare("
    SELECT s.full_name, s.student_id,
           COALESCE(SUM(p.amount),0)   AS total_paid,
           GREATEST(0, 50 - COALESCE(SUM(p.amount),0)) AS balance_due,
           FLOOR(COALESCE(SUM(p.amount),0) / ?) AS weeks_covered
    FROM students s
    LEFT JOIN payments p ON p.student_id = s.id
    WHERE s.id = ? AND s.is_active = 1
    GROUP BY s.id
");
$stmt->execute([WEEKLY_CONTRIBUTION, $id]);
$data = $stmt->fetch();

if (!$data) { echo json_encode(['error'=>'Student not found']); exit; }
echo json_encode($data);

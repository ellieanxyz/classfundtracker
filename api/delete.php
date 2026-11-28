<?php
// api/delete.php — AJAX delete handler
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');
$pdo = getPDO();

$type = $_GET['type'] ?? '';
$id   = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

// Validate CSRF from query string
if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    echo json_encode(['error' => 'Invalid CSRF token.']); exit;
}

if (!$id) { echo json_encode(['error' => 'Invalid ID.']); exit; }

// Expenses and deleting students require admin
if (in_array($type, ['expense', 'student'])) {
    if (!isAdmin()) {
        echo json_encode(['error' => 'Insufficient permissions.']); exit;
    }
}

switch ($type) {
    case 'student':
        $pdo->prepare("DELETE FROM students WHERE id=?")->execute([$id]);
        logActivity($_SESSION['user_id'], 'DELETE_STUDENT', "Deleted student ID: $id");
        echo json_encode(['success' => true, 'message' => 'Student deleted.']);
        break;

    case 'payment':
        $pdo->prepare("DELETE FROM payments WHERE id=?")->execute([$id]);
        logActivity($_SESSION['user_id'], 'DELETE_PAYMENT', "Deleted payment ID: $id");
        echo json_encode(['success' => true, 'message' => 'Payment deleted.']);
        break;

    case 'expense':
        $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$id]);
        logActivity($_SESSION['user_id'], 'DELETE_EXPENSE', "Deleted expense ID: $id");
        echo json_encode(['success' => true, 'message' => 'Expense deleted.']);
        break;

    default:
        echo json_encode(['error' => 'Unknown type.']);
}

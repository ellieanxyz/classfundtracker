<?php
// api/update_payment.php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCsrf()) {
    header('Location: ' . SITE_URL . '/pages/payment_history.php?error=invalid');
    exit;
}

$pdo    = getPDO();
$id     = (int)($_POST['id'] ?? 0);
$type   = sanitize($_POST['payment_type'] ?? 'Class Fund');
$amount = (float)($_POST['amount'] ?? 0);
$date   = sanitize($_POST['payment_date'] ?? '');
$notes  = sanitize($_POST['notes'] ?? '');

if (!$id || $amount <= 0 || !$date) {
    header('Location: ' . SITE_URL . '/pages/payment_history.php?error=invalid_data');
    exit;
}

$stmt = $pdo->prepare("UPDATE payments SET payment_type=?, amount=?, payment_date=?, notes=? WHERE id=?");
$stmt->execute([$type, $amount, $date, $notes, $id]);
logActivity($_SESSION['user_id'], 'UPDATE_PAYMENT', "Updated payment ID: $id, amount: $amount");

header('Location: ' . SITE_URL . '/pages/payment_history.php?success=updated');
exit;

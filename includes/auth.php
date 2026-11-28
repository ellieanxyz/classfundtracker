<?php
require_once __DIR__ . '/db.php';

function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . SITE_URL . '/pages/login.php');
        exit;
    }
}
function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: ' . SITE_URL . '/pages/dashboard.php?error=unauthorized');
        exit;
    }
}
function isAdmin(): bool {
    return !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}
function attemptLogin(string $username, string $password) {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (BINARY username = ? OR LOWER(email) = LOWER(?)) AND is_active = 1 LIMIT 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']       = $user['id'];
        $_SESSION['user_username'] = $user['username'];
        $_SESSION['user_name']     = $user['full_name'];
        $_SESSION['user_role']     = $user['role'];
        $_SESSION['user_email']    = $user['email'];
        logActivity($user['id'], 'LOGIN', 'User logged in');
        return $user;
    }
    return false;
}
function registerUser(array $data): array {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT id FROM users WHERE BINARY username = ? OR LOWER(email) = LOWER(?) LIMIT 1");
    $stmt->execute([$data['username'], $data['email']]);
    if ($stmt->fetch()) return ['error' => 'Username or email already exists.'];
    $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, full_name, email, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([sanitize($data['username']), sanitize($data['full_name']), sanitize($data['email']), $hashed, 'member']);
    logActivity(null, 'REGISTER', 'New user registered: ' . $data['username']);
    return ['success' => true, 'id' => $pdo->lastInsertId()];
}
function logout(): void {
    if (!empty($_SESSION['user_id'])) logActivity($_SESSION['user_id'], 'LOGOUT', 'User logged out');
    session_unset(); session_destroy(); session_start(); session_regenerate_id(true);
    header('Location: ' . SITE_URL . '/pages/login.php'); exit;
}
function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}
function logActivity(?int $userId, string $action, string $description = ''): void {
    try {
        $pdo = getPDO();
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $pdo->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)")
            ->execute([$userId, $action, $description, $ip]);
    } catch (Exception $e) { error_log('Activity log error: ' . $e->getMessage()); }
}
function peso(float $amount): string { return '₱' . number_format($amount, 2); }
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function validateCsrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
function weeksElapsed(): int {
    try {
        $pdo = getPDO();
        $earliest = $pdo->query("SELECT MIN(payment_date) FROM payments")->fetchColumn();
        if (!$earliest) return 0;
        $diff = (int) floor((new DateTime(date('Y-m-d')))->diff(new DateTime($earliest))->days / 7);
        return max(0, $diff);
    } catch (Exception $e) { return 0; }
}
function expectedContribution(): float { return weeksElapsed() * WEEKLY_CONTRIBUTION; }

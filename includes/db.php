<?php

require_once __DIR__ . '/config.php';

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('DB Connection Error: ' . $e->getMessage());
            // If request is AJAX, return JSON error; otherwise redirect to setup
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Content-Type: application/json');
                die(json_encode(['error' => 'Database connection failed.']));
            }
            $setupUrl = (defined('SITE_URL') ? SITE_URL : '/classfundtracker') . '/setup.php';
            die('<div style="font-family:sans-serif;padding:40px;background:#0f1117;color:#e8eaf0;min-height:100vh">
                <h2 style="color:#ef4444">⚠️ Database Connection Failed</h2>
                <p style="margin:12px 0;color:#8891aa">Could not connect to MySQL. Make sure XAMPP MySQL is running.</p>
                <p style="color:#8891aa;font-size:13px">Error: <code style="color:#f87171">' . htmlspecialchars($e->getMessage()) . '</code></p>
                <br><a href="' . $setupUrl . '" style="background:#22c55e;color:white;padding:10px 20px;border-radius:6px;text-decoration:none;font-size:14px">🛠 Run Setup Wizard</a>
                <br><br><small style="color:#5a6480">Check DB credentials in <code>includes/config.php</code></small>
            </div>');
        }
    }
    return $pdo;
}

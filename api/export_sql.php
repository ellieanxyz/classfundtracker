<?php
// api/export_sql.php — Admin: export database as SQL
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = getPDO();

$filename = 'classfundtracker_' . date('Y-m-d_His') . '.sql';
header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$tables = ['users','students','payments','expenses','activity_log'];

echo "-- Class Fund Tracker SQL Export\n";
echo "-- Generated: " . date('Y-m-d H:i:s') . "\n";
echo "-- By: " . $_SESSION['user_name'] . "\n\n";
echo "USE classfundtracker;\n\n";

foreach ($tables as $table) {
    echo "-- TABLE: $table\n";
    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll();
    if (empty($rows)) { echo "-- (empty)\n\n"; continue; }

    $cols = array_keys($rows[0]);
    $colList = implode(', ', array_map(fn($c) => "`$c`", $cols));

    foreach ($rows as $row) {
        $vals = array_map(function($v) use ($pdo) {
            if ($v === null) return 'NULL';
            return $pdo->quote($v);
        }, array_values($row));
        echo "INSERT INTO `$table` ($colList) VALUES (" . implode(', ', $vals) . ");\n";
    }
    echo "\n";
}

logActivity($_SESSION['user_id'], 'EXPORT_SQL', 'Exported database SQL');
exit;

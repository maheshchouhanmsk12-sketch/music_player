<?php
require_once('db_connect.php');
header('Content-Type: application/json');

$connected = ($conn instanceof mysqli && !$conn->connect_errno);
$musicTableExists = $connected ? db_table_exists($conn, 'music_list') : false;
$usersTableExists = $connected ? db_table_exists($conn, 'users') : false;
$trackCount = 0;
$adminUserExists = false;

if ($connected && $musicTableExists) {
    $res = @$conn->query('SELECT COUNT(*) AS total FROM `music_list`');
    if ($res && $res instanceof mysqli_result) {
        $row = $res->fetch_assoc();
        $trackCount = (int) ($row['total'] ?? 0);
    }
}

if ($connected && $usersTableExists) {
    $uRes = @$conn->query("SELECT id FROM `users` WHERE `username` = 'admin' LIMIT 1");
    if ($uRes && $uRes instanceof mysqli_result && $uRes->num_rows > 0) {
        $adminUserExists = true;
    }
}

$cfg = $db->getConfigSummary();

echo json_encode([
    'status' => 'ok',
    'app' => 'Simple Music Player App',
    'php_version' => PHP_VERSION,
    'db_connected' => $connected,
    'db_error' => $connected ? null : $db_error,
    'db_config' => [
        'host' => $cfg['host'],
        'port' => $cfg['port'],
        'database' => $cfg['database'],
        'ssl_enabled' => $cfg['ssl'],
    ],
    'tables' => [
        'music_list' => $musicTableExists,
        'users' => $usersTableExists,
    ],
    'admin_user_exists' => $adminUserExists,
    'track_count' => $trackCount,
], JSON_PRETTY_PRINT);

if ($conn instanceof mysqli) {
    @$conn->close();
}

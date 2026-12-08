<?php
require_once('db_connect.php');
header('Content-Type: application/json');

$connected = ($conn instanceof mysqli && !$conn->connect_errno);
$tableExists = $connected ? db_table_exists($conn, 'music_list') : false;
$trackCount = 0;

if ($connected && $tableExists) {
    $res = @$conn->query('SELECT COUNT(*) AS total FROM `music_list`');
    if ($res && $res instanceof mysqli_result) {
        $row = $res->fetch_assoc();
        $trackCount = (int) ($row['total'] ?? 0);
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
        'music_list' => $tableExists,
    ],
    'track_count' => $trackCount,
], JSON_PRETTY_PRINT);

if ($conn instanceof mysqli) {
    @$conn->close();
}

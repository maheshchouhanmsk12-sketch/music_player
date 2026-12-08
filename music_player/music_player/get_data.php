<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('db_connect.php');
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    echo json_encode(['status' => 'failed', 'error' => 'Unauthorized. Please log in.']);
    exit;
}

$resp = ['status' => 'failed', 'error' => 'Invalid request'];

if (!($conn instanceof mysqli)) {
    $resp['error'] = $db_error ?: 'Database connection failed.';
    echo json_encode($resp);
    exit;
}

if (!db_table_exists($conn, 'music_list')) {
    $resp['error'] = 'Database table music_list does not exist. Please run db_setup.php first.';
    echo json_encode($resp);
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    $resp['error'] = 'Unknown Audio ID';
    echo json_encode($resp);
    exit;
}

$query = @$conn->query("SELECT * FROM `music_list` WHERE id = '{$id}'");
if ($query && $query instanceof mysqli_result && $query->num_rows > 0) {
    $resp = ['status' => 'success'];
    $res = $query->fetch_assoc();
    $rawImg = (string) ($res['image_path'] ?? '');
    $imgFile = $rawImg !== '' ? explode('?', $rawImg)[0] : '';
    if ($imgFile === '' || !is_file($imgFile)) {
        $res['image_path'] = './images/music-logo.jpg';
    }
    $resp['data'] = $res;
} else {
    $resp['status'] = 'failed';
    $resp['error'] = 'Unknown Audio ID';
}

echo json_encode($resp);

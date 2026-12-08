<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../db_connect.php');
header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['status' => 'failed', 'msg' => 'Invalid request method.']);
    exit;
}

if (!($conn instanceof mysqli)) {
    echo json_encode(['status' => 'failed', 'msg' => $db_error ?: 'Database connection failed.']);
    exit;
}

if (!db_table_exists($conn, 'users')) {
    echo json_encode(['status' => 'failed', 'msg' => 'Users table missing. Please run db_setup.php first.']);
    exit;
}

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    echo json_encode(['status' => 'failed', 'msg' => 'Username and password are required.']);
    exit;
}

$safeUser = $conn->real_escape_string($username);
$qry = @$conn->query("SELECT id, username, password, fullname FROM `users` WHERE `username` = '{$safeUser}' LIMIT 1");

if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0) {
    $user = $qry->fetch_assoc();
    $stored = (string) ($user['password'] ?? '');
    $valid = password_verify($password, $stored) || hash_equals($stored, $password) || hash_equals($stored, md5($password));
    if ($valid) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['fullname'] = (string) ($user['fullname'] ?? 'Administrator');
        echo json_encode([
            'status' => 'success',
            'msg' => 'Login successful!',
            'redirect' => '../index.php'
        ]);
        exit;
    }
}

echo json_encode(['status' => 'failed', 'msg' => 'Invalid username or password.']);

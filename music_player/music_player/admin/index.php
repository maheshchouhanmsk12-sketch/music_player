<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../db_connect.php');
if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}
header('Location: ' . BASE_URL . 'index.php');
exit;

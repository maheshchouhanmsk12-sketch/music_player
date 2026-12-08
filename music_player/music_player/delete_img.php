<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('db_connect.php');

if (empty($_SESSION['user_id'])) {
    echo '<script>alert("Please log in first."); location.replace("./admin/login.php")</script>';
    exit;
}

if (!($conn instanceof mysqli) || !db_table_exists($conn, 'music_list')) {
    echo '<script>alert("Database is not ready."); location.replace("./index.php")</script>';
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    echo '<script>alert("Unknown Audio Data ID."); location.replace("./index.php")</script>';
    exit;
}

$query = @$conn->query("SELECT * FROM `music_list` WHERE id = '{$id}'");
if ($query && $query instanceof mysqli_result && $query->num_rows > 0) {
    $res = $query->fetch_assoc();
    $delete = @$conn->query("DELETE FROM `music_list` WHERE id = '{$id}'");
    if ($delete) {
        $imgPath = (string) ($res['image_path'] ?? '');
        $imgFile = $imgPath !== '' ? explode('?', $imgPath)[0] : '';
        if ($imgFile !== '' && is_file($imgFile)) {
            @unlink($imgFile);
        }

        $audioPath = (string) ($res['audio_path'] ?? '');
        $audioFile = $audioPath !== '' ? explode('?', $audioPath)[0] : '';
        if ($audioFile !== '' && is_file($audioFile)) {
            @unlink($audioFile);
        }

        echo '<script>alert("Audio Data successfully deleted."); location.replace("./index.php")</script>';
    } else {
        echo '<script>alert("Unable to Delete the audio data."); location.replace("./index.php")</script>';
    }
} else {
    echo '<script>alert("Unknown Audio Data ID."); location.replace("./index.php")</script>';
}

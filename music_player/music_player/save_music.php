<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('db_connect.php');
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    echo json_encode(['status' => 'failed', 'msg' => 'Unauthorized. Please log in.']);
    exit;
}

$resp = [];

if (!($conn instanceof mysqli)) {
    echo json_encode([
        'status' => 'failed',
        'msg' => 'Database connection failed.',
        'error' => $db_error ?: 'Unable to connect to MySQL'
    ]);
    exit;
}

if (!db_table_exists($conn, 'music_list')) {
    echo json_encode([
        'status' => 'failed',
        'msg' => 'Database table music_list is missing. Run db_setup.php first.'
    ]);
    exit;
}

$id = isset($_POST['id']) ? trim((string) $_POST['id']) : '';
$data = "";
foreach ($_POST as $k => $v) {
    if (!in_array($k, ['id'], true)) {
        $safeKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $k);
        if ($safeKey === '') {
            continue;
        }
        $v = $conn->real_escape_string((string) $v);
        if (!empty($data)) {
            $data .= ", ";
        }
        $data .= "`{$safeKey}` = '{$v}'";
    }
}

if (!empty($_FILES['audio']['tmp_name'])) {
    if (!is_dir('./audio')) {
        @mkdir('./audio', 0775, true);
    }
    $origName = str_replace(" ", "_", basename((string) $_FILES['audio']['name']));
    $filename = $origName;
    $i = 0;
    while (is_file('./audio/' . $filename)) {
        $filename = $i . "_" . $origName;
        $i++;
    }
    $file = $_FILES['audio']['tmp_name'];
    $type = function_exists('mime_content_type') ? (string) @mime_content_type($file) : '';
    $type2 = (string) ($_FILES['audio']['type'] ?? '');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $validAudioExt = in_array($ext, ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'webm'], true);
    if (($type !== '' && strpos($type, "audio/") !== false) || ($type2 !== '' && strpos($type2, "audio/") !== false) || $validAudioExt) {
        $move = @move_uploaded_file($file, './audio/' . $filename);
        if (!$move) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Audio file upload failed';
            $resp['error'] = $conn->error;
        } else {
            $safeAudio = $conn->real_escape_string($filename);
            if (!empty($data)) {
                $data .= ", ";
            }
            $data .= "`audio_path` = CONCAT('./audio/{$safeAudio}?v=', unix_timestamp(CURRENT_TIMESTAMP))";
        }
    } else {
        $resp['status'] = 'failed';
        $resp['msg'] = 'Invalid Audio file';
        $resp['error'] = $type !== '' ? $type : $type2;
        $resp['file'] = $_FILES;
    }
}

if (!isset($resp['status'])) {
    if ($data === '') {
        echo json_encode([
            'status' => 'failed',
            'msg' => 'No valid fields provided.'
        ]);
        exit;
    }

    if ($id === '') {
        $sql = "INSERT INTO `music_list` SET {$data}";
    } else {
        $safeId = (int) $id;
        $sql = "UPDATE `music_list` SET {$data} WHERE id = '{$safeId}'";
    }

    $save = @$conn->query($sql);
    if ($save) {
        $mid = ($id !== '') ? (int) $id : (int) $conn->insert_id;
        $resp['status'] = 'success';
        $resp['id'] = $mid;
        $resp['msg'] = 'Audio Data successfully saved';

        if (!empty($_FILES['img']['tmp_name'])) {
            if (!is_dir('./images')) {
                @mkdir('./images', 0775, true);
            }
            $origImg = str_replace(" ", "_", basename((string) $_FILES['img']['name']));
            $filename = $origImg;
            $i = 0;
            while (is_file('./images/' . $filename)) {
                $filename = $i . "_" . $origImg;
                $i++;
            }
            $file = $_FILES['img']['tmp_name'];
            $type = function_exists('mime_content_type') ? (string) @mime_content_type($file) : '';
            $type2 = (string) ($_FILES['img']['type'] ?? '');
            $imgExt = strtolower(pathinfo($origImg, PATHINFO_EXTENSION));
            $validImgExt = in_array($imgExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
            if (($type !== '' && strpos($type, "image/") !== false) || ($type2 !== '' && strpos($type2, "image/") !== false) || $validImgExt) {
                $move = @move_uploaded_file($file, './images/' . $filename);
                if ($move) {
                    $safeImg = $conn->real_escape_string($filename);
                    @$conn->query("UPDATE `music_list` SET image_path = CONCAT('./images/{$safeImg}?v=', unix_timestamp(CURRENT_TIMESTAMP)) WHERE id = '{$mid}'");
                } else {
                    $resp['msg'] .= " But Image has failed to upload.";
                }
            }
        }
    } else {
        $resp['status'] = 'failed';
        $resp['msg'] = 'An error occurred while saving the data.';
        $resp['error'] = $conn->error;
    }
}

echo json_encode($resp);

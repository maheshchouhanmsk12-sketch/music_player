<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../db_connect.php');

if (!empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Simple Music Player App</title>
    <link rel="icon" href="../images/logo1.jpg">
    <link rel="stylesheet" href="../font-awesome/css/all.min.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <script src="../js/jquery-3.6.0.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</head>
<body class="bg-dark text-light d-flex align-items-center justify-content-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="text-center mb-4">
                <img src="../images/music-logo.jpg" alt="Music Player" class="rounded-circle border border-secondary mb-3" style="width: 80px; height: 80px; object-fit: cover;">
                <h3 class="fw-bold mb-1">Simple Music Player</h3>
                <p class="text-secondary small mb-0">Sign in to manage &amp; play tracks</p>
            </div>
            <div class="card bg-secondary bg-opacity-10 border-secondary rounded-0 shadow">
                <div class="card-header border-secondary d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fa fa-lock text-info me-2"></i> Admin Login</h5>
                    <?php if (!($conn instanceof mysqli) || !db_table_exists($conn, 'users')): ?>
                        <a href="../db_setup.php" class="btn btn-sm btn-outline-secondary rounded-0"><i class="fa fa-database"></i> DB Setup</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (!($conn instanceof mysqli)): ?>
                        <div class="alert alert-warning rounded-0 small">
                            <strong>Database not connected.</strong>
                            <div><?= htmlspecialchars($db_error ?: 'Check environment variables.', ENT_QUOTES, 'UTF-8') ?></div>
                            <a href="../db_setup.php" class="btn btn-dark btn-sm rounded-0 mt-2">Open DB Setup</a>
                        </div>
                    <?php endif; ?>
                    <div id="login-alert"></div>
                    <form id="login-form" autocomplete="off">
                        <div class="mb-3">
                            <label for="username" class="form-label small">Username</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text rounded-0 bg-dark text-light border-secondary"><i class="fa fa-user"></i></span>
                                <input type="text" id="username" name="username" class="form-control rounded-0 bg-dark text-light border-secondary" required placeholder="Enter username" value="admin">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label small">Password</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text rounded-0 bg-dark text-light border-secondary"><i class="fa fa-key"></i></span>
                                <input type="password" id="password" name="password" class="form-control rounded-0 bg-dark text-light border-secondary" required placeholder="Enter password">
                            </div>
                        </div>
                        <button type="submit" id="login-btn" class="btn btn-primary btn-sm w-100 rounded-0">
                            <i class="fa fa-sign-in-alt me-1"></i> Sign In
                        </button>
                    </form>
                </div>
                <div class="card-footer border-secondary text-center small text-secondary">
                    Default Login: <code>admin</code> / <code>admin123</code>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
$(function () {
    $('#login-form').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#login-btn');
        var $alert = $('#login-alert');
        $alert.html('');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Signing in...');
        $.ajax({
            url: './login_api.php',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (resp) {
                if (resp && resp.status === 'success') {
                    location.replace(resp.redirect || '../index.php');
                } else {
                    $alert.html('<div class="alert alert-danger rounded-0 small py-2">' + ((resp && resp.msg) ? resp.msg : 'Login failed.') + '</div>');
                    $btn.prop('disabled', false).html('<i class="fa fa-sign-in-alt me-1"></i> Sign In');
                }
            },
            error: function () {
                $alert.html('<div class="alert alert-danger rounded-0 small py-2">Server error while signing in.</div>');
                $btn.prop('disabled', false).html('<i class="fa fa-sign-in-alt me-1"></i> Sign In');
            }
        });
    });
});
</script>
</body>
</html>
<?php if ($conn instanceof mysqli) @$conn->close(); ?>

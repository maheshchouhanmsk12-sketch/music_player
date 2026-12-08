<?php
require_once('db_connect.php');

$sqlFilePath = __DIR__ . '/database/mp_db.sql';
$sqlExists = is_file($sqlFilePath);

$actionResult = null;
$importLogs = [];

/**
 * Split a phpMyAdmin SQL dump into executable statements, respecting single-quoted strings.
 */
function parse_sql_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $inSingleQuote = false;
    $inDoubleQuote = false;
    $inLineComment = false;
    $inBlockComment = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingleQuote && !$inDoubleQuote) {
            // Skip -- and # comments
            if (($ch === '-' && $next === '-' && ($i + 2 >= $len || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\r" || $sql[$i + 2] === "\n")) || $ch === '#') {
                $inLineComment = true;
                continue;
            }
            // Skip /* ... */ comments (including /*!40101 ... */ conditional comments safely)
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($ch === "'" && !$inDoubleQuote) {
            // Check escaped quote \' or ''
            $prev = ($i > 0) ? $sql[$i - 1] : '';
            if ($prev !== '\\') {
                $inSingleQuote = !$inSingleQuote;
            }
        } elseif ($ch === '"' && !$inSingleQuote) {
            $prev = ($i > 0) ? $sql[$i - 1] : '';
            if ($prev !== '\\') {
                $inDoubleQuote = !$inDoubleQuote;
            }
        }

        if ($ch === ';' && !$inSingleQuote && !$inDoubleQuote) {
            $stmt = trim($buffer);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $tail = trim($buffer);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_sql') {
    if (!($conn instanceof mysqli)) {
        $actionResult = ['type' => 'danger', 'message' => 'Cannot import: MySQL connection failed (' . ($db_error ?: 'Unknown error') . ').'];
    } elseif (!$sqlExists) {
        $actionResult = ['type' => 'danger', 'message' => 'SQL dump file not found at database/mp_db.sql.'];
    } else {
        $dropExisting = isset($_POST['drop_existing']) && $_POST['drop_existing'] === '1';
        $rawSql = (string) file_get_contents($sqlFilePath);
        $statements = parse_sql_statements($rawSql);

        $executed = 0;
        $errors = [];

        @$conn->query('SET FOREIGN_KEY_CHECKS=0');
        @$conn->query('SET SESSION sql_require_primary_key=0');
        if ($dropExisting) {
            if (@$conn->query('DROP TABLE IF EXISTS `music_list`')) {
                $importLogs[] = 'Dropped existing `music_list` table.';
            } else {
                $errors[] = 'DROP TABLE `music_list` failed: ' . $conn->error;
            }
            if (@$conn->query('DROP TABLE IF EXISTS `users`')) {
                $importLogs[] = 'Dropped existing `users` table.';
            } else {
                $errors[] = 'DROP TABLE `users` failed: ' . $conn->error;
            }
        }

        foreach ($statements as $stmt) {
            $upper = strtoupper(ltrim($stmt));
            // Skip redundant transaction wrappers for clean statement-by-statement execution
            if (strpos($upper, 'START TRANSACTION') === 0 || $upper === 'COMMIT') {
                continue;
            }
            if (@$conn->query($stmt)) {
                $executed++;
            } else {
                // Ignore harmless "already exists" if user didn't choose drop_existing
                if (!$dropExisting && $conn->errno === 1050) {
                    $importLogs[] = 'Table already exists (skipped CREATE TABLE).';
                } elseif (!$dropExisting && $conn->errno === 1062) {
                    $importLogs[] = 'Sample rows already present (skipped duplicate INSERT).';
                } elseif (!$dropExisting && $conn->errno === 1068) {
                    $importLogs[] = 'Primary key already defined (skipped ALTER TABLE).';
                } else {
                    $errors[] = 'SQL Error (' . $conn->errno . '): ' . $conn->error;
                }
            }
        }
        @$conn->query('SET FOREIGN_KEY_CHECKS=1');

        if (empty($errors)) {
            $actionResult = [
                'type' => 'success',
                'message' => "SQL import completed successfully! Executed {$executed} statement(s)."
            ];
        } else {
            $actionResult = [
                'type' => 'warning',
                'message' => "Import finished with " . count($errors) . " error(s) after {$executed} statement(s)."
            ];
            $importLogs = array_merge($importLogs, $errors);
        }
    }
}

$connected = ($conn instanceof mysqli && !$conn->connect_errno);
$cfg = $db->getConfigSummary();
$sslCipher = 'N/A';
$tables = [];
$trackRows = [];
$adminUsers = [];

if ($connected) {
    $sslRes = @$conn->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'");
    if ($sslRes && $sslRes instanceof mysqli_result) {
        $sslRow = $sslRes->fetch_assoc();
        $sslCipher = !empty($sslRow['Value']) ? $sslRow['Value'] : 'Not Encrypted';
    }

    $tblRes = @$conn->query('SHOW TABLES');
    if ($tblRes && $tblRes instanceof mysqli_result) {
        while ($t = $tblRes->fetch_array()) {
            $tables[] = $t[0];
        }
    }

    if (in_array('music_list', $tables, true)) {
        $mRes = @$conn->query('SELECT id, title, audio_path, date_created FROM `music_list` ORDER BY id ASC');
        if ($mRes && $mRes instanceof mysqli_result) {
            while ($r = $mRes->fetch_assoc()) {
                $trackRows[] = $r;
            }
        }
    }

    if (in_array('users', $tables, true)) {
        $uRes = @$conn->query('SELECT id, username, fullname, date_created FROM `users` ORDER BY id ASC');
        if ($uRes && $uRes instanceof mysqli_result) {
            while ($u = $uRes->fetch_assoc()) {
                $adminUsers[] = $u;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>1-Click Aiven DB Setup | Music Player</title>
    <link rel="icon" href="./images/logo1.jpg">
    <link rel="stylesheet" href="./font-awesome/css/all.min.css">
    <link rel="stylesheet" href="./css/bootstrap.min.css">
</head>
<body class="bg-dark text-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card bg-secondary bg-opacity-10 border-secondary rounded-0 shadow">
                <div class="card-header border-secondary d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="fa fa-database text-info me-2"></i> Aiven MySQL 1-Click Database Installer</h4>
                    <div>
                        <a href="./admin/login.php" class="btn btn-sm btn-outline-info rounded-0 me-1"><i class="fa fa-lock me-1"></i> Login</a>
                        <a href="./index.php" class="btn btn-sm btn-outline-light rounded-0"><i class="fa fa-music me-1"></i> Music Player</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($actionResult): ?>
                        <div class="alert alert-<?= htmlspecialchars($actionResult['type'], ENT_QUOTES, 'UTF-8') ?> rounded-0">
                            <strong><?= htmlspecialchars($actionResult['message'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($importLogs)): ?>
                                <ul class="mb-0 mt-2 small">
                                    <?php foreach ($importLogs as $log): ?>
                                        <li><?= htmlspecialchars($log, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <h5 class="border-bottom border-secondary pb-2 mb-3">1. Connection &amp; SSL Health Check</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-dark table-bordered table-sm align-middle mb-0">
                            <tbody>
                                <tr>
                                    <th style="width: 30%;">PHP Version</th>
                                    <td><?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                                <tr>
                                    <th>MySQL Connection</th>
                                    <td>
                                        <?php if ($connected): ?>
                                            <span class="badge bg-success"><i class="fa fa-check-circle me-1"></i> Connected</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><i class="fa fa-times-circle me-1"></i> Disconnected</span>
                                            <div class="text-warning small mt-1"><?= htmlspecialchars($db_error ?: 'Check DB_SERVER, DB_PORT, DB_USERNAME, DB_PASSWORD, DB_NAME environment variables.', ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Target Host &amp; Port</th>
                                    <td><code><?= htmlspecialchars($cfg['host'] . ':' . $cfg['port'], ENT_QUOTES, 'UTF-8') ?></code> (DB: <code><?= htmlspecialchars($cfg['database'], ENT_QUOTES, 'UTF-8') ?></code>)</td>
                                </tr>
                                <tr>
                                    <th>SSL Mode / Cipher</th>
                                    <td>
                                        <span class="badge <?= $cfg['ssl'] ? 'bg-info text-dark' : 'bg-warning text-dark' ?>">
                                            <?= $cfg['ssl'] ? 'SSL Enabled (MYSQLI_CLIENT_SSL)' : 'SSL Disabled' ?>
                                        </span>
                                        <span class="ms-2 small text-light">Cipher: <code><?= htmlspecialchars($sslCipher, ENT_QUOTES, 'UTF-8') ?></code></span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>SQL Dump File</th>
                                    <td>
                                        <?php if ($sqlExists): ?>
                                            <span class="badge bg-success">Found</span> <code>database/mp_db.sql</code>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Missing</span> <code>database/mp_db.sql</code>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h5 class="border-bottom border-secondary pb-2 mb-3">2. 1-Click Database Import</h5>
                    <form method="POST" action="./db_setup.php" class="mb-4">
                        <input type="hidden" name="action" value="import_sql">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" id="drop_existing" name="drop_existing">
                            <label class="form-check-label" for="drop_existing">
                                Fresh Reset: Drop existing <code>users</code> &amp; <code>music_list</code> tables before importing <code>mp_db.sql</code>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary rounded-0" <?= (!$connected || !$sqlExists) ? 'disabled' : '' ?>>
                            <i class="fa fa-bolt me-1"></i> Import mp_db.sql Now (1-Click)
                        </button>
                        <a href="./health.php" target="_blank" class="btn btn-outline-info rounded-0 ms-2">
                            <i class="fa fa-heartbeat me-1"></i> View JSON Health Check
                        </a>
                    </form>

                    <h5 class="border-bottom border-secondary pb-2 mb-3">3. Database Verification</h5>
                    <p class="mb-2">
                        <strong>Tables in <code><?= htmlspecialchars($cfg['database'], ENT_QUOTES, 'UTF-8') ?></code>:</strong>
                        <?php if (empty($tables)): ?>
                            <span class="text-warning">None found yet.</span>
                        <?php else: ?>
                            <?php foreach ($tables as $t): ?>
                                <span class="badge bg-success me-1"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </p>

                    <?php if (!empty($adminUsers)): ?>
                        <div class="alert alert-info rounded-0 py-2 mb-3 small">
                            <i class="fa fa-user-shield me-1"></i> <strong>Admin User Verified:</strong>
                            <?php foreach ($adminUsers as $au): ?>
                                <code><?= htmlspecialchars((string) $au['username'], ENT_QUOTES, 'UTF-8') ?></code> (<?= htmlspecialchars((string) $au['fullname'], ENT_QUOTES, 'UTF-8') ?>)
                            <?php endforeach; ?>
                            — Default password: <code>admin123</code>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($trackRows)): ?>
                        <div class="table-responsive mb-3">
                            <table class="table table-dark table-striped table-bordered table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Audio Path</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($trackRows as $tr): ?>
                                        <tr>
                                            <td><?= (int) $tr['id'] ?></td>
                                            <td><?= htmlspecialchars((string) $tr['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><code><?= htmlspecialchars((string) $tr['audio_path'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                            <td><?= htmlspecialchars((string) $tr['date_created'], ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="alert alert-success rounded-0 d-flex justify-content-between align-items-center mb-0">
                            <span><i class="fa fa-check-circle me-1"></i> Database verified with <?= count($trackRows) ?> track(s) &amp; <?= count($adminUsers) ?> admin user(s) ready!</span>
                            <div>
                                <a href="./admin/login.php" class="btn btn-primary btn-sm rounded-0 me-1"><i class="fa fa-sign-in-alt me-1"></i> Go to Login</a>
                                <a href="./index.php" class="btn btn-success btn-sm rounded-0"><i class="fa fa-play me-1"></i> Open Music Player</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-secondary rounded-0 mb-0">
                            No tracks verified yet. Run the 1-Click import above once Aiven MySQL is connected.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
<?php if ($conn instanceof mysqli) @$conn->close(); ?>

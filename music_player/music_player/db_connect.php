<?php
/**
 * Database Connection & Environment Configuration
 * Compatible with PHP 8.2+, Render Reverse Proxy, and Aiven Cloud MySQL (SSL + Custom Ports).
 */

if (!defined('BASE_URL')) {
    $envBaseUrl = getenv('BASE_URL');
    if ($envBaseUrl !== false && trim($envBaseUrl) !== '') {
        define('BASE_URL', rtrim(trim($envBaseUrl), '/') . '/');
    } else {
        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        $isHttps = ($forwardedProto === 'https') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // Strip internal Render port (e.g. :10000) if present on forwarded host
        if (isset($_SERVER['HTTP_X_FORWARDED_HOST']) && $_SERVER['HTTP_X_FORWARDED_HOST'] !== '') {
            $host = $_SERVER['HTTP_X_FORWARDED_HOST'];
        }
        define('BASE_URL', $scheme . '://' . $host . '/');
    }
}

class DBConnection
{
    private string $host = 'localhost';
    private int $port = 3306;
    private string $username = 'root';
    private string $password = '';
    private string $database = 'mp_db';
    private bool $useSsl = false;
    private ?string $sslCa = null;

    public ?mysqli $conn = null;
    public ?string $error = null;

    /**
     * Initialize connection parameters inside constructor (PHP 8.x safe).
     */
    public function __construct()
    {
        $this->host = trim($this->env('DB_SERVER', $this->env('DB_HOST', 'localhost')));
        $this->port = (int) $this->env('DB_PORT', '3306');
        if ($this->port <= 0) {
            $this->port = 3306;
        }
        $this->username = trim($this->env('DB_USERNAME', $this->env('DB_USER', 'root')));
        $this->password = $this->env('DB_PASSWORD', $this->env('DB_PASS', ''));
        $this->database = trim($this->env('DB_NAME', $this->env('DB_DATABASE', 'mp_db')));

        $sslEnv = $this->env('DB_SSL', '');
        if ($sslEnv !== '') {
            $this->useSsl = filter_var($sslEnv, FILTER_VALIDATE_BOOLEAN);
        } else {
            // Automatically enable SSL for non-local databases (e.g. Aiven Cloud)
            $this->useSsl = !in_array(strtolower($this->host), ['localhost', '127.0.0.1', '::1'], true);
        }

        $caEnv = $this->env('DB_SSL_CA', '');
        $this->sslCa = ($caEnv !== '' && is_file($caEnv)) ? $caEnv : null;

        $this->connect();
    }

    private function env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false) {
            return (string) $val;
        }
        if (isset($_ENV[$key])) {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }
        return $default;
    }

    private function connect(): void
    {
        if (!class_exists('mysqli') || !function_exists('mysqli_init')) {
            $this->error = 'PHP mysqli extension is not enabled.';
            $this->conn = null;
            return;
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        try {
            $mysqli = mysqli_init();
            if (!$mysqli) {
                $this->error = 'mysqli_init() failed.';
                $this->conn = null;
                return;
            }

            if (defined('MYSQLI_OPT_CONNECT_TIMEOUT')) {
                @$mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
            }

            $flags = 0;
            if ($this->useSsl) {
                if ($this->sslCa !== null) {
                    @$mysqli->ssl_set(null, null, $this->sslCa, null, null);
                } else {
                    @$mysqli->ssl_set(null, null, null, null, null);
                    if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                        @$mysqli->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                    }
                    if (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                        $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
                    }
                }
                if (defined('MYSQLI_CLIENT_SSL')) {
                    $flags |= MYSQLI_CLIENT_SSL;
                }
            }

            $connected = @$mysqli->real_connect(
                $this->host,
                $this->username,
                $this->password,
                $this->database,
                $this->port,
                null,
                $flags
            );

            if (!$connected || $mysqli->connect_errno) {
                $this->error = $mysqli->connect_error ?: 'Unable to connect to MySQL server.';
                $this->conn = null;
                return;
            }

            @$mysqli->set_charset('utf8mb4');
            $this->conn = $mysqli;
            $this->error = null;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            $this->conn = null;
        }
    }

    public function getConfigSummary(): array
    {
        return [
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'database' => $this->database,
            'ssl' => $this->useSsl,
            'ssl_ca' => $this->sslCa !== null,
        ];
    }
}

function db_table_exists(?mysqli $conn, string $table): bool
{
    if (!$conn instanceof mysqli) {
        return false;
    }
    $safe = $conn->real_escape_string($table);
    $qry = @$conn->query("SHOW TABLES LIKE '{$safe}'");
    return ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0);
}

/**
 * Auto-create `users` and `music_list` tables and seed defaults if connected DB is missing them.
 */
function db_ensure_schema(?mysqli $conn): void
{
    if (!$conn instanceof mysqli) {
        return;
    }

    if (!db_table_exists($conn, 'users')) {
        $createUsersSql = "CREATE TABLE IF NOT EXISTS `users` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `username` varchar(100) NOT NULL,
            `password` varchar(255) NOT NULL,
            `fullname` varchar(150) NOT NULL DEFAULT 'Administrator',
            `date_created` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        @$conn->query($createUsersSql);
    }

    if (db_table_exists($conn, 'users')) {
        $adminCheck = @$conn->query("SELECT id FROM `users` WHERE `username` = 'admin' LIMIT 1");
        if ($adminCheck && $adminCheck instanceof mysqli_result && $adminCheck->num_rows === 0) {
            $hash = $conn->real_escape_string(password_hash('admin123', PASSWORD_DEFAULT));
            @$conn->query("INSERT IGNORE INTO `users` (`username`, `password`, `fullname`) VALUES ('admin', '{$hash}', 'Administrator')");
        }
    }

    if (!db_table_exists($conn, 'music_list')) {
        $createSql = "CREATE TABLE IF NOT EXISTS `music_list` (
            `id` int(30) NOT NULL AUTO_INCREMENT,
            `title` text NOT NULL,
            `description` text NOT NULL,
            `audio_path` text DEFAULT NULL,
            `image_path` text DEFAULT NULL,
            `date_created` datetime NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=8";

        if (@$conn->query($createSql)) {
            $countRes = @$conn->query("SELECT COUNT(*) AS c FROM `music_list`");
            $count = ($countRes && $countRes instanceof mysqli_result) ? (int) ($countRes->fetch_assoc()['c'] ?? 0) : 0;
            if ($count === 0) {
                @$conn->query("INSERT IGNORE INTO `music_list` (`id`, `title`, `description`, `audio_path`, `image_path`, `date_created`, `date_updated`) VALUES
                    (1, 'Dance', 'Sample Audio 101', './audio/Danc.mp3?v=1645771470', './images/logo1.jpg?v=1645771470', '2022-02-25 14:44:30', '2022-02-25 15:06:12'),
                    (2, 'Summer', 'Sample Audio 102', './audio/Summer.mp3?v=1645771544', NULL, '2022-02-25 14:45:44', NULL),
                    (7, 'Head Candy', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Nullam feugiat sodales mattis. Quisque a tortor ultrices, viverra erat non, auctor diam. Mauris pulvinar sodales sagittis. Curabitur iaculis odio ac urna dictum, et vehicula nunc accumsan. Curabitur euismod in dolor eget rutrum. Morbi purus nunc, cursus in eleifend ut, vestibulum a dui. Vestibulum aliquet risus sit amet elementum eleifend. Vivamus scelerisque fringilla orci, sed elementum tortor placerat eu.', './audio/Head_Candy.mp3?v=1645777121', './images/logo1.jpg?v=1645777121', '2022-02-25 16:18:41', '2022-02-25 16:18:41')");
            }
        }
    }
}

$db = new DBConnection();
$conn = $db->conn;
$db_error = $db->error;
db_ensure_schema($conn);

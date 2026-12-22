<?php
// config/db.php — BioPulse database connection (MySQLi, prepared-statement safe)

$__bp_env = file_exists(__DIR__ . '/env.php') ? require __DIR__ . '/env.php' : [];
$host = $__bp_env['DB_HOST'] ?? (getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: 'localhost'));
$port = (int)($__bp_env['DB_PORT'] ?? (getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: 3306)));
$db   = $__bp_env['DB_NAME'] ?? (getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'biopulse'));
$user = $__bp_env['DB_USER'] ?? (getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'));
$pass = array_key_exists('DB_PASS', $__bp_env)
    ? $__bp_env['DB_PASS']
    : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ''));

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    error_log('BioPulse DB connection error: ' . $conn->connect_error);
    if (php_sapi_name() !== 'cli' && !headers_sent()) {
        $isApi = strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false;
        if ($isApi) {
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'message' => 'Database service is currently unavailable. Please try again shortly.'
            ]);
            exit;
        }
        $bpErrorCode = 503;
        $errFile = __DIR__ . '/../error.php';
        if (file_exists($errFile)) {
            require $errFile;
            exit;
        }
        http_response_code(503);
    }
    exit('BioPulse could not connect to the database. Please try again shortly.');
}

$conn->set_charset('utf8mb4');

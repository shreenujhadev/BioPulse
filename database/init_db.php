<?php
// database/init_db.php — CLI-only idempotent schema initializer for container startup

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$envPath = __DIR__ . '/../config/env.php';
$env = file_exists($envPath) ? (array) require $envPath : [];

$host = $env['DB_HOST'] ?? (getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: ''));
$port = (int)($env['DB_PORT'] ?? (getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: 3306)));
$db   = $env['DB_NAME'] ?? (getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'biopulse'));
$user = $env['DB_USER'] ?? (getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'));
$pass = array_key_exists('DB_PASS', $env)
    ? $env['DB_PASS']
    : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ''));

if ($host === '') {
    fwrite(STDERR, "[init_db] No DB_HOST or MYSQLHOST set; skipping auto-migration.\n");
    exit(0);
}

$schemaPath = __DIR__ . '/schema_railway.sql';
$sql = file_get_contents($schemaPath);
if ($sql === false) {
    fwrite(STDERR, "[init_db] Could not read schema_railway.sql\n");
    exit(0);
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = null;
for ($attempt = 1; $attempt <= 5; $attempt++) {
    $conn = @new mysqli($host, $user, $pass, $db, $port);
    if (!$conn->connect_error) {
        break;
    }
    fwrite(STDERR, "[init_db] Attempt {$attempt}/5 failed: {$conn->connect_error}\n");
    $conn = null;
    sleep(2);
}

if (!$conn) {
    fwrite(STDERR, "[init_db] Database unreachable at startup; continuing to start Apache.\n");
    exit(0);
}

$conn->set_charset('utf8mb4');
if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    if ($conn->error) {
        fwrite(STDERR, "[init_db] Schema error: {$conn->error}\n");
    } else {
        fwrite(STDOUT, "[init_db] BioPulse schema verified.\n");
    }
} else {
    fwrite(STDERR, "[init_db] Failed to run schema: {$conn->error}\n");
}

$conn->close();

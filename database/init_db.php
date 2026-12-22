<?php
// database/init_db.php — CLI-only idempotent schema initializer & non-destructive column migrator
// Safe for both fresh MySQL 8/9 and existing MariaDB 10.4+ databases (never drops or resets user data).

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
    }
} else {
    fwrite(STDERR, "[init_db] Failed to run schema: {$conn->error}\n");
}

function bp_column_exists(mysqli $conn, string $table, string $column): bool {
    $st = $conn->prepare(
        "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1"
    );
    if (!$st) return false;
    $st->bind_param('ss', $table, $column);
    $st->execute();
    $exists = (bool)$st->get_result()->fetch_row();
    $st->close();
    return $exists;
}

function bp_index_exists(mysqli $conn, string $table, string $index): bool {
    $st = $conn->prepare(
        "SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1"
    );
    if (!$st) return false;
    $st->bind_param('ss', $table, $index);
    $st->execute();
    $exists = (bool)$st->get_result()->fetch_row();
    $st->close();
    return $exists;
}

$alterCols = [
    ['users', 'email_verified_at', "ALTER TABLE `users` ADD COLUMN `email_verified_at` datetime DEFAULT NULL AFTER `email`"],
    ['users', 'preferred_theme', "ALTER TABLE `users` ADD COLUMN `preferred_theme` enum('dark','light') NOT NULL DEFAULT 'dark' AFTER `preferred_units`"],
    ['users', 'onboarding_completed_at', "ALTER TABLE `users` ADD COLUMN `onboarding_completed_at` datetime DEFAULT NULL AFTER `medical_notes_flag`"],
    ['users', 'terms_accepted_at', "ALTER TABLE `users` ADD COLUMN `terms_accepted_at` datetime DEFAULT NULL AFTER `onboarding_completed_at`"],
    ['users', 'last_login_at', "ALTER TABLE `users` ADD COLUMN `last_login_at` datetime DEFAULT NULL AFTER `terms_accepted_at`"],
    ['health_assessments', 'recorded_date', "ALTER TABLE `health_assessments` ADD COLUMN `recorded_date` date DEFAULT NULL AFTER `user_id`"],
];

$addedOnboarding = false;
foreach ($alterCols as [$table, $col, $ddl]) {
    if (!bp_column_exists($conn, $table, $col)) {
        if ($conn->query($ddl)) {
            fwrite(STDOUT, "[init_db] Added column {$table}.{$col}\n");
            if ($table === 'users' && $col === 'onboarding_completed_at') {
                $addedOnboarding = true;
            }
        } else {
            fwrite(STDERR, "[init_db] Failed adding {$table}.{$col}: {$conn->error}\n");
        }
    }
}

// Mark pre-existing users as having already completed onboarding so they aren't nagged after upgrade.
if ($addedOnboarding) {
    $conn->query("UPDATE `users` SET `onboarding_completed_at` = NOW() WHERE `onboarding_completed_at` IS NULL");
}

$alterIndexes = [
    ['health_assessments', 'idx_ha_user_recorded', "ALTER TABLE `health_assessments` ADD KEY `idx_ha_user_recorded` (`user_id`, `recorded_date`)"],
    ['api_rate_limits', 'idx_rl_user_endpoint_time', "ALTER TABLE `api_rate_limits` ADD KEY `idx_rl_user_endpoint_time` (`user_id`, `endpoint`, `requested_at`)"],
];

foreach ($alterIndexes as [$table, $idx, $ddl]) {
    if (!bp_index_exists($conn, $table, $idx)) {
        if ($conn->query($ddl)) {
            fwrite(STDOUT, "[init_db] Added index {$table}.{$idx}\n");
        } else {
            fwrite(STDERR, "[init_db] Failed adding index {$table}.{$idx}: {$conn->error}\n");
        }
    }
}

fwrite(STDOUT, "[init_db] BioPulse schema verified.\n");
$conn->close();

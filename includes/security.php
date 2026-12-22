<?php
// includes/security.php — Auth tokens, password strength, login throttling, date validation & audit logs

require_once __DIR__ . '/bootstrap.php';

function bp_client_ip_hash(): string {
    $env = bp_env();
    $salt = (string)($env['APP_SALT'] ?? (getenv('APP_SALT') ?: 'biopulse-v1-default-salt'));
    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    $ip = $forwarded !== '' ? trim(explode(',', $forwarded)[0]) : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return hash('sha256', $ip . '|' . $salt);
}

function bp_base_url(): string {
    $env = bp_env();
    $configured = trim((string)($env['APP_URL'] ?? (getenv('APP_URL') ?: '')));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL)) {
        return rtrim($configured, '/');
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return $scheme . '://' . $host;
}

/**
 * Enforce realistic password strength while respecting bcrypt's 72-byte limit.
 * Returns error message string on failure, or null when valid.
 */
function bp_validate_password(string $password): ?string {
    $len = strlen($password);
    if ($len < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if ($len > 72) {
        return 'Password must be 72 characters or fewer.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must include at least one uppercase letter (A–Z).';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must include at least one lowercase letter (a–z).';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must include at least one number (0–9).';
    }
    $common = ['password', 'password1', 'password123', 'qwerty123', 'letmein123', 'admin123', 'welcome123', '12345678a'];
    if (in_array(strtolower($password), $common, true)) {
        return 'That password is too common. Please choose a stronger one.';
    }
    return null;
}

/**
 * Strict calendar date validation (handles leap years, invalid dates like 2026-02-30, and future checks).
 */
function bp_validate_date(string $dateStr, string $minDate = '1900-01-01', bool $allowFuture = false): array {
    $dateStr = trim($dateStr);
    if ($dateStr === '') {
        return ['ok' => false, 'error' => 'Please enter a valid date.'];
    }
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateStr, $m)) {
        return ['ok' => false, 'error' => 'Date must be in YYYY-MM-DD format.'];
    }
    $y = (int)$m[1];
    $mo = (int)$m[2];
    $d = (int)$m[3];
    if (!checkdate($mo, $d, $y)) {
        return ['ok' => false, 'error' => 'That calendar date does not exist (check month length or leap year).'];
    }
    if ($dateStr < $minDate) {
        return ['ok' => false, 'error' => 'Date cannot be earlier than ' . $minDate . '.'];
    }
    $today = date('Y-m-d');
    if (!$allowFuture && $dateStr > $today) {
        return ['ok' => false, 'error' => 'Measurement date cannot be in the future.'];
    }
    return ['ok' => true, 'date' => $dateStr];
}

function bp_audit_log(mysqli $conn, ?int $userId, string $eventType): void {
    if (!bp_table_exists($conn, 'security_audit_logs')) {
        return;
    }
    $ipHash = bp_client_ip_hash();
    $eventType = substr(preg_replace('/[^a-zA-Z0-9_\-]/', '', $eventType), 0, 60);
    $st = @$conn->prepare("INSERT INTO security_audit_logs (user_id, event_type, ip_hash) VALUES (?, ?, ?)");
    if ($st) {
        $st->bind_param('iss', $userId, $eventType, $ipHash);
        @$st->execute();
        $st->close();
    }
}

/**
 * Create a single-use expiring token (stores SHA-256 hash only; returns raw token for email link).
 */
function bp_create_auth_token(mysqli $conn, int $userId, string $purpose, int $ttlMinutes = 60): ?string {
    if (!in_array($purpose, ['email_verify', 'password_reset'], true) || !bp_table_exists($conn, 'auth_tokens')) {
        return null;
    }
    // Invalidate any prior unused tokens for the same user + purpose
    $inv = @$conn->prepare("UPDATE auth_tokens SET used_at = NOW() WHERE user_id = ? AND purpose = ? AND used_at IS NULL");
    if ($inv) {
        $inv->bind_param('is', $userId, $purpose);
        $inv->execute();
        $inv->close();
    }

    $rawToken = bin2hex(random_bytes(32));
    $hash = hash('sha256', $rawToken);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + ($ttlMinutes * 60));

    $ins = $conn->prepare("INSERT INTO auth_tokens (user_id, purpose, token_hash, expires_at) VALUES (?, ?, ?, ?)");
    if (!$ins) return null;
    $ins->bind_param('isss', $userId, $purpose, $hash, $expiresAt);
    $ok = $ins->execute();
    $ins->close();
    return $ok ? $rawToken : null;
}

/**
 * Atomically validate and consume a single-use expiring token.
 * Returns the associated user_id, or null if invalid / expired / already used.
 */
function bp_consume_auth_token(mysqli $conn, string $rawToken, string $purpose): ?int {
    if (!preg_match('/^[a-f0-9]{64}$/', $rawToken) || !in_array($purpose, ['email_verify', 'password_reset'], true)) {
        return null;
    }
    if (!bp_table_exists($conn, 'auth_tokens')) {
        return null;
    }
    $hash = hash('sha256', $rawToken);
    $now = gmdate('Y-m-d H:i:s');

    $st = $conn->prepare(
        "SELECT id, user_id FROM auth_tokens
         WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > ?
         LIMIT 1"
    );
    if (!$st) return null;
    $st->bind_param('sss', $hash, $purpose, $now);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$row) {
        return null;
    }

    $tokenId = (int)$row['id'];
    $up = $conn->prepare("UPDATE auth_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL");
    if (!$up) return null;
    $up->bind_param('i', $tokenId);
    $up->execute();
    $affected = $up->affected_rows;
    $up->close();

    return $affected === 1 ? (int)$row['user_id'] : null;
}

/**
 * Check if login attempts are temporarily locked for this identifier or IP.
 * Returns seconds remaining until unlock, or null if allowed.
 */
function bp_login_lock_seconds(mysqli $conn, string $identifier, int $windowMinutes = 15): ?int {
    if (!bp_table_exists($conn, 'login_attempts')) {
        return null;
    }
    $ipHash = bp_client_ip_hash();
    $idNorm = strtolower(substr(trim($identifier), 0, 160));

    // Clean stale rows older than 24h occasionally
    @$conn->query("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 24 HOUR)");

    $stId = @$conn->prepare(
        "SELECT COUNT(*) AS cnt, MAX(attempted_at) AS last_at
         FROM login_attempts
         WHERE identifier = ? AND succeeded = 0 AND attempted_at >= (NOW() - INTERVAL ? MINUTE)"
    );
    $idCnt = 0;
    $lastAt = null;
    if ($stId) {
        $stId->bind_param('si', $idNorm, $windowMinutes);
        $stId->execute();
        $row = $stId->get_result()->fetch_assoc();
        $stId->close();
        $idCnt = (int)($row['cnt'] ?? 0);
        $lastAt = $row['last_at'] ?? null;
    }

    $stIp = @$conn->prepare(
        "SELECT COUNT(*) AS cnt, MAX(attempted_at) AS last_at
         FROM login_attempts
         WHERE ip_hash = ? AND succeeded = 0 AND attempted_at >= (NOW() - INTERVAL ? MINUTE)"
    );
    $ipCnt = 0;
    if ($stIp) {
        $stIp->bind_param('si', $ipHash, $windowMinutes);
        $stIp->execute();
        $row = $stIp->get_result()->fetch_assoc();
        $stIp->close();
        $ipCnt = (int)($row['cnt'] ?? 0);
        if (!$lastAt && !empty($row['last_at'])) {
            $lastAt = $row['last_at'];
        }
    }

    if ($idCnt >= 5 || $ipCnt >= 15) {
        $elapsed = $lastAt ? max(0, time() - strtotime($lastAt)) : 0;
        return max(60, ($windowMinutes * 60) - $elapsed);
    }
    return null;
}

function bp_record_login_attempt(mysqli $conn, string $identifier, bool $succeeded): void {
    if (!bp_table_exists($conn, 'login_attempts')) {
        return;
    }
    $ipHash = bp_client_ip_hash();
    $idNorm = strtolower(substr(trim($identifier), 0, 160));
    $ok = $succeeded ? 1 : 0;
    $st = @$conn->prepare("INSERT INTO login_attempts (ip_hash, identifier, succeeded) VALUES (?, ?, ?)");
    if ($st) {
        $st->bind_param('ssi', $ipHash, $idNorm, $ok);
        @$st->execute();
        $st->close();
    }
    if ($succeeded) {
        // Clear recent failed counts for this identifier on valid login
        $del = @$conn->prepare("DELETE FROM login_attempts WHERE identifier = ? AND succeeded = 0");
        if ($del) {
            $del->bind_param('s', $idNorm);
            @$del->execute();
            $del->close();
        }
    }
}

/**
 * Rate-limit email resends / password reset requests by user or IP.
 */
function bp_check_token_send_limit(mysqli $conn, int $userId, string $purpose, int $maxCount = 3, int $windowMinutes = 15): bool {
    if (!bp_table_exists($conn, 'auth_tokens')) {
        return true;
    }
    $st = @$conn->prepare(
        "SELECT COUNT(*) AS cnt FROM auth_tokens
         WHERE user_id = ? AND purpose = ? AND created_at >= (NOW() - INTERVAL ? MINUTE)"
    );
    if (!$st) return true;
    $st->bind_param('isi', $userId, $purpose, $windowMinutes);
    $st->execute();
    $cnt = (int)($st->get_result()->fetch_assoc()['cnt'] ?? 0);
    $st->close();
    return $cnt < $maxCount;
}

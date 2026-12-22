<?php
// includes/bootstrap.php — Secure session, CSRF, escaping, auth, JSON, rate limiting & error tracking

require_once __DIR__ . '/tracker.php';
bp_register_error_handlers();

const BP_SESSION_IDLE_SECONDS = 7200; // 2 hours idle timeout

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Idle timeout check
    if (!empty($_SESSION['user_id']) && !empty($_SESSION['bp_last_activity'])) {
        if ((time() - (int)$_SESSION['bp_last_activity']) > BP_SESSION_IDLE_SECONDS) {
            bp_destroy_session();
            session_start();
            $_SESSION['bp_flash'] = ['type' => 'warning', 'message' => 'Your session expired due to inactivity. Please sign in again.'];
        }
    }
    if (!empty($_SESSION['user_id'])) {
        $_SESSION['bp_last_activity'] = time();
    }
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

function bp_env(): array {
    static $env = null;
    if ($env === null) {
        $path = __DIR__ . '/../config/env.php';
        $env = file_exists($path) ? (array) require $path : [];
    }
    return $env;
}

function bp_e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bp_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function bp_verify_csrf(?string $token = null): bool {
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function bp_destroy_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function bp_user_exists_in_db(mysqli $conn, int $userId): bool {
    $st = @$conn->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    if (!$st) {
        return true; // Avoid locking out on transient prepare issue
    }
    $st->bind_param('i', $userId);
    $st->execute();
    $exists = (bool)$st->get_result()->fetch_assoc();
    $st->close();
    return $exists;
}

function bp_require_auth_page(?mysqli $conn = null): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    if ($conn && !bp_user_exists_in_db($conn, (int)$_SESSION['user_id'])) {
        bp_destroy_session();
        header('Location: login.php?reason=session_invalid');
        exit;
    }
}

function bp_json(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function bp_require_auth_api(?mysqli $conn = null): int {
    if (empty($_SESSION['user_id'])) {
        bp_json(['status' => 'error', 'message' => 'Authentication required. Please sign in.'], 401);
    }
    $userId = (int)$_SESSION['user_id'];
    if ($conn && !bp_user_exists_in_db($conn, $userId)) {
        bp_destroy_session();
        bp_json([
            'status' => 'error',
            'message' => 'Your session is no longer valid. Please sign in again.',
        ], 401);
    }
    return $userId;
}

function bp_flash_set(string $type, string $message): void {
    $_SESSION['bp_flash'] = ['type' => $type, 'message' => $message];
}

function bp_flash_get(): ?array {
    if (!empty($_SESSION['bp_flash'])) {
        $flash = $_SESSION['bp_flash'];
        unset($_SESSION['bp_flash']);
        return $flash;
    }
    return null;
}

function bp_table_exists(mysqli $conn, string $table): bool {
    $safe = $conn->real_escape_string($table);
    $res = @$conn->query("SHOW TABLES LIKE '$safe'");
    return ($res && $res->num_rows > 0);
}

function bp_current_user(mysqli $conn, int $userId): array {
    $defaults = [
        'id' => $userId,
        'username' => $_SESSION['username'] ?? 'User',
        'full_name' => null,
        'email' => null,
        'email_verified_at' => null,
        'age' => null,
        'sex' => null,
        'activity_level' => 'moderate',
        'preferred_units' => 'metric',
        'preferred_theme' => 'dark',
        'is_pregnant_or_postpartum' => 0,
        'medical_notes_flag' => 0,
        'onboarding_completed_at' => null,
        'terms_accepted_at' => null,
        'last_login_at' => null,
        'created_at' => null,
    ];
    $stmt = @$conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return $defaults;
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if (!$row) {
        return $defaults;
    }
    unset($row['password']);
    return array_merge($defaults, $row);
}

function bp_check_rate_limit(mysqli $conn, int $userId, string $endpoint, ?int $maxRequests = null, int $windowMinutes = 10): bool {
    $env = bp_env();
    $limit = $maxRequests ?? (int)($env['AI_RATE_LIMIT'] ?? 15);
    if ($limit <= 0) {
        return true;
    }

    if (bp_table_exists($conn, 'api_rate_limits')) {
        $del = @$conn->prepare("DELETE FROM api_rate_limits WHERE requested_at < (NOW() - INTERVAL 1 DAY)");
        if ($del) {
            $del->execute();
            $del->close();
        }
        $stmt = @$conn->prepare(
            "SELECT COUNT(*) AS cnt FROM api_rate_limits
             WHERE user_id = ? AND endpoint = ? AND requested_at >= (NOW() - INTERVAL ? MINUTE)"
        );
        if ($stmt) {
            $stmt->bind_param('isi', $userId, $endpoint, $windowMinutes);
            $stmt->execute();
            $cnt = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
            if ($cnt >= $limit) {
                return false;
            }
            $ins = @$conn->prepare("INSERT INTO api_rate_limits (user_id, endpoint) VALUES (?, ?)");
            if ($ins) {
                $ins->bind_param('is', $userId, $endpoint);
                $ins->execute();
                $ins->close();
            }
            return true;
        }
    }

    $now = time();
    $cutoff = $now - ($windowMinutes * 60);
    $bucket = array_values(array_filter($_SESSION['bp_rl'][$endpoint] ?? [], static fn($ts) => $ts >= $cutoff));
    if (count($bucket) >= $limit) {
        $_SESSION['bp_rl'][$endpoint] = $bucket;
        return false;
    }
    $bucket[] = $now;
    $_SESSION['bp_rl'][$endpoint] = $bucket;
    return true;
}

function bp_latest_assessment(mysqli $conn, int $userId): ?array {
    $all = bp_all_assessments($conn, $userId, 1);
    return $all[0] ?? null;
}

function bp_all_assessments(mysqli $conn, int $userId, int $limit = 100): array {
    $rows = [];
    if (bp_table_exists($conn, 'health_assessments')) {
        $stmt = @$conn->prepare(
            "SELECT id, height_cm, weight_kg, age, sex, waist_cm, hip_cm, activity_level,
                    bmi_score, bmi_category, bmr_kcal, tdee_kcal, whr_ratio, whr_risk,
                    healthy_weight_min_kg, healthy_weight_max_kg, ai_suggestion,
                    recorded_date, 'assessment' AS record_type, created_at
             FROM health_assessments
             WHERE user_id = ?
             ORDER BY COALESCE(recorded_date, DATE(created_at)) DESC, created_at DESC, id DESC
             LIMIT ?"
        );
        if (!$stmt) {
            // Backward compatibility if recorded_date column isn't migrated yet
            $stmt = @$conn->prepare(
                "SELECT id, height_cm, weight_kg, age, sex, waist_cm, hip_cm, activity_level,
                        bmi_score, bmi_category, bmr_kcal, tdee_kcal, whr_ratio, whr_risk,
                        healthy_weight_min_kg, healthy_weight_max_kg, ai_suggestion,
                        NULL AS recorded_date, 'assessment' AS record_type, created_at
                 FROM health_assessments WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?"
            );
        }
        if ($stmt) {
            $stmt->bind_param('ii', $userId, $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
            $stmt->close();
        }
    }
    if (bp_table_exists($conn, 'bmi_records')) {
        $stmt = @$conn->prepare(
            "SELECT id, height_cm, weight_kg, bmi_score, ai_suggestion, 'legacy' AS record_type, created_at
             FROM bmi_records WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?"
        );
        if ($stmt) {
            $stmt->bind_param('ii', $userId, $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $r['recorded_date'] = null;
                $r['age'] = null;
                $r['sex'] = null;
                $r['waist_cm'] = null;
                $r['hip_cm'] = null;
                $r['activity_level'] = null;
                $r['bmi_category'] = function_exists('bp_bmi_category') ? bp_bmi_category((float)$r['bmi_score']) : '';
                $r['bmr_kcal'] = null;
                $r['tdee_kcal'] = null;
                $r['whr_ratio'] = null;
                $r['whr_risk'] = null;
                $r['healthy_weight_min_kg'] = null;
                $r['healthy_weight_max_kg'] = null;
                $rows[] = $r;
            }
            $stmt->close();
        }
    }
    usort($rows, static function ($a, $b) {
        $da = $a['recorded_date'] ?: substr((string)$a['created_at'], 0, 10);
        $db = $b['recorded_date'] ?: substr((string)$b['created_at'], 0, 10);
        $cmp = strcmp($db, $da);
        return $cmp !== 0 ? $cmp : strcmp((string)$b['created_at'], (string)$a['created_at']);
    });
    return array_slice($rows, 0, $limit);
}

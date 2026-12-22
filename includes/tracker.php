<?php
// includes/tracker.php — Privacy-conscious analytics & PII-scrubbed error tracking

function bp_scrub_sensitive(string $text): string {
    // Redact emails, API keys, bearer tokens, URL query secrets, and common PII/PHI field values
    $patterns = [
        '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/' => '[email]',
        '/AIza[0-9A-Za-z\-_]{20,}/' => '[redacted-key]',
        '/Bearer\s+[A-Za-z0-9\-._~+\/=]+/i' => 'Bearer [redacted]',
        '/([?&](?:key|token|password|secret|api_key)=)[^&\s]+/i' => '$1[redacted]',
        '/(password|passwd|pwd|token|secret|api_key|authorization|cookie)\s*[:=]\s*[\'"]?[^\s,\'";&}]+/i' => '$1=[redacted]',
    ];
    return (string)preg_replace(array_keys($patterns), array_values($patterns), $text);
}

function bp_report_sentry(string $message, string $file, int $line, string $level = 'error'): void {
    $env = function_exists('bp_env') ? bp_env() : [];
    $dsn = trim((string)($env['SENTRY_DSN'] ?? (getenv('SENTRY_DSN') ?: '')));
    if ($dsn === '' || !function_exists('curl_init')) {
        return;
    }
    $parts = parse_url($dsn);
    if (!$parts || empty($parts['host']) || empty($parts['user']) || empty($parts['path'])) {
        return;
    }
    $projectId = ltrim($parts['path'], '/');
    $scheme = $parts['scheme'] ?? 'https';
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    $endpoint = "{$scheme}://{$parts['host']}{$port}/api/{$projectId}/store/";

    $event = [
        'event_id'    => bin2hex(random_bytes(16)),
        'timestamp'   => gmdate('Y-m-d\TH:i:s\Z'),
        'platform'    => 'php',
        'level'       => $level,
        'environment' => $env['APP_ENV'] ?? (getenv('APP_ENV') ?: 'production'),
        'message'     => bp_scrub_sensitive($message),
        'exception'   => [
            'values' => [[
                'type'  => $level,
                'value' => bp_scrub_sensitive($message),
                'stacktrace' => [
                    'frames' => [[
                        'filename' => basename($file),
                        'lineno'   => $line,
                    ]],
                ],
            ]],
        ],
    ];

    $authHeader = 'X-Sentry-Auth: Sentry sentry_version=7, sentry_key=' . $parts['user'] . ', sentry_client=biopulse-php/1.0';
    $ch = @curl_init($endpoint);
    if (!$ch) return;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', $authHeader],
        CURLOPT_POSTFIELDS     => json_encode($event),
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => 3,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    @curl_exec($ch);
    @curl_close($ch);
}

function bp_register_error_handlers(): void {
    static $registered = false;
    if ($registered) return;
    $registered = true;

    ini_set('display_errors', '0');
    ini_set('log_errors', '1');

    set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline): bool {
        if (!(error_reporting() & $errno)) {
            return false;
        }
        $safe = bp_scrub_sensitive($errstr);
        error_log('[BioPulse PHP ' . $errno . '] ' . $safe . ' in ' . basename($errfile) . ':' . $errline);
        if (in_array($errno, [E_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
            bp_report_sentry($safe, $errfile, $errline, 'error');
        }
        return true;
    });

    set_exception_handler(static function (Throwable $ex): void {
        $safe = bp_scrub_sensitive($ex->getMessage());
        error_log('[BioPulse Uncaught] ' . get_class($ex) . ': ' . $safe . ' in ' . basename($ex->getFile()) . ':' . $ex->getLine());
        bp_report_sentry(get_class($ex) . ': ' . $safe, $ex->getFile(), $ex->getLine(), 'fatal');

        if (!headers_sent()) {
            $isApi = strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false;
            if ($isApi) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'error', 'message' => 'An unexpected server error occurred. Please try again.']);
                exit;
            }
            $errPage = __DIR__ . '/../error.php';
            if (file_exists($errPage)) {
                $bpErrorCode = 500;
                require $errPage;
                exit;
            }
            http_response_code(500);
        }
        echo 'Something went wrong. Please try again later.';
        exit;
    });
}

/**
 * Privacy-safe analytics logger.
 * Strictly allow-lists event names and non-PHI metadata keys.
 * NEVER records passwords, tokens, emails, names, measurements, or Gemini prompts.
 */
function bp_track_event(?mysqli $conn, string $event, array $meta = []): void {
    $allowedEvents = [
        'page_view',
        'user_registered',
        'user_logged_in',
        'email_verified',
        'verification_resent',
        'password_reset_requested',
        'password_reset_completed',
        'password_changed',
        'assessment_saved',
        'assessment_deleted',
        'meal_plan_generated',
        'meal_plan_deleted',
        'pdf_downloaded',
        'onboarding_completed',
        'onboarding_skipped',
        'account_deleted',
        'client_js_error',
    ];
    if (!in_array($event, $allowedEvents, true)) {
        return;
    }

    $allowedMetaKeys = ['page', 'units', 'goal', 'has_whr', 'diet', 'cuisine', 'source', 'status_code'];
    $cleanMeta = [];
    foreach ($allowedMetaKeys as $k) {
        if (array_key_exists($k, $meta)) {
            $val = $meta[$k];
            if (is_bool($val) || is_int($val)) {
                $cleanMeta[$k] = $val;
            } elseif (is_string($val)) {
                $cleanMeta[$k] = substr(preg_replace('/[^a-zA-Z0-9_\-\/\.]/', '', $val), 0, 48);
            }
        }
    }

    if (!$conn || !function_exists('bp_table_exists') || !bp_table_exists($conn, 'analytics_events')) {
        return;
    }
    $metaJson = !empty($cleanMeta) ? json_encode($cleanMeta) : null;
    $st = @$conn->prepare("INSERT INTO analytics_events (event_name, meta_json) VALUES (?, ?)");
    if ($st) {
        $st->bind_param('ss', $event, $metaJson);
        @$st->execute();
        $st->close();
    }
}

function bp_analytics_config(): array {
    $env = function_exists('bp_env') ? bp_env() : [];
    $provider = strtolower(trim((string)($env['ANALYTICS_PROVIDER'] ?? (getenv('ANALYTICS_PROVIDER') ?: ''))));
    $scriptUrl = trim((string)($env['ANALYTICS_SCRIPT_URL'] ?? (getenv('ANALYTICS_SCRIPT_URL') ?: '')));
    $domain = trim((string)($env['ANALYTICS_DOMAIN'] ?? (getenv('ANALYTICS_DOMAIN') ?: '')));
    $websiteId = trim((string)($env['ANALYTICS_WEBSITE_ID'] ?? (getenv('ANALYTICS_WEBSITE_ID') ?: '')));

    return [
        'provider'   => $provider,
        'script_url' => $scriptUrl,
        'domain'     => $domain,
        'website_id' => $websiteId,
        'enabled'    => ($provider !== '' && $scriptUrl !== '' && filter_var($scriptUrl, FILTER_VALIDATE_URL) !== false),
    ];
}

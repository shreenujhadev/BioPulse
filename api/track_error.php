<?php
// api/track_error.php — Privacy-safe client JS error collector (rate-limited, scrubbed)

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bp_json(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}

$raw = file_get_contents('php://input');
if (strlen((string)$raw) > 2048) {
    bp_json(['status' => 'error', 'message' => 'Payload too large.'], 413);
}

$body = json_decode((string)$raw, true);
if (!is_array($body)) {
    bp_json(['status' => 'error', 'message' => 'Invalid payload.'], 400);
}

// Per-session lightweight throttle (max 10 client error reports per 5 min)
$now = time();
$bucket = array_values(array_filter($_SESSION['bp_err_rl'] ?? [], static fn($ts) => $ts >= ($now - 300)));
if (count($bucket) >= 10) {
    bp_json(['status' => 'ok', 'throttled' => true]);
}
$bucket[] = $now;
$_SESSION['bp_err_rl'] = $bucket;

$msg  = bp_scrub_sensitive(substr((string)($body['message'] ?? 'Unknown JS error'), 0, 260));
$page = substr(preg_replace('/[^a-zA-Z0-9_\-\/\.]/', '', (string)($body['page'] ?? 'unknown')), 0, 48);

error_log('[BioPulse ClientJS] ' . $page . ' :: ' . $msg);
bp_report_sentry('ClientJS: ' . $msg, $page, 0, 'error');
bp_track_event($conn, 'client_js_error', ['page' => $page]);

bp_json(['status' => 'ok']);

<?php
// api/preferences.php — Persists per-user theme (dark/light) & measurement units (metric/imperial)
// Never modifies stored historical health measurements.

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/db.php';

$userId = bp_require_auth_api($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bp_json(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
if (!bp_verify_csrf()) {
    bp_json(['status' => 'error', 'message' => 'Invalid security token. Please refresh the page.'], 403);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = $_POST;
}

$updated = [];

if (isset($body['preferred_theme']) && in_array($body['preferred_theme'], ['dark', 'light'], true)) {
    $theme = $body['preferred_theme'];
    $st = @$conn->prepare("UPDATE users SET preferred_theme = ? WHERE id = ?");
    if ($st) {
        $st->bind_param('si', $theme, $userId);
        if ($st->execute()) {
            $_SESSION['preferred_theme'] = $theme;
            $updated['preferred_theme'] = $theme;
        }
        $st->close();
    } else {
        $_SESSION['preferred_theme'] = $theme;
        $updated['preferred_theme'] = $theme;
    }
}

if (isset($body['preferred_units']) && in_array($body['preferred_units'], ['metric', 'imperial'], true)) {
    $units = $body['preferred_units'];
    $st = @$conn->prepare("UPDATE users SET preferred_units = ? WHERE id = ?");
    if ($st) {
        $st->bind_param('si', $units, $userId);
        if ($st->execute()) {
            $_SESSION['preferred_units'] = $units;
            $updated['preferred_units'] = $units;
        }
        $st->close();
    } else {
        $_SESSION['preferred_units'] = $units;
        $updated['preferred_units'] = $units;
    }
}

if (empty($updated)) {
    bp_json(['status' => 'error', 'message' => 'No valid preference provided.'], 422);
}

bp_json([
    'status' => 'success',
    'preferences' => $updated,
    'message' => 'Preferences saved.',
]);

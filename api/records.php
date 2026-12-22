<?php
// api/records.php — Fetch or delete user-scoped health records

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/health.php';

$userId = bp_require_auth_api($conn);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $limit = max(1, min(200, (int)($_GET['limit'] ?? 100)));
    $records = bp_all_assessments($conn, $userId, $limit);
    bp_json(['status' => 'success', 'records' => $records]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if (!bp_verify_csrf()) {
        bp_json(['status' => 'error', 'message' => 'Invalid security token.'], 403);
    }
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $id = (int)($body['id'] ?? $_GET['id'] ?? 0);
    $type = ($body['record_type'] ?? $_GET['record_type'] ?? 'assessment') === 'legacy' ? 'legacy' : 'assessment';
    if ($id <= 0) {
        bp_json(['status' => 'error', 'message' => 'Invalid record ID.'], 422);
    }

    $table = ($type === 'legacy') ? 'bmi_records' : 'health_assessments';
    if (!bp_table_exists($conn, $table)) {
        bp_json(['status' => 'error', 'message' => 'Record table not found.'], 404);
    }

    $stmt = $conn->prepare("DELETE FROM {$table} WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected > 0) {
        bp_track_event($conn, 'assessment_deleted');
        bp_json(['status' => 'success', 'message' => 'Record deleted.']);
    }
    bp_json(['status' => 'error', 'message' => 'Record not found or access denied.'], 404);
}

bp_json(['status' => 'error', 'message' => 'Method not allowed.'], 405);

<?php
// api/report_pdf.php — Generates and streams a downloadable BioPulse PDF health report

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/health.php';
require_once __DIR__ . '/../includes/pdf_generator.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);
$units = in_array($_GET['units'] ?? '', ['metric', 'imperial'], true)
    ? $_GET['units']
    : ($user['preferred_units'] ?? 'metric');

$history = bp_all_assessments($conn, $userId, 50);
$latest = $history[0] ?? null;

$pdfBytes = bp_build_health_pdf($user, $latest, $history, $units);
$filename = 'BioPulse-Health-Report-' . date('Y-m-d') . '.pdf';

bp_track_event($conn, 'pdf_downloaded', ['units' => $units]);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, must-revalidate');
header('Pragma: no-cache');
echo $pdfBytes;
exit;

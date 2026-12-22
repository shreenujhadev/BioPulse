<?php
// error.php — Branded custom error pages (400, 401, 403, 404, 405, 429, 500, 503)
// Never exposes internal errors, SQL messages, stack traces, or server details.

if (!function_exists('bp_e')) {
    require_once __DIR__ . '/includes/bootstrap.php';
}
if (!function_exists('bp_logo_svg')) {
    require_once __DIR__ . '/includes/layout.php';
}

$allowed = [
    400 => ['Bad Request', 'The request could not be understood. Please check your input and try again.'],
    401 => ['Unauthorized', 'You need to sign in to access this page or resource.'],
    403 => ['Access Denied', 'You do not have permission to view this resource.'],
    404 => ['Page Not Found', 'The page you are looking for does not exist or may have moved.'],
    405 => ['Method Not Allowed', 'That request method is not supported for this page.'],
    429 => ['Too Many Requests', 'You have made too many requests in a short time. Please wait a few minutes and try again.'],
    500 => ['Something Went Wrong', 'An unexpected server error occurred. Our team has been notified via sanitized logs.'],
    503 => ['Service Unavailable', 'BioPulse is temporarily unavailable while maintenance or recovery runs. Please try again shortly.'],
];

$requestedCode = isset($bpErrorCode)
    ? (int)$bpErrorCode
    : (int)($_GET['code'] ?? http_response_code() ?: 404);
$code = array_key_exists($requestedCode, $allowed) ? $requestedCode : 500;
[$title, $desc] = $allowed[$code];

if (!headers_sent()) {
    http_response_code($code);
    header('Cache-Control: no-store');
}
$loggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= (int)$code ?> <?= bp_e($title) ?> — BioPulse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <script>
      if (localStorage.getItem('bp_theme') === 'dark' || localStorage.getItem('theme') === 'dark') {
        document.documentElement.classList.add('dark-mode');
      }
    </script>
</head>
<body>
    <header class="public-nav">
        <a href="/index.php" class="brand"><?= bp_logo_svg() ?><span>BioPulse</span></a>
        <div class="public-nav-actions">
            <button type="button" class="icon-btn theme-toggle-btn" aria-label="Toggle color theme">🌙</button>
        </div>
    </header>

    <main class="auth-wrap">
        <div class="auth-card" style="text-align:center;">
            <div class="error-code-badge"><?= (int)$code ?></div>
            <h1 style="font-size:1.5rem; margin:12px 0 8px;"><?= bp_e($title) ?></h1>
            <p class="muted small mb-3"><?= bp_e($desc) ?></p>
            <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                <?php if ($code === 401): ?>
                    <a href="/login.php" class="btn btn-primary">Sign In</a>
                <?php elseif ($loggedIn): ?>
                    <a href="/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                <?php else: ?>
                    <a href="/index.php" class="btn btn-primary">Back to Home</a>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" onclick="history.back()">Go Back</button>
            </div>
            <div class="legal-inline-links mt-3">
                <a href="/privacy.php">Privacy</a>
                <span>&middot;</span>
                <a href="/terms.php">Terms</a>
                <span>&middot;</span>
                <a href="/disclaimer.php">Health Disclaimer</a>
            </div>
        </div>
    </main>
    <script src="/assets/js/app.js"></script>
</body>
</html>

<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/layout.php';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$tokenFormatOk = (bool)preg_match('/^[a-f0-9]{64}$/', $token);
$tokenActive = false;

if ($tokenFormatOk && bp_table_exists($conn, 'auth_tokens')) {
    $hash = hash('sha256', $token);
    $now = gmdate('Y-m-d H:i:s');
    $st = $conn->prepare("SELECT id FROM auth_tokens WHERE token_hash = ? AND purpose = 'password_reset' AND used_at IS NULL AND expires_at > ? LIMIT 1");
    $st->bind_param('ss', $hash, $now);
    $st->execute();
    $tokenActive = (bool)$st->get_result()->fetch_assoc();
    $st->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif (!$tokenActive) {
        $error = 'This password reset link is invalid, expired, or has already been used.';
    } else {
        $newPw = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $pwErr = bp_validate_password($newPw);
        if ($pwErr !== null) {
            $error = $pwErr;
        } elseif ($newPw !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $uid = bp_consume_auth_token($conn, $token, 'password_reset');
            if ($uid === null) {
                $error = 'This password reset link is invalid, expired, or has already been used.';
            } else {
                $hash = password_hash($newPw, PASSWORD_DEFAULT);
                $up = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $up->bind_param('si', $hash, $uid);
                $up->execute();
                $up->close();

                bp_audit_log($conn, $uid, 'password_reset_completed');
                bp_track_event($conn, 'password_reset_completed');

                bp_destroy_session();
                session_start();
                bp_flash_set('success', 'Your password has been reset successfully. Please sign in with your new password.');
                header('Location: login.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — BioPulse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
      if (localStorage.getItem('bp_theme') === 'dark' || localStorage.getItem('theme') === 'dark') {
        document.documentElement.classList.add('dark-mode');
      }
    </script>
</head>
<body>
    <header class="public-nav">
        <a href="index.php" class="brand"><?= bp_logo_svg() ?><span>BioPulse</span></a>
        <div class="public-nav-actions">
            <button type="button" class="icon-btn theme-toggle-btn" aria-label="Toggle color theme">🌙</button>
        </div>
    </header>

    <main class="auth-wrap">
        <div class="auth-card">
            <h1 style="font-size:1.45rem;">Choose a new password</h1>
            <?php if ($error): ?>
                <div class="alert alert-error" role="alert"><?= bp_e($error) ?></div>
            <?php endif; ?>

            <?php if (!$tokenActive): ?>
                <p class="small muted">This reset link is invalid, expired, or already used. Please request a fresh password reset email.</p>
                <a href="forgot-password.php" class="btn btn-primary btn-block">Request New Reset Link</a>
            <?php else: ?>
                <p class="small muted mb-2">Use at least 8 characters including uppercase, lowercase, and a number.</p>
                <form method="POST" action="reset-password.php" data-loading-form novalidate>
                    <input type="hidden" name="csrf_token" value="<?= bp_e(bp_csrf_token()) ?>">
                    <input type="hidden" name="token" value="<?= bp_e($token) ?>">
                    <div class="form-group">
                        <label class="form-label" for="rp-pw">New Password</label>
                        <input type="password" id="rp-pw" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rp-cnf">Confirm New Password</label>
                        <input type="password" id="rp-cnf" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" data-loading-text="Updating password...">Reset Password</button>
                </form>
            <?php endif; ?>

            <div class="legal-inline-links mt-3">
                <a href="login.php">&larr; Back to Sign In</a>
            </div>
        </div>
    </main>
    <script src="assets/js/app.js"></script>
</body>
</html>

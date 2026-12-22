<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/layout.php';

$msg = '';
$msgType = 'info';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Security token expired. Please refresh and try again.';
        $msgType = 'error';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if ($email === '' || strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Please enter a valid email address.';
            $msgType = 'error';
        } elseif (!bp_smtp_configured()) {
            $msg = 'Password reset emails cannot be sent right now because SMTP email delivery is not configured on this server.';
            $msgType = 'warning';
        } else {
            // Non-enumerating response: always show the same success copy
            $st = $conn->prepare("SELECT id, email FROM users WHERE email = ? LIMIT 1");
            $st->bind_param('s', $email);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();

            if ($row && bp_check_token_send_limit($conn, (int)$row['id'], 'password_reset', 3, 15)) {
                $token = bp_create_auth_token($conn, (int)$row['id'], 'password_reset', 60);
                if ($token !== null) {
                    $resetUrl = bp_base_url() . '/reset-password.php?token=' . urlencode($token);
                    $tpl = bp_email_template(
                        'Reset your BioPulse password',
                        'We received a request to reset the password for your BioPulse account. Click below to choose a new password.',
                        'Reset Password',
                        $resetUrl,
                        'This link expires in 60 minutes and can only be used once. If you did not request a reset, you can safely ignore this email.'
                    );
                    bp_send_mail($row['email'], 'Reset your BioPulse password', $tpl['html'], $tpl['text']);
                    bp_audit_log($conn, (int)$row['id'], 'password_reset_requested');
                    bp_track_event($conn, 'password_reset_requested');
                }
            }
            $msgType = 'success';
            $msg = 'If an account matches that email address, we sent a password reset link. Please check your inbox and spam folder.';
            $email = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — BioPulse</title>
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
            <h1 style="font-size:1.45rem;">Forgot your password?</h1>
            <p class="muted small mb-2">Enter the email address associated with your BioPulse account and we'll send you a secure reset link.</p>

            <?php if ($msg): ?>
                <div class="alert alert-<?= bp_e($msgType) ?>" role="status"><?= bp_e($msg) ?></div>
            <?php endif; ?>

            <form method="POST" action="forgot-password.php" data-loading-form novalidate>
                <input type="hidden" name="csrf_token" value="<?= bp_e(bp_csrf_token()) ?>">
                <div class="form-group">
                    <label class="form-label" for="fp-email">Email Address</label>
                    <input type="email" id="fp-email" name="email" value="<?= bp_e($email) ?>" maxlength="160" autocomplete="email" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block" data-loading-text="Sending reset link...">Send Reset Link</button>
            </form>

            <div class="legal-inline-links mt-3">
                <a href="login.php">&larr; Back to Sign In</a>
            </div>
        </div>
    </main>
    <script src="assets/js/app.js"></script>
</body>
</html>

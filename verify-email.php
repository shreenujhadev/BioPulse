<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/layout.php';

$statusMsg = '';
$statusType = 'info';
$verifiedSuccess = false;

// 1. Token consumption flow: GET /verify-email.php?token=...
if (isset($_GET['token']) && $_GET['token'] !== '') {
    $rawToken = trim((string)$_GET['token']);
    $tokenUserId = bp_consume_auth_token($conn, $rawToken, 'email_verify');
    if ($tokenUserId !== null) {
        $up = $conn->prepare("UPDATE users SET email_verified_at = NOW() WHERE id = ?");
        $up->bind_param('i', $tokenUserId);
        $up->execute();
        $up->close();

        bp_audit_log($conn, $tokenUserId, 'email_verified');
        bp_track_event($conn, 'email_verified');

        $verifiedSuccess = true;
        $statusType = 'success';
        $statusMsg = 'Your email address has been verified! Welcome to BioPulse.';

        if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $tokenUserId) {
            $u = bp_current_user($conn, $tokenUserId);
            if (empty($u['onboarding_completed_at'])) {
                bp_flash_set('success', 'Email verified! Let\'s quickly set up your BioPulse profile.');
                header('Location: onboarding.php');
                exit;
            }
            bp_flash_set('success', 'Email verified successfully!');
            header('Location: dashboard.php');
            exit;
        }
    } else {
        $statusType = 'error';
        $statusMsg = 'This verification link is invalid, expired, or has already been used. Please request a new one below.';
    }
}

// 2. Resend verification email flow (authenticated, CSRF + rate limit)
$user = null;
if (!empty($_SESSION['user_id']) && bp_user_exists_in_db($conn, (int)$_SESSION['user_id'])) {
    $user = bp_current_user($conn, (int)$_SESSION['user_id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend') {
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if (!bp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $statusType = 'error';
        $statusMsg = 'Security token expired. Please refresh and try again.';
    } elseif (!empty($user['email_verified_at'])) {
        $statusType = 'success';
        $statusMsg = 'Your email address is already verified.';
    } elseif (empty($user['email'])) {
        $statusType = 'warning';
        $statusMsg = 'No email address is saved on your account yet. Please add one in Profile & Settings.';
    } elseif (!bp_check_token_send_limit($conn, (int)$user['id'], 'email_verify', 3, 15)) {
        http_response_code(429);
        $statusType = 'error';
        $statusMsg = 'You have requested several verification emails recently. Please wait 15 minutes before trying again.';
    } else {
        $token = bp_create_auth_token($conn, (int)$user['id'], 'email_verify', 1440);
        if ($token !== null) {
            $verifyUrl = bp_base_url() . '/verify-email.php?token=' . urlencode($token);
            $tpl = bp_email_template(
                'Verify your BioPulse email',
                'Click the button below to confirm your email address for BioPulse.',
                'Verify Email Address',
                $verifyUrl,
                'This link expires in 24 hours and can only be used once.'
            );
            $mailRes = bp_send_mail($user['email'], 'Verify your BioPulse email address', $tpl['html'], $tpl['text']);
            bp_track_event($conn, 'verification_resent');
            if ($mailRes['ok']) {
                $statusType = 'success';
                $statusMsg = 'A fresh verification link has been sent to your email address.';
            } elseif (!$mailRes['configured']) {
                $statusType = 'warning';
                $statusMsg = 'SMTP email delivery is not configured on this server yet. Please contact the site administrator to set SMTP_* variables.';
            } else {
                $statusType = 'error';
                $statusMsg = $mailRes['error'] ?? 'Could not send verification email right now.';
            }
        }
    }
}

$flash = bp_flash_get();
if ($flash && $statusMsg === '') {
    $statusType = $flash['type'];
    $statusMsg = $flash['message'];
}

$smtpReady = bp_smtp_configured();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification — BioPulse</title>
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
            <h1 style="font-size:1.45rem;">Email Verification</h1>
            <?php if ($statusMsg): ?>
                <div class="alert alert-<?= bp_e($statusType) ?>" role="status"><?= bp_e($statusMsg) ?></div>
            <?php endif; ?>

            <?php if ($verifiedSuccess): ?>
                <p class="small muted">You can now sign in and complete your quick onboarding.</p>
                <a href="login.php" class="btn btn-primary btn-block">Continue to Sign In</a>
            <?php elseif ($user): ?>
                <p class="small muted">
                    Account email: <strong><?= bp_e($user['email'] ?: 'Not set') ?></strong>
                    <?php if (!empty($user['email_verified_at'])): ?>
                        <span class="badge badge-normal">Verified</span>
                    <?php else: ?>
                        <span class="badge badge-over">Unverified</span>
                    <?php endif; ?>
                </p>

                <?php if (empty($user['email_verified_at'])): ?>
                    <?php if (!$smtpReady): ?>
                        <div class="alert alert-warning small">
                            Outgoing email (SMTP) is not configured in this environment yet. You can continue exploring BioPulse now, and verify your email once SMTP is enabled.
                        </div>
                    <?php else: ?>
                        <p class="small muted">Check your inbox (and spam folder) for the verification link. It expires after 24 hours.</p>
                        <form method="POST" action="verify-email.php?pending=1" data-loading-form>
                            <input type="hidden" name="csrf_token" value="<?= bp_e(bp_csrf_token()) ?>">
                            <input type="hidden" name="action" value="resend">
                            <button type="submit" class="btn btn-primary btn-block mb-2" data-loading-text="Sending...">Resend Verification Email</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>

                <div style="display:flex; gap:10px; flex-wrap:wrap;" class="mt-2">
                    <?php if (!$smtpReady || !empty($user['email_verified_at'])): ?>
                        <a href="<?= empty($user['onboarding_completed_at']) ? 'onboarding.php' : 'dashboard.php' ?>" class="btn btn-primary" style="flex:1;">Continue to BioPulse</a>
                    <?php endif; ?>
                    <a href="profile.php" class="btn btn-secondary">Edit Profile</a>
                    <a href="logout.php" class="btn btn-ghost">Sign Out</a>
                </div>
            <?php else: ?>
                <p class="small muted">Sign in to request a new verification email.</p>
                <a href="login.php" class="btn btn-primary btn-block">Go to Sign In</a>
            <?php endif; ?>
        </div>
    </main>
    <script src="assets/js/app.js"></script>
</body>
</html>

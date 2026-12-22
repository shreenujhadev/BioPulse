<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/layout.php';

if (!empty($_SESSION['user_id']) && bp_user_exists_in_db($conn, (int)$_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$mode = (($_GET['mode'] ?? '') === 'register') ? 'register' : 'login';
$error = '';
$success = '';
$fieldErrors = [];
$old = ['username' => '', 'full_name' => '', 'email' => '', 'login_id' => ''];

$flash = bp_flash_get();
if ($flash) {
    if ($flash['type'] === 'success') $success = $flash['message'];
    else $error = $flash['message'];
}
if (($_GET['reason'] ?? '') === 'session_invalid') {
    $error = 'Your session is no longer valid. Please sign in again.';
} elseif (($_GET['deleted'] ?? '') === '1') {
    $success = 'Your account and associated personal health records have been permanently deleted.';
} elseif (($_GET['logged_out'] ?? '') === '1') {
    $success = 'You have been signed out safely.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? 'login';

        if ($action === 'register') {
            $mode = 'register';
            $username = trim((string)($_POST['username'] ?? ''));
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');
            $accepted = !empty($_POST['accept_terms']);

            $old['username'] = $username;
            $old['full_name'] = $fullName;
            $old['email'] = $email;

            if (strlen($username) < 3 || strlen($username) > 40 || !preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
                $fieldErrors['username'] = 'Use 3–40 characters (letters, numbers, dot, underscore, hyphen).';
            }
            if ($fullName !== '' && strlen($fullName) > 100) {
                $fieldErrors['full_name'] = 'Full name must be 100 characters or fewer.';
            }
            if ($email === '' || strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $fieldErrors['email'] = 'Please enter a valid email address (used for verification and password resets).';
            }
            $pwErr = bp_validate_password($password);
            if ($pwErr !== null) {
                $fieldErrors['password'] = $pwErr;
            }
            if ($password !== $confirm) {
                $fieldErrors['confirm_password'] = 'Passwords do not match.';
            }
            if (!$accepted) {
                $fieldErrors['accept_terms'] = 'Please confirm you accept the Terms of Service, Privacy Policy, and Health Disclaimer.';
            }

            if (empty($fieldErrors)) {
                // Check registration rate limit by IP hash
                $lockSec = bp_login_lock_seconds($conn, 'reg:' . bp_client_ip_hash(), 15);
                if ($lockSec !== null) {
                    $error = 'Too many attempts. Please wait a few minutes before creating another account.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $nameVal = $fullName !== '' ? $fullName : null;
                    $nowTerms = gmdate('Y-m-d H:i:s');

                    $stmt = @$conn->prepare(
                        "INSERT INTO users (username, full_name, email, terms_accepted_at, password) VALUES (?, ?, ?, ?, ?)"
                    );
                    if ($stmt) {
                        $stmt->bind_param('sssss', $username, $nameVal, $email, $nowTerms, $hash);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO users (username, full_name, email, password) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param('ssss', $username, $nameVal, $email, $hash);
                    }

                    if ($stmt->execute()) {
                        $newUserId = (int)$stmt->insert_id;
                        $stmt->close();

                        bp_audit_log($conn, $newUserId, 'user_registered');
                        bp_track_event($conn, 'user_registered');

                        // Create single-use 24h email verification token & attempt delivery
                        $token = bp_create_auth_token($conn, $newUserId, 'email_verify', 1440);
                        if ($token !== null) {
                            $verifyUrl = bp_base_url() . '/verify-email.php?token=' . urlencode($token);
                            $tpl = bp_email_template(
                                'Verify your BioPulse email',
                                'Welcome to BioPulse! Please confirm your email address to verify your account and enable password recovery.',
                                'Verify Email Address',
                                $verifyUrl,
                                'This link expires in 24 hours and can only be used once. If you did not create a BioPulse account, you can ignore this email.'
                            );
                            $mailRes = bp_send_mail($email, 'Verify your BioPulse email address', $tpl['html'], $tpl['text']);
                            if ($mailRes['ok']) {
                                bp_flash_set('success', 'Account created! We sent a verification link to your email address.');
                            } elseif (!$mailRes['configured']) {
                                bp_flash_set('warning', 'Account created! Email delivery is not configured on this server yet, so verification emails cannot be sent until SMTP settings are added.');
                            } else {
                                bp_flash_set('warning', 'Account created, but we could not deliver the verification email right now. Use Resend below once ready.');
                            }
                        } else {
                            bp_flash_set('success', 'Account created! Please verify your email address.');
                        }

                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $newUserId;
                        $_SESSION['username'] = $username;
                        $_SESSION['preferred_units'] = 'metric';
                        $_SESSION['bp_last_activity'] = time();
                        header('Location: verify-email.php?pending=1');
                        exit;
                    } else {
                        $errCode = $stmt->errno;
                        $stmt->close();
                        if ($errCode === 1062) {
                            $error = 'An account with that username or email already exists.';
                        } else {
                            $error = 'Registration failed. Please try again.';
                        }
                    }
                }
            } else {
                $error = 'Please fix the highlighted fields below.';
            }
        } else {
            $mode = 'login';
            $loginId = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $old['login_id'] = $loginId;

            if ($loginId === '') $fieldErrors['login_username'] = 'Please enter your username or email.';
            if ($password === '') $fieldErrors['login_password'] = 'Please enter your password.';

            if (empty($fieldErrors)) {
                $lockSec = bp_login_lock_seconds($conn, $loginId);
                if ($lockSec !== null) {
                    $mins = (int)ceil($lockSec / 60);
                    http_response_code(429);
                    $error = "Too many failed sign-in attempts. Please wait about {$mins} minute(s) and try again.";
                    bp_audit_log($conn, null, 'login_throttled');
                } else {
                    $stmt = $conn->prepare("SELECT id, username, email, email_verified_at, onboarding_completed_at, password FROM users WHERE username = ? OR email = ? LIMIT 1");
                    if (!$stmt) {
                        $stmt = $conn->prepare("SELECT id, username, email, password FROM users WHERE username = ? OR email = ? LIMIT 1");
                    }
                    $stmt->bind_param('ss', $loginId, $loginId);
                    $stmt->execute();
                    $row = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($row && password_verify($password, $row['password'])) {
                        bp_record_login_attempt($conn, $loginId, true);
                        $uid = (int)$row['id'];
                        if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                            $rehash = password_hash($password, PASSWORD_DEFAULT);
                            $rh = @$conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                            if ($rh) {
                                $rh->bind_param('si', $rehash, $uid);
                                $rh->execute();
                                $rh->close();
                            }
                        }
                        $ll = @$conn->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?");
                        if ($ll) {
                            $ll->bind_param('i', $uid);
                            $ll->execute();
                            $ll->close();
                        }

                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $uid;
                        $_SESSION['username'] = $row['username'];
                        $_SESSION['bp_last_activity'] = time();
                        $profile = bp_current_user($conn, $uid);
                        $_SESSION['preferred_units'] = $profile['preferred_units'] ?? 'metric';

                        bp_audit_log($conn, $uid, 'user_logged_in');
                        bp_track_event($conn, 'user_logged_in');

                        // If SMTP is configured and email is unverified, prompt verification first
                        if (!empty($row['email']) && empty($row['email_verified_at']) && bp_smtp_configured()) {
                            header('Location: verify-email.php?pending=1');
                            exit;
                        }
                        // First-time user onboarding
                        if (array_key_exists('onboarding_completed_at', $row) && empty($row['onboarding_completed_at'])) {
                            header('Location: onboarding.php');
                            exit;
                        }
                        header('Location: dashboard.php');
                        exit;
                    } else {
                        bp_record_login_attempt($conn, $loginId, false);
                        bp_audit_log($conn, null, 'login_failed');
                        $error = 'Invalid username/email or password.';
                    }
                }
            }
        }
    }
}
$csrf = bp_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $mode === 'register' ? 'Create Account' : 'Sign In' ?> — BioPulse</title>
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
            <h1 style="font-size:1.45rem;" id="auth-heading"><?= $mode === 'register' ? 'Create your BioPulse account' : 'Welcome back to BioPulse' ?></h1>
            <p class="muted small mb-2">Private, secure access to your personal health assessments and meal plans.</p>

            <div class="tabs" role="tablist">
                <button type="button" class="tab-btn <?= $mode === 'login' ? 'active' : '' ?>" data-tab="login">Sign In</button>
                <button type="button" class="tab-btn <?= $mode === 'register' ? 'active' : '' ?>" data-tab="register">Create Account</button>
            </div>

            <?php if ($error): ?><div class="alert alert-error" role="alert"><?= bp_e($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success" role="status"><?= bp_e($success) ?></div><?php endif; ?>

            <form method="POST" action="login.php" id="form-login" class="<?= $mode === 'login' ? '' : 'hidden' ?>" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= bp_e($csrf) ?>">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label class="form-label" for="login-username">Username or Email</label>
                    <input type="text" id="login-username" name="username" value="<?= bp_e($old['login_id']) ?>" autocomplete="username" maxlength="160" required class="<?= isset($fieldErrors['login_username']) ? 'input-error' : '' ?>">
                    <?php if (isset($fieldErrors['login_username'])): ?><div class="field-error"><?= bp_e($fieldErrors['login_username']) ?></div><?php endif; ?>
                </div>
                <div class="form-group">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <label class="form-label mb-0" for="login-password">Password</label>
                        <a href="forgot-password.php" class="tiny">Forgot password?</a>
                    </div>
                    <input type="password" id="login-password" name="password" autocomplete="current-password" maxlength="72" required class="<?= isset($fieldErrors['login_password']) ? 'input-error' : '' ?>">
                    <?php if (isset($fieldErrors['login_password'])): ?><div class="field-error"><?= bp_e($fieldErrors['login_password']) ?></div><?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-1" data-loading-text="Signing in...">Sign In</button>
            </form>

            <form method="POST" action="login.php?mode=register" id="form-register" class="<?= $mode === 'register' ? '' : 'hidden' ?>" data-loading-form novalidate>
                <input type="hidden" name="csrf_token" value="<?= bp_e($csrf) ?>">
                <input type="hidden" name="action" value="register">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="reg-username">Username *</label>
                        <input type="text" id="reg-username" name="username" value="<?= bp_e($old['username']) ?>" minlength="3" maxlength="40" autocomplete="username" required class="<?= isset($fieldErrors['username']) ? 'input-error' : '' ?>">
                        <?php if (isset($fieldErrors['username'])): ?><div class="field-error"><?= bp_e($fieldErrors['username']) ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="reg-name">Full Name (optional)</label>
                        <input type="text" id="reg-name" name="full_name" value="<?= bp_e($old['full_name']) ?>" maxlength="100" autocomplete="name" class="<?= isset($fieldErrors['full_name']) ? 'input-error' : '' ?>">
                        <?php if (isset($fieldErrors['full_name'])): ?><div class="field-error"><?= bp_e($fieldErrors['full_name']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-email">Email Address *</label>
                    <input type="email" id="reg-email" name="email" value="<?= bp_e($old['email']) ?>" maxlength="160" autocomplete="email" required class="<?= isset($fieldErrors['email']) ? 'input-error' : '' ?>">
                    <?php if (isset($fieldErrors['email'])): ?><div class="field-error"><?= bp_e($fieldErrors['email']) ?></div><?php endif; ?>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="reg-password">Password *</label>
                        <input type="password" id="reg-password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required class="<?= isset($fieldErrors['password']) ? 'input-error' : '' ?>">
                        <?php if (isset($fieldErrors['password'])): ?><div class="field-error"><?= bp_e($fieldErrors['password']) ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="reg-confirm">Confirm Password *</label>
                        <input type="password" id="reg-confirm" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required class="<?= isset($fieldErrors['confirm_password']) ? 'input-error' : '' ?>">
                        <?php if (isset($fieldErrors['confirm_password'])): ?><div class="field-error"><?= bp_e($fieldErrors['confirm_password']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="pw-strength-wrap mb-2" id="pw-strength-wrap">
                    <div class="pw-strength-bar"><span id="pw-strength-fill"></span></div>
                    <div class="tiny muted" id="pw-strength-hint">Use 8+ chars with uppercase, lowercase, and a number.</div>
                </div>
                <label class="checkbox-row mb-2">
                    <input type="checkbox" name="accept_terms" value="1" required>
                    <span class="tiny">I agree to the <a href="terms.php" target="_blank">Terms</a>, <a href="privacy.php" target="_blank">Privacy Policy</a>, and <a href="disclaimer.php" target="_blank">Health Disclaimer</a>.</span>
                </label>
                <?php if (isset($fieldErrors['accept_terms'])): ?><div class="field-error mb-2"><?= bp_e($fieldErrors['accept_terms']) ?></div><?php endif; ?>
                <button type="submit" class="btn btn-primary btn-block mt-1" data-loading-text="Creating account...">Create Account</button>
            </form>

            <div class="legal-inline-links mt-3">
                <a href="privacy.php">Privacy Policy</a>
                <span>&middot;</span>
                <a href="terms.php">Terms of Service</a>
                <span>&middot;</span>
                <a href="disclaimer.php">Health Disclaimer</a>
            </div>
        </div>
    </main>

    <script src="assets/js/app.js"></script>
    <script>
      document.querySelectorAll('[data-tab]').forEach(btn => {
        btn.addEventListener('click', () => {
          const tab = btn.getAttribute('data-tab');
          document.querySelectorAll('[data-tab]').forEach(b => b.classList.toggle('active', b === btn));
          document.getElementById('form-login').classList.toggle('hidden', tab !== 'login');
          document.getElementById('form-register').classList.toggle('hidden', tab !== 'register');
          document.getElementById('auth-heading').textContent = tab === 'register'
            ? 'Create your BioPulse account' : 'Welcome back to BioPulse';
        });
      });

      const pwInput = document.getElementById('reg-password');
      const pwFill = document.getElementById('pw-strength-fill');
      const pwHint = document.getElementById('pw-strength-hint');
      if (pwInput && pwFill && pwHint) {
        pwInput.addEventListener('input', () => {
          const v = pwInput.value;
          let score = 0;
          if (v.length >= 8) score++;
          if (/[A-Z]/.test(v)) score++;
          if (/[a-z]/.test(v)) score++;
          if (/[0-9]/.test(v)) score++;
          if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
          const pct = Math.min(100, score * 20);
          pwFill.style.width = pct + '%';
          pwFill.className = score <= 2 ? 'weak' : (score <= 3 ? 'fair' : 'strong');
          pwHint.textContent = score <= 2
            ? 'Weak — add uppercase, lowercase, and a number (8+ chars).'
            : (score <= 3 ? 'Fair — add a number, uppercase, or extra length.' : 'Strong password.');
        });
      }
    </script>
</body>
</html>

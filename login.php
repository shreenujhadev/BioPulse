<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$mode = (($_GET['mode'] ?? '') === 'register') ? 'register' : 'login';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? 'login';
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($action === 'register') {
            $mode = 'register';
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $confirm = (string)($_POST['confirm_password'] ?? '');

            if (strlen($username) < 3 || strlen($username) > 40 || !preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
                $error = 'Username must be 3–40 characters (letters, numbers, dot, underscore, hyphen).';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters long.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $emailVal = $email !== '' ? $email : null;
                $nameVal = $fullName !== '' ? $fullName : null;

                $stmt = @$conn->prepare("INSERT INTO users (username, full_name, email, password) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('ssss', $username, $nameVal, $emailVal, $hash);
                } else {
                    $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
                    $stmt->bind_param('ss', $username, $hash);
                }

                if ($stmt->execute()) {
                    $stmt->close();
                    $success = 'Account created successfully! Please sign in.';
                    $mode = 'login';
                } else {
                    $errCode = $stmt->errno;
                    $stmt->close();
                    $error = ($errCode === 1062)
                        ? 'That username or email is already registered.'
                        : 'Registration failed. Please try again.';
                }
            }
        } else {
            $mode = 'login';
            if ($username === '' || $password === '') {
                $error = 'Please enter both username and password.';
            } else {
                $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($row && password_verify($password, $row['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$row['id'];
                    $_SESSION['username'] = $row['username'];
                    $profile = bp_current_user($conn, (int)$row['id']);
                    $_SESSION['preferred_units'] = $profile['preferred_units'] ?? 'metric';
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = 'Invalid username or password.';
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

            <form method="POST" action="login.php" id="form-login" class="<?= $mode === 'login' ? '' : 'hidden' ?>">
                <input type="hidden" name="csrf_token" value="<?= bp_e($csrf) ?>">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label class="form-label" for="login-username">Username</label>
                    <input type="text" id="login-username" name="username" autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="login-password">Password</label>
                    <input type="password" id="login-password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-1">Sign In</button>
            </form>

            <form method="POST" action="login.php?mode=register" id="form-register" class="<?= $mode === 'register' ? '' : 'hidden' ?>">
                <input type="hidden" name="csrf_token" value="<?= bp_e($csrf) ?>">
                <input type="hidden" name="action" value="register">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="reg-username">Username *</label>
                        <input type="text" id="reg-username" name="username" minlength="3" maxlength="40" autocomplete="username" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="reg-name">Full Name</label>
                        <input type="text" id="reg-name" name="full_name" maxlength="100" autocomplete="name">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-email">Email (optional)</label>
                    <input type="email" id="reg-email" name="email" maxlength="160" autocomplete="email">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="reg-password">Password *</label>
                        <input type="password" id="reg-password" name="password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="reg-confirm">Confirm Password *</label>
                        <input type="password" id="reg-confirm" name="confirm_password" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block mt-1">Create Account</button>
            </form>

            <p class="tiny muted mt-2 mb-0">By continuing, you acknowledge BioPulse provides informational wellness estimates and does not offer medical diagnoses.</p>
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
    </script>
</body>
</html>

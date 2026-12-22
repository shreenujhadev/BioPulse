<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$loggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy — BioPulse</title>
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
            <a href="<?= $loggedIn ? 'dashboard.php' : 'login.php' ?>" class="btn btn-secondary btn-sm"><?= $loggedIn ? 'Dashboard' : 'Sign In' ?></a>
        </div>
    </header>

    <main class="legal-doc">
        <div class="panel">
            <h1>Privacy Policy</h1>
            <p class="tiny muted mb-3">Last updated: <?= bp_e(date('F j, Y')) ?> &middot; [OWNER TO CONFIRM: Legal entity name &amp; jurisdiction]</p>

            <h2>1. Information We Collect</h2>
            <p>When you create and use a BioPulse account, we store only what is needed to power the features you use:</p>
            <ul>
                <li><strong>Account details:</strong> username, optional full name, email address, bcrypt password hash, email verification status, onboarding completion date, and last login timestamp.</li>
                <li><strong>Optional profile context:</strong> age, sex (for Mifflin-St Jeor BMR and adult WHR bands), activity level, preferred measurement units (metric/imperial), and safety flags (pregnancy/postpartum or medical notes indicator).</li>
                <li><strong>Health assessments:</strong> weight, height, optional waist and hip measurements, assessment date, calculated BMI/BMR/TDEE/WHR estimates, healthy weight reference range, and general wellness notes.</li>
                <li><strong>Meal planner inputs &amp; saved plans:</strong> goal, dietary preference, cuisine preference, optional food allergies/restrictions, budget preference, calorie reference target, and generated 7-day sample plans.</li>
                <li><strong>Security records:</strong> SHA-256 hashed verification/reset tokens (never stored in plain text), hashed IP addresses for login throttling and non-sensitive audit logs (e.g. password changed, account deleted), and API rate-limit timestamps.</li>
            </ul>

            <h2>2. How We Use Your Data</h2>
            <p>We use your data exclusively to authenticate your account, calculate wellness estimates, display your personal health history and charts, generate downloadable PDF reports on demand, create sample meal plans, send verification and password-reset emails, and protect the service against abuse.</p>

            <h2>3. Third-Party Processing (Google Gemini &amp; Email/SMTP)</h2>
            <ul>
                <li><strong>Google Gemini API (AI Meal Planner):</strong> When you explicitly click <em>Generate 7-Day Sample Plan</em>, BioPulse sends your selected goal, diet, cuisine, budget, allergy/restriction text, and approximate calorie reference target to Google's Gemini API from the backend server. Your username, email address, and password are <strong>not</strong> sent to Gemini. Review Google's privacy terms before entering sensitive medical details in the allergies field.</li>
                <li><strong>SMTP Email Delivery:</strong> When SMTP is configured by the operator, your email address and single-use verification or password-reset links are transmitted through the configured SMTP provider solely to deliver transactional account emails.</li>
                <li><strong>Hosting Infrastructure:</strong> BioPulse runs on PHP and MySQL hosting infrastructure (such as Railway) where database storage is persisted on a dedicated volume.</li>
            </ul>

            <h2>4. Privacy-Conscious Analytics &amp; Error Tracking</h2>
            <p>BioPulse records anonymized feature-usage counts (such as registrations, logins, assessments saved, PDF downloads, and meal plans generated) without storing passwords, tokens, emails, health measurements, or Gemini prompts in analytics tables.</p>
            <p>Server and client JavaScript errors are scrubbed of email addresses, passwords, tokens, and API keys before being written to server logs (and, if configured by the operator, an optional external error tracker such as Sentry via <code>SENTRY_DSN</code>). Optional third-party analytics (Plausible or Umami) load <strong>only</strong> when explicitly configured by the operator and after you grant consent.</p>

            <h2>5. Data Storage, Security &amp; Retention</h2>
            <ul>
                <li>All health records are strictly scoped by your account's <code>user_id</code> with prepared SQL statements and CSRF protection.</li>
                <li>Verification tokens expire after 24 hours; password-reset tokens expire after 60 minutes. Both are single-use and stored as SHA-256 hashes.</li>
                <li>Login throttling records older than 24 hours are automatically pruned. API rate-limit records older than 24 hours are automatically pruned.</li>
                <li>[OWNER TO CONFIRM: Automated backup retention period — recommended 7–30 days for encrypted backups stored outside public directories.]</li>
            </ul>

            <h2>6. Your Rights &amp; Account Deletion</h2>
            <p>You can export your health report as a PDF at any time, delete individual assessment records or saved meal plans, or permanently delete your entire account from <strong>Profile &amp; Settings</strong> (requires reauthentication with your current password). Deleting your account permanently cascades and removes your user record, health assessments, legacy BMI records, saved meal plans, rate-limit logs, and tokens, and invalidates your active session.</p>
            <p>Anonymized audit markers (without your username, email, or <code>user_id</code>) may remain for abuse prevention.</p>

            <h2>7. Contact</h2>
            <p>For privacy questions or data requests, contact: <strong>[OWNER TO CONFIRM: support/privacy email address]</strong>.</p>
        </div>
        <div class="legal-inline-links mt-3">
            <a href="privacy.php">Privacy Policy</a><span>&middot;</span>
            <a href="terms.php">Terms of Service</a><span>&middot;</span>
            <a href="disclaimer.php">Health Disclaimer</a>
        </div>
    </main>
    <script src="assets/js/app.js"></script>
</body>
</html>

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
    <title>BioPulse — Health &amp; Wellness Platform</title>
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
            <?php if ($loggedIn): ?>
                <a href="dashboard.php" class="btn btn-primary btn-sm">Open Dashboard</a>
                <a href="logout.php" class="btn btn-ghost btn-sm">Sign Out</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-ghost btn-sm">Sign In</a>
                <a href="login.php?mode=register" class="btn btn-primary btn-sm">Get Started</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="hero">
            <div>
                <span class="hero-kicker">Personal Health &amp; Wellness</span>
                <h1>Understand your body metrics with clarity.</h1>
                <p class="lead">BioPulse combines validated health calculators, visual progress tracking, downloadable PDF health reports, and a Gemini-powered 7-day meal planner in one focused workspace.</p>
                <div class="hero-actions">
                    <a href="<?= $loggedIn ? 'dashboard.php' : 'login.php?mode=register' ?>" class="btn btn-primary btn-lg">
                        <?= $loggedIn ? 'Go to Dashboard' : 'Create Free Account' ?>
                    </a>
                    <a href="login.php" class="btn btn-secondary btn-lg">Sign In</a>
                </div>
                <p class="tiny muted mt-2">BioPulse provides informational wellness estimates only and is not a medical diagnostic system.</p>
            </div>

            <div class="hero-preview" aria-label="BioPulse feature overview">
                <div class="panel-header mb-1">
                    <strong>Inside BioPulse</strong>
                    <span class="badge badge-normal">Complete Platform</span>
                </div>
                <div class="preview-row">
                    <div>
                        <div class="tiny muted">Health Calculators</div>
                        <strong>BMI, BMR, TDEE, WHR &amp; Weight Range</strong>
                    </div>
                    <span class="badge badge-info">5 Calculators</span>
                </div>
                <div class="preview-row">
                    <div>
                        <div class="tiny muted">Progress Tracking</div>
                        <strong>Saved History &amp; Trend Charts</strong>
                    </div>
                    <span class="badge badge-neutral">Chart.js</span>
                </div>
                <div class="preview-row">
                    <div>
                        <div class="tiny muted">AI Meal Planner</div>
                        <strong>Structured 7-Day Sample Plans</strong>
                    </div>
                    <span class="badge badge-normal">Gemini AI</span>
                </div>
                <div class="preview-row">
                    <div>
                        <div class="tiny muted">PDF Health Reports</div>
                        <strong>Instant Metric &amp; Imperial Exports</strong>
                    </div>
                    <span class="badge badge-neutral">Downloadable</span>
                </div>
            </div>
        </section>

        <section class="features-band">
            <div class="grid-3">
                <div class="feature-card">
                    <h3>5 Validated Calculators</h3>
                    <p>Compute BMI, Mifflin-St Jeor BMR, TDEE, Waist-to-Hip Ratio, and healthy adult weight reference ranges with age-aware guidance.</p>
                </div>
                <div class="feature-card">
                    <h3>History &amp; Progress Charts</h3>
                    <p>Store assessments securely per user in MySQL and monitor weight and BMI changes with interactive Chart.js visualizations.</p>
                </div>
                <div class="feature-card">
                    <h3>Gemini AI Meal Planner</h3>
                    <p>Generate affordable 7-day sample Indian or international meal plans tailored to your goals, diet preferences, budget, and allergies.</p>
                </div>
            </div>
            <footer class="app-footer">
                <p>&copy; <?= date('Y') ?> BioPulse. Informational health &amp; wellness platform — always consult a qualified healthcare professional for medical advice.</p>
                <p class="footer-meta">
                    <a href="privacy.php">Privacy Policy</a> &middot;
                    <a href="terms.php">Terms of Service</a> &middot;
                    <a href="disclaimer.php">Health Disclaimer</a>
                </p>
            </footer>
        </section>
    </main>

    <script src="assets/js/app.js"></script>
</body>
</html>

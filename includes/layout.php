<?php
// includes/layout.php — Unified BioPulse design-system shell (public & authenticated)

require_once __DIR__ . '/bootstrap.php';

function bp_logo_svg(): string {
    return '<svg class="bp-logo-mark" width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true">'
        . '<rect width="32" height="32" rx="9" fill="currentColor" fill-opacity="0.12"/>'
        . '<path d="M5 17h5l3-7 4 12 3-5h7" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
}

function bp_theme_icons_svg(): string {
    $moon = '<svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>';
    $sun = '<svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>';
    return $moon . $sun;
}

function bp_render_public_start(string $title, string $actionsHtml = '', string $assetPrefix = ''): void {
    ?>
<!DOCTYPE html>
<html lang="en" class="dark-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#101C19" id="bp-theme-color">
    <title><?= bp_e($title) ?> — BioPulse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= bp_e($assetPrefix) ?>assets/css/style.css">
    <script>
      (function(){
        var saved = localStorage.getItem('bp_theme') || localStorage.getItem('theme');
        if (saved === 'light') {
          document.documentElement.classList.remove('dark-mode');
          var m = document.getElementById('bp-theme-color');
          if (m) m.setAttribute('content', '#F6F5EF');
        } else {
          document.documentElement.classList.add('dark-mode');
        }
      })();
    </script>
</head>
<body>
    <header class="public-header">
        <nav class="public-nav" aria-label="Primary">
            <a href="<?= bp_e($assetPrefix) ?>index.php" class="brand"><?= bp_logo_svg() ?><span>BioPulse</span></a>
            <div class="public-nav-actions">
                <button type="button" class="icon-btn theme-toggle-btn" aria-label="Toggle color theme" title="Toggle light/dark mode"><?= bp_theme_icons_svg() ?></button>
                <?= $actionsHtml ?>
            </div>
        </nav>
    </header>
    <?php
}

function bp_render_public_end(string $assetPrefix = ''): void {
    ?>
    <script src="<?= bp_e($assetPrefix) ?>assets/js/app.js"></script>
</body>
</html>
    <?php
}

function bp_render_header(string $title, string $active = 'dashboard', array $options = []): void {
    $csrf = bp_csrf_token();
    $userUnits = $options['units'] ?? ($_SESSION['preferred_units'] ?? 'metric');
    $username = $_SESSION['username'] ?? '';
    $loadChartJs = !empty($options['charts']);
    $navGroups = [
        'Overview' => [
            'dashboard'   => ['Dashboard', 'dashboard.php', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6'],
            'calculators' => ['Health Calculators', 'calculators.php', 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
            'progress'    => ['Progress Tracker', 'progress.php', 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z'],
        ],
        'Wellness' => [
            'meal'        => ['AI Meal Planner', 'meal-planner.php', 'M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z'],
            'reports'     => ['PDF Reports', 'reports.php', 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ],
        'Account' => [
            'profile'     => ['Profile & Settings', 'profile.php', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        ],
    ];
    $flash = bp_flash_get();
    ?>
<!DOCTYPE html>
<html lang="en" class="dark-mode" data-units="<?= bp_e($userUnits) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#101C19" id="bp-theme-color">
    <meta name="csrf-token" content="<?= bp_e($csrf) ?>">
    <title><?= bp_e($title) ?> — BioPulse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if ($loadChartJs): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
    <?php endif; ?>
    <script>
      (function(){
        var saved = localStorage.getItem('bp_theme') || localStorage.getItem('theme');
        if (saved === 'light') {
          document.documentElement.classList.remove('dark-mode');
          var m = document.getElementById('bp-theme-color');
          if (m) m.setAttribute('content', '#F6F5EF');
        } else {
          document.documentElement.classList.add('dark-mode');
        }
        var savedUnits = localStorage.getItem('bp_units');
        if (savedUnits === 'metric' || savedUnits === 'imperial') {
          document.documentElement.setAttribute('data-units', savedUnits);
        }
      })();
    </script>
</head>
<body class="app-body">
<div class="app-shell">
    <aside class="sidebar" id="bp-sidebar" aria-label="Primary Navigation">
        <div class="sidebar-head">
            <a href="dashboard.php" class="brand">
                <?= bp_logo_svg() ?>
                <span>BioPulse</span>
            </a>
            <button type="button" class="icon-btn sidebar-close" id="sidebar-close" aria-label="Close menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($navGroups as $groupLabel => $items): ?>
                <div class="sidebar-section-label"><?= bp_e($groupLabel) ?></div>
                <?php foreach ($items as $key => [$label, $href, $path]): ?>
                <a href="<?= bp_e($href) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="<?= $path ?>"/>
                    </svg>
                    <span><?= bp_e($label) ?></span>
                </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="avatar-dot"><?= bp_e(strtoupper(substr($username ?: 'U', 0, 1))) ?></div>
                <div class="sidebar-user-meta">
                    <div class="sidebar-user-name"><?= bp_e($username) ?></div>
                    <div class="sidebar-user-sub">Personal Account</div>
                </div>
            </div>
            <a href="logout.php" class="btn btn-ghost btn-sm btn-block">Sign Out</a>
        </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn menu-toggle" id="menu-toggle" aria-label="Open navigation">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <span class="topbar-title"><?= bp_e($title) ?></span>
            </div>
            <div class="topbar-right">
                <div class="unit-toggle" role="group" aria-label="Unit system">
                    <button type="button" class="unit-btn" data-unit-set="metric">kg / cm</button>
                    <button type="button" class="unit-btn" data-unit-set="imperial">lb / ft</button>
                </div>
                <button type="button" class="icon-btn theme-toggle-btn" aria-label="Toggle color theme" title="Toggle light/dark mode"><?= bp_theme_icons_svg() ?></button>
            </div>
        </header>

        <main class="page-content">
            <?php if ($flash): ?>
            <div class="alert alert-<?= bp_e($flash['type']) ?>" role="status">
                <?= bp_e($flash['message']) ?>
            </div>
            <?php endif; ?>
    <?php
}

function bp_render_footer(): void {
    $ac = function_exists('bp_analytics_config') ? bp_analytics_config() : ['enabled' => false];
    ?>
            <footer class="app-footer">
                <p><strong>BioPulse</strong> — Informational health &amp; wellness platform. Values shown are general estimates, not clinical diagnoses. Always consult a qualified healthcare professional for medical advice.</p>
                <p class="footer-meta">
                    &copy; <?= date('Y') ?> BioPulse.
                    &middot; <a href="privacy.php">Privacy Policy</a>
                    &middot; <a href="terms.php">Terms of Service</a>
                    &middot; <a href="disclaimer.php">Health Disclaimer</a>
                </p>
            </footer>
        </main>
    </div>
</div>
<div class="toast-container" id="toast-container" aria-live="polite"></div>
<?php if (!empty($ac['enabled'])): ?>
<div class="consent-banner hidden" id="bp-consent-banner" role="dialog" aria-label="Analytics consent">
    <span>Allow privacy-friendly, cookieless usage analytics (no health data or personal info is ever shared)?</span>
    <div style="display:flex; gap:8px; flex-shrink:0;">
        <button type="button" class="btn btn-primary btn-sm" id="bp-consent-accept">Allow</button>
        <button type="button" class="btn btn-ghost btn-sm" id="bp-consent-decline">Decline</button>
    </div>
</div>
<script>
window.BP_ANALYTICS = <?= json_encode([
    'provider' => $ac['provider'],
    'script_url' => $ac['script_url'],
    'domain' => $ac['domain'],
    'website_id' => $ac['website_id'],
], JSON_UNESCAPED_SLASHES) ?>;
</script>
<?php endif; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
    <?php
}

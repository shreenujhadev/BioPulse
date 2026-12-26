<?php
// includes/layout.php — Unified BioPulse shell with profile avatar dropdown & zero-flash theming

require_once __DIR__ . '/bootstrap.php';

function bp_asset_url(string $relativePath, string $assetPrefix = ''): string {
    static $cache = [];
    $clean = ltrim($relativePath, '/');
    if (!isset($cache[$clean])) {
        $fullPath = dirname(__DIR__) . '/' . $clean;
        $hash = is_readable($fullPath) ? substr((string)md5_file($fullPath), 0, 10) : '1';
        $cache[$clean] = $hash;
    }
    return $assetPrefix . $clean . '?v=' . $cache[$clean];
}

function bp_logo_svg(string $assetPrefix = ''): string {
    $darkSrc = bp_e(bp_asset_url('assets/img/biopulse-logo-dark.png', $assetPrefix));
    $lightSrc = bp_e(bp_asset_url('assets/img/biopulse-logo-light.png', $assetPrefix));
    return '<img class="bp-brand-logo bp-logo-dark" src="' . $darkSrc . '" alt="BioPulse" width="146" height="34" decoding="async">'
        . '<img class="bp-brand-logo bp-logo-light" src="' . $lightSrc . '" alt="BioPulse" width="146" height="34" decoding="async">';
}

function bp_user_initials(string $displayName): string {
    $clean = trim(preg_replace('/\s+/', ' ', $displayName));
    if ($clean === '') return 'U';
    $parts = explode(' ', $clean);
    if (count($parts) >= 2) {
        return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
    }
    return strtoupper(mb_substr($clean, 0, min(2, mb_strlen($clean))));
}

function bp_avatar_markup(array $user, string $sizeClass = ''): string {
    $displayName = $user['full_name'] ?: ($user['username'] ?? 'User');
    $avatarUrl = trim((string)($user['avatar_url'] ?? ''));
    if ($avatarUrl !== '' && filter_var($avatarUrl, FILTER_VALIDATE_URL)) {
        return '<span class="bp-avatar ' . bp_e($sizeClass) . '"><img src="' . bp_e($avatarUrl) . '" alt="' . bp_e($displayName) . '"></span>';
    }
    return '<span class="bp-avatar ' . bp_e($sizeClass) . '" aria-hidden="true">' . bp_e(bp_user_initials($displayName)) . '</span>';
}

function bp_public_meta_tags(string $title, string $assetPrefix = ''): void {
    $desc = 'BioPulse is a personal health and wellness platform with validated calculators, private progress tracking, AI meal planning, and downloadable PDF reports.';
    $fullTitle = $title . ' — BioPulse';
    $origin = '';
    if (function_exists('bp_base_url')) {
        $origin = rtrim(bp_base_url(), '/');
    } else {
        $env = function_exists('bp_env') ? bp_env() : [];
        $appUrl = trim((string)($env['APP_URL'] ?? getenv('APP_URL') ?: ''));
        if ($appUrl !== '') {
            $origin = rtrim($appUrl, '/');
        } elseif (!empty($_SERVER['HTTP_HOST'])) {
            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
            $origin = $proto . '://' . $_SERVER['HTTP_HOST'];
        }
    }
    $ogImage = ($origin !== '' ? $origin . '/' : $assetPrefix) . 'assets/img/biopulse-mark.png';
    ?>
    <meta name="application-name" content="BioPulse">
    <meta name="author" content="Shreenu Jha">
    <meta name="description" content="<?= bp_e($desc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="BioPulse">
    <meta property="og:title" content="<?= bp_e($fullTitle) ?>">
    <meta property="og:description" content="<?= bp_e($desc) ?>">
    <meta property="og:image" content="<?= bp_e($ogImage) ?>">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= bp_e($fullTitle) ?>">
    <meta name="twitter:description" content="<?= bp_e($desc) ?>">
    <meta name="twitter:image" content="<?= bp_e($ogImage) ?>">
    <?php
}

function bp_render_ambient(): void {
    ?>
    <div class="bp-scroll-progress" id="bp-scroll-progress" aria-hidden="true"></div>
    <div class="bp-ambient" aria-hidden="true">
        <span class="bp-orb bp-orb-copper"></span>
        <span class="bp-orb bp-orb-patina"></span>
        <span class="bp-orb bp-orb-sage"></span>
        <span class="bp-ambient-grain"></span>
    </div>
    <?php
}

function bp_render_public_start(string $title, string $actionsHtml = '', string $assetPrefix = '', array $options = []): void {
    $sessionTheme = $_SESSION['preferred_theme'] ?? null;
    $defaultClass = ($sessionTheme === 'light') ? '' : 'dark-mode';
    $themeColor = ($sessionTheme === 'light') ? '#EAE7DF' : '#1C2326';
    $loadGsap = !empty($options['gsap']);
    ?>
<!DOCTYPE html>
<html lang="en" class="<?= bp_e($defaultClass) ?>" data-auth="0">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="<?= bp_e($themeColor) ?>" id="bp-theme-color">
<?php bp_public_meta_tags($title, $assetPrefix); ?>
    <link rel="icon" type="image/png" href="<?= bp_e(bp_asset_url('assets/img/favicon.png', $assetPrefix)) ?>">
    <link rel="apple-touch-icon" href="<?= bp_e(bp_asset_url('assets/img/favicon.png', $assetPrefix)) ?>">
    <title><?= bp_e($title) ?> — BioPulse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= bp_e(bp_asset_url('assets/css/style.css', $assetPrefix)) ?>">
    <link rel="stylesheet" href="<?= bp_e(bp_asset_url('assets/css/design-system.css', $assetPrefix)) ?>">
    <link rel="stylesheet" href="<?= bp_e(bp_asset_url('assets/css/viz.css', $assetPrefix)) ?>">
    <?php if ($loadGsap): ?>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js" defer></script>
    <script src="<?= bp_e(bp_asset_url('assets/js/motion.js', $assetPrefix)) ?>" defer></script>
    <?php endif; ?>
    <script>
      (function(){
        var saved = localStorage.getItem('bp_theme') || localStorage.getItem('theme');
        if (saved === 'light') {
          document.documentElement.classList.remove('dark-mode');
          var m = document.getElementById('bp-theme-color');
          if (m) m.setAttribute('content', '#EAE7DF');
        } else if (saved === 'dark') {
          document.documentElement.classList.add('dark-mode');
          var m2 = document.getElementById('bp-theme-color');
          if (m2) m2.setAttribute('content', '#1C2326');
        }
      })();
    </script>
</head>
<body>
    <?php bp_render_ambient(); ?>
    <header class="public-header">
        <nav class="public-nav" aria-label="Primary">
            <a href="<?= bp_e($assetPrefix) ?>index.php" class="brand" aria-label="BioPulse home"><?= bp_logo_svg($assetPrefix) ?></a>
            <?php if ($actionsHtml !== ''): ?>
            <div class="public-nav-actions">
                <?= $actionsHtml ?>
            </div>
            <?php endif; ?>
        </nav>
    </header>
    <?php
}

function bp_render_public_end(string $assetPrefix = ''): void {
    ?>
    <script src="<?= bp_e(bp_asset_url('assets/js/app.js', $assetPrefix)) ?>"></script>
</body>
</html>
    <?php
}

function bp_render_header(string $title, string $active = 'dashboard', array $options = []): void {
    $csrf = bp_csrf_token();
    $user = $options['user'] ?? null;
    if (!$user && !empty($_SESSION['user_id']) && isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
        $user = bp_current_user($GLOBALS['conn'], (int)$_SESSION['user_id']);
    }
    if (!$user) {
        $user = [
            'username' => $_SESSION['username'] ?? 'User',
            'full_name' => null,
            'email' => null,
            'preferred_units' => $_SESSION['preferred_units'] ?? 'metric',
            'preferred_theme' => $_SESSION['preferred_theme'] ?? 'dark',
        ];
    }

    $userUnits = in_array($options['units'] ?? ($user['preferred_units'] ?? 'metric'), ['metric', 'imperial'], true)
        ? ($options['units'] ?? ($user['preferred_units'] ?? 'metric')) : 'metric';
    $userTheme = in_array($options['theme'] ?? ($user['preferred_theme'] ?? ($_SESSION['preferred_theme'] ?? 'dark')), ['dark', 'light'], true)
        ? ($options['theme'] ?? ($user['preferred_theme'] ?? ($_SESSION['preferred_theme'] ?? 'dark'))) : 'dark';
    $_SESSION['preferred_units'] = $userUnits;
    $_SESSION['preferred_theme'] = $userTheme;

    $displayName = $user['full_name'] ?: ($user['username'] ?? 'User');
    $emailText = !empty($user['email']) ? (string)$user['email'] : '';
    $loadChartJs = !empty($options['charts']);
    $loadGsap = !empty($options['gsap']);
    $GLOBALS['bp_load_gsap'] = $loadGsap;
    $themeColor = $userTheme === 'light' ? '#EAE7DF' : '#1C2326';

    $navItems = [
        'dashboard'   => ['Dashboard', 'dashboard.php', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6'],
        'calculators' => ['Health Calculators', 'calculators.php', 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        'progress'    => ['Progress Tracker', 'progress.php', 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z'],
        'meal'        => ['AI Meal Planner', 'meal-planner.php', 'M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z'],
        'reports'     => ['PDF Reports', 'reports.php', 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        'profile'     => ['Settings', 'profile.php', 'M12 15a3 3 0 100-6 3 3 0 000 6z M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z'],
    ];
    $flash = bp_flash_get();
    $GLOBALS['bp_active_nav'] = $active;
    ?>
<!DOCTYPE html>
<html lang="en" class="<?= $userTheme === 'light' ? '' : 'dark-mode' ?>" data-theme="<?= bp_e($userTheme) ?>" data-units="<?= bp_e($userUnits) ?>" data-auth="1">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="<?= bp_e($themeColor) ?>" id="bp-theme-color">
    <meta name="csrf-token" content="<?= bp_e($csrf) ?>">
    <meta name="application-name" content="BioPulse">
    <meta name="author" content="Shreenu Jha">
    <link rel="icon" type="image/png" href="<?= bp_e(bp_asset_url('assets/img/favicon.png')) ?>">
    <link rel="apple-touch-icon" href="<?= bp_e(bp_asset_url('assets/img/favicon.png')) ?>">
    <title><?= bp_e($title) ?> — BioPulse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= bp_e(bp_asset_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= bp_e(bp_asset_url('assets/css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= bp_e(bp_asset_url('assets/css/viz.css')) ?>">
    <?php if ($loadChartJs): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
    <?php endif; ?>
    <?php if ($loadGsap): ?>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js" defer></script>
    <script src="<?= bp_e(bp_asset_url('assets/js/motion.js')) ?>" defer></script>
    <?php endif; ?>
    <script>
      (function(){
        var doc = document.documentElement;
        var t = doc.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
        var u = doc.getAttribute('data-units') === 'imperial' ? 'imperial' : 'metric';
        try {
          localStorage.setItem('bp_theme', t);
          localStorage.setItem('theme', t);
          localStorage.setItem('bp_units', u);
          if (localStorage.getItem('bp_rail_collapsed') === '1' && window.innerWidth > 1024) {
            doc.classList.add('bp-rail-collapsed');
          }
        } catch(e) {}
      })();
    </script>
</head>
<body class="app-body">
<?php bp_render_ambient(); ?>
<div class="app-shell">
    <aside class="sidebar" id="bp-sidebar" aria-label="Primary Navigation">
        <div class="sidebar-head">
            <a href="dashboard.php" class="brand" aria-label="BioPulse dashboard">
                <span class="brand-full"><?= bp_logo_svg() ?></span>
                <img class="brand-mini" src="<?= bp_e(bp_asset_url('assets/img/biopulse-mark.png')) ?>" alt="BioPulse" width="28" height="28">
            </a>
            <button type="button" class="icon-btn rail-toggle" id="rail-toggle" aria-label="Collapse sidebar" title="Collapse sidebar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><line x1="9" y1="4" x2="9" y2="20"/></svg>
            </button>
            <button type="button" class="icon-btn sidebar-close" id="sidebar-close" aria-label="Close menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($navItems as $key => [$label, $href, $path]): ?>
            <a href="<?= bp_e($href) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>" title="<?= bp_e($label) ?>">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="<?= $path ?>"/>
                </svg>
                <span class="nav-label"><?= bp_e($label) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-legal">
                <a href="privacy.php">Privacy</a>
                <span>&middot;</span>
                <a href="terms.php">Terms</a>
                <span>&middot;</span>
                <a href="disclaimer.php">Disclaimer</a>
            </div>
        </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn menu-toggle" id="menu-toggle" aria-label="Open navigation" aria-controls="bp-sidebar" aria-expanded="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <span class="topbar-title"><?= bp_e($title) ?></span>
            </div>

            <div class="topbar-right">
                <div class="account-menu-wrap" id="bp-account-wrap">
                    <button
                        type="button"
                        class="avatar-trigger"
                        id="bp-account-btn"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-controls="bp-account-menu"
                        aria-label="Account menu for <?= bp_e($displayName) ?>"
                    >
                        <?= bp_avatar_markup($user, 'bp-avatar-sm') ?>
                    </button>

                    <div class="account-dropdown" id="bp-account-menu" role="menu" aria-hidden="true">
                        <div class="account-dd-head">
                            <?= bp_avatar_markup($user, 'bp-avatar-lg') ?>
                            <div class="account-dd-identity">
                                <div class="account-dd-name"><?= bp_e($displayName) ?></div>
                                <div class="account-dd-email"><?= bp_e($emailText !== '' ? $emailText : 'No email added') ?></div>
                            </div>
                        </div>

                        <div class="account-dd-divider"></div>

                        <a href="profile.php#profile" class="account-dd-item" role="menuitem">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span>View Profile</span>
                        </a>
                        <a href="profile.php#appearance" class="account-dd-item" role="menuitem">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                            <span>Account Settings</span>
                        </a>

                        <div class="account-dd-divider"></div>

                        <a href="logout.php" class="account-dd-item account-dd-signout" role="menuitem">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <span>Sign Out</span>
                        </a>
                    </div>
                </div>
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
                    &copy; <?= date('Y') ?> BioPulse
                    &middot; <a href="privacy.php">Privacy Policy</a>
                    &middot; <a href="terms.php">Terms of Service</a>
                    &middot; <a href="disclaimer.php">Health Disclaimer</a>
                    &middot; <span class="bp-credit">Created by Shreenu Jha</span>
                </p>
            </footer>
        </main>
    </div>
</div>
<!-- Dedicated Mobile Bottom Navigation Dock -->
<nav class="bp-bottom-nav" aria-label="Mobile Navigation">
    <a href="dashboard.php" class="bp-bn-item <?= ($GLOBALS['bp_active_nav'] ?? '') === 'dashboard' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
        <span>Home</span>
    </a>
    <a href="calculators.php" class="bp-bn-item <?= ($GLOBALS['bp_active_nav'] ?? '') === 'calculators' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="8" y1="7" x2="16" y2="7"/><line x1="8" y1="12" x2="8.01" y2="12"/><line x1="12" y1="12" x2="12.01" y2="12"/><line x1="16" y1="12" x2="16.01" y2="12"/><line x1="8" y1="16" x2="16" y2="16"/></svg>
        <span>Calc</span>
    </a>
    <a href="progress.php" class="bp-bn-item <?= ($GLOBALS['bp_active_nav'] ?? '') === 'progress' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M17 7h4v4"/></svg>
        <span>Progress</span>
    </a>
    <a href="meal-planner.php" class="bp-bn-item <?= ($GLOBALS['bp_active_nav'] ?? '') === 'meal' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <span>Meals</span>
    </a>
    <button type="button" class="bp-bn-item" id="bp-bn-more" aria-label="Open full menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
        <span>More</span>
    </button>
</nav>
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
<script src="<?= bp_e(bp_asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}

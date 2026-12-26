<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$loggedIn = !empty($_SESSION['user_id']);
$navActions = $loggedIn
    ? '<a href="dashboard.php" class="btn btn-primary btn-sm">Open Dashboard</a><a href="logout.php" class="btn btn-ghost btn-sm">Sign Out</a>'
    : '<a href="login.php" class="btn btn-ghost btn-sm">Sign In</a><a href="login.php?mode=register" class="btn btn-primary btn-sm">Get Started</a>';

bp_render_public_start('Health & Wellness Platform', $navActions);
?>
    <main>
        <section class="hero">
            <img class="hero-watermark" src="<?= bp_e(bp_asset_url('assets/img/biopulse-mark.png')) ?>" alt="" aria-hidden="true">
            <div class="hero-copy">
                <span class="hero-kicker">Personal Health &amp; Wellness</span>
                <h1>Understand your body metrics <span class="hero-accent-word">with clarity.</span></h1>
                <p class="lead">BioPulse brings validated health calculators, private progress tracking, structured AI meal planning, and downloadable PDF reports into one calm workspace.</p>
                <div class="hero-actions">
                    <a href="<?= $loggedIn ? 'dashboard.php' : 'login.php?mode=register' ?>" class="btn btn-primary btn-lg">
                        <?= $loggedIn ? 'Go to Dashboard' : 'Create Free Account' ?>
                    </a>
                    <?php if (!$loggedIn): ?>
                    <a href="login.php" class="btn btn-secondary btn-lg">Sign In</a>
                    <?php endif; ?>
                </div>
                <p class="tiny muted mt-2 mb-0">Informational wellness estimates only — not a medical diagnostic tool.</p>
            </div>

            <div class="hero-stage" data-parallax="0.06">
                <div class="hero-halo" aria-hidden="true"></div>
                <div class="hero-preview-back" aria-hidden="true"></div>
                <div class="hero-preview hero-bento-preview" aria-label="BioPulse feature overview" data-tilt>
                    <div class="hb-top">
                        <div class="hb-ring-mini" aria-hidden="true">
                            <svg viewBox="0 0 80 80">
                                <defs>
                                    <linearGradient id="heroRingG" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%" stop-color="#53675F"/>
                                        <stop offset="100%" stop-color="#B98263"/>
                                    </linearGradient>
                                </defs>
                                <circle cx="40" cy="40" r="32" fill="none" stroke="rgba(161,173,165,0.18)" stroke-width="7"/>
                                <circle cx="40" cy="40" r="32" fill="none" stroke="url(#heroRingG)" stroke-width="7" stroke-linecap="round" stroke-dasharray="201" stroke-dashoffset="58" transform="rotate(-90 40 40)"/>
                            </svg>
                            <span>5<small>tools</small></span>
                        </div>
                        <div class="hb-head-copy">
                            <div class="tiny muted">Inside BioPulse</div>
                            <strong>Your personal health workspace</strong>
                            <span class="badge badge-normal mt-1">Ready to use</span>
                        </div>
                    </div>

                    <div class="hb-mini-wave" aria-hidden="true">
                        <svg viewBox="0 0 280 56" fill="none" preserveAspectRatio="none">
                            <defs>
                                <linearGradient id="hbArea" x1="0" y1="0" x2="0" y2="56" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#B98263" stop-opacity="0.32"/>
                                    <stop offset="100%" stop-color="#B98263" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <path d="M0 42 C 45 38, 65 26, 110 28 C 155 30, 180 14, 225 18 C 250 20, 265 12, 280 10 L 280 56 L 0 56 Z" fill="url(#hbArea)"/>
                            <path d="M0 42 C 45 38, 65 26, 110 28 C 155 30, 180 14, 225 18 C 250 20, 265 12, 280 10" stroke="#B98263" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>

                    <div class="hb-grid">
                        <div class="hb-chip-card">
                            <span class="tiny muted">Calculators</span>
                            <strong>BMI · BMR · TDEE · WHR</strong>
                        </div>
                        <div class="hb-chip-card">
                            <span class="tiny muted">Exports</span>
                            <strong>A4 PDF Summary</strong>
                        </div>
                        <div class="hb-chip-card">
                            <span class="tiny muted">Units</span>
                            <strong>Metric &amp; Imperial</strong>
                        </div>
                        <div class="hb-chip-card">
                            <span class="tiny muted">Nutrition</span>
                            <strong>7-Day AI Plans</strong>
                        </div>
                    </div>
                </div>
                <div class="hero-float-chip" aria-hidden="true">
                    <span class="hero-chip-dot"></span>
                    <span>Private &amp; Encrypted Sessions</span>
                </div>
                <div class="hero-float-chip chip-left" aria-hidden="true">
                    <span>Dark &amp; Warm Stone Modes</span>
                </div>
            </div>
        </section>

        <div class="pulse-divider" aria-hidden="true">
            <svg viewBox="0 0 1200 64" preserveAspectRatio="none" fill="none">
                <path class="pulse-draw-path" d="M0 36 L440 36 L472 36 L488 18 L508 54 L530 6 L552 50 L568 28 L586 36 L760 36 L1200 36" stroke="url(#bpPulseGrad)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <defs>
                    <linearGradient id="bpPulseGrad" x1="0" y1="0" x2="1200" y2="0" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#53675F" stop-opacity="0.1"/>
                        <stop offset="40%" stop-color="#53675F" stop-opacity="0.65"/>
                        <stop offset="50%" stop-color="#B98263" stop-opacity="0.95"/>
                        <stop offset="60%" stop-color="#53675F" stop-opacity="0.65"/>
                        <stop offset="100%" stop-color="#53675F" stop-opacity="0.1"/>
                    </linearGradient>
                </defs>
            </svg>
        </div>

        <section class="features-band">
            <div class="section-head" data-reveal>
                <h2>Designed around clear, practical wellness</h2>
                <p>Focused tools without clutter, pop-ups, or unverified claims.</p>
            </div>
            <div class="landing-bento">
                <div class="feature-card lb-span-2 lb-featured bento-spotlight" data-reveal data-tilt>
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </div>
                    <span class="bento-kicker">Core Suite</span>
                    <h3>5 Validated Health Calculators</h3>
                    <p>Compute BMI, Mifflin-St Jeor BMR, TDEE, Waist-to-Hip Ratio, and adult healthy weight reference ranges with age-aware safety guidance and automatic unit conversion.</p>
                    <div class="bento-tag-row mt-2">
                        <span class="badge badge-neutral">BMI</span>
                        <span class="badge badge-neutral">BMR</span>
                        <span class="badge badge-neutral">TDEE</span>
                        <span class="badge badge-neutral">WHR</span>
                        <span class="badge badge-info">Healthy Range</span>
                    </div>
                </div>
                <div class="feature-card bento-spotlight" data-reveal>
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                    </div>
                    <h3>History &amp; Progress Charts</h3>
                    <p>Save dated measurements privately to your account and monitor trends over time with interactive area charts.</p>
                </div>
                <div class="feature-card bento-spotlight" data-reveal>
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
                    </div>
                    <h3>AI Meal Planner</h3>
                    <p>Generate 7-day sample Indian or international meal plans tailored to your goal, diet preference, budget, and allergies.</p>
                </div>
                <div class="feature-card lb-span-2 bento-spotlight" data-reveal>
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <h3>Branded A4 PDF Health Reports</h3>
                    <p>Download clean, print-ready summaries of your latest metrics, history tables, and wellness notes in Metric or Imperial units anytime.</p>
                </div>
            </div>

            <div class="trust-strip" data-reveal>
                <div class="trust-item">
                    <strong>Private by design</strong>
                    <span>Every health record is scoped strictly to your account with CSRF protection and prepared SQL queries.</span>
                </div>
                <div class="trust-item">
                    <strong>Safety-first estimates</strong>
                    <span>Adult BMI ranges and calorie deficits are automatically restricted for users under 18, pregnancy, or medical flags.</span>
                </div>
                <div class="trust-item">
                    <strong>Full data control</strong>
                    <span>Export your history as a PDF, delete individual entries, or permanently erase your account anytime.</span>
                </div>
            </div>

            <footer class="app-footer">
                <p>&copy; <?= date('Y') ?> BioPulse. Informational health &amp; wellness platform — always consult a qualified healthcare professional for medical advice.</p>
                <p class="footer-meta">
                    <a href="privacy.php">Privacy Policy</a> &middot;
                    <a href="terms.php">Terms of Service</a> &middot;
                    <a href="disclaimer.php">Health Disclaimer</a> &middot;
                    <span class="bp-credit">Created by Shreenu Jha</span>
                </p>
            </footer>
        </section>
    </main>
<?php bp_render_public_end(); ?>

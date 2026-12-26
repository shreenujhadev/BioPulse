<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$loggedIn = !empty($_SESSION['user_id']);
$navActions = $loggedIn
    ? '<a href="dashboard.php" class="btn btn-primary btn-sm">Open Dashboard</a><a href="logout.php" class="btn btn-ghost btn-sm">Sign Out</a>'
    : '<a href="login.php" class="btn btn-ghost btn-sm">Sign In</a><a href="login.php?mode=register" class="btn btn-primary btn-sm">Get Started</a>';

bp_render_public_start('Health & Wellness Platform', $navActions, '', ['gsap' => true]);
?>
    <main class="story-main">
        <!-- CHAPTER 1: Full-Bleed Opening Cinema -->
        <section class="story-hero" data-story="hero">
            <img class="story-hero-wm" src="<?= bp_e(bp_asset_url('assets/img/biopulse-mark.png')) ?>" alt="" aria-hidden="true">
            <div class="story-hero-inner">
                <span class="hero-kicker story-fade-el">Personal Health &amp; Wellness</span>
                <h1 class="story-display-title">
                    <span class="story-line"><span class="story-line-inner">Your health.</span></span>
                    <span class="story-line"><span class="story-line-inner hero-accent-word ds-serif-italic">Clearly measured.</span></span>
                </h1>
                <p class="story-lead story-fade-el">Validated body calculators, private progress curves, 7-day sample meal plans, and print-ready PDF summaries — crafted inside one calm workspace.</p>
                <div class="story-cta-row story-fade-el">
                    <a href="<?= $loggedIn ? 'dashboard.php' : 'login.php?mode=register' ?>" class="btn btn-primary btn-lg btn-pill">
                        <?= $loggedIn ? 'Open Dashboard' : 'Create Free Account' ?>
                    </a>
                    <?php if (!$loggedIn): ?>
                    <a href="login.php" class="btn btn-secondary btn-lg btn-pill">Sign In</a>
                    <?php endif; ?>
                </div>
                <p class="tiny muted mt-2 mb-0 story-fade-el">Informational wellness estimates only — not a medical diagnostic tool.</p>
            </div>
            <div class="story-scroll-cue" aria-hidden="true">
                <span>Scroll to explore</span>
                <span class="story-scroll-line"><i></i></span>
            </div>
        </section>

        <!-- CHAPTER 2: Pinned 3-Scene Camera Showcase (Desktop pinned scrub; Mobile stacked) -->
        <section class="story-pin-wrap" data-story="pin-showcase" aria-label="Interactive BioPulse showcase">
            <div class="story-pin-stage">
                <div class="story-rail" aria-hidden="true">
                    <div class="story-rail-item is-active" data-rail="0"><span>01</span> Body Metrics</div>
                    <div class="story-rail-item" data-rail="1"><span>02</span> Progress Curve</div>
                    <div class="story-rail-item" data-rail="2"><span>03</span> Nutrition &amp; PDF</div>
                    <div class="story-rail-track"><i id="story-rail-fill"></i></div>
                </div>

                <!-- Scene 1: Body Metrics & BMI Ring -->
                <article class="story-scene story-scene-1" data-scene="0">
                    <div class="story-scene-grid">
                        <div class="story-scene-copy">
                            <span class="story-eyebrow">01 / Body Metrics</span>
                            <h2>Precision screening in a single glance.</h2>
                            <p>Compute BMI, Mifflin-St Jeor BMR, TDEE, Waist-to-Hip Ratio, and adult healthy weight reference ranges — automatically adapting between Metric and Imperial units.</p>
                        </div>
                        <div class="story-visual">
                            <div class="sv-ring-stage">
                                <span class="sv-halo" aria-hidden="true"></span>
                                <svg class="sv-ring-svg" viewBox="0 0 240 240" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="svRingGrad" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#53675F"/>
                                            <stop offset="100%" stop-color="#B98263"/>
                                        </linearGradient>
                                    </defs>
                                    <circle cx="120" cy="120" r="96" fill="none" stroke="rgba(161,173,165,0.16)" stroke-width="12"/>
                                    <circle id="sv-ring-arc" cx="120" cy="120" r="96" fill="none" stroke="url(#svRingGrad)" stroke-width="12" stroke-linecap="round" stroke-dasharray="603.19" stroke-dashoffset="190" transform="rotate(-90 120 120)"/>
                                </svg>
                                <div class="sv-ring-center">
                                    <span class="tiny muted">INDEX PREVIEW</span>
                                    <strong>BMI</strong>
                                    <span class="tiny copper-num">5 Validated Tools</span>
                                </div>
                                <span class="sv-pill sv-p1">BMR · Mifflin-St Jeor</span>
                                <span class="sv-pill sv-p2">TDEE Energy</span>
                                <span class="sv-pill sv-p3">Waist-to-Hip</span>
                                <span class="sv-pill sv-p4">Healthy Range</span>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Scene 2: Flowing Progress Curve -->
                <article class="story-scene story-scene-2" data-scene="1">
                    <div class="story-scene-grid">
                        <div class="story-scene-copy">
                            <span class="story-eyebrow">02 / Progress Curve</span>
                            <h2>Watch real habits turn into trajectory.</h2>
                            <p>Every dated assessment is saved privately to your account — compare snapshots, switch between weight and BMI curves, and inspect long-term change without clutter.</p>
                        </div>
                        <div class="story-visual">
                            <div class="sv-chart-card">
                                <div class="sv-chart-top">
                                    <span>History Trajectory Preview</span>
                                    <span class="badge badge-neutral">Metric &amp; Imperial</span>
                                </div>
                                <svg class="sv-curve-svg" viewBox="0 0 460 220" fill="none" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="svCurveFill" x1="0" y1="0" x2="0" y2="220" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#B98263" stop-opacity="0.34"/>
                                            <stop offset="100%" stop-color="#B98263" stop-opacity="0"/>
                                        </linearGradient>
                                    </defs>
                                    <line x1="20" y1="55" x2="440" y2="55" stroke="rgba(161,173,165,0.14)" stroke-dasharray="4 6"/>
                                    <line x1="20" y1="115" x2="440" y2="115" stroke="rgba(161,173,165,0.14)" stroke-dasharray="4 6"/>
                                    <line x1="20" y1="175" x2="440" y2="175" stroke="rgba(161,173,165,0.14)" stroke-dasharray="4 6"/>
                                    <path class="sv-curve-area" d="M24 156 C 85 148, 120 120, 180 124 C 245 128, 285 78, 345 84 C 385 88, 412 58, 436 52 L 436 196 L 24 196 Z" fill="url(#svCurveFill)"/>
                                    <path id="sv-curve-line" d="M24 156 C 85 148, 120 120, 180 124 C 245 128, 285 78, 345 84 C 385 88, 412 58, 436 52" stroke="#B98263" stroke-width="3.5" stroke-linecap="round"/>
                                    <circle class="sv-dot" cx="24" cy="156" r="6" fill="#1C2326" stroke="#B98263" stroke-width="3"/>
                                    <circle class="sv-dot" cx="180" cy="124" r="6" fill="#1C2326" stroke="#B98263" stroke-width="3"/>
                                    <circle class="sv-dot" cx="345" cy="84" r="6" fill="#1C2326" stroke="#B98263" stroke-width="3"/>
                                    <circle class="sv-dot" cx="436" cy="52" r="7" fill="#B98263" stroke="#EAE7DF" stroke-width="2.5"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Scene 3: Layered Meal Plan & A4 PDF Report -->
                <article class="story-scene story-scene-3" data-scene="2">
                    <div class="story-scene-grid">
                        <div class="story-scene-copy">
                            <span class="story-eyebrow">03 / Nutrition &amp; PDF</span>
                            <h2>Tailored meal plans. Ready-to-share reports.</h2>
                            <p>Generate structured 7-day sample plans aligned to your goal, diet, cuisine, budget, and allergies — then export clean A4 PDF health summaries in one click.</p>
                        </div>
                        <div class="story-visual">
                            <div class="sv-stack-3d">
                                <div class="sv-meal-sheet">
                                    <div class="sv-sheet-kicker">7-Day Sample Plan</div>
                                    <div class="sv-sheet-title">Structured Daily Nutrition</div>
                                    <div class="sv-meal-rows">
                                        <div><span>Breakfast</span><strong>Balanced protein &amp; fibre</strong></div>
                                        <div><span>Lunch</span><strong>Whole grains &amp; greens</strong></div>
                                        <div><span>Dinner</span><strong>Light recovery meal</strong></div>
                                    </div>
                                </div>
                                <div class="sv-pdf-sheet">
                                    <div class="sv-pdf-bar">
                                        <img src="<?= bp_e(bp_asset_url('assets/img/biopulse-mark.png')) ?>" alt="" width="20" height="20">
                                        <span>A4 Health Report</span>
                                    </div>
                                    <div class="sv-pdf-lines">
                                        <i></i><i class="short"></i>
                                        <div class="sv-pdf-boxes"><span></span><span></span></div>
                                        <i></i><i class="mid"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>

                <div class="story-preview-note">Illustrative interface preview — real measurements are calculated privately inside your account.</div>
            </div>
        </section>

        <!-- CHAPTER 3: Keynote Word-Illuminating Statement & Scrubbed Pulse -->
        <section class="story-statement" data-story="statement">
            <div class="story-statement-inner">
                <p class="story-big-words" id="story-big-words">
                    <span>Five</span> <span>validated</span> <span>calculators.</span>
                    <span>Private</span> <span>history.</span>
                    <span>Tailored</span> <span>meal</span> <span>plans.</span>
                    <span>One</span> <span>calm,</span> <span>focused</span> <span>workspace.</span>
                </p>
            </div>
            <div class="pulse-divider story-pulse-band" aria-hidden="true">
                <svg viewBox="0 0 1200 72" preserveAspectRatio="none" fill="none">
                    <path id="story-pulse-path" d="M0 40 L440 40 L472 40 L490 16 L512 62 L534 6 L556 54 L574 28 L592 40 L760 40 L1200 40" stroke="url(#bpPulseGrad)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <defs>
                        <linearGradient id="bpPulseGrad" x1="0" y1="0" x2="1200" y2="0" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#53675F" stop-opacity="0.08"/>
                            <stop offset="38%" stop-color="#53675F" stop-opacity="0.72"/>
                            <stop offset="50%" stop-color="#B98263" stop-opacity="1"/>
                            <stop offset="62%" stop-color="#53675F" stop-opacity="0.72"/>
                            <stop offset="100%" stop-color="#53675F" stop-opacity="0.08"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>
        </section>

        <!-- CHAPTER 4: Asymmetric Bento Capabilities -->
        <section class="features-band story-bento-band" data-story="bento">
            <div class="section-head">
                <span class="story-eyebrow">Built for Everyday Clarity</span>
                <h2>Everything your wellness baseline needs</h2>
                <p>Focused tools without clutter, pop-ups, or unverified claims.</p>
            </div>
            <div class="landing-bento">
                <div class="feature-card lb-span-2 lb-featured bento-spotlight" data-tilt>
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </div>
                    <span class="bento-kicker">Core Suite</span>
                    <h3>5 Validated Health Calculators</h3>
                    <p>Compute BMI, Mifflin-St Jeor BMR, TDEE, Waist-to-Hip Ratio, and adult healthy weight reference ranges with age-aware safety guidance and instant unit conversion.</p>
                    <div class="bento-tag-row mt-2">
                        <span class="badge badge-neutral">BMI</span>
                        <span class="badge badge-neutral">BMR</span>
                        <span class="badge badge-neutral">TDEE</span>
                        <span class="badge badge-neutral">WHR</span>
                        <span class="badge badge-info">Healthy Range</span>
                    </div>
                </div>
                <div class="feature-card bento-spotlight">
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                    </div>
                    <h3>History &amp; Progress Charts</h3>
                    <p>Save dated measurements privately and monitor trends over time with interactive area curves.</p>
                </div>
                <div class="feature-card bento-spotlight">
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
                    </div>
                    <h3>AI Meal Planner</h3>
                    <p>Generate 7-day sample Indian or international meal plans tailored to your goal, diet, budget, and allergies.</p>
                </div>
                <div class="feature-card lb-span-2 bento-spotlight">
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <h3>Branded A4 PDF Health Reports</h3>
                    <p>Download clean, print-ready summaries of your latest metrics, history tables, and wellness notes in Metric or Imperial units anytime.</p>
                </div>
            </div>

            <div class="trust-strip mt-3">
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
        </section>

        <!-- CHAPTER 5: Closing Cinema CTA -->
        <section class="story-closing" data-story="closing">
            <img class="story-closing-wm" src="<?= bp_e(bp_asset_url('assets/img/biopulse-mark.png')) ?>" alt="" aria-hidden="true">
            <div class="story-closing-inner">
                <span class="story-eyebrow">Start Today</span>
                <h2>Measure with clarity.<br><span class="hero-accent-word ds-serif-italic">Own your progress.</span></h2>
                <div class="story-cta-row">
                    <a href="<?= $loggedIn ? 'dashboard.php' : 'login.php?mode=register' ?>" class="btn btn-primary btn-lg btn-pill">
                        <?= $loggedIn ? 'Go to Dashboard' : 'Create Free Account' ?>
                    </a>
                    <?php if (!$loggedIn): ?>
                    <a href="login.php" class="btn btn-secondary btn-lg btn-pill">Sign In</a>
                    <?php endif; ?>
                </div>
            </div>
            <footer class="app-footer story-footer">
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

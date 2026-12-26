<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/layout.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);
$units = $user['preferred_units'] ?? 'metric';

$history = bp_all_assessments($conn, $userId, 20);
$latest = $history[0] ?? null;
$previous = $history[1] ?? null;
$oldest = count($history) > 1 ? $history[count($history) - 1] : null;

$chron = array_reverse($history);
$chartLabels = array_map(static fn($r) => date('M j', strtotime($r['recorded_date'] ?: $r['created_at'])), $chron);
$chartWeights = array_map(static fn($r) => round((float)$r['weight_kg'], 1), $chron);
$chartBmis = array_map(static fn($r) => round((float)$r['bmi_score'], 1), $chron);

$displayName = $user['full_name'] ?: $user['username'];
$firstName = explode(' ', trim((string)$displayName))[0];
$latestAge = ($latest && $latest['age'] !== null) ? (int)$latest['age'] : ($user['age'] !== null ? (int)$user['age'] : null);
$isMinor = ($latestAge !== null && $latestAge < 18);

$bmiVal = $latest ? (float)$latest['bmi_score'] : null;
$bmiPos = $bmiVal !== null ? max(0, min(100, (($bmiVal - 10) / 30) * 100)) : 0;
$bmiCat = $latest ? ($latest['bmi_category'] ?: bp_bmi_category($bmiVal, $latestAge)) : '';
$bmiColor = $latest ? bp_bmi_color_class($bmiVal, $latestAge) : 'neutral';

// SVG circular ring math (r = 84 -> circumference = 527.79)
$ringRadius = 84;
$ringCirc = 2 * M_PI * $ringRadius;
$ringFraction = $bmiVal !== null ? max(0.06, min(1.0, ($bmiVal - 10) / 30)) : 0;
$ringOffset = round($ringCirc * (1 - $ringFraction), 2);

// Weight & BMI deltas (real DB data)
$weightDeltaKg = ($latest && $previous) ? round((float)$latest['weight_kg'] - (float)$previous['weight_kg'], 1) : null;
$spanWeightDeltaKg = ($latest && $oldest) ? round((float)$latest['weight_kg'] - (float)$oldest['weight_kg'], 1) : null;
$spanBmiDelta = ($latest && $oldest) ? round((float)$latest['bmi_score'] - (float)$oldest['bmi_score'], 1) : null;

$bmiInsight = '';
if ($latest) {
    $bmiInsight = match ($bmiColor) {
        'normal' => 'Your latest estimate sits comfortably within the typical adult reference range.',
        'under'  => 'Your latest estimate is below the typical adult reference range (18.5–24.9).',
        'over'   => 'Your latest estimate is in the overweight screening band. Focus on steady habits.',
        'obese'  => 'Your latest estimate is above the typical reference band — consider a routine check-up.',
        'info'   => 'Adult BMI classifications are not applied under age 18.',
        default  => 'Review your latest wellness snapshot below.',
    };
}

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

bp_render_header('Dashboard', 'dashboard', ['charts' => true, 'user' => $user, 'units' => $units]);
?>
<div class="fluid-dash">

    <!-- Editorial Welcome Header -->
    <section class="dash-welcome">
        <div>
            <div class="dash-date"><?= bp_e(date('l, F j')) ?></div>
            <h1><?= bp_e($greeting) ?>, <?= bp_e($firstName) ?></h1>
            <p class="dash-subtitle">
                <?= $latest
                    ? 'A quiet overview of your latest body metrics, energy estimates, and progress over time.'
                    : 'Start with a single assessment to unlock your personal baseline and progress curves.' ?>
            </p>
        </div>
        <div class="dash-actions">
            <a href="calculators.php" class="btn btn-primary btn-pill">New assessment</a>
            <a href="meal-planner.php" class="dash-text-link">Meal planner</a>
            <?php if ($latest): ?>
            <a href="reports.php" class="dash-text-link">PDF report</a>
            <?php endif; ?>
        </div>
    </section>

    <?php if (!$latest): ?>
    <!-- Art-Directed First-Assessment Empty State -->
    <section class="dash-empty">
        <div class="dash-pulse-visual" aria-hidden="true">
            <span class="dash-pulse-ring"></span>
            <span class="dash-pulse-ring r2"></span>
            <span class="dash-pulse-core">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-7 4 14 3-7h4"/></svg>
            </span>
        </div>
        <h2>Your wellness baseline starts here</h2>
        <p>Log your first height and weight measurement to render your BMI ring, metabolic estimates, and smooth trend curve.</p>
        <a href="calculators.php" class="btn btn-primary btn-lg btn-pill">Start first assessment</a>
    </section>
    <?php else: ?>

    <!-- Signature Asymmetric Overview (Fluid Ring + Open Hairline Metrics) -->
    <section class="dash-overview" aria-label="Latest health overview">
        <img class="dash-mark-watermark" src="<?= bp_e(bp_asset_url('assets/img/biopulse-mark.png')) ?>" alt="" aria-hidden="true">
        <div class="dash-focal">
            <div class="dash-ring-row">
                <div class="bmi-ring-wrap">
                    <span class="bmi-ring-halo" aria-hidden="true"></span>
                    <svg class="bmi-ring-svg" viewBox="0 0 200 200" role="img" aria-label="BMI indicator <?= bp_e(number_format($bmiVal, 1)) ?>">
                        <defs>
                            <linearGradient id="bmiCopperGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#53675F"/>
                                <stop offset="100%" stop-color="#B98263"/>
                            </linearGradient>
                        </defs>
                        <circle class="bmi-ring-track" cx="100" cy="100" r="<?= $ringRadius ?>"></circle>
                        <circle
                            class="bmi-ring-arc tone-<?= bp_e($bmiColor) ?>"
                            cx="100" cy="100" r="<?= $ringRadius ?>"
                            stroke-dasharray="<?= bp_e(number_format($ringCirc, 2, '.', '')) ?>"
                            stroke-dashoffset="<?= bp_e(number_format($ringOffset, 2, '.', '')) ?>"
                            data-target-offset="<?= bp_e(number_format($ringOffset, 2, '.', '')) ?>"
                            id="bmi-ring-arc"
                        ></circle>
                    </svg>
                    <div class="bmi-ring-center">
                        <span class="bmi-ring-kicker">BMI Est.</span>
                        <span class="bmi-ring-value" id="bmi-ring-value" data-target="<?= bp_e(number_format($bmiVal, 1, '.', '')) ?>"><?= bp_e(number_format($bmiVal, 1)) ?></span>
                        <span class="bmi-ring-unit">kg / m&sup2;</span>
                    </div>
                </div>

                <div class="dash-focal-copy">
                    <div class="dash-status-pill tone-<?= bp_e($bmiColor) ?>"><?= bp_e($bmiCat) ?></div>
                    <div class="dash-focal-headline"><?= bp_e($bmiInsight) ?></div>
                    <p class="dash-focal-meta">
                        Recorded <?= bp_e(date('M j, Y', strtotime($latest['recorded_date'] ?: $latest['created_at']))) ?>.
                        General screening indicator only — not a medical diagnosis.
                    </p>
                </div>
            </div>

            <?php if (!$isMinor): ?>
            <div class="spectrum-wrap">
                <div class="spectrum-track" role="presentation">
                    <div class="spectrum-pin" style="left: <?= bp_e($bmiPos) ?>%"></div>
                </div>
                <div class="spectrum-labels">
                    <span>Underweight</span>
                    <span>Normal 18.5–24.9</span>
                    <span>Overweight</span>
                    <span>Obesity 30+</span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="dash-metrics-list">
            <div class="dash-metric-row">
                <div>
                    <span class="dash-metric-label">Weight</span>
                    <span class="dash-metric-sub">Height <span data-cm="<?= bp_e($latest['height_cm']) ?>"><?= bp_e(bp_format_height((float)$latest['height_cm'], $units)) ?></span></span>
                </div>
                <div class="dash-metric-value-wrap">
                    <div class="dash-metric-value" data-kg="<?= bp_e($latest['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$latest['weight_kg'], $units)) ?></div>
                    <?php if ($weightDeltaKg !== null): ?>
                    <span class="dash-delta" id="dash-prev-delta" data-delta-kg="<?= bp_e($weightDeltaKg) ?>">
                        <?= ($weightDeltaKg > 0 ? '+' : '') . bp_e(number_format($units === 'imperial' ? $weightDeltaKg * 2.20462262 : $weightDeltaKg, 1)) ?> <?= $units === 'imperial' ? 'lbs' : 'kg' ?> vs last
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dash-metric-row">
                <div>
                    <span class="dash-metric-label">Resting burn (BMR)</span>
                    <span class="dash-metric-sub"><?= !empty($latest['bmr_kcal']) ? 'Mifflin-St Jeor estimate' : 'Add age &amp; sex in calculator' ?></span>
                </div>
                <div class="dash-metric-value-wrap">
                    <div class="dash-metric-value">
                        <?= !empty($latest['bmr_kcal']) ? '<span data-count-num="' . bp_e(round((float)$latest['bmr_kcal'])) . '">' . bp_e(number_format((float)$latest['bmr_kcal'], 0)) . '</span><small>kcal</small>' : '—' ?>
                    </div>
                </div>
            </div>

            <div class="dash-metric-row">
                <div>
                    <span class="dash-metric-label">Daily energy (TDEE)</span>
                    <span class="dash-metric-sub"><?= !empty($latest['tdee_kcal']) ? 'Estimated maintenance' : 'Requires BMR inputs' ?></span>
                </div>
                <div class="dash-metric-value-wrap">
                    <div class="dash-metric-value">
                        <?= !empty($latest['tdee_kcal']) ? '<span data-count-num="' . bp_e(round((float)$latest['tdee_kcal'])) . '">' . bp_e(number_format((float)$latest['tdee_kcal'], 0)) . '</span><small>kcal</small>' : '—' ?>
                    </div>
                </div>
            </div>

            <div class="dash-metric-row">
                <div>
                    <span class="dash-metric-label"><?= !$isMinor ? 'Healthy weight range' : 'Waist-to-hip ratio' ?></span>
                    <span class="dash-metric-sub"><?= !$isMinor ? 'Adult BMI 18.5–24.9 reference' : 'Adult bands do not apply under 18' ?></span>
                </div>
                <div class="dash-metric-value-wrap">
                    <div class="dash-metric-value" style="font-size:1.12rem;">
                        <?php if (!$isMinor && !empty($latest['healthy_weight_min_kg']) && !empty($latest['healthy_weight_max_kg'])): ?>
                            <span data-range-min-kg="<?= bp_e($latest['healthy_weight_min_kg']) ?>" data-range-max-kg="<?= bp_e($latest['healthy_weight_max_kg']) ?>">
                                <?= bp_e(bp_format_weight((float)$latest['healthy_weight_min_kg'], $units)) ?> – <?= bp_e(bp_format_weight((float)$latest['healthy_weight_max_kg'], $units)) ?>
                            </span>
                        <?php elseif (!empty($latest['whr_ratio'])): ?>
                            <?= bp_e($latest['whr_ratio']) ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($isMinor): ?>
    <div class="dash-notice" role="note">
        Adult BMI classifications and healthy weight ranges are not applied to users under 18. Please consult a pediatrician or registered dietitian for age- and sex-specific growth percentiles.
    </div>
    <?php endif; ?>

    <!-- Organic Pulse Line Separator -->
    <div class="pulse-divider dash-pulse-divider" aria-hidden="true">
        <svg viewBox="0 0 1000 34" preserveAspectRatio="none" fill="none">
            <path class="pulse-draw-path" d="M0 18 L430 18 L452 18 L462 8 L474 28 L486 4 L498 25 L508 14 L520 18 L1000 18" stroke="url(#dashPulseGrad)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <defs>
                <linearGradient id="dashPulseGrad" x1="0" y1="0" x2="1000" y2="0" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#53675F" stop-opacity="0"/>
                    <stop offset="35%" stop-color="#53675F" stop-opacity="0.45"/>
                    <stop offset="49%" stop-color="#B98263" stop-opacity="0.85"/>
                    <stop offset="65%" stop-color="#53675F" stop-opacity="0.45"/>
                    <stop offset="100%" stop-color="#53675F" stop-opacity="0"/>
                </linearGradient>
            </defs>
        </svg>
    </div>

    <!-- Expressive Single-Canvas Trajectory Chart -->
    <section class="dash-section" data-reveal>
        <div class="dash-section-head">
            <div>
                <h2 class="dash-section-title" id="dash-trend-title">Weight trajectory</h2>
                <p class="dash-section-meta" id="dash-trend-meta">
                    <?php if ($spanWeightDeltaKg !== null): ?>
                        <?= ($spanWeightDeltaKg > 0 ? '+' : '') . bp_e(number_format($spanWeightDeltaKg, 1)) ?> kg across <?= count($history) ?> assessments
                    <?php else: ?>
                        Based on <?= count($history) ?> saved assessment<?= count($history) === 1 ? '' : 's' ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="dash-chart-switcher" role="tablist" aria-label="Chart metric">
                <button type="button" class="dash-switch-btn active" data-chart-mode="weight" role="tab" aria-selected="true">Weight</button>
                <button type="button" class="dash-switch-btn" data-chart-mode="bmi" role="tab" aria-selected="false">BMI</button>
            </div>
        </div>

        <div class="dash-chart-stage">
            <div class="dash-chart-canvas">
                <canvas id="dashTrendChart"></canvas>
            </div>
        </div>
    </section>

    <!-- Open Editorial Assessment Timeline -->
    <section class="dash-section">
        <div class="dash-section-head">
            <div>
                <h2 class="dash-section-title">Recent assessments</h2>
                <p class="dash-section-meta">Latest entries from your private history</p>
            </div>
            <a href="progress.php" class="dash-text-link">View full history &rarr;</a>
        </div>

        <div class="dash-timeline">
            <?php foreach (array_slice($history, 0, 5) as $r):
                $rbmi = (float)$r['bmi_score'];
                $rage = $r['age'] !== null ? (int)$r['age'] : null;
                $rcat = $r['bmi_category'] ?: bp_bmi_category($rbmi, $rage);
                $rcolor = bp_bmi_color_class($rbmi, $rage);
            ?>
            <div class="dash-timeline-row">
                <div class="dash-tl-date">
                    <span class="dash-tl-dot tone-<?= bp_e($rcolor) ?>"></span>
                    <span><?= bp_e(date('M j, Y', strtotime($r['recorded_date'] ?: $r['created_at']))) ?></span>
                </div>
                <div class="dash-tl-measure">
                    <strong data-kg="<?= bp_e($r['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$r['weight_kg'], $units)) ?></strong>
                    <span data-cm="<?= bp_e($r['height_cm']) ?>"><?= bp_e(bp_format_height((float)$r['height_cm'], $units)) ?></span>
                </div>
                <div class="dash-tl-bmi"><?= bp_e(number_format($rbmi, 1)) ?><small>BMI</small></div>
                <div class="dash-tl-cat">
                    <span class="badge badge-<?= bp_e($rcolor) ?>"><?= bp_e($rcat) ?></span>
                </div>
                <div class="dash-tl-energy">
                    <?= !empty($r['tdee_kcal']) ? bp_e(number_format((float)$r['tdee_kcal'], 0)) . ' kcal/d' : '—' ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php endif; ?>

    <!-- Borderless Contextual Shortcuts Strip -->
    <nav class="dash-shortcuts" aria-label="Workspace shortcuts">
        <a href="calculators.php" class="dash-shortcut">
            <div class="dash-shortcut-body">
                <strong>Health Calculators</strong>
                <span>BMI, BMR, TDEE &amp; WHR</span>
            </div>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
        </a>
        <a href="progress.php" class="dash-shortcut">
            <div class="dash-shortcut-body">
                <strong>Progress Tracker</strong>
                <span>Full history &amp; compare</span>
            </div>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
        </a>
        <a href="meal-planner.php" class="dash-shortcut">
            <div class="dash-shortcut-body">
                <strong>AI Meal Planner</strong>
                <span>7-day sample nutrition</span>
            </div>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
        </a>
        <a href="reports.php" class="dash-shortcut">
            <div class="dash-shortcut-body">
                <strong>PDF Reports</strong>
                <span>Metric &amp; imperial export</span>
            </div>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
        </a>
    </nav>

</div>

<?php if ($latest): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const labels = <?= json_encode($chartLabels) ?>;
    const weightsKg = <?= json_encode($chartWeights) ?>;
    const bmis = <?= json_encode($chartBmis) ?>;
    const totalCount = <?= count($history) ?>;
    const spanWeightDeltaKg = <?= json_encode($spanWeightDeltaKg) ?>;
    const spanBmiDelta = <?= json_encode($spanBmiDelta) ?>;
    const circ = <?= json_encode(round($ringCirc, 2)) ?>;

    // Gentle ring & BMI number entrance animation
    const arc = document.getElementById('bmi-ring-arc');
    if (arc) {
        const target = arc.getAttribute('data-target-offset');
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            arc.style.strokeDashoffset = String(circ);
            requestAnimationFrame(() => requestAnimationFrame(() => {
                arc.style.strokeDashoffset = target;
            }));
        }
    }
    const bmiNumEl = document.getElementById('bmi-ring-value');
    if (bmiNumEl && window.BioPulse.animateNumber) {
        window.BioPulse.animateNumber(bmiNumEl, Number(bmiNumEl.getAttribute('data-target')), 1, 720);
    }

    let mode = 'weight';
    let chart = null;

    function updateMetaCopy() {
        const u = window.BioPulse.getUnits();
        const prevEl = document.getElementById('dash-prev-delta');
        if (prevEl) {
            const dk = Number(prevEl.getAttribute('data-delta-kg'));
            const val = u === 'imperial' ? dk * 2.20462262 : dk;
            prevEl.textContent = `${val > 0 ? '+' : ''}${val.toFixed(1)} ${u === 'imperial' ? 'lbs' : 'kg'} vs last`;
        }
        const titleEl = document.getElementById('dash-trend-title');
        const metaEl = document.getElementById('dash-trend-meta');
        if (mode === 'weight') {
            titleEl.textContent = 'Weight trajectory';
            if (spanWeightDeltaKg !== null) {
                const v = u === 'imperial' ? spanWeightDeltaKg * 2.20462262 : spanWeightDeltaKg;
                metaEl.textContent = `${v > 0 ? '+' : ''}${v.toFixed(1)} ${u === 'imperial' ? 'lbs' : 'kg'} across ${totalCount} assessments`;
            } else {
                metaEl.textContent = `Based on ${totalCount} saved assessment${totalCount === 1 ? '' : 's'}`;
            }
        } else {
            titleEl.textContent = 'BMI trajectory';
            if (spanBmiDelta !== null) {
                metaEl.textContent = `${spanBmiDelta > 0 ? '+' : ''}${spanBmiDelta.toFixed(1)} BMI across ${totalCount} assessments`;
            } else {
                metaEl.textContent = `Based on ${totalCount} saved assessment${totalCount === 1 ? '' : 's'}`;
            }
        }
    }

    function renderChart() {
        updateMetaCopy();
        if (typeof Chart === 'undefined') return;
        const canvas = document.getElementById('dashTrendChart');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const isDark = document.documentElement.classList.contains('dark-mode');
        const u = window.BioPulse.getUnits();
        const isWeight = mode === 'weight';

        const strokeColor = isWeight
            ? '#b98263'
            : (isDark ? '#a1ada5' : '#53675f');
        const grad = ctx.createLinearGradient(0, 0, 0, 300);
        if (isWeight) {
            grad.addColorStop(0, isDark ? 'rgba(185,130,99,0.34)' : 'rgba(185,130,99,0.24)');
            grad.addColorStop(0.55, isDark ? 'rgba(185,130,99,0.09)' : 'rgba(185,130,99,0.06)');
            grad.addColorStop(1, 'rgba(185,130,99,0)');
        } else {
            grad.addColorStop(0, isDark ? 'rgba(161,173,165,0.28)' : 'rgba(83,103,95,0.24)');
            grad.addColorStop(0.55, isDark ? 'rgba(83,103,95,0.09)' : 'rgba(83,103,95,0.06)');
            grad.addColorStop(1, 'rgba(83,103,95,0)');
        }

        const values = isWeight
            ? weightsKg.map(k => u === 'imperial' ? +(k * 2.20462262).toFixed(1) : k)
            : bmis;
        const unitLabel = isWeight ? (u === 'imperial' ? 'lbs' : 'kg') : 'kg/m²';

        const opts = window.BioPulse.chartOptions(unitLabel);
        opts.animation = { duration: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 750, easing: 'easeOutQuart' };
        opts.elements = {
            point: {
                radius: values.length <= 12 ? 4 : 2.5,
                hoverRadius: 7,
                hoverBorderWidth: 3,
                hoverBorderColor: isDark ? '#232b2e' : '#f6f4ef',
            },
        };

        if (chart) chart.destroy();
        const plugins = window.BioPulse.crosshairPlugin ? [window.BioPulse.crosshairPlugin] : [];
        chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    data: values,
                    borderColor: strokeColor,
                    borderWidth: 2.5,
                    backgroundColor: grad,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: strokeColor,
                }],
            },
            options: opts,
            plugins,
        });
    }

    document.querySelectorAll('[data-chart-mode]').forEach(btn => {
        btn.addEventListener('click', () => {
            mode = btn.getAttribute('data-chart-mode');
            document.querySelectorAll('[data-chart-mode]').forEach(b => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            renderChart();
        });
    });

    renderChart();
    window.addEventListener('biopulse:units', renderChart);
    window.addEventListener('biopulse:theme', renderChart);
});
</script>
<?php endif; ?>
<?php bp_render_footer(); ?>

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

$chron = array_reverse($history);
$chartLabels = array_map(static fn($r) => date('M j', strtotime($r['recorded_date'] ?: $r['created_at'])), $chron);
$chartWeights = array_map(static fn($r) => round((float)$r['weight_kg'], 1), $chron);
$chartBmis = array_map(static fn($r) => round((float)$r['bmi_score'], 1), $chron);

$displayName = $user['full_name'] ?: $user['username'];
$latestAge = ($latest && $latest['age'] !== null) ? (int)$latest['age'] : ($user['age'] !== null ? (int)$user['age'] : null);
$bmiVal = $latest ? (float)$latest['bmi_score'] : null;
$bmiPos = $bmiVal !== null ? max(0, min(100, (($bmiVal - 10) / 30) * 100)) : 0;
$bmiCat = $latest ? ($latest['bmi_category'] ?: bp_bmi_category($bmiVal, $latestAge)) : '';
$bmiColor = $latest ? bp_bmi_color_class($bmiVal, $latestAge) : 'neutral';

bp_render_header('Dashboard', 'dashboard', ['charts' => true, 'units' => $units]);
?>
<div class="page-header">
    <div>
        <h1>Welcome back, <?= bp_e($displayName) ?></h1>
        <p>Overview of your latest body metrics, energy estimates, and progress trends.</p>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="calculators.php" class="btn btn-primary btn-sm">New Assessment</a>
        <a href="meal-planner.php" class="btn btn-secondary btn-sm">AI Meal Planner</a>
    </div>
</div>

<?php if (!empty($user['email']) && empty($user['email_verified_at'])): ?>
<div class="alert alert-warning mb-3" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
    <span>Your email address is not verified yet. Verify it to enable password recovery.</span>
    <a href="verify-email.php?pending=1" class="btn btn-secondary btn-sm">Verify Email</a>
</div>
<?php endif; ?>

<?php if (!$latest): ?>
<div class="panel empty-state mb-3">
    <div class="empty-state-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
    </div>
    <h3>Start your BioPulse baseline</h3>
    <p>No health assessments are saved yet. Run your first calculation to populate your BMI overview, BMR/TDEE summary, and progress charts.</p>
    <a href="calculators.php" class="btn btn-primary">Open Health Calculators</a>
</div>
<?php else: ?>
<div class="grid-4 mb-3">
    <div class="stat-tile">
        <div class="stat-label">Current BMI (estimate)</div>
        <div class="stat-value"><?= bp_e(number_format($bmiVal, 1)) ?></div>
        <div class="stat-meta"><span class="badge badge-<?= bp_e($bmiColor) ?>"><?= bp_e($bmiCat) ?></span></div>
    </div>
    <div class="stat-tile">
        <div class="stat-label">Latest Weight</div>
        <div class="stat-value" data-kg="<?= bp_e($latest['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$latest['weight_kg'], $units)) ?></div>
        <div class="stat-meta">Height: <span data-cm="<?= bp_e($latest['height_cm']) ?>"><?= bp_e(bp_format_height((float)$latest['height_cm'], $units)) ?></span></div>
    </div>
    <div class="stat-tile">
        <div class="stat-label">Estimated BMR</div>
        <div class="stat-value"><?= !empty($latest['bmr_kcal']) ? bp_e(number_format((float)$latest['bmr_kcal'], 0)) : '—' ?></div>
        <div class="stat-meta"><?= !empty($latest['bmr_kcal']) ? 'kcal/day at rest' : 'Add age &amp; sex in calculator' ?></div>
    </div>
    <div class="stat-tile">
        <div class="stat-label">Estimated TDEE</div>
        <div class="stat-value"><?= !empty($latest['tdee_kcal']) ? bp_e(number_format((float)$latest['tdee_kcal'], 0)) : '—' ?></div>
        <div class="stat-meta"><?= !empty($latest['tdee_kcal']) ? 'kcal/day total energy' : 'Add age &amp; sex in calculator' ?></div>
    </div>
</div>

<?php if ($latestAge === null || $latestAge >= 18): ?>
<div class="panel mb-3">
    <div class="panel-header">
        <h2 class="panel-title">BMI Visual Reference (Adult Scale)</h2>
        <span class="tiny muted"><?= bp_e(date('M j, Y', strtotime($latest['created_at']))) ?></span>
    </div>
    <div class="bmi-scale-wrap">
        <div class="bmi-scale">
            <div class="scale-seg under" title="Underweight (< 18.5)"></div>
            <div class="scale-seg normal" title="Normal (18.5 – 24.9)"></div>
            <div class="scale-seg over" title="Overweight (25 – 29.9)"></div>
            <div class="scale-seg obese" title="Obesity (30+)"></div>
            <div class="scale-marker" style="left: <?= bp_e($bmiPos) ?>%"></div>
        </div>
        <div class="scale-labels">
            <span>Under (&lt;18.5)</span>
            <span>Normal (18.5–24.9)</span>
            <span>Over (25–29.9)</span>
            <span>Obesity (30+)</span>
        </div>
    </div>
    <p class="tiny muted mb-0">BMI is a general screening indicator and does not measure body composition or diagnose medical conditions.</p>
</div>
<?php else: ?>
<div class="alert alert-warning mb-3">
    Adult BMI classifications are not applied to users under 18. Please consult a pediatrician or registered dietitian for age- and sex-specific growth percentiles.
</div>
<?php endif; ?>

<div class="grid-2 mb-3">
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Weight Progress</h2>
            <span class="tiny muted" id="dash-weight-unit"></span>
        </div>
        <div class="chart-box"><canvas id="weightChart"></canvas></div>
    </div>
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">BMI Progress</h2>
            <a href="progress.php" class="small">Full History</a>
        </div>
        <div class="chart-box"><canvas id="bmiChart"></canvas></div>
    </div>
</div>

<div class="panel mb-3">
    <div class="panel-header">
        <h2 class="panel-title">Recent Assessment History</h2>
        <a href="progress.php" class="small">View All (<?= count($history) ?>)</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Weight</th>
                    <th>Height</th>
                    <th>BMI</th>
                    <th>Classification</th>
                    <th>BMR / TDEE</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($history, 0, 5) as $r):
                    $rbmi = (float)$r['bmi_score'];
                    $rage = $r['age'] !== null ? (int)$r['age'] : null;
                    $rcat = $r['bmi_category'] ?: bp_bmi_category($rbmi, $rage);
                ?>
                <tr>
                    <td><?= bp_e(date('M j, Y', strtotime($r['recorded_date'] ?: $r['created_at']))) ?></td>
                    <td data-kg="<?= bp_e($r['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$r['weight_kg'], $units)) ?></td>
                    <td data-cm="<?= bp_e($r['height_cm']) ?>"><?= bp_e(bp_format_height((float)$r['height_cm'], $units)) ?></td>
                    <td><strong><?= bp_e(number_format($rbmi, 1)) ?></strong></td>
                    <td><span class="badge badge-<?= bp_e(bp_bmi_color_class($rbmi, $rage)) ?>"><?= bp_e($rcat) ?></span></td>
                    <td><?= !empty($r['bmr_kcal']) ? bp_e(number_format((float)$r['bmr_kcal'], 0) . ' / ' . number_format((float)$r['tdee_kcal'], 0)) : '<span class="muted">—</span>' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title mb-2">Quick Navigation</h2>
    <div class="quick-links">
        <a href="calculators.php" class="quick-link"><strong>Health Calculators</strong><span>BMI, BMR, TDEE, WHR &amp; range</span></a>
        <a href="progress.php" class="quick-link"><strong>Progress Tracker</strong><span>Full history &amp; charts</span></a>
        <a href="meal-planner.php" class="quick-link"><strong>AI Meal Planner</strong><span>7-day sample plans</span></a>
        <a href="reports.php" class="quick-link"><strong>PDF Reports</strong><span>Download summary PDF</span></a>
        <a href="profile.php" class="quick-link"><strong>Profile &amp; Settings</strong><span>Account &amp; preferences</span></a>
    </div>
</div>

<?php if ($latest): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const labels = <?= json_encode($chartLabels) ?>;
    const weightsKg = <?= json_encode($chartWeights) ?>;
    const bmis = <?= json_encode($chartBmis) ?>;
    if (typeof Chart === 'undefined') return;

    let wChart, bChart;
    function renderCharts() {
        const isDark = document.documentElement.classList.contains('dark-mode');
        const units = window.BioPulse.getUnits();
        const accent = isDark ? '#22b3aa' : '#0e746f';
        const unitLabel = units === 'imperial' ? 'lbs' : 'kg';
        const ul = document.getElementById('dash-weight-unit');
        if (ul) ul.textContent = unitLabel;

        if (wChart) wChart.destroy();
        if (bChart) bChart.destroy();
        wChart = new Chart(document.getElementById('weightChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: `Weight (${unitLabel})`,
                    data: weightsKg.map(k => units === 'imperial' ? +(k * 2.20462262).toFixed(1) : k),
                    borderColor: accent,
                    borderWidth: 2,
                    backgroundColor: isDark ? 'rgba(34,179,170,0.12)' : 'rgba(14,116,111,0.08)',
                    tension: 0.32,
                    fill: true,
                    pointRadius: 3.5,
                    pointHoverRadius: 5.5,
                    pointBackgroundColor: accent,
                }],
            },
            options: window.BioPulse.chartOptions(unitLabel),
        });
        bChart = new Chart(document.getElementById('bmiChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'BMI',
                    data: bmis,
                    borderColor: isDark ? '#60a5fa' : '#2563eb',
                    borderWidth: 2,
                    backgroundColor: isDark ? 'rgba(96,165,250,0.12)' : 'rgba(37,99,235,0.07)',
                    tension: 0.32,
                    fill: true,
                    pointRadius: 3.5,
                    pointHoverRadius: 5.5,
                    pointBackgroundColor: isDark ? '#60a5fa' : '#2563eb',
                }],
            },
            options: window.BioPulse.chartOptions('kg/m²'),
        });
    }
    renderCharts();
    window.addEventListener('biopulse:units', renderCharts);
    window.addEventListener('biopulse:theme', renderCharts);
});
</script>
<?php endif; ?>
<?php bp_render_footer(); ?>

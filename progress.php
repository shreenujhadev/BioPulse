<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/layout.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);
$units = $user['preferred_units'] ?? 'metric';
$records = bp_all_assessments($conn, $userId, 100);

$chron = array_reverse($records);
$labels = array_map(static fn($r) => date('M j, Y', strtotime($r['recorded_date'] ?: $r['created_at'])), $chron);
$isoDates = array_map(static fn($r) => date('Y-m-d', strtotime($r['recorded_date'] ?: $r['created_at'])), $chron);
$weights = array_map(static fn($r) => round((float)$r['weight_kg'], 1), $chron);
$bmis = array_map(static fn($r) => round((float)$r['bmi_score'], 1), $chron);

$oldest = count($records) > 1 ? end($records) : null;
$newest = $records[0] ?? null;

bp_render_header('Progress Tracker', 'progress', ['charts' => true, 'gsap' => true, 'units' => $units]);
?>
<div class="page-header">
    <div>
        <h1>Health History &amp; Progress Tracker</h1>
        <p>Compare historical assessments, visualize weight &amp; BMI changes, and manage individual records.</p>
    </div>
    <div class="page-header-actions">
        <a href="api/report_pdf.php" class="btn btn-secondary btn-sm">Download PDF</a>
        <a href="calculators.php" class="btn btn-primary btn-sm">New Assessment</a>
    </div>
</div>

<?php if (empty($records)): ?>
<div class="panel empty-state">
    <div class="empty-state-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
    </div>
    <h3>No assessment records yet</h3>
    <p>Once you run a health calculation, every snapshot will appear here with trend charts and historical comparisons.</p>
    <a href="calculators.php" class="btn btn-primary">Run First Assessment</a>
</div>
<?php else: ?>

<?php if ($oldest && $newest):
    $dw = (float)$newest['weight_kg'] - (float)$oldest['weight_kg'];
    $db = (float)$newest['bmi_score'] - (float)$oldest['bmi_score'];
?>
<div class="bento-grid mb-3">
    <div class="bento-span-6 bento-tile bento-energy bento-spotlight">
        <div class="bento-kicker">Net Weight Change (First &rarr; Latest)</div>
        <div class="bento-big copper-num" style="font-size:2.1rem;" id="cmp-weight-diff"><?= ($dw > 0 ? '+' : '') . bp_e(number_format($dw, 1)) ?> kg</div>
        <div class="bento-foot">
            <span class="muted small">Start: <span data-kg="<?= bp_e($oldest['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$oldest['weight_kg'], $units)) ?></span></span>
            <span class="badge badge-neutral"><?= bp_e(date('M j, Y', strtotime($oldest['created_at']))) ?> &rarr; <?= bp_e(date('M j, Y', strtotime($newest['created_at']))) ?></span>
        </div>
    </div>
    <div class="bento-span-3 bento-tile bento-spotlight">
        <span class="bento-kicker">Assessments</span>
        <div class="bento-big" style="font-size:2.05rem;"><?= count($records) ?></div>
        <span class="tiny muted mt-auto">Saved snapshots</span>
    </div>
    <div class="bento-span-3 bento-tile bento-spotlight">
        <span class="bento-kicker">BMI Delta</span>
        <div class="bento-big" style="font-size:2.05rem;"><?= ($db > 0 ? '+' : '') . bp_e(number_format($db, 1)) ?></div>
        <span class="tiny muted mt-auto"><?= bp_e(number_format((float)$oldest['bmi_score'], 1)) ?> &rarr; <?= bp_e(number_format((float)$newest['bmi_score'], 1)) ?></span>
    </div>
</div>
<?php endif; ?>

<!-- Full-Width Editorial Weight Hero Chart -->
<section class="prog-hero-chart ds-crown bento-spotlight mb-3">
    <div class="panel-header">
        <div>
            <span class="ds-eyebrow">Primary Trajectory</span>
            <h2 class="panel-title mt-1">Weight Over Time</h2>
        </div>
        <span class="badge badge-neutral" id="prog-w-unit"></span>
    </div>
    <div class="range-filter-bar">
        <div class="range-pills" role="group" aria-label="Filter date range">
            <button type="button" class="range-pill active" data-range="all">All</button>
            <button type="button" class="range-pill" data-range="90">90D</button>
            <button type="button" class="range-pill" data-range="30">30D</button>
            <button type="button" class="range-pill" data-range="7">7D</button>
        </div>
        <div class="window-stats" id="prog-window-stats"></div>
    </div>
    <div class="chart-box" id="prog-w-box"><canvas id="progWeightChart"></canvas></div>
    <div class="viz-empty-note hidden" id="prog-range-empty">Fewer than 2 recorded assessments fall in this date window. Select a wider range or log a new assessment to plot a curve.</div>
</section>

<!-- Golden-Ratio BMI Chart + Chronological Summary -->
<div class="ds-golden mb-3">
    <div class="panel bento-spotlight">
        <div class="panel-header">
            <h2 class="panel-title">BMI Trend</h2>
            <span class="tiny muted">BMI (kg/m&sup2;)</span>
        </div>
        <div class="chart-box"><canvas id="progBmiChart"></canvas></div>
    </div>
    <div class="panel bento-spotlight">
        <span class="ds-eyebrow">Chronological Highlights</span>
        <h2 class="panel-title mt-1 mb-2">Assessment Milestones</h2>
        <div class="prog-chronology">
            <?php foreach (array_slice($records, 0, 5) as $mr):
                $mbmi = (float)$mr['bmi_score'];
                $mage = $mr['age'] !== null ? (int)$mr['age'] : null;
                $mcat = $mr['bmi_category'] ?: bp_bmi_category($mbmi, $mage);
            ?>
            <div class="prog-entry">
                <span class="prog-entry-dot" aria-hidden="true"></span>
                <div class="prog-entry-date">
                    <?= bp_e(date('M j', strtotime($mr['recorded_date'] ?: $mr['created_at']))) ?>
                    <small><?= bp_e(date('Y', strtotime($mr['recorded_date'] ?: $mr['created_at']))) ?></small>
                </div>
                <div class="prog-entry-metrics">
                    <strong data-kg="<?= bp_e($mr['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$mr['weight_kg'], $units)) ?></strong>
                    <span class="muted small">BMI <?= bp_e(number_format($mbmi, 1)) ?></span>
                </div>
                <div class="prog-entry-right">
                    <span class="badge badge-<?= bp_e(bp_bmi_color_class($mbmi, $mage)) ?>"><?= bp_e($mcat) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="ds-rule">Full Historical Ledger</div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Saved Assessments (<?= count($records) ?>)</h2>
    </div>
    <div class="table-scroll-hint" aria-hidden="true">Swipe sideways to view all columns &rarr;</div>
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
                    <th>WHR</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="records-tbody">
                <?php foreach ($records as $r):
                    $bmi = (float)$r['bmi_score'];
                    $rage = $r['age'] !== null ? (int)$r['age'] : null;
                    $cat = $r['bmi_category'] ?: bp_bmi_category($bmi, $rage);
                ?>
                <tr data-row="<?= bp_e($r['record_type'] . '-' . $r['id']) ?>">
                    <td>
                        <div><?= bp_e(date('M j, Y', strtotime($r['recorded_date'] ?: $r['created_at']))) ?></div>
                        <div class="tiny muted"><?= bp_e(date('g:i A', strtotime($r['created_at']))) ?></div>
                    </td>
                    <td data-kg="<?= bp_e($r['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$r['weight_kg'], $units)) ?></td>
                    <td data-cm="<?= bp_e($r['height_cm']) ?>"><?= bp_e(bp_format_height((float)$r['height_cm'], $units)) ?></td>
                    <td><strong><?= bp_e(number_format($bmi, 1)) ?></strong></td>
                    <td><span class="badge badge-<?= bp_e(bp_bmi_color_class($bmi, $rage)) ?>"><?= bp_e($cat) ?></span></td>
                    <td><?= !empty($r['bmr_kcal']) ? bp_e(number_format((float)$r['bmr_kcal'], 0) . ' / ' . number_format((float)$r['tdee_kcal'], 0)) : '<span class="muted">—</span>' ?></td>
                    <td><?= !empty($r['whr_ratio']) ? bp_e($r['whr_ratio'] . ' (' . ($r['whr_risk'] ?? '') . ')') : '<span class="muted">—</span>' ?></td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm del-rec-btn"
                            data-id="<?= (int)$r['id'] ?>"
                            data-type="<?= bp_e($r['record_type']) ?>">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const labels = <?= json_encode($labels) ?>;
    const isoDates = <?= json_encode($isoDates) ?>;
    const weightsKg = <?= json_encode($weights) ?>;
    const bmis = <?= json_encode($bmis) ?>;
    const diffKg = <?= json_encode($oldest && $newest ? round((float)$newest['weight_kg'] - (float)$oldest['weight_kg'], 2) : null) ?>;
    let activeDays = 'all';

    function filterIndices() {
        if (activeDays === 'all') return labels.map((_, i) => i);
        const cutoff = new Date();
        cutoff.setHours(0, 0, 0, 0);
        cutoff.setDate(cutoff.getDate() - Number(activeDays));
        return isoDates.reduce((acc, d, i) => {
            if (new Date(d + 'T00:00:00') >= cutoff) acc.push(i);
            return acc;
        }, []);
    }

    let wc, bc;
    function draw() {
        const u = window.BioPulse.getUnits();
        const unitLabel = u === 'imperial' ? 'lbs' : 'kg';
        const diffEl = document.getElementById('cmp-weight-diff');
        if (diffEl && diffKg !== null) {
            const val = u === 'imperial' ? diffKg * 2.20462262 : diffKg;
            diffEl.textContent = `${val > 0 ? '+' : ''}${val.toFixed(1)} ${unitLabel}`;
        }

        const idxs = filterIndices();
        const fLabels = idxs.map(i => labels[i]);
        const fWeights = idxs.map(i => u === 'imperial' ? +(weightsKg[i] * 2.20462262).toFixed(1) : weightsKg[i]);
        const fBmis = idxs.map(i => bmis[i]);

        const statsEl = document.getElementById('prog-window-stats');
        if (statsEl) {
            if (fWeights.length > 0) {
                const mn = Math.min(...fWeights).toFixed(1);
                const mx = Math.max(...fWeights).toFixed(1);
                const avg = (fWeights.reduce((a, b) => a + b, 0) / fWeights.length).toFixed(1);
                const delta = fWeights.length > 1 ? fWeights[fWeights.length - 1] - fWeights[0] : null;
                statsEl.innerHTML = `<span>${fWeights.length} pt${fWeights.length === 1 ? '' : 's'}</span>`
                    + `<span>Min <strong>${mn}</strong></span>`
                    + `<span>Max <strong>${mx}</strong></span>`
                    + `<span>Avg <strong>${avg} ${unitLabel}</strong></span>`
                    + (delta !== null ? `<span>Delta <strong>${delta > 0 ? '+' : ''}${delta.toFixed(1)} ${unitLabel}</strong></span>` : '');
            } else {
                statsEl.innerHTML = '<span>0 records in window</span>';
            }
        }

        const emptyNote = document.getElementById('prog-range-empty');
        const wBox = document.getElementById('prog-w-box');
        if (emptyNote && wBox) {
            const tooFew = fLabels.length < 2;
            emptyNote.classList.toggle('hidden', !tooFew);
            wBox.classList.toggle('hidden', tooFew && fLabels.length === 0);
        }

        if (typeof Chart === 'undefined') return;
        const isDark = document.documentElement.classList.contains('dark-mode');
        document.getElementById('prog-w-unit').textContent = unitLabel;
        const accent = '#b98263';
        const secondary = isDark ? '#a1ada5' : '#53675f';
        if (wc) wc.destroy();
        if (bc) bc.destroy();
        const wCtx = document.getElementById('progWeightChart').getContext('2d');
        const bCtx = document.getElementById('progBmiChart').getContext('2d');
        const wGrad = wCtx.createLinearGradient(0, 0, 0, 290);
        wGrad.addColorStop(0, isDark ? 'rgba(185,130,99,0.3)' : 'rgba(185,130,99,0.22)');
        wGrad.addColorStop(1, 'rgba(185,130,99,0)');
        const bGrad = bCtx.createLinearGradient(0, 0, 0, 240);
        bGrad.addColorStop(0, isDark ? 'rgba(161,173,165,0.26)' : 'rgba(83,103,95,0.22)');
        bGrad.addColorStop(1, 'rgba(83,103,95,0)');
        const plugins = window.BioPulse.crosshairPlugin ? [window.BioPulse.crosshairPlugin] : [];

        wc = new Chart(wCtx, {
            type: 'line',
            data: {
                labels: fLabels,
                datasets: [{
                    data: fWeights,
                    borderColor: accent,
                    borderWidth: 2.2,
                    backgroundColor: wGrad,
                    fill: true,
                    tension: 0.38,
                    pointRadius: 3.5,
                    pointHoverRadius: 6,
                    pointHoverBorderWidth: 2.5,
                    pointHoverBorderColor: isDark ? '#232b2e' : '#f6f4ef',
                    pointBackgroundColor: accent,
                }],
            },
            options: window.BioPulse.chartOptions(unitLabel),
            plugins,
        });
        bc = new Chart(bCtx, {
            type: 'line',
            data: {
                labels: fLabels,
                datasets: [{
                    data: fBmis,
                    borderColor: secondary,
                    borderWidth: 2.2,
                    backgroundColor: bGrad,
                    fill: true,
                    tension: 0.38,
                    pointRadius: 3.5,
                    pointHoverRadius: 6,
                    pointHoverBorderWidth: 2.5,
                    pointHoverBorderColor: isDark ? '#232b2e' : '#f6f4ef',
                    pointBackgroundColor: secondary,
                }],
            },
            options: window.BioPulse.chartOptions('kg/m²'),
            plugins,
        });
    }

    document.querySelectorAll('.range-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            activeDays = btn.getAttribute('data-range');
            document.querySelectorAll('.range-pill').forEach(b => b.classList.toggle('active', b === btn));
            draw();
        });
    });
    draw();
    window.addEventListener('biopulse:units', draw);
    window.addEventListener('biopulse:theme', draw);
    window.addEventListener('biopulse:progress-charts-reveal', () => {
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            if (wc) { wc.reset(); wc.update(); }
            if (bc) { bc.reset(); bc.update(); }
        }
    });

    document.querySelectorAll('.del-rec-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Delete this health assessment record permanently?')) return;
            const id = Number(btn.getAttribute('data-id'));
            const record_type = btn.getAttribute('data-type');
            btn.disabled = true;
            const res = await window.BioPulse.postJson('api/records.php', { id, record_type });
            if (res.status === 'success') {
                document.querySelector(`[data-row="${record_type}-${id}"]`)?.remove();
                window.BioPulse.toast('Record deleted.', 'success');
            } else {
                btn.disabled = false;
                window.BioPulse.toast(res.message || 'Could not delete record.', 'error');
            }
        });
    });
});
</script>
<?php endif; ?>
<?php bp_render_footer(); ?>

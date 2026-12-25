<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/layout.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);
$units = $user['preferred_units'] ?? 'metric';
$history = bp_all_assessments($conn, $userId, 50);
$latest = $history[0] ?? null;
$latestAge = ($latest && $latest['age'] !== null) ? (int)$latest['age'] : ($user['age'] !== null ? (int)$user['age'] : null);

bp_render_header('PDF Reports', 'reports', ['units' => $units]);
?>
<div class="page-header">
    <div>
        <h1>Downloadable PDF Health Reports</h1>
        <p>Export a formatted BioPulse PDF summary with your measurements, progress history, wellness suggestions, and disclaimers.</p>
    </div>
    <?php if ($latest): ?>
    <div class="page-header-actions">
        <a href="api/report_pdf.php?units=<?= bp_e($units) ?>" id="download-pdf-btn" class="btn btn-primary">Download PDF Report</a>
    </div>
    <?php endif; ?>
</div>

<?php if (!$latest): ?>
<div class="panel empty-state">
    <div class="empty-state-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    </div>
    <h3>No report data yet</h3>
    <p>Complete your first health assessment to generate downloadable PDF reports.</p>
    <a href="calculators.php" class="btn btn-primary">Open Health Calculators</a>
</div>
<?php else: ?>
<div class="grid-asymmetric">
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Report Preview (Latest Assessment)</h2>
            <span class="tiny muted"><?= bp_e(date('F j, Y', strtotime($latest['created_at']))) ?></span>
        </div>
        <div class="preview-row"><span class="muted">Account</span><strong><?= bp_e($user['full_name'] ?: $user['username']) ?></strong></div>
        <div class="preview-row"><span class="muted">Height</span><strong data-cm="<?= bp_e($latest['height_cm']) ?>"><?= bp_e(bp_format_height((float)$latest['height_cm'], $units)) ?></strong></div>
        <div class="preview-row"><span class="muted">Weight</span><strong data-kg="<?= bp_e($latest['weight_kg']) ?>"><?= bp_e(bp_format_weight((float)$latest['weight_kg'], $units)) ?></strong></div>
        <div class="preview-row"><span class="muted">BMI (estimate)</span><strong><?= bp_e(number_format((float)$latest['bmi_score'], 1)) ?> — <?= bp_e($latest['bmi_category'] ?: bp_bmi_category((float)$latest['bmi_score'], $latestAge)) ?></strong></div>
        <div class="preview-row"><span class="muted">Estimated BMR / TDEE</span><strong><?= !empty($latest['bmr_kcal']) ? bp_e(number_format((float)$latest['bmr_kcal'], 0) . ' / ' . number_format((float)$latest['tdee_kcal'], 0) . ' kcal') : 'Not recorded' ?></strong></div>
        <div class="preview-row"><span class="muted">Waist-to-Hip Ratio</span><strong><?= !empty($latest['whr_ratio']) ? bp_e($latest['whr_ratio'] . ' (' . ($latest['whr_risk'] ?? '') . ')') : 'Not recorded' ?></strong></div>
        <div class="preview-row"><span class="muted">Assessments included</span><strong><?= count($history) ?> record(s)</strong></div>

        <?php if (!empty($latest['ai_suggestion'])): ?>
        <div class="ai-box mt-2">
            <div class="ai-box-label">Included General Wellness Note</div>
            <div><?= bp_e($latest['ai_suggestion']) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2 class="panel-title mb-1">Export Options</h2>
        <p class="small muted mb-2">Choose the measurement unit system for your downloaded A4 PDF report.</p>
        <div class="stack" style="gap:10px;">
            <a href="api/report_pdf.php?units=metric" class="btn btn-primary btn-block pdf-dl-link">Download PDF (Metric: kg / cm)</a>
            <a href="api/report_pdf.php?units=imperial" class="btn btn-secondary btn-block pdf-dl-link">Download PDF (Imperial: lb / ft-in)</a>
        </div>
        <p class="tiny muted mt-2 mb-0">Generated using BioPulse's built-in pure-PHP PDF 1.4 engine—works locally without external binaries.</p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const dl = document.getElementById('download-pdf-btn');
    function syncPdfHref(u) {
        if (dl) dl.href = `api/report_pdf.php?units=${encodeURIComponent(u)}`;
    }
    syncPdfHref(window.BioPulse.getUnits());
    window.addEventListener('biopulse:units', e => syncPdfHref(e.detail.units));

    async function handlePdfDownload(e, link) {
        e.preventDefault();
        if (link.dataset.busy === '1') return;
        link.dataset.busy = '1';
        const origHtml = link.innerHTML;
        link.classList.add('disabled');
        link.innerHTML = '<span class="spinner"></span> Generating PDF...';
        try {
            const res = await fetch(link.href, { credentials: 'same-origin' });
            if (res.status === 401) {
                window.BioPulse.toast('Session expired. Redirecting to sign in...', 'error');
                setTimeout(() => { window.location.href = 'login.php?reason=session_invalid'; }, 1000);
                return;
            }
            if (!res.ok) {
                throw new Error('Could not generate PDF report.');
            }
            const blob = await res.blob();
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `BioPulse-Health-Report-${new Date().toISOString().slice(0, 10)}.pdf`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            window.BioPulse.toast('PDF health report downloaded.', 'success');
        } catch (err) {
            window.BioPulse.toast(err.message || 'PDF download failed. Please try again.', 'error');
        } finally {
            link.dataset.busy = '0';
            link.classList.remove('disabled');
            link.innerHTML = origHtml;
        }
    }

    if (dl) dl.addEventListener('click', (e) => handlePdfDownload(e, dl));
    document.querySelectorAll('.pdf-dl-link').forEach(link => {
        link.addEventListener('click', (e) => handlePdfDownload(e, link));
    });
});
</script>
<?php endif; ?>
<?php bp_render_footer(); ?>

<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/layout.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);
$units = $user['preferred_units'] ?? 'metric';
$latest = bp_latest_assessment($conn, $userId);
$safety = bp_safety_profile(
    $user['age'] !== null ? (int)$user['age'] : null,
    !empty($user['is_pregnant_or_postpartum']),
    !empty($user['medical_notes_flag'])
);

bp_render_header('Health Calculators', 'calculators', ['user' => $user, 'units' => $units, 'gsap' => true]);
?>
<div class="page-header">
    <div>
        <h1>Health Calculators</h1>
        <p>Calculate BMI, BMR, TDEE, Waist-to-Hip Ratio, and Healthy Weight Reference Range and save results to your history.</p>
    </div>
</div>

<?php if (!empty($safety['warnings'])): ?>
<div class="alert alert-warning">
    <?php foreach ($safety['warnings'] as $w): ?><div><?= bp_e($w) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="grid-asymmetric">
    <form id="bp-calc-form" class="panel" novalidate>
        <div class="panel-header">
            <h2 class="panel-title">Your Measurements</h2>
            <a href="profile.php#measurements" class="tiny muted" id="calc-unit-indicator" title="Change measurement units in Settings"></a>
        </div>

        <div id="metric-inputs">
            <div class="slider-row">
                <div class="slider-top">
                    <label class="form-label mb-0" for="w-kg">Weight (kg) *</label>
                    <input type="number" id="w-kg" step="0.1" min="20" max="300" value="<?= bp_e($latest['weight_kg'] ?? 70) ?>" required>
                </div>
                <input type="range" id="w-kg-range" class="bp-slider" min="25" max="200" step="0.5" value="<?= bp_e(min(200, max(25, (float)($latest['weight_kg'] ?? 70)))) ?>">
            </div>

            <div class="slider-row">
                <div class="slider-top">
                    <label class="form-label mb-0" for="h-cm">Height (cm) *</label>
                    <input type="number" id="h-cm" step="0.1" min="90" max="250" value="<?= bp_e($latest['height_cm'] ?? 172) ?>" required>
                </div>
                <input type="range" id="h-cm-range" class="bp-slider" min="110" max="230" step="0.5" value="<?= bp_e(min(230, max(110, (float)($latest['height_cm'] ?? 172)))) ?>">
            </div>
        </div>

        <div id="imperial-inputs" class="hidden">
            <div class="form-group">
                <label class="form-label" for="w-lbs">Weight (lbs) *</label>
                <input type="number" id="w-lbs" step="0.1" min="44" max="660" value="154">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="h-ft">Height (ft) *</label>
                    <input type="number" id="h-ft" min="3" max="8" value="5">
                </div>
                <div class="form-group">
                    <label class="form-label" for="h-in">Height (in) *</label>
                    <input type="number" id="h-in" min="0" max="11.9" step="0.1" value="8">
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="c-age">Age (years)</label>
                <input type="number" id="c-age" min="5" max="110" value="<?= bp_e($user['age'] ?? '') ?>" placeholder="Required for BMR &amp; age checks">
            </div>
            <div class="form-group">
                <label class="form-label" for="c-sex">Sex (for BMR &amp; WHR)</label>
                <select id="c-sex">
                    <option value="">Select...</option>
                    <option value="male" <?= ($user['sex'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($user['sex'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    <option value="other" <?= ($user['sex'] ?? '') === 'other' ? 'selected' : '' ?>>Other / Midpoint</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="c-waist" id="lbl-waist">Waist (cm, optional)</label>
                <input type="number" id="c-waist" step="0.1" min="35" max="220" placeholder="For Waist-to-Hip Ratio">
            </div>
            <div class="form-group">
                <label class="form-label" for="c-hip" id="lbl-hip">Hip (cm, optional)</label>
                <input type="number" id="c-hip" step="0.1" min="45" max="240" placeholder="For Waist-to-Hip Ratio">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="c-activity">Activity Level (for TDEE)</label>
                <select id="c-activity">
                    <?php foreach (BP_ACTIVITY_MULTIPLIERS as $k => $info): ?>
                    <option value="<?= bp_e($k) ?>" <?= ($user['activity_level'] ?? 'moderate') === $k ? 'selected' : '' ?>><?= bp_e($info['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="c-date">Assessment Date</label>
                <input type="date" id="c-date" min="1900-01-01" max="<?= bp_e(date('Y-m-d')) ?>" value="<?= bp_e(date('Y-m-d')) ?>">
                <div class="tiny muted mt-1">Past or today only (no future dates).</div>
            </div>
        </div>

        <div class="alert alert-error hidden mb-2" id="calc-error-box" role="alert"></div>
        <button type="submit" id="calc-submit-btn" class="btn btn-primary btn-block btn-lg">Calculate &amp; Save Assessment</button>
    </form>

    <div class="stack">
        <div class="panel panel-accent" id="calc-results">
            <div class="panel-header">
                <h2 class="panel-title">Calculated Results</h2>
                <span class="badge badge-neutral" id="res-cat">Ready</span>
            </div>

            <div class="grid-2 calc-primary-grid mb-2" style="gap:10px;">
                <div class="meal-item">
                    <div class="meal-slot">1. BMI Score</div>
                    <div class="stat-value tabular" style="font-size:1.85rem;" id="res-bmi">--</div>
                </div>
                <div class="meal-item">
                    <div class="meal-slot">5. Healthy Weight Reference</div>
                    <div class="meal-name mt-1" id="res-range">--</div>
                    <div class="tiny muted" id="res-range-sub">Adult BMI 18.5–24.9 estimate</div>
                </div>
            </div>

            <div class="bmi-scale-wrap" id="res-scale-wrap">
                <div class="bmi-scale">
                    <div class="scale-seg under"></div>
                    <div class="scale-seg normal"></div>
                    <div class="scale-seg over"></div>
                    <div class="scale-seg obese"></div>
                    <div class="scale-marker" id="res-marker" style="left:0%"></div>
                </div>
                <div class="scale-labels">
                    <span>Under (&lt;18.5)</span><span>Normal</span><span>Over</span><span>Obesity (30+)</span>
                </div>
            </div>

            <div class="grid-3 calc-secondary-grid mt-2" style="gap:10px;">
                <div class="meal-item">
                    <div class="meal-slot">2. BMR</div>
                    <div class="meal-name" id="res-bmr">--</div>
                    <div class="tiny muted">Mifflin-St Jeor</div>
                </div>
                <div class="meal-item">
                    <div class="meal-slot">3. TDEE</div>
                    <div class="meal-name" id="res-tdee">--</div>
                    <div class="tiny muted">Daily energy est.</div>
                </div>
                <div class="meal-item">
                    <div class="meal-slot">4. Waist-to-Hip</div>
                    <div class="meal-name" id="res-whr">--</div>
                    <div class="tiny muted" id="res-whr-risk">Optional</div>
                </div>
            </div>

            <div class="calc-viz-box hidden" id="res-weight-viz">
                <div class="calc-viz-label">Weight vs Healthy Adult Reference</div>
                <div id="res-weight-viz-body"></div>
            </div>

            <div class="calc-viz-box hidden" id="res-energy-viz">
                <div class="calc-viz-label">Estimated Energy Expenditure Split (BMR vs Activity)</div>
                <div id="res-energy-viz-body"></div>
            </div>

            <div class="calc-viz-box hidden" id="res-whr-viz">
                <div class="calc-viz-label">Waist-to-Hip Ratio Screening Scale (WHO)</div>
                <div id="res-whr-viz-body"></div>
            </div>

            <div class="ai-box mt-2 hidden" id="res-note-box">
                <div class="ai-box-label">General Wellness Note</div>
                <div id="res-note-text"></div>
            </div>

            <div class="alert alert-warning mt-2 hidden" id="res-safety-box"></div>
        </div>

        <div class="stack" style="gap:8px;">
            <details class="metric-info">
                <summary>BMI &amp; Healthy Weight Reference (limitations)</summary>
                <p>BMI = weight (kg) / height (m)&sup2;. It is a population screening tool—not a measure of body fat percentage, muscle mass, or bone density. Adult cutoffs (18.5–24.9) do NOT apply to children and adolescents under 18; consult a pediatrician for age- and sex-specific growth percentiles.</p>
            </details>
            <details class="metric-info">
                <summary>BMR &amp; TDEE (Mifflin-St Jeor formula)</summary>
                <p>Basal Metabolic Rate (BMR) estimates energy burned at complete rest. Total Daily Energy Expenditure (TDEE) multiplies BMR by an activity factor. Actual metabolism varies by muscle mass, genetics, sleep, and medical conditions.</p>
            </details>
            <details class="metric-info">
                <summary>Waist-to-Hip Ratio (WHR)</summary>
                <p>WHR = waist / hip circumference. WHO screening cutoffs for adults suggest lower risk at &le;0.90 (men) and &le;0.80 (women). Adult risk bands do not apply under age 18.</p>
            </details>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const wKg = document.getElementById('w-kg');
    const wKgRange = document.getElementById('w-kg-range');
    const hCm = document.getElementById('h-cm');
    const hCmRange = document.getElementById('h-cm-range');
    const wLbs = document.getElementById('w-lbs');
    const hFt = document.getElementById('h-ft');
    const hIn = document.getElementById('h-in');
    const waistEl = document.getElementById('c-waist');
    const hipEl = document.getElementById('c-hip');

    function syncSliders() {
        wKgRange.value = Math.min(200, Math.max(25, Number(wKg.value) || 70));
        hCmRange.value = Math.min(230, Math.max(110, Number(hCm.value) || 172));
    }
    wKg.addEventListener('input', syncSliders);
    wKgRange.addEventListener('input', () => { wKg.value = wKgRange.value; });
    hCm.addEventListener('input', syncSliders);
    hCmRange.addEventListener('input', () => { hCm.value = hCmRange.value; });

    function setImperialHeightFromCm(cmVal) {
        const totalIn = Number(cmVal || 172) / 2.54;
        let ft = Math.floor(totalIn / 12);
        let inch = Math.round(totalIn - ft * 12);
        if (inch === 12) { ft += 1; inch = 0; }
        hFt.value = ft;
        hIn.value = inch;
    }

    let activeUnit = window.BioPulse.getUnits();
    function applyUnitView(u) {
        const prev = activeUnit;
        activeUnit = u;
        const isMetric = u === 'metric';
        document.getElementById('metric-inputs').classList.toggle('hidden', !isMetric);
        document.getElementById('imperial-inputs').classList.toggle('hidden', isMetric);
        wKg.disabled = !isMetric;
        wKg.required = isMetric;
        hCm.disabled = !isMetric;
        hCm.required = isMetric;
        wLbs.disabled = isMetric;
        wLbs.required = !isMetric;
        hFt.disabled = isMetric;
        hFt.required = !isMetric;
        hIn.disabled = isMetric;
        hIn.required = !isMetric;

        document.getElementById('calc-unit-indicator').textContent = isMetric ? 'Metric (kg / cm)' : 'Imperial (lbs / ft-in)';
        document.getElementById('lbl-waist').textContent = isMetric ? 'Waist (cm, optional)' : 'Waist (in, optional)';
        document.getElementById('lbl-hip').textContent = isMetric ? 'Hip (cm, optional)' : 'Hip (in, optional)';
        waistEl.min = isMetric ? '35' : '14';
        waistEl.max = isMetric ? '220' : '87';
        hipEl.min = isMetric ? '45' : '18';
        hipEl.max = isMetric ? '240' : '95';

        if (!isMetric && prev !== 'imperial') {
            wLbs.value = (Number(wKg.value || 70) * 2.20462262).toFixed(1);
            setImperialHeightFromCm(hCm.value);
            if (waistEl.value) waistEl.value = (Number(waistEl.value) / 2.54).toFixed(1);
            if (hipEl.value) hipEl.value = (Number(hipEl.value) / 2.54).toFixed(1);
        } else if (isMetric && prev !== 'metric') {
            wKg.value = (Number(wLbs.value || 154) / 2.20462262).toFixed(1);
            hCm.value = ((Number(hFt.value || 5) * 12 + Number(hIn.value || 8)) * 2.54).toFixed(1);
            if (waistEl.value) waistEl.value = (Number(waistEl.value) * 2.54).toFixed(1);
            if (hipEl.value) hipEl.value = (Number(hipEl.value) * 2.54).toFixed(1);
            syncSliders();
        }
    }
    wLbs.value = (Number(wKg.value) * 2.20462262).toFixed(1);
    setImperialHeightFromCm(hCm.value);
    applyUnitView(activeUnit);
    window.addEventListener('biopulse:units', e => applyUnitView(e.detail.units));

    function getStandardized() {
        const u = window.BioPulse.getUnits();
        if (u === 'imperial') {
            return {
                weight_kg: Number(wLbs.value) / 2.20462262,
                height_cm: (Number(hFt.value) * 12 + Number(hIn.value)) * 2.54,
                waist_cm: waistEl.value ? Number(waistEl.value) * 2.54 : '',
                hip_cm: hipEl.value ? Number(hipEl.value) * 2.54 : '',
            };
        }
        return {
            weight_kg: Number(wKg.value),
            height_cm: Number(hCm.value),
            waist_cm: waistEl.value ? Number(waistEl.value) : '',
            hip_cm: hipEl.value ? Number(hipEl.value) : '',
        };
    }

    document.getElementById('bp-calc-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('calc-submit-btn');
        const errBox = document.getElementById('calc-error-box');
        errBox.classList.add('hidden');
        errBox.textContent = '';
        document.querySelectorAll('#bp-calc-form .input-error').forEach(el => el.classList.remove('input-error'));
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Calculating...';

        const std = getStandardized();
        const payload = {
            ...std,
            age: document.getElementById('c-age').value,
            sex: document.getElementById('c-sex').value,
            activity_level: document.getElementById('c-activity').value,
            recorded_date: document.getElementById('c-date').value,
            units: window.BioPulse.getUnits(),
        };

        try {
            const res = await window.BioPulse.postJson('api/calculate.php', payload);
            if (res.status !== 'success') {
                const msg = res.message || 'Calculation failed.';
                errBox.textContent = msg;
                errBox.classList.remove('hidden');
                if (res.errors) {
                    const fieldMap = {
                        weight: window.BioPulse.getUnits() === 'imperial' ? 'w-lbs' : 'w-kg',
                        height: window.BioPulse.getUnits() === 'imperial' ? 'h-ft' : 'h-cm',
                        waist: 'c-waist',
                        hip: 'c-hip',
                        age: 'c-age',
                        recorded_date: 'c-date',
                    };
                    Object.keys(res.errors).forEach(k => {
                        const target = document.getElementById(fieldMap[k]);
                        if (target) target.classList.add('input-error');
                    });
                }
                window.BioPulse.toast(msg, 'error');
            } else {
                const m = res.metrics;
                const u = window.BioPulse.getUnits();
                document.getElementById('res-bmi').textContent = m.bmi_score.toFixed(1);
                const cat = document.getElementById('res-cat');
                cat.textContent = m.bmi_category;
                cat.className = `badge badge-${m.bmi_color_class}`;

                const scaleWrap = document.getElementById('res-scale-wrap');
                if (m.is_minor) {
                    scaleWrap.classList.add('hidden');
                    document.getElementById('res-range').textContent = 'Not applicable (<18)';
                    document.getElementById('res-range-sub').textContent = 'Use pediatric growth percentiles';
                } else {
                    scaleWrap.classList.remove('hidden');
                    const pos = Math.max(0, Math.min(100, ((m.bmi_score - 10) / 30) * 100));
                    document.getElementById('res-marker').style.left = `${pos}%`;
                    document.getElementById('res-range').textContent =
                        `${window.BioPulse.formatWeight(m.healthy_weight_min_kg, u)} – ${window.BioPulse.formatWeight(m.healthy_weight_max_kg, u)}`;
                    document.getElementById('res-range-sub').textContent = 'Adult BMI 18.5–24.9 estimate';
                }

                document.getElementById('res-bmr').textContent = m.bmr_kcal ? `${Math.round(m.bmr_kcal)} kcal` : 'Add age & sex';
                document.getElementById('res-tdee').textContent = m.tdee_kcal ? `${Math.round(m.tdee_kcal)} kcal` : 'Add age & sex';
                document.getElementById('res-whr').textContent = m.whr_ratio ? m.whr_ratio.toFixed(2) : '—';
                document.getElementById('res-whr-risk').textContent = m.whr_risk || 'Add waist & hip';

                const wViz = document.getElementById('res-weight-viz');
                const wBody = document.getElementById('res-weight-viz-body');
                if (!m.is_minor && m.healthy_weight_min_kg && m.healthy_weight_max_kg) {
                    const pad = Math.max(12, (m.healthy_weight_max_kg - m.healthy_weight_min_kg) * 0.55);
                    const sMin = Math.max(20, m.healthy_weight_min_kg - pad);
                    const sMax = m.healthy_weight_max_kg + pad;
                    const span = Math.max(1, sMax - sMin);
                    const bLeft = Math.max(0, Math.min(100, ((m.healthy_weight_min_kg - sMin) / span) * 100));
                    const bWidth = Math.max(4, Math.min(100 - bLeft, ((m.healthy_weight_max_kg - m.healthy_weight_min_kg) / span) * 100));
                    const wPin = Math.max(1.5, Math.min(98.5, ((std.weight_kg - sMin) / span) * 100));
                    const st = std.weight_kg < m.healthy_weight_min_kg ? ['Below est. ref.', 'info']
                        : (std.weight_kg > m.healthy_weight_max_kg ? ['Above est. ref.', 'warning'] : ['Within est. ref.', 'normal']);
                    wBody.innerHTML = `<div class="viz-range"><div class="viz-range-head"><span class="viz-status viz-tone-${st[1]}">${st[0]}</span><span class="viz-range-vals">${window.BioPulse.formatWeight(std.weight_kg, u)} logged</span></div><div class="viz-range-track"><span class="viz-range-band" style="left:${bLeft.toFixed(1)}%;width:${bWidth.toFixed(1)}%"></span><span class="viz-range-pin viz-tone-${st[1]}" style="left:${wPin.toFixed(1)}%"></span></div><div class="viz-range-labels"><span>Est. ref. (BMI 18.5–24.9)</span><span>Not a personal target</span></div></div>`;
                    wViz.classList.remove('hidden');
                } else {
                    wViz.classList.add('hidden');
                }

                const eViz = document.getElementById('res-energy-viz');
                const eBody = document.getElementById('res-energy-viz-body');
                if (m.bmr_kcal && m.tdee_kcal && m.tdee_kcal > 0) {
                    const bmrPct = Math.max(25, Math.min(92, Math.round((m.bmr_kcal / m.tdee_kcal) * 100)));
                    const actPct = 100 - bmrPct;
                    const actKcal = Math.max(0, Math.round(m.tdee_kcal - m.bmr_kcal));
                    eBody.innerHTML = `<div class="viz-energy"><div class="viz-energy-track"><span class="viz-seg-bmr" style="width:${bmrPct}%"></span><span class="viz-seg-act" style="width:${actPct}%"></span></div><div class="viz-energy-legend"><span class="viz-leg-item"><i class="viz-dot viz-dot-bmr"></i>Resting (BMR) <strong>${Math.round(m.bmr_kcal)}</strong> kcal (${bmrPct}%)</span><span class="viz-leg-item"><i class="viz-dot viz-dot-act"></i>Activity est. <strong>${actKcal}</strong> kcal (${actPct}%)</span></div></div>`;
                    eViz.classList.remove('hidden');
                } else {
                    eViz.classList.add('hidden');
                }

                const rViz = document.getElementById('res-whr-viz');
                const rBody = document.getElementById('res-whr-viz-body');
                if (m.whr_ratio && !m.is_minor) {
                    const sexVal = document.getElementById('c-sex').value;
                    const c1 = sexVal === 'female' ? 0.80 : (sexVal === 'male' ? 0.90 : 0.85);
                    const c2 = sexVal === 'female' ? 0.85 : (sexVal === 'male' ? 0.99 : 0.95);
                    const span = 0.50;
                    const w1 = ((c1 - 0.65) / span) * 100;
                    const w2 = ((c2 - c1) / span) * 100;
                    const w3 = Math.max(0, 100 - w1 - w2);
                    const pin = Math.max(2, Math.min(98, ((m.whr_ratio - 0.65) / span) * 100));
                    const tone = m.whr_ratio <= c1 ? 'normal' : (m.whr_ratio <= c2 ? 'warning' : 'danger');
                    rBody.innerHTML = `<div class="viz-whr"><div class="viz-range-head"><strong class="viz-whr-val">${m.whr_ratio.toFixed(2)}</strong><span class="viz-status viz-tone-${tone}">${window.BioPulse.escapeHtml(m.whr_risk || '')}</span></div><div class="viz-seg-track"><span class="viz-seg viz-seg-low" style="width:${w1.toFixed(1)}%"></span><span class="viz-seg viz-seg-mod" style="width:${w2.toFixed(1)}%"></span><span class="viz-seg viz-seg-high" style="width:${w3.toFixed(1)}%"></span><span class="viz-seg-pin" style="left:${pin.toFixed(1)}%"></span></div><div class="viz-caption">Screening indicator only — not a clinical diagnosis.</div></div>`;
                    rViz.classList.remove('hidden');
                } else {
                    rViz.classList.add('hidden');
                }

                const noteBox = document.getElementById('res-note-box');
                noteBox.classList.remove('hidden');
                document.getElementById('res-note-text').textContent = m.wellness_note;

                const sBox = document.getElementById('res-safety-box');
                if (m.safety && m.safety.warnings && m.safety.warnings.length) {
                    sBox.classList.remove('hidden');
                    sBox.textContent = m.safety.warnings.join(' ');
                } else {
                    sBox.classList.add('hidden');
                }
                window.BioPulse.toast('Assessment calculated and saved to your history.', 'success');
                window.dispatchEvent(new CustomEvent('biopulse:calc-done', { detail: { bmi: m.bmi_score } }));
                if (window.innerWidth <= 1024) {
                    document.getElementById('calc-results').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        } catch (err) {
            const msg = 'Network error while calculating.';
            errBox.textContent = msg;
            errBox.classList.remove('hidden');
            window.BioPulse.toast(msg, 'error');
        }
        btn.disabled = false;
        btn.textContent = 'Calculate & Save Assessment';
    });
});
</script>
<?php bp_render_footer(); ?>

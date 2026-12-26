<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/layout.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);
$safety = bp_safety_profile(
    $user['age'] !== null ? (int)$user['age'] : null,
    !empty($user['is_pregnant_or_postpartum']),
    !empty($user['medical_notes_flag'])
);

bp_render_header('AI Meal Planner', 'meal', ['units' => $user['preferred_units'] ?? 'metric', 'gsap' => true]);
?>
<div class="page-header">
    <div>
        <h1>AI Meal Planner</h1>
        <p>Generate structured 7-day sample meal plans tailored to your goals, dietary preferences, cuisine, allergies, and budget.</p>
    </div>
</div>

<?php if (!empty($safety['warnings'])): ?>
<div class="alert alert-warning">
    <?php foreach ($safety['warnings'] as $w): ?><div><?= bp_e($w) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="panel mb-3">
    <form id="meal-form">
        <div class="form-row-3">
            <div class="form-group">
                <label class="form-label" for="m-goal">Primary Goal</label>
                <select id="m-goal">
                    <option value="maintenance">Weight maintenance</option>
                    <option value="loss" <?= $safety['restrict_deficit'] ? 'disabled' : '' ?>>Weight loss (gradual)<?= $safety['restrict_deficit'] ? ' — restricted' : '' ?></option>
                    <option value="gain">Muscle / healthy weight gain</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="m-diet">Dietary Preference</label>
                <select id="m-diet">
                    <option value="vegetarian">Vegetarian</option>
                    <option value="non_vegetarian">Non-Vegetarian</option>
                    <option value="vegan">Vegan</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="m-cuisine">Cuisine Preference</label>
                <select id="m-cuisine">
                    <option value="indian">Indian (everyday affordable options)</option>
                    <option value="international">International</option>
                    <option value="mixed">Mixed (Indian &amp; international)</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="m-allergies">Food Allergies &amp; Dietary Restrictions</label>
                <input type="text" id="m-allergies" maxlength="280" placeholder="e.g., peanuts, lactose, gluten, none">
            </div>
            <div class="form-group">
                <label class="form-label" for="m-budget">Budget Preference (optional)</label>
                <select id="m-budget">
                    <option value="budget">Budget-friendly (affordable staples)</option>
                    <option value="moderate">Moderate</option>
                    <option value="flexible">Flexible</option>
                </select>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
            <button type="submit" id="meal-gen-btn" class="btn btn-primary">Generate 7-Day Sample Plan</button>
            <span class="tiny muted">Generates a personalized 7-day sample plan on the BioPulse server. Typically takes 10–30 seconds.</span>
        </div>
    </form>
</div>

<div id="active-plan-wrap" class="mb-3"></div>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Saved Meal Plans</h2>
    </div>
    <div id="saved-plans-list" class="stack" style="gap:10px;">
        <div class="bp-skeleton bp-skeleton-row" aria-hidden="true"></div>
        <div class="bp-skeleton bp-skeleton-row" aria-hidden="true"></div>
        <span class="sr-only">Loading saved plans...</span>
    </div>
</div>

<p class="disclaimer-bar mt-3">Generated meal plans are sample informational guides—not medical prescriptions or clinical nutrition therapy. Nutritional values are approximations that vary by portion size and preparation. Consult a registered dietitian or physician for medical dietary needs or severe allergies.</p>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const esc = window.BioPulse.escapeHtml;
    const activeWrap = document.getElementById('active-plan-wrap');
    const savedList = document.getElementById('saved-plans-list');
    let plansCache = [];

    function renderActivePlan(record) {
        if (!record || !record.plan || !Array.isArray(record.plan.days)) {
            activeWrap.innerHTML = '';
            return;
        }
        const p = record.plan;
        const tips = Array.isArray(p.daily_tips) ? p.daily_tips.map(t => `<li>${esc(t)}</li>`).join('') : '';
        // Helper: parse explicit kcal ONLY when returned by the API (never invent calories)
        function parseExplicitKcal(text) {
            const m = String(text || '').match(/(\d{2,4})\s*k?cal/i);
            return m ? Number(m[1]) : null;
        }

        const dayCalVals = p.days.map(d => Number(d.approx_calories) || 0);
        const maxDayCal = Math.max(...dayCalVals, 0);
        const weekBarHtml = maxDayCal > 0
            ? `<div class="week-cal-bars" role="img" aria-label="Estimated daily calorie comparison across 7 days">
                ${p.days.map((d, idx) => {
                    const c = dayCalVals[idx];
                    const h = c > 0 ? Math.max(18, Math.round((c / maxDayCal) * 100)) : 8;
                    const shortDay = esc((d.day || ('D' + (idx + 1))).replace(/^Day\s*/i, 'D'));
                    return `<div class="wcb-col" title="${esc(d.day || '')}: ${c > 0 ? '~' + c + ' kcal est.' : 'Not specified'}">
                        <span class="wcb-val">${c > 0 ? c : '—'}</span>
                        <span class="wcb-fill" style="height:${h}%;"></span>
                        <span class="wcb-day">${shortDay}</span>
                    </div>`;
                }).join('')}
            </div>`
            : '';

        const daysHtml = p.days.map(d => {
            const lunch = d.lunch || {};
            const lunchNutri = lunch.nutrition || lunch.macros || '';
            const slotMeta = [
                ['breakfast', 'Breakfast', '#6f8ea9'],
                ['lunch', 'Lunch', '#b98263'],
                ['snack', 'Evening Snack', '#a1ada5'],
                ['dinner', 'Dinner', '#53675f'],
            ];
            const calParts = slotMeta.map(([key, label, col]) => {
                const m = d[key] || {};
                return { key, label, col, kcal: parseExplicitKcal(m.nutrition || m.macros || '') };
            });
            const knownParts = calParts.filter(x => x.kcal !== null && x.kcal > 0);
            const sumKnown = knownParts.reduce((a, b) => a + b.kcal, 0);
            const distHtml = knownParts.length >= 2 && sumKnown > 0
                ? `<div class="meal-cal-dist" role="img" aria-label="Explicit calorie distribution across meals">
                    <div class="meal-cal-bar">
                        ${calParts.filter(x => x.kcal > 0).map(x => `<span class="meal-cal-seg-${x.key}" style="width:${((x.kcal / sumKnown) * 100).toFixed(1)}%"></span>`).join('')}
                    </div>
                    <div class="meal-cal-legend">
                        ${calParts.map(x => `<span><i style="background:${x.col}"></i>${x.label}: ${x.kcal !== null ? x.kcal + ' kcal' : 'Not specified'}</span>`).join('')}
                    </div>
                </div>`
                : '';

            const sideSlots = ['breakfast', 'snack', 'dinner'].map(slot => {
                const m = d[slot] || {};
                const label = slot === 'snack' ? 'Evening Snack' : slot.charAt(0).toUpperCase() + slot.slice(1);
                const nutri = m.nutrition || m.macros || '';
                return `<div class="meal-mag-row meal-item">
                    <div class="meal-slot">${label}</div>
                    <div class="meal-name">${esc(m.name || '—')}</div>
                    <div class="meal-meta">${esc(m.portion || '')}${nutri ? ' • ' + esc(nutri) : ''}</div>
                </div>`;
            }).join('');
            return `
            <article class="meal-spread day-card ds-crown">
                <div class="meal-spread-head">
                    <strong class="meal-spread-day">${esc(d.day || 'Day')}</strong>
                    ${d.approx_calories ? `<span class="badge badge-neutral">~${esc(d.approx_calories)} kcal est.</span>` : ''}
                </div>
                <div class="meal-magazine-grid">
                    <div class="meal-mag-feature meal-item">
                        <div class="meal-slot">Featured &middot; Lunch</div>
                        <div class="meal-name">${esc(lunch.name || '—')}</div>
                        <div class="meal-meta">${esc(lunch.portion || '')}${lunchNutri ? ' • ' + esc(lunchNutri) : ''}</div>
                        ${d.alternatives ? `<p class="tiny muted mt-auto mb-0"><strong>Alternatives:</strong> ${esc(d.alternatives)}</p>` : ''}
                    </div>
                    <div class="meal-mag-stack">
                        ${sideSlots}
                    </div>
                </div>
                ${distHtml}
            </article>`;
        }).join('');

        activeWrap.innerHTML = `
            <div class="panel panel-accent">
                <div class="panel-header">
                    <div>
                        <span class="ds-eyebrow">Weekly Spread</span>
                        <h2 class="panel-title mt-1">${esc(record.title || p.title)}</h2>
                        <div class="tiny muted">${esc(record.goal)} • ${esc(record.diet_preference)} • ${esc(record.cuisine_preference)} • ${esc(record.budget_preference)}</div>
                    </div>
                    ${record.daily_calories_target ? `<span class="badge badge-info">~${esc(record.daily_calories_target)} kcal/day ref.</span>` : ''}
                </div>
                ${record.safety_note ? `<div class="alert alert-warning">${esc(record.safety_note)}</div>` : ''}
                ${p.summary ? `<p class="small muted ds-prose">${esc(p.summary)}</p>` : ''}
                ${weekBarHtml}
                <div class="stack" style="gap:18px;">${daysHtml}</div>
                ${tips ? `<div class="ai-box mt-3"><div class="ai-box-label">General Tips</div><ul style="margin:6px 0 0 18px; padding:0;">${tips}</ul></div>` : ''}
            </div>
        `;
        window.dispatchEvent(new CustomEvent('biopulse:meal-rendered'));
    }

    function renderSavedList() {
        if (!plansCache.length) {
            savedList.innerHTML = '<p class="muted small mb-0">No saved meal plans yet. Generate your first 7-day sample plan above.</p>';
            return;
        }
        savedList.innerHTML = plansCache.map(r => `
            <div class="preview-row saved-plan-row">
                <div class="saved-plan-meta">
                    <strong>${esc(r.title)}</strong>
                    <div class="tiny muted">${esc(r.goal)} • ${esc(r.diet_preference)} • ${esc(r.cuisine_preference)} • ${esc((r.created_at || '').slice(0, 10))}</div>
                </div>
                <div class="saved-plan-actions">
                    <button type="button" class="btn btn-secondary btn-sm view-plan-btn" data-id="${r.id}">View</button>
                    <button type="button" class="btn btn-danger btn-sm del-plan-btn" data-id="${r.id}">Delete</button>
                </div>
            </div>
        `).join('');

        savedList.querySelectorAll('.view-plan-btn').forEach(b => {
            b.addEventListener('click', () => {
                const found = plansCache.find(x => Number(x.id) === Number(b.getAttribute('data-id')));
                if (found) {
                    renderActivePlan(found);
                    activeWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
        savedList.querySelectorAll('.del-plan-btn').forEach(b => {
            b.addEventListener('click', async () => {
                if (!confirm('Delete this saved meal plan?')) return;
                const id = Number(b.getAttribute('data-id'));
                const res = await window.BioPulse.postJson('api/meal_plan.php', { action: 'delete', id });
                if (res.status === 'success') {
                    plansCache = plansCache.filter(x => Number(x.id) !== id);
                    renderSavedList();
                    if (!plansCache.length) activeWrap.innerHTML = '';
                    window.BioPulse.toast('Meal plan deleted.', 'success');
                } else {
                    window.BioPulse.toast(res.message || 'Delete failed.', 'error');
                }
            });
        });
    }

    async function loadPlans() {
        const res = await fetch('api/meal_plan.php').then(r => r.json()).catch(() => ({ status: 'error' }));
        if (res.status === 'success') {
            plansCache = res.plans || [];
            renderSavedList();
            if (plansCache.length) renderActivePlan(plansCache[0]);
        } else {
            savedList.innerHTML = `<p class="muted small mb-0">${esc(res.message || 'Could not load meal plans.')}</p>`;
        }
    }
    loadPlans();

    document.getElementById('meal-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('meal-gen-btn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Generating 7-day plan...';
        try {
            const res = await window.BioPulse.postJson('api/meal_plan.php', {
                goal: document.getElementById('m-goal').value,
                diet_preference: document.getElementById('m-diet').value,
                cuisine_preference: document.getElementById('m-cuisine').value,
                allergies: document.getElementById('m-allergies').value,
                budget_preference: document.getElementById('m-budget').value,
            });
            if (res.status === 'success') {
                plansCache.unshift(res.plan);
                renderSavedList();
                renderActivePlan(res.plan);
                window.BioPulse.toast('7-day sample meal plan created!', 'success');
                if (window.innerWidth <= 820) {
                    activeWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            } else {
                window.BioPulse.toast(res.message || 'Could not generate meal plan.', 'error');
            }
        } catch (err) {
            window.BioPulse.toast('Network error while generating plan.', 'error');
        }
        btn.disabled = false;
        btn.textContent = 'Generate 7-Day Sample Plan';
    });
});
</script>
<?php bp_render_footer(); ?>

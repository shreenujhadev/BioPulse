// assets/js/app.js — Shared BioPulse UI helpers: theme, units, sidebar, CSRF fetch, toasts

window.BioPulse = (function () {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // --- Theme Toggle ---
    function applyTheme(theme) {
        const isDark = theme !== 'light';
        document.documentElement.classList.toggle('dark-mode', isDark);
        document.body.classList.toggle('dark-mode', isDark);
        const themeMeta = document.getElementById('bp-theme-color');
        if (themeMeta) themeMeta.setAttribute('content', isDark ? '#101C19' : '#F6F5EF');
        document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
            btn.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            const label = btn.querySelector('.theme-label');
            if (label) label.textContent = isDark ? 'Light mode' : 'Dark mode';
        });
    }

    const storedTheme = localStorage.getItem('bp_theme') || localStorage.getItem('theme');
    const savedTheme = storedTheme === 'light' ? 'light' : 'dark';
    applyTheme(savedTheme);

    document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const next = document.documentElement.classList.contains('dark-mode') ? 'light' : 'dark';
            localStorage.setItem('bp_theme', next);
            localStorage.setItem('theme', next);
            applyTheme(next);
            window.dispatchEvent(new CustomEvent('biopulse:theme', { detail: { theme: next } }));
        });
    });

    // --- Sidebar Mobile Drawer ---
    const sidebar = document.getElementById('bp-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('menu-toggle');
    const closeBtn = document.getElementById('sidebar-close');
    function setSidebar(open) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('open', open);
        backdrop.classList.toggle('open', open);
    }
    if (openBtn) openBtn.addEventListener('click', () => setSidebar(true));
    if (closeBtn) closeBtn.addEventListener('click', () => setSidebar(false));
    if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('open')) {
            setSidebar(false);
        }
    });

    // --- Unit Conversion (Metric kg/cm <-> Imperial lb/ft-in) ---
    function getUnits() {
        return localStorage.getItem('bp_units') || document.documentElement.getAttribute('data-units') || 'metric';
    }
    function setUnits(units) {
        const u = units === 'imperial' ? 'imperial' : 'metric';
        localStorage.setItem('bp_units', u);
        document.documentElement.setAttribute('data-units', u);
        document.querySelectorAll('.unit-btn').forEach(b => {
            b.classList.toggle('active', b.getAttribute('data-unit-set') === u);
        });
        updateUnitElements(u);
        window.dispatchEvent(new CustomEvent('biopulse:units', { detail: { units: u } }));
    }
    function formatWeight(kg, u = getUnits()) {
        const v = Number(kg);
        if (Number.isNaN(v)) return '—';
        return u === 'imperial' ? (v * 2.20462262).toFixed(1) + ' lbs' : v.toFixed(1) + ' kg';
    }
    function formatHeight(cm, u = getUnits()) {
        const v = Number(cm);
        if (Number.isNaN(v)) return '—';
        if (u === 'imperial') {
            const totalIn = v / 2.54;
            let ft = Math.floor(totalIn / 12);
            let inch = Math.round(totalIn - ft * 12);
            if (inch === 12) { ft += 1; inch = 0; }
            return `${ft} ft ${inch} in`;
        }
        return v.toFixed(1) + ' cm';
    }
    function formatLength(cm, u = getUnits()) {
        const v = Number(cm);
        if (Number.isNaN(v)) return '—';
        return u === 'imperial' ? (v / 2.54).toFixed(1) + ' in' : v.toFixed(1) + ' cm';
    }
    function updateUnitElements(u = getUnits()) {
        document.querySelectorAll('[data-kg]').forEach(el => {
            el.textContent = formatWeight(el.getAttribute('data-kg'), u);
        });
        document.querySelectorAll('[data-cm]').forEach(el => {
            el.textContent = formatHeight(el.getAttribute('data-cm'), u);
        });
        document.querySelectorAll('[data-len-cm]').forEach(el => {
            el.textContent = formatLength(el.getAttribute('data-len-cm'), u);
        });
        document.querySelectorAll('[data-range-min-kg]').forEach(el => {
            el.textContent = `${formatWeight(el.getAttribute('data-range-min-kg'), u)} – ${formatWeight(el.getAttribute('data-range-max-kg'), u)}`;
        });
    }
    document.querySelectorAll('.unit-btn').forEach(b => {
        b.addEventListener('click', () => setUnits(b.getAttribute('data-unit-set')));
    });
    setUnits(getUnits());

    // --- Toast Notifications ---
    function toast(message, type = 'info') {
        const box = document.getElementById('toast-container');
        if (!box) return;
        const el = document.createElement('div');
        el.className = `toast ${type}`;
        el.textContent = message;
        box.appendChild(el);
        setTimeout(() => { el.remove(); }, 3800);
    }

    // --- CSRF-aware JSON fetch ---
    async function postJson(url, data) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify(data),
        });
        const json = await res.json().catch(() => ({ status: 'error', message: 'Invalid server response.' }));
        if (res.status === 401 && !url.includes('login')) {
            toast(json.message || 'Session expired. Redirecting to sign in...', 'error');
            setTimeout(() => { window.location.href = 'login.php?reason=session_invalid'; }, 1200);
        }
        if (!res.ok && json.status !== 'error') {
            json.status = 'error';
            json.message = json.message || 'Request failed.';
        }
        return json;
    }

    async function postForm(url, formData) {
        if (!formData.has('csrf_token')) formData.append('csrf_token', csrfToken);
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrfToken },
            body: formData,
        });
        const json = await res.json().catch(() => ({ status: 'error', message: 'Invalid server response.' }));
        if (res.status === 401 && !url.includes('login')) {
            toast(json.message || 'Session expired. Redirecting to sign in...', 'error');
            setTimeout(() => { window.location.href = 'login.php?reason=session_invalid'; }, 1200);
        }
        return json;
    }

    // --- Global Loading States & Double-Submit Prevention ---
    document.querySelectorAll('form[data-loading-form]').forEach(form => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            const submitter = e.submitter || form.querySelector('button[type="submit"]');
            if (submitter && submitter.getAttribute('name') === 'action' && submitter.value === 'skip') {
                return;
            }
            form.dataset.submitting = '1';
            if (submitter) {
                const label = submitter.getAttribute('data-loading-text') || 'Please wait...';
                submitter.disabled = true;
                submitter.innerHTML = `<span class="spinner"></span> ${escapeHtml(label)}`;
            }
            form.querySelectorAll('button[type="submit"]').forEach(b => {
                if (b !== submitter) b.disabled = true;
            });
        });
    });

    // --- Privacy-Safe Client JS Error Reporting (no PHI, tokens, or query strings) ---
    let errCount = 0;
    function reportClientError(message) {
        if (errCount >= 3) return;
        errCount++;
        const page = (window.location.pathname || '/').slice(0, 48);
        const cleanMsg = String(message || 'JS Error').slice(0, 220);
        fetch('api/track_error.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: cleanMsg, page }),
            keepalive: true,
        }).catch(() => {});
    }
    window.addEventListener('error', (e) => {
        if (e && e.message) reportClientError(e.message);
    });
    window.addEventListener('unhandledrejection', (e) => {
        const msg = e && e.reason ? (e.reason.message || String(e.reason)) : 'Unhandled promise rejection';
        reportClientError(msg);
    });

    // --- Optional Privacy-Friendly Analytics Consent (Plausible / Umami) ---
    function loadExternalAnalytics(cfg) {
        if (!cfg || !cfg.script_url || document.getElementById('bp-ext-analytics')) return;
        const s = document.createElement('script');
        s.id = 'bp-ext-analytics';
        s.defer = true;
        s.src = cfg.script_url;
        if (cfg.provider === 'plausible' && cfg.domain) {
            s.setAttribute('data-domain', cfg.domain);
        } else if (cfg.provider === 'umami' && cfg.website_id) {
            s.setAttribute('data-website-id', cfg.website_id);
        }
        document.head.appendChild(s);
    }
    if (window.BP_ANALYTICS) {
        const consent = localStorage.getItem('bp_analytics_consent');
        const banner = document.getElementById('bp-consent-banner');
        if (consent === 'granted') {
            loadExternalAnalytics(window.BP_ANALYTICS);
        } else if (consent !== 'denied' && banner) {
            banner.classList.remove('hidden');
            document.getElementById('bp-consent-accept')?.addEventListener('click', () => {
                localStorage.setItem('bp_analytics_consent', 'granted');
                banner.classList.add('hidden');
                loadExternalAnalytics(window.BP_ANALYTICS);
            });
            document.getElementById('bp-consent-decline')?.addEventListener('click', () => {
                localStorage.setItem('bp_analytics_consent', 'denied');
                banner.classList.add('hidden');
            });
        }
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    }

    function chartOptions(unitSuffix = '') {
        const isDark = document.documentElement.classList.contains('dark-mode');
        const textColor = isDark ? '#9eb3a8' : '#556a64';
        const gridColor = isDark ? 'rgba(246,245,239,0.07)' : 'rgba(23,63,57,0.07)';
        return {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDark ? '#1b2b26' : '#173f39',
                    titleColor: '#f6f5ef',
                    bodyColor: '#f6f5ef',
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: (ctx) => `${ctx.parsed.y}${unitSuffix ? ' ' + unitSuffix : ''}`,
                    },
                },
            },
            scales: {
                x: {
                    ticks: { color: textColor, font: { size: 11 } },
                    grid: { display: false },
                    border: { display: false },
                },
                y: {
                    ticks: { color: textColor, font: { size: 11 } },
                    grid: { color: gridColor, borderDash: [4, 4] },
                    border: { display: false },
                },
            },
        };
    }

    return {
        csrfToken,
        getUnits,
        setUnits,
        formatWeight,
        formatHeight,
        formatLength,
        updateUnitElements,
        chartOptions,
        toast,
        postJson,
        postForm,
        escapeHtml,
    };
})();

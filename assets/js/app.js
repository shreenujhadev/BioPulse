// assets/js/app.js — Shared BioPulse UI helpers: theme, units, avatar menu, sidebar, CSRF fetch, toasts & fluid animations

window.BioPulse = (function () {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // --- Theme Management (default: dark; persisted per user in DB + localStorage) ---
    function getTheme() {
        return document.documentElement.classList.contains('dark-mode') ? 'dark' : 'light';
    }

    function setTheme(theme, animate = false) {
        const next = theme === 'light' ? 'light' : 'dark';
        const isDark = next === 'dark';

        if (animate && !prefersReducedMotion) {
            document.documentElement.classList.add('bp-theme-transition');
            setTimeout(() => document.documentElement.classList.remove('bp-theme-transition'), 320);
        }

        document.documentElement.classList.toggle('dark-mode', isDark);
        document.body.classList.toggle('dark-mode', isDark);
        document.documentElement.setAttribute('data-theme', next);
        try {
            localStorage.setItem('bp_theme', next);
            localStorage.setItem('theme', next);
        } catch (e) {}

        const themeMeta = document.getElementById('bp-theme-color');
        if (themeMeta) themeMeta.setAttribute('content', isDark ? '#1C2326' : '#EAE7DF');

        window.dispatchEvent(new CustomEvent('biopulse:theme', { detail: { theme: next } }));
    }

    // Apply initial state without transition flash
    const isAuthedPage = document.documentElement.getAttribute('data-auth') === '1';
    if (isAuthedPage) {
        const srvTheme = document.documentElement.getAttribute('data-theme');
        setTheme(srvTheme === 'light' ? 'light' : 'dark', false);
    } else {
        const storedTheme = localStorage.getItem('bp_theme') || localStorage.getItem('theme');
        setTheme(storedTheme === 'light' ? 'light' : 'dark', false);
    }

    // --- Sidebar Mobile Drawer ---
    const sidebar = document.getElementById('bp-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('menu-toggle');
    const closeBtn = document.getElementById('sidebar-close');
    function setSidebar(open) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('open', open);
        backdrop.classList.toggle('open', open);
        document.body.classList.toggle('drawer-open', open);
        if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (openBtn) openBtn.addEventListener('click', () => setSidebar(true));
    if (closeBtn) closeBtn.addEventListener('click', () => setSidebar(false));
    if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));
    if (sidebar) {
        sidebar.querySelectorAll('.nav-item').forEach(link => {
            link.addEventListener('click', () => setSidebar(false));
        });
    }
    const bnMore = document.getElementById('bp-bn-more');
    if (bnMore) bnMore.addEventListener('click', () => setSidebar(true));

    // Desktop collapsible icon rail
    const railBtn = document.getElementById('rail-toggle');
    if (railBtn) {
        railBtn.addEventListener('click', () => {
            const collapsed = document.documentElement.classList.toggle('bp-rail-collapsed');
            railBtn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            railBtn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            try { localStorage.setItem('bp_rail_collapsed', collapsed ? '1' : '0'); } catch (e) {}
        });
    }

    // Fine-pointer cursor spotlight & gentle 3D tilt (desktop only)
    const isFinePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (!prefersReducedMotion && isFinePointer) {
        document.querySelectorAll('.bento-spotlight').forEach(card => {
            card.addEventListener('pointermove', (e) => {
                const r = card.getBoundingClientRect();
                card.style.setProperty('--mx', `${e.clientX - r.left}px`);
                card.style.setProperty('--my', `${e.clientY - r.top}px`);
            }, { passive: true });
        });
        document.querySelectorAll('[data-tilt]').forEach(el => {
            el.addEventListener('pointermove', (e) => {
                const r = el.getBoundingClientRect();
                const px = (e.clientX - r.left) / r.width - 0.5;
                const py = (e.clientY - r.top) / r.height - 0.5;
                el.style.transform = `perspective(900px) rotateX(${(-py * 3.5).toFixed(2)}deg) rotateY(${(px * 3.5).toFixed(2)}deg) translateY(-2px)`;
            }, { passive: true });
            el.addEventListener('pointerleave', () => {
                el.style.transform = '';
            });
        });
    }

    // Settings jump-nav active highlight
    document.querySelectorAll('.settings-nav .sn-link').forEach(link => {
        link.addEventListener('click', () => {
            document.querySelectorAll('.settings-nav .sn-link').forEach(l => l.classList.remove('active'));
            link.classList.add('active');
        });
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1024 && sidebar && sidebar.classList.contains('open')) {
            setSidebar(false);
        }
    });

    // --- Account Avatar Dropdown ---
    const accWrap = document.getElementById('bp-account-wrap');
    const accBtn = document.getElementById('bp-account-btn');
    const accMenu = document.getElementById('bp-account-menu');
    function setAccountMenu(open) {
        if (!accBtn || !accMenu) return;
        accMenu.classList.toggle('open', open);
        accBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        accMenu.setAttribute('aria-hidden', open ? 'false' : 'true');
    }
    if (accBtn && accMenu) {
        accBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            setAccountMenu(!accMenu.classList.contains('open'));
        });
        document.addEventListener('click', (e) => {
            if (accWrap && !accWrap.contains(e.target)) {
                setAccountMenu(false);
            }
        });
        accMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => setAccountMenu(false));
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (sidebar && sidebar.classList.contains('open')) setSidebar(false);
            if (accMenu && accMenu.classList.contains('open')) setAccountMenu(false);
        }
    });

    // --- Unit Conversion (Metric kg/cm <-> Imperial lb/ft-in) ---
    function getUnits() {
        if (isAuthedPage) {
            return document.documentElement.getAttribute('data-units') === 'imperial' ? 'imperial' : 'metric';
        }
        const stored = localStorage.getItem('bp_units');
        return stored === 'imperial' ? 'imperial' : (document.documentElement.getAttribute('data-units') === 'imperial' ? 'imperial' : 'metric');
    }
    function setUnits(units) {
        const u = units === 'imperial' ? 'imperial' : 'metric';
        try { localStorage.setItem('bp_units', u); } catch (e) {}
        document.documentElement.setAttribute('data-units', u);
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
    updateUnitElements(getUnits());

    // --- Expressive Numeric Count-Up (smooth ease-out quart, respects reduced motion) ---
    function animateNumber(el, target, decimals = 1, duration = 700, formatComma = false) {
        if (!el || Number.isNaN(Number(target))) return;
        const end = Number(target);
        const fmt = (v) => {
            const fixed = v.toFixed(decimals);
            if (!formatComma) return fixed;
            return Number(fixed).toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        };
        if (prefersReducedMotion || duration <= 0) {
            el.textContent = fmt(end);
            return;
        }
        const startVal = end * 0.72;
        const startTime = performance.now();
        function frame(now) {
            const t = Math.min(1, (now - startTime) / duration);
            const eased = 1 - Math.pow(1 - t, 4);
            el.textContent = fmt(startVal + (end - startVal) * eased);
            if (t < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    // Auto-animate integer dashboard metrics ([data-count-num]) on load
    document.querySelectorAll('[data-count-num]').forEach(el => {
        const val = Number(el.getAttribute('data-count-num'));
        if (!Number.isNaN(val) && val > 0) animateNumber(el, val, 0, 720, true);
    });

    // --- Scroll Progress Hairline & Subtle Desktop Parallax ---
    const progressBar = document.getElementById('bp-scroll-progress');
    const parallaxEls = (!prefersReducedMotion && window.innerWidth > 768)
        ? Array.from(document.querySelectorAll('[data-parallax]'))
        : [];
    let scrollTick = false;
    function onScrollFrame() {
        scrollTick = false;
        const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
        if (progressBar) {
            const docH = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            const pct = Math.min(100, Math.max(0, (scrollTop / docH) * 100));
            progressBar.style.transform = `scaleX(${(pct / 100).toFixed(4)})`;
        }
        if (parallaxEls.length && window.innerWidth > 768) {
            parallaxEls.forEach(el => {
                const factor = Number(el.getAttribute('data-parallax')) || 0.05;
                const shift = Math.max(-22, Math.min(22, scrollTop * factor));
                el.style.transform = `translate3d(0, ${shift.toFixed(1)}px, 0)`;
            });
        }
    }
    if (progressBar || parallaxEls.length) {
        window.addEventListener('scroll', () => {
            if (!scrollTick) {
                scrollTick = true;
                requestAnimationFrame(onScrollFrame);
            }
        }, { passive: true });
        onScrollFrame();
    }

    // --- Below-the-fold Staggered Scroll Reveal (above-fold always visible) ---
    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
        const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
        const pending = [];
        revealEls.forEach((el, idx) => {
            const rect = el.getBoundingClientRect();
            if (rect.top > window.innerHeight * 0.92) {
                el.classList.add('bp-reveal-wait');
                el.style.setProperty('--reveal-delay', `${(idx % 4) * 65}ms`);
                pending.push(el);
            }
        });
        if (pending.length) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('bp-reveal-in');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -20px 0px' });
            pending.forEach(el => io.observe(el));
        }
    }

    // --- Toast Notifications ---
    function toast(message, type = 'info') {
        const box = document.getElementById('toast-container');
        if (!box) return;
        const el = document.createElement('div');
        el.className = `toast ${type}`;
        el.textContent = message;
        box.appendChild(el);
        setTimeout(() => {
            el.classList.add('toast-out');
            setTimeout(() => el.remove(), 220);
        }, 3600);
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

    // --- Privacy-Safe Client JS Error Reporting ---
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

    // --- Optional Privacy-Friendly Analytics Consent ---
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

    // Tiny reusable Chart.js vertical hover crosshair plugin
    const crosshairPlugin = {
        id: 'bpCrosshair',
        afterDraw(chart) {
            const active = chart.tooltip && chart.tooltip._active;
            if (!active || !active.length) return;
            const ctx = chart.ctx;
            const x = active[0].element.x;
            const { top, bottom } = chart.chartArea;
            const isDark = document.documentElement.classList.contains('dark-mode');
            ctx.save();
            ctx.beginPath();
            ctx.setLineDash([3, 4]);
            ctx.lineWidth = 1;
            ctx.strokeStyle = isDark ? 'rgba(185,130,99,0.42)' : 'rgba(83,103,95,0.38)';
            ctx.moveTo(x, top);
            ctx.lineTo(x, bottom);
            ctx.stroke();
            ctx.restore();
        },
    };

    function chartOptions(unitSuffix = '') {
        const isDark = document.documentElement.classList.contains('dark-mode');
        const textColor = isDark ? '#a1ada5' : '#53675f';
        const gridColor = isDark ? 'rgba(161,173,165,0.14)' : 'rgba(28,35,38,0.08)';
        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: prefersReducedMotion ? 0 : 700, easing: 'easeOutQuart' },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDark ? 'rgba(35,43,46,0.96)' : 'rgba(28,35,38,0.95)',
                    borderColor: isDark ? 'rgba(185,130,99,0.35)' : 'rgba(185,130,99,0.3)',
                    borderWidth: 1,
                    titleColor: '#eae7df',
                    bodyColor: '#eae7df',
                    padding: 11,
                    cornerRadius: 10,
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
        getTheme,
        setTheme,
        getUnits,
        setUnits,
        formatWeight,
        formatHeight,
        formatLength,
        updateUnitElements,
        animateNumber,
        chartOptions,
        crosshairPlugin,
        toast,
        postJson,
        postForm,
        escapeHtml,
    };
})();

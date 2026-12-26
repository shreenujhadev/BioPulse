// assets/js/motion.js — BioPulse Cinematic Storytelling Engine (GSAP + ScrollTrigger)
// Progressive enhancement: page stays 100% visible if GSAP fails to load or reduced motion is enabled.

(function () {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;

    function boot() {
        if (typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
            return;
        }
        const gsap = window.gsap;
        const ScrollTrigger = window.ScrollTrigger;
        gsap.registerPlugin(ScrollTrigger);
        ScrollTrigger.config({ ignoreMobileResize: true });

        const dash = document.querySelector('.fluid-dash');
        const story = document.querySelector('.story-main');
        const isCalc = !!document.getElementById('bp-calc-form');
        const isProgress = !!document.getElementById('progWeightChart') || !!document.getElementById('records-tbody');
        const isMeal = !!document.getElementById('meal-form');
        const isReports = !!document.querySelector('.report-paper-stage');
        const isSettings = !!document.getElementById('settings');
        const isAuth = !!document.querySelector('.auth-wrap');
        const isOnboarding = !!document.querySelector('.onboarding-wrap');
        const isLegal = !!document.querySelector('.legal-doc');

        if (!dash && !story && !isCalc && !isProgress && !isMeal && !isReports && !isSettings && !isAuth && !isOnboarding && !isLegal) {
            return;
        }

        // Avoid double-animating with app.js CSS entrance
        document.documentElement.classList.add('bp-gsap-ready');

        const mm = gsap.matchMedia();

        if (story) {
            initLandingStory(gsap, ScrollTrigger, mm, story);
            refreshWhenReady(ScrollTrigger);
            return;
        }
        if (isAuth) {
            initAuthPages(gsap, ScrollTrigger, mm);
            refreshWhenReady(ScrollTrigger);
            return;
        }
        if (isLegal) {
            initLegal(gsap, ScrollTrigger, mm);
            refreshWhenReady(ScrollTrigger);
            return;
        }
        if (!dash) {
            if (isCalc) initCalculators(gsap, ScrollTrigger, mm);
            else if (isProgress) initProgress(gsap, ScrollTrigger, mm);
            else if (isMeal) initMealPlanner(gsap, ScrollTrigger, mm);
            else if (isReports) initReports(gsap, ScrollTrigger, mm);
            else if (isSettings) initSettings(gsap, ScrollTrigger, mm);
            else if (isOnboarding) initOnboarding(gsap, ScrollTrigger, mm);
            refreshWhenReady(ScrollTrigger);
            return;
        }

        // ====================================================================
        // ACT 1: OPENING SHOT (Hero Timeline — runs once on load, non-blocking)
        // ====================================================================
        const openTl = gsap.timeline({
            defaults: { ease: 'power3.out' },
            clearProps: 'filter',
        });

        const welcomeDate = dash.querySelector('.dash-welcome .dash-date');
        const welcomeH1 = dash.querySelector('.dash-welcome h1');
        const welcomeSub = dash.querySelector('.dash-welcome .dash-subtitle');
        const welcomeActs = dash.querySelector('.dash-welcome .dash-actions');

        if (welcomeDate) {
            openTl.from(welcomeDate, {
                opacity: 0,
                y: 10,
                duration: 0.42,
            }, 0.02);
        }
        if (welcomeH1) {
            openTl.from(welcomeH1, {
                opacity: 0,
                y: 18,
                clipPath: 'inset(0% 0% 100% 0%)',
                duration: 0.68,
                clearProps: 'clipPath',
            }, 0.08);
        }
        if (welcomeSub) {
            openTl.from(welcomeSub, {
                opacity: 0,
                y: 12,
                duration: 0.5,
            }, 0.2);
        }
        if (welcomeActs) {
            openTl.from(welcomeActs.children, {
                opacity: 0,
                y: 10,
                scale: 0.96,
                duration: 0.42,
                stagger: 0.06,
            }, 0.22);
        }

        // Empty state opening shot
        const emptyBox = dash.querySelector('.dash-empty');
        if (emptyBox) {
            openTl.from(emptyBox, {
                opacity: 0,
                y: 24,
                scale: 0.97,
                duration: 0.72,
            }, 0.22);
        }

        // Hero Vitality (BMI Card) camera zoom-settle
        const heroCard = dash.querySelector('.dash-overview');
        if (heroCard) {
            openTl.from(heroCard, {
                opacity: 0,
                y: 26,
                scale: 0.962,
                duration: 0.78,
                ease: 'power3.out',
                clearProps: 'transform',
            }, 0.16);
        }

        // Supporting Bento tiles cascade with subtle 3D settle
        const metricTiles = dash.querySelectorAll('.bento-metric-cluster .bento-tile');
        if (metricTiles.length) {
            openTl.from(metricTiles, {
                opacity: 0,
                y: 22,
                scale: 0.97,
                rotateX: 4,
                transformPerspective: 900,
                transformOrigin: '50% 0%',
                duration: 0.64,
                stagger: 0.09,
                clearProps: 'transform',
            }, 0.26);
        }

        // Energy split bar horizontal wipe reveal
        const energySegs = dash.querySelectorAll('.energy-seg-bmr, .energy-seg-act');
        if (energySegs.length) {
            openTl.from(energySegs, {
                scaleX: 0,
                transformOrigin: 'left center',
                duration: 0.72,
                stagger: 0.12,
                ease: 'power2.out',
                clearProps: 'transform',
            }, 0.56);
        }

        // Spectrum pin slide from left edge into real BMI position
        const specPin = dash.querySelector('.spectrum-pin');
        if (specPin) {
            const targetLeft = specPin.style.left;
            if (targetLeft) {
                openTl.fromTo(
                    specPin,
                    { left: '0%', opacity: 0, scale: 0.6 },
                    { left: targetLeft, opacity: 1, scale: 1, duration: 0.85, ease: 'power3.out', clearProps: 'transform' },
                    0.42
                );
            }
        }

        // ====================================================================
        // DESKTOP (min-width: 769px): FULL SCROLL-DRIVEN STORYTELLING
        // ====================================================================
        mm.add('(min-width: 769px)', () => {
            const heroRow = dash.querySelector('.bento-hero-row');
            const wm = dash.querySelector('.dash-mark-watermark');
            const pulsePath = dash.querySelector('.dash-pulse-divider .pulse-draw-path');
            const chartRow = dash.querySelector('[data-cine-scene="analytics"]');
            const chartStage = dash.querySelector('.dash-chart-stage');
            const mealSpot = dash.querySelector('.bento-meal-spot');
            const historyRow = dash.querySelector('[data-cine-scene="history"]');
            const tlRows = dash.querySelectorAll('.dash-timeline-row');
            const tlDots = dash.querySelectorAll('.dash-tl-dot');
            const quickCards = dash.querySelectorAll('.bento-quick-card');

            // Act 2a: Hero row gracefully pulls back in depth as next scene arrives
            if (heroRow) {
                gsap.to(heroRow, {
                    scale: 0.968,
                    y: -18,
                    opacity: 0.76,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: heroRow,
                        start: 'top 96px',
                        end: 'bottom 40px',
                        scrub: 0.55,
                    },
                });
            }

            // Act 2b: Subtle foreground/background parallax on B-pulse watermark
            if (wm && heroRow) {
                gsap.fromTo(
                    wm,
                    { y: -14, rotate: -3 },
                    {
                        y: 26,
                        rotate: 3,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: heroRow,
                            start: 'top bottom',
                            end: 'bottom top',
                            scrub: 0.7,
                        },
                    }
                );
            }

            // Act 2c: ECG Pulse-Line Divider scrubbed directly to scroll progress
            if (pulsePath) {
                const len = pulsePath.getTotalLength ? pulsePath.getTotalLength() : 1100;
                gsap.set(pulsePath, {
                    strokeDasharray: len,
                    strokeDashoffset: len,
                    animation: 'none',
                });
                gsap.to(pulsePath, {
                    strokeDashoffset: 0,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: pulsePath,
                        start: 'top 92%',
                        end: 'top 42%',
                        scrub: 0.45,
                    },
                });
            }

            // Act 3: Dual-speed Trajectory Chart + Mask-Wipe Meal Plan Spotlight
            if (chartRow && chartStage) {
                gsap.from(chartStage, {
                    opacity: 0,
                    y: 40,
                    scale: 0.975,
                    filter: 'blur(4px)',
                    duration: 0.8,
                    ease: 'power3.out',
                    clearProps: 'filter,transform',
                    scrollTrigger: {
                        trigger: chartRow,
                        start: 'top 86%',
                        once: true,
                        onEnter: () => window.dispatchEvent(new CustomEvent('biopulse:chart-reveal')),
                    },
                });
            }
            if (chartRow && mealSpot) {
                gsap.from(mealSpot, {
                    opacity: 0,
                    y: 56,
                    clipPath: 'inset(14% 0% 0% 0% round 22px)',
                    duration: 0.88,
                    delay: 0.08,
                    ease: 'power3.out',
                    clearProps: 'clipPath,transform',
                    scrollTrigger: {
                        trigger: chartRow,
                        start: 'top 86%',
                        once: true,
                    },
                });
            }

            // Act 4: Connected History Timeline Wipe + Quick Action Bento Cascade
            if (historyRow && tlRows.length) {
                gsap.from(tlRows, {
                    opacity: 0,
                    x: -20,
                    duration: 0.56,
                    stagger: 0.075,
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: historyRow,
                        start: 'top 85%',
                        once: true,
                    },
                });
                if (tlDots.length) {
                    gsap.from(tlDots, {
                        scale: 0.15,
                        duration: 0.44,
                        stagger: 0.075,
                        ease: 'back.out(2)',
                        clearProps: 'transform',
                        scrollTrigger: {
                            trigger: historyRow,
                            start: 'top 85%',
                            once: true,
                        },
                    });
                }
            }
            if (historyRow && quickCards.length) {
                gsap.from(quickCards, {
                    opacity: 0,
                    y: 26,
                    scale: 0.96,
                    duration: 0.6,
                    stagger: { amount: 0.24, from: 'start' },
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: historyRow,
                        start: 'top 82%',
                        once: true,
                    },
                });
            }
        });

        // ====================================================================
        // MOBILE (max-width: 768px): LIGHTWEIGHT, 60FPS-SAFE REVEALS
        // ====================================================================
        mm.add('(max-width: 768px)', () => {
            dash.querySelectorAll('[data-cine-scene]').forEach(sec => {
                gsap.from(sec, {
                    opacity: 0,
                    y: 22,
                    duration: 0.55,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: sec,
                        start: 'top 90%',
                        once: true,
                    },
                });
            });
        });

        refreshWhenReady(ScrollTrigger);
    }

    function refreshWhenReady(ScrollTrigger) {
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => ScrollTrigger.refresh());
        }
        window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    }

    // ========================================================================
    // LANDING PAGE — APPLE-STYLE PINNED CINEMATIC SCROLL STORY
    // ========================================================================
    function initLandingStory(gsap, ScrollTrigger, mm, story) {
        const hero = story.querySelector('[data-story="hero"]');
        const heroLines = story.querySelectorAll('.story-line-inner');
        const heroFade = story.querySelectorAll('.story-fade-el');
        const heroWm = story.querySelector('.story-hero-wm');
        const scrollCue = story.querySelector('.story-scroll-cue');

        // Opening keynote title reveal
        const heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
        if (heroLines.length) {
            heroTl.from(heroLines, {
                yPercent: 112,
                opacity: 0,
                duration: 0.9,
                stagger: 0.14,
                clearProps: 'transform',
            }, 0.08);
        }
        if (heroFade.length) {
            heroTl.from(heroFade, {
                y: 22,
                opacity: 0,
                duration: 0.72,
                stagger: 0.09,
                clearProps: 'transform',
            }, 0.28);
        }
        if (heroWm) {
            heroTl.from(heroWm, {
                scale: 0.86,
                opacity: 0,
                duration: 1.25,
                ease: 'power2.out',
            }, 0.05);
        }

        // Desktop: Pinned 3-Chapter Camera Showcase + Keynote Word Scrub
        mm.add('(min-width: 769px)', () => {
            // Subtle hero depth pull-away as you enter the story
            if (hero) {
                gsap.to(hero.querySelector('.story-hero-inner'), {
                    y: -70,
                    scale: 0.93,
                    opacity: 0.25,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: hero,
                        start: 'top top',
                        end: 'bottom top',
                        scrub: 0.5,
                    },
                });
                if (heroWm) {
                    gsap.to(heroWm, {
                        y: 120,
                        scale: 1.16,
                        rotate: 8,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: hero,
                            start: 'top top',
                            end: 'bottom top',
                            scrub: 0.6,
                        },
                    });
                }
                if (scrollCue) {
                    gsap.to(scrollCue, {
                        opacity: 0,
                        y: 20,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: hero,
                            start: 'top top',
                            end: '25% top',
                            scrub: true,
                        },
                    });
                }
            }

            // Chapter 2 — Pinned 3-Scene Crossfade / Zoom / 3D Story
            const pinWrap = story.querySelector('[data-story="pin-showcase"]');
            if (pinWrap) {
                const s0 = pinWrap.querySelector('[data-scene="0"]');
                const s1 = pinWrap.querySelector('[data-scene="1"]');
                const s2 = pinWrap.querySelector('[data-scene="2"]');
                const railItems = pinWrap.querySelectorAll('.story-rail-item');
                const railFill = pinWrap.querySelector('#story-rail-fill');
                const ringArc = pinWrap.querySelector('#sv-ring-arc');
                const curveLine = pinWrap.querySelector('#sv-curve-line');
                const curveArea = pinWrap.querySelector('.sv-curve-area');
                const curveDots = pinWrap.querySelectorAll('.sv-dot');
                const pills = pinWrap.querySelectorAll('.sv-pill');
                const mealSheet = pinWrap.querySelector('.sv-meal-sheet');
                const pdfSheet = pinWrap.querySelector('.sv-pdf-sheet');

                const curveLen = curveLine && curveLine.getTotalLength ? curveLine.getTotalLength() : 620;

                // Initial states inside pinned stage
                gsap.set(s0, { opacity: 1, scale: 1, y: 0, pointerEvents: 'auto' });
                gsap.set([s1, s2], { opacity: 0, scale: 0.92, y: 46, pointerEvents: 'none' });
                if (ringArc) gsap.set(ringArc, { strokeDashoffset: 560 });
                if (curveLine) gsap.set(curveLine, { strokeDasharray: curveLen, strokeDashoffset: curveLen });
                if (curveArea) gsap.set(curveArea, { opacity: 0 });
                if (curveDots.length) gsap.set(curveDots, { scale: 0, transformOrigin: 'center center' });
                if (mealSheet) gsap.set(mealSheet, { rotateY: -12, rotateX: 6, y: 36, opacity: 0.2 });
                if (pdfSheet) gsap.set(pdfSheet, { rotateY: 14, rotateX: 4, y: 72, x: 40, opacity: 0 });

                const storyTl = gsap.timeline({
                    scrollTrigger: {
                        trigger: pinWrap,
                        start: 'top top',
                        end: '+=280%',
                        pin: true,
                        scrub: 0.75,
                        anticipatePin: 1,
                        onUpdate: (self) => {
                            const p = self.progress;
                            if (railFill) railFill.style.transform = `scaleX(${p.toFixed(4)})`;
                            const activeIdx = p < 0.34 ? 0 : (p < 0.68 ? 1 : 2);
                            railItems.forEach((el, idx) => el.classList.toggle('is-active', idx === activeIdx));
                        },
                    },
                });

                // Scene 1: ring sweeps & pills float apart
                storyTl.to(ringArc, { strokeDashoffset: 130, duration: 1.0, ease: 'none' }, 0);
                storyTl.to(pills, {
                    y: (i) => (i % 2 === 0 ? -16 : 16),
                    x: (i) => (i < 2 ? -10 : 10),
                    duration: 1.0,
                    ease: 'none',
                }, 0);

                // Transition 1 -> 2
                storyTl.to(s0, { opacity: 0, scale: 0.88, y: -44, duration: 0.45, ease: 'power2.inOut' }, 1.05);
                storyTl.to(s1, { opacity: 1, scale: 1, y: 0, duration: 0.5, ease: 'power2.out' }, 1.25);

                // Scene 2: curve draws across & milestone dots pop
                storyTl.to(curveLine, { strokeDashoffset: 0, duration: 1.1, ease: 'none' }, 1.55);
                storyTl.to(curveArea, { opacity: 1, duration: 0.6, ease: 'power1.out' }, 1.95);
                storyTl.to(curveDots, { scale: 1, duration: 0.3, stagger: 0.22, ease: 'back.out(2)' }, 1.65);

                // Transition 2 -> 3
                storyTl.to(s1, { opacity: 0, scale: 0.88, y: -44, duration: 0.45, ease: 'power2.inOut' }, 2.75);
                storyTl.to(s2, { opacity: 1, scale: 1, y: 0, duration: 0.5, ease: 'power2.out' }, 2.95);

                // Scene 3: 3D layered sheets glide into crisp hero alignment
                if (mealSheet) {
                    storyTl.to(mealSheet, { rotateY: -3, rotateX: 1, y: 0, opacity: 1, duration: 0.9, ease: 'power2.out' }, 3.05);
                }
                if (pdfSheet) {
                    storyTl.to(pdfSheet, { rotateY: 4, rotateX: 0, y: 0, x: 0, opacity: 1, duration: 1.0, ease: 'power2.out' }, 3.18);
                }
                storyTl.to({}, { duration: 0.4 });
            }

            // Chapter 3 — Word-by-word keynote illumination & ECG pulse scrub
            const words = story.querySelectorAll('#story-big-words span');
            if (words.length) {
                gsap.set(words, { opacity: 0.18 });
                gsap.to(words, {
                    opacity: 1,
                    stagger: 0.12,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: story.querySelector('[data-story="statement"]'),
                        start: 'top 76%',
                        end: 'center 42%',
                        scrub: 0.5,
                    },
                });
            }
            const storyPulse = story.querySelector('#story-pulse-path');
            if (storyPulse) {
                const pLen = storyPulse.getTotalLength ? storyPulse.getTotalLength() : 1400;
                gsap.set(storyPulse, { strokeDasharray: pLen, strokeDashoffset: pLen });
                gsap.to(storyPulse, {
                    strokeDashoffset: 0,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: storyPulse,
                        start: 'top 92%',
                        end: 'top 38%',
                        scrub: 0.45,
                    },
                });
            }

            // Chapter 4 — Asymmetric Bento cascade
            const bentoSec = story.querySelector('[data-story="bento"]');
            if (bentoSec) {
                gsap.from(bentoSec.querySelectorAll('.feature-card'), {
                    opacity: 0,
                    y: 42,
                    scale: 0.96,
                    duration: 0.72,
                    stagger: 0.1,
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: bentoSec,
                        start: 'top 80%',
                        once: true,
                    },
                });
                gsap.from(bentoSec.querySelector('.trust-strip'), {
                    opacity: 0,
                    y: 28,
                    duration: 0.68,
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: bentoSec.querySelector('.trust-strip'),
                        start: 'top 88%',
                        once: true,
                    },
                });
            }

            // Chapter 5 — Closing cinema reveal
            const closing = story.querySelector('[data-story="closing"]');
            if (closing) {
                gsap.from(closing.querySelector('.story-closing-inner'), {
                    opacity: 0,
                    y: 38,
                    scale: 0.96,
                    duration: 0.82,
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: closing,
                        start: 'top 82%',
                        once: true,
                    },
                });
            }
        });

        // Mobile (<=768px): Unpinned graceful vertical reveals (smooth & fast!)
        mm.add('(max-width: 768px)', () => {
            story.querySelectorAll('.story-scene, .feature-card, .trust-strip, .story-closing-inner').forEach(el => {
                gsap.from(el, {
                    opacity: 0,
                    y: 24,
                    duration: 0.58,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 88%',
                        once: true,
                    },
                });
            });
        });
    }

    // Shared crisp page-header wipe for internal app pages
    function animatePageHeader(gsap) {
        const h1 = document.querySelector('.page-header h1');
        const p = document.querySelector('.page-header p');
        const acts = document.querySelector('.page-header-actions');
        const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
        if (h1) tl.from(h1, { opacity: 0, y: 16, clipPath: 'inset(0% 0% 100% 0%)', duration: 0.62, clearProps: 'clipPath,transform' }, 0.02);
        if (p) tl.from(p, { opacity: 0, y: 10, duration: 0.48, clearProps: 'transform' }, 0.14);
        if (acts) tl.from(acts.children, { opacity: 0, y: 10, scale: 0.96, duration: 0.44, stagger: 0.06, clearProps: 'transform' }, 0.16);
        return tl;
    }

    // ========================================================================
    // HEALTH CALCULATORS — Interactive Split Entrance & Live Result Pop
    // ========================================================================
    function initCalculators(gsap, ScrollTrigger, mm) {
        const tl = animatePageHeader(gsap);
        const form = document.getElementById('bp-calc-form');
        const results = document.getElementById('calc-results');
        const guides = document.querySelectorAll('details.metric-info');

        if (form) tl.from(form, { opacity: 0, x: -24, y: 12, duration: 0.66, clearProps: 'transform' }, 0.12);
        if (results) tl.from(results, { opacity: 0, x: 24, y: 12, rotateY: -3, transformPerspective: 1000, duration: 0.72, clearProps: 'transform' }, 0.18);
        if (guides.length) {
            tl.from(guides, { opacity: 0, y: 16, duration: 0.48, stagger: 0.08, clearProps: 'transform' }, 0.34);
        }

        // Dynamic live result reveal whenever a real calculation completes
        window.addEventListener('biopulse:calc-done', (e) => {
            const bmi = e && e.detail ? Number(e.detail.bmi) : null;
            const cat = document.getElementById('res-cat');
            const bmiEl = document.getElementById('res-bmi');
            const cards = document.querySelectorAll('#calc-results .meal-item');
            if (bmiEl && bmi !== null && window.BioPulse && window.BioPulse.animateNumber) {
                window.BioPulse.animateNumber(bmiEl, bmi, 1, 680);
            }
            if (results) {
                gsap.fromTo(results, { scale: 0.985 }, { scale: 1, duration: 0.45, ease: 'back.out(1.6)', clearProps: 'transform' });
            }
            if (cat) {
                gsap.fromTo(cat, { scale: 0.65, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.42, ease: 'back.out(2.2)', clearProps: 'transform' });
            }
            if (cards.length) {
                gsap.fromTo(cards, { y: 12, opacity: 0.4 }, { y: 0, opacity: 1, duration: 0.42, stagger: 0.06, ease: 'power3.out', clearProps: 'transform' });
            }
        });
    }

    // ========================================================================
    // PROGRESS TRACKER — Bento Cascade, Dual-Speed Charts & Journey Rows
    // ========================================================================
    function initProgress(gsap, ScrollTrigger, mm) {
        const tl = animatePageHeader(gsap);
        const tiles = document.querySelectorAll('.bento-grid .bento-tile');
        const chartPanels = document.querySelectorAll('.prog-hero-chart, .ds-golden .panel');
        const chronEntries = document.querySelectorAll('.prog-entry');
        const rows = document.querySelectorAll('#records-tbody tr');

        if (tiles.length) {
            tl.from(tiles, {
                opacity: 0,
                y: 24,
                scale: 0.97,
                rotateX: 4,
                transformPerspective: 950,
                duration: 0.64,
                stagger: 0.09,
                clearProps: 'transform',
            }, 0.14);
        }

        if (chartPanels.length) {
            mm.add('(min-width: 769px)', () => {
                gsap.from(chartPanels, {
                    opacity: 0,
                    y: (i) => 36 + i * 18,
                    filter: 'blur(4px)',
                    duration: 0.78,
                    stagger: 0.12,
                    ease: 'power3.out',
                    clearProps: 'filter,transform',
                    scrollTrigger: {
                        trigger: chartPanels[0],
                        start: 'top 86%',
                        once: true,
                        onEnter: () => window.dispatchEvent(new CustomEvent('biopulse:progress-charts-reveal')),
                    },
                });
            });
            mm.add('(max-width: 768px)', () => {
                gsap.from(chartPanels, {
                    opacity: 0,
                    y: 20,
                    duration: 0.52,
                    stagger: 0.08,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: { trigger: chartPanels[0], start: 'top 90%', once: true },
                });
            });
        }

        if (chronEntries.length) {
            gsap.from(chronEntries, {
                opacity: 0,
                x: -14,
                duration: 0.48,
                stagger: 0.08,
                ease: 'power3.out',
                clearProps: 'transform',
                scrollTrigger: {
                    trigger: '.prog-chronology',
                    start: 'top 86%',
                    once: true,
                },
            });
        }

        if (rows.length) {
            const capped = Array.from(rows).slice(0, 14);
            gsap.from(capped, {
                opacity: 0,
                x: -16,
                duration: 0.44,
                stagger: 0.04,
                ease: 'power2.out',
                clearProps: 'transform',
                scrollTrigger: {
                    trigger: '#records-tbody',
                    start: 'top 86%',
                    once: true,
                },
            });
        }
    }

    // ========================================================================
    // AI MEAL PLANNER — Editorial Day Wipes & Sequential Meal Reveals
    // ========================================================================
    function initMealPlanner(gsap, ScrollTrigger) {
        const tl = animatePageHeader(gsap);
        const formPanel = document.getElementById('meal-form')?.closest('.panel');
        if (formPanel) {
            tl.from(formPanel, { opacity: 0, y: 20, scale: 0.985, duration: 0.62, clearProps: 'transform' }, 0.12);
        }

        function animatePlanDays() {
            const days = document.querySelectorAll('#active-plan-wrap .day-card');
            if (!days.length) return;
            days.forEach((day, idx) => {
                const items = day.querySelectorAll('.meal-item');
                gsap.from(day, {
                    opacity: 0,
                    y: 30,
                    clipPath: 'inset(10% 0% 0% 0% round 14px)',
                    duration: 0.62,
                    delay: idx === 0 ? 0.04 : 0,
                    ease: 'power3.out',
                    clearProps: 'clipPath,transform',
                    scrollTrigger: {
                        trigger: day,
                        start: 'top 88%',
                        once: true,
                    },
                });
                if (items.length) {
                    gsap.from(items, {
                        opacity: 0,
                        y: 12,
                        duration: 0.4,
                        stagger: 0.055,
                        delay: 0.08,
                        ease: 'power2.out',
                        clearProps: 'transform',
                        scrollTrigger: {
                            trigger: day,
                            start: 'top 88%',
                            once: true,
                        },
                    });
                }
            });
            ScrollTrigger.refresh();
        }
        window.addEventListener('biopulse:meal-rendered', animatePlanDays);
        animatePlanDays();
    }

    // ========================================================================
    // PDF REPORTS — 3D Floating A4 Sheet Reveal & Depth Parallax
    // ========================================================================
    function initReports(gsap, ScrollTrigger, mm) {
        const tl = animatePageHeader(gsap);
        const paper = document.querySelector('.report-paper');
        const exportPanel = document.querySelector('.reports-export-panel, .bento-span-5 .panel');

        if (paper) {
            tl.from(paper, {
                opacity: 0,
                y: 44,
                scale: 0.93,
                rotateY: -14,
                rotateX: 7,
                transformPerspective: 1200,
                duration: 0.92,
                ease: 'power3.out',
                clearProps: 'transform',
            }, 0.14);
        }
        if (exportPanel) {
            tl.from(exportPanel, {
                opacity: 0,
                x: 24,
                duration: 0.64,
                clearProps: 'transform',
            }, 0.24);
        }

        mm.add('(min-width: 769px)', () => {
            if (paper) {
                gsap.to(paper, {
                    y: -22,
                    rotateY: 3,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: '.report-paper-stage',
                        start: 'top 120px',
                        end: 'bottom top',
                        scrub: 0.6,
                    },
                });
            }
        });
    }

    // ========================================================================
    // AUTH PAGES — Branded Split Showcase & Snappy Form Entrance
    // ========================================================================
    function initAuthPages(gsap) {
        const brandPanel = document.querySelector('.auth-brand-panel');
        const card = document.querySelector('.auth-card');
        const trustRows = document.querySelectorAll('.auth-trust-row');
        const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

        if (brandPanel) {
            tl.from(brandPanel, { opacity: 0, x: -24, duration: 0.68, clearProps: 'transform' }, 0.04);
        }
        if (card) {
            tl.from(card, { opacity: 0, y: 20, scale: 0.975, duration: 0.62, clearProps: 'transform' }, 0.1);
        }
        if (trustRows.length) {
            tl.from(trustRows, { opacity: 0, x: -12, duration: 0.42, stagger: 0.07, clearProps: 'transform' }, 0.26);
        }

        // Smooth transition when toggling Sign In <-> Create Account tabs
        document.querySelectorAll('[data-tab]').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-tab') === 'register' ? 'form-register' : 'form-login';
                const target = document.getElementById(targetId);
                if (target) {
                    gsap.fromTo(target, { opacity: 0, y: 10 }, { opacity: 1, y: 0, duration: 0.34, ease: 'power2.out', clearProps: 'transform' });
                }
            });
        });
    }

    // ========================================================================
    // SETTINGS — Usability-First Refined Entrance & Section Reveals
    // ========================================================================
    function initSettings(gsap, ScrollTrigger) {
        const tl = animatePageHeader(gsap);
        const nav = document.querySelector('.settings-nav');
        const panels = document.querySelectorAll('.settings-content .panel');
        if (nav) tl.from(nav, { opacity: 0, x: -16, duration: 0.5, clearProps: 'transform' }, 0.1);
        panels.forEach((p, idx) => {
            if (idx < 2) {
                tl.from(p, { opacity: 0, y: 18, duration: 0.48, clearProps: 'transform' }, 0.14 + idx * 0.08);
            } else {
                gsap.from(p, {
                    opacity: 0,
                    y: 20,
                    duration: 0.48,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: { trigger: p, start: 'top 90%', once: true },
                });
            }
        });
    }

    // ========================================================================
    // ONBOARDING — Warm First-Time Welcome Entrance
    // ========================================================================
    function initOnboarding(gsap) {
        const wrap = document.querySelector('.onboarding-wrap');
        if (!wrap) return;
        gsap.from(wrap.children, {
            opacity: 0,
            y: 22,
            duration: 0.58,
            stagger: 0.09,
            ease: 'power3.out',
            clearProps: 'transform',
        });
    }

    // ========================================================================
    // LEGAL PAGES — Calm Editorial Entrance
    // ========================================================================
    function initLegal(gsap, ScrollTrigger) {
        const panel = document.querySelector('.legal-doc .panel');
        if (panel) {
            gsap.from(panel, { opacity: 0, y: 20, duration: 0.62, ease: 'power3.out', clearProps: 'transform' });
        }
        document.querySelectorAll('.legal-doc h2').forEach(h => {
            gsap.from(h, {
                opacity: 0,
                x: -10,
                duration: 0.4,
                ease: 'power2.out',
                clearProps: 'transform',
                scrollTrigger: { trigger: h, start: 'top 92%', once: true },
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();

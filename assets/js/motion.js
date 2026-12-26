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
        if (!dash) return;

        // Avoid double-animating with app.js CSS entrance
        document.documentElement.classList.add('bp-gsap-ready');

        const mm = gsap.matchMedia();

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

        // Refresh triggers cleanly once fonts & charts settle
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => ScrollTrigger.refresh());
        }
        window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();

<script>
    /**
     * SIBIMA Chart.js v4.4.1 Clean Enterprise Smooth Animation Engine (Opsi 1)
     * - Easing: easeOutQuart (~900ms) smooth deceleration without bounce
     * - Bar / Horizontal Bar: Staggered wave growth (65ms/item, capped at 780ms)
     * - Line / Area: Progressive left-to-right reveal + smooth point pop
     * - Doughnut / Pie / PolarArea: 360° rotational sweep + scale-in + hoverOffset
     * - Visibility trigger: IntersectionObserver (works on scroll & Alpine x-show tabs)
     * - Accessibility: Respects prefers-reduced-motion: reduce
     * - PNG Export safe: sibimaEnsureChartRendered() forces instant sync render if unvisited
     */
    (function () {
        if (window.sibimaCreateAnimatedChart) {
            return;
        }

        window.sibimaCharts = window.sibimaCharts || {};
        window.sibimaChartRegistry = window.sibimaChartRegistry || {};

        function prefersReducedMotion() {
            return Boolean(
                window.matchMedia &&
                window.matchMedia('(prefers-reduced-motion: reduce)').matches
            );
        }

        function getBarItemCount(config) {
            if (!config || !config.data) return 0;
            if (Array.isArray(config.data.labels) && config.data.labels.length > 0) {
                return config.data.labels.length;
            }
            const firstDs = Array.isArray(config.data.datasets) ? config.data.datasets[0] : null;
            return firstDs && Array.isArray(firstDs.data) ? firstDs.data.length : 0;
        }

        function buildEnterpriseSmoothConfig(config, disableAnimation) {
            const cfg = Object.assign({}, config);
            const opts = Object.assign({}, cfg.options || {});
            const type = cfg.type || 'bar';

            if (disableAnimation || prefersReducedMotion()) {
                opts.animation = false;
                cfg.options = opts;
                return cfg;
            }

            if (type === 'bar') {
                const itemCount = Math.max(1, getBarItemCount(cfg));
                const perItemDelay = Math.min(65, Math.max(24, Math.floor(600 / itemCount)));
                let entranceDone = false;

                opts.animation = Object.assign({}, opts.animation || {}, {
                    duration: 900,
                    easing: 'easeOutQuart',
                    onComplete: function () {
                        entranceDone = true;
                    },
                    delay: function (context) {
                        if (context.type === 'data' && context.mode === 'default' && !entranceDone) {
                            return Math.min(
                                (context.dataIndex * perItemDelay) + (context.datasetIndex * 90),
                                780
                            );
                        }
                        return 0;
                    }
                });
            } else if (type === 'line') {
                const itemCount = getBarItemCount(cfg);
                if (cfg.data && Array.isArray(cfg.data.datasets)) {
                    cfg.data.datasets = cfg.data.datasets.map(function (ds) {
                        return Object.assign({
                            pointHoverRadius: 7,
                            pointHoverBorderWidth: 3
                        }, ds);
                    });
                }

                if (itemCount > 1) {
                    const delayBetweenPoints = Math.max(40, Math.min(95, Math.round(800 / itemCount)));
                    const previousY = function (ctx) {
                        if (ctx.index === 0) {
                            return ctx.chart.scales.y
                                ? ctx.chart.scales.y.getPixelForValue(0)
                                : ctx.chart.chartArea ? ctx.chart.chartArea.bottom : 0;
                        }
                        const meta = ctx.chart.getDatasetMeta(ctx.datasetIndex);
                        const prev = meta && meta.data ? meta.data[ctx.index - 1] : null;
                        return prev ? prev.getProps(['y'], true).y : 0;
                    };

                    opts.animations = Object.assign({}, opts.animations || {}, {
                        x: {
                            type: 'number',
                            easing: 'linear',
                            duration: delayBetweenPoints,
                            from: NaN,
                            delay: function (ctx) {
                                if (ctx.type !== 'data' || ctx.xStarted) {
                                    return 0;
                                }
                                ctx.xStarted = true;
                                return ctx.index * delayBetweenPoints;
                            }
                        },
                        y: {
                            type: 'number',
                            easing: 'easeOutQuart',
                            duration: 850,
                            from: previousY,
                            delay: function (ctx) {
                                if (ctx.type !== 'data' || ctx.yStarted) {
                                    return 0;
                                }
                                ctx.yStarted = true;
                                return ctx.index * delayBetweenPoints;
                            }
                        },
                        radius: {
                            type: 'number',
                            easing: 'easeOutQuart',
                            duration: 400,
                            from: 0,
                            delay: function (ctx) {
                                if (ctx.type !== 'data' || ctx.rStarted) {
                                    return 0;
                                }
                                ctx.rStarted = true;
                                return ctx.index * delayBetweenPoints;
                            }
                        }
                    });
                } else {
                    opts.animation = Object.assign({}, opts.animation || {}, {
                        duration: 900,
                        easing: 'easeOutQuart'
                    });
                }
            } else if (type === 'doughnut' || type === 'pie' || type === 'polarArea') {
                if ((type === 'doughnut' || type === 'pie') && cfg.data && Array.isArray(cfg.data.datasets)) {
                    cfg.data.datasets = cfg.data.datasets.map(function (ds) {
                        return Object.assign({ hoverOffset: 10 }, ds);
                    });
                }

                opts.animation = Object.assign({}, opts.animation || {}, {
                    animateRotate: true,
                    animateScale: true,
                    duration: 900,
                    easing: 'easeOutQuart'
                });
            } else {
                opts.animation = Object.assign({}, opts.animation || {}, {
                    duration: 900,
                    easing: 'easeOutQuart'
                });
            }

            cfg.options = opts;
            return cfg;
        }

        function resolveCanvas(target) {
            if (!target) return null;
            if (typeof target === 'string') {
                return document.getElementById(target);
            }
            if (target.canvas) {
                return target.canvas;
            }
            return target;
        }

        function isElementVisible(el) {
            if (!el) return false;
            const rect = el.getBoundingClientRect();
            return rect.width > 0 && rect.height > 0;
        }

        window.sibimaCreateAnimatedChart = function (canvasOrId, configOrFactory, registryKey) {
            const canvas = resolveCanvas(canvasOrId);
            if (!canvas || typeof Chart === 'undefined') {
                return null;
            }

            const key = registryKey || canvas.id || ('sibimaChart_' + Math.random().toString(36).slice(2, 8));

            if (window.sibimaChartRegistry[key] && window.sibimaChartRegistry[key].observer) {
                window.sibimaChartRegistry[key].observer.disconnect();
            }

            const entry = {
                key: key,
                canvas: canvas,
                rendered: false,
                chart: null,
                observer: null,
                mount: function (instantNoAnim) {
                    if (entry.rendered && entry.chart) {
                        return entry.chart;
                    }
                    entry.rendered = true;
                    if (entry.observer) {
                        entry.observer.disconnect();
                        entry.observer = null;
                    }

                    const rawConfig = typeof configOrFactory === 'function'
                        ? configOrFactory()
                        : configOrFactory;
                    const finalConfig = buildEnterpriseSmoothConfig(rawConfig, Boolean(instantNoAnim));

                    if (typeof window.sibimaBeforeChartMount === 'function') {
                        window.sibimaBeforeChartMount(finalConfig, key);
                    }

                    const existing = Chart.getChart(canvas);
                    if (existing) {
                        existing.destroy();
                    }

                    const chart = new Chart(canvas.getContext('2d'), finalConfig);
                    entry.chart = chart;
                    window.sibimaCharts[key] = chart;
                    return chart;
                }
            };

            window.sibimaChartRegistry[key] = entry;

            // Observe canvas visibility (triggers smoothly on scroll AND when Alpine x-show tabs open)
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (ioEntry) {
                        if (ioEntry.isIntersecting && isElementVisible(canvas)) {
                            entry.mount(false);
                        }
                    });
                }, {
                    root: null,
                    rootMargin: '0px 0px -30px 0px',
                    threshold: 0.1
                });

                entry.observer = observer;
                observer.observe(canvas);
            } else {
                entry.mount(false);
            }

            return entry;
        };

        window.sibimaEnsureChartRendered = function (canvasId) {
            const entry = window.sibimaChartRegistry[canvasId];
            if (entry && !entry.rendered) {
                return entry.mount(true);
            }
            return window.sibimaCharts[canvasId] || null;
        };
    })();
</script>

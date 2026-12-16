/* Metode Client-Side Scripting IIFE (Immediately Invoked Function Expression) menggunakan Web Storage API (localStorage), DOM Attribute State (data-bs-theme), CustomEvent ('velkasa:themechange'), serta integrasi Chart.js v4.4.4 dari materi Teori P1 (JavaScript Client-Side Scripting) dan Praktikum P9-P10, berfungsi mengelola perpindahan mode gelap <-> terang putih-hijau dan memperbarui palet grafik tanpa reload halaman. */
(function () {
    const STORAGE_KEY = 'velkasa_theme';

    function normalizeTheme(value) {
        return value === 'light' ? 'light' : 'dark';
    }

    function getTheme() {
        const attr = document.documentElement.getAttribute('data-bs-theme');
        if (attr === 'light' || attr === 'dark') {
            return attr;
        }
        try {
            return normalizeTheme(localStorage.getItem(STORAGE_KEY));
        } catch (e) {
            return 'dark';
        }
    }

    /* Metode sinkronisasi DOM & Aksesibilitas ARIA (querySelectorAll, forEach, setAttribute, localStorage) beserta CustomEvent dispatcher dari materi Teori P1 (Client-Side DOM Manipulation & Event), berfungsi memperbarui atribut tema <html>, status aria-pressed/ikon/label tombol toggle, serta memberi tahu komponen grafik agar ikut beradaptasi. */
    function syncToggleButtons(theme) {
        const isLight = theme === 'light';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', isLight ? 'true' : 'false');
            btn.setAttribute('aria-label', isLight ? 'Ganti ke mode gelap' : 'Ganti ke mode terang');
            btn.setAttribute('title', isLight ? 'Ganti ke Mode Gelap' : 'Ganti ke Mode Terang');

            const icon = btn.querySelector('[data-theme-icon]');
            const label = btn.querySelector('[data-theme-label]');
            if (icon) {
                icon.className = isLight ? 'bi bi-moon-stars-fill' : 'bi bi-sun-fill';
            }
            if (label) {
                label.textContent = isLight ? 'Gelap' : 'Terang';
            }
        });
    }

    function applyTheme(theme, persist) {
        const next = normalizeTheme(theme);
        document.documentElement.setAttribute('data-bs-theme', next);
        if (persist) {
            try {
                localStorage.setItem(STORAGE_KEY, next);
            } catch (e) {
                // Abaikan jika penyimpanan lokal dibatasi browser
            }
        }
        syncToggleButtons(next);
        document.dispatchEvent(new CustomEvent('velkasa:themechange', { detail: { theme: next } }));
    }

    /* Metode Factory Function penyedia objek konfigurasi warna dinamis berbasis state tema aktif ('light' putih-hijau vs 'dark' cyan-coral) dari materi Teori P1 (JavaScript Modular State), berfungsi memasok warna garis, gradien fill, titik, grid, dan tooltip untuk semua grafik Chart.js Velkasa. */
    function getChartColors() {
        if (getTheme() === 'light') {
            return {
                inStroke: '#10b981',
                inFillTop: 'rgba(16, 185, 129, 0.22)',
                inFillBot: 'rgba(16, 185, 129, 0.0)',
                outStroke: '#e11d48',
                outFillTop: 'rgba(225, 29, 72, 0.16)',
                outFillBot: 'rgba(225, 29, 72, 0.0)',
                pointBorder: '#ffffff',
                doughnutBorder: '#ffffff',
                tooltipBg: '#ffffff',
                tooltipBorder: 'rgba(16, 185, 129, 0.35)',
                tooltipTitle: '#0f172a',
                tooltipBody: '#334155',
                tooltipFooter: '#047857',
                tick: '#475569',
                grid: 'rgba(15, 23, 42, 0.08)'
            };
        }

        return {
            inStroke: '#38bdf8',
            inFillTop: 'rgba(56, 189, 248, 0.25)',
            inFillBot: 'rgba(56, 189, 248, 0.0)',
            outStroke: '#fb7185',
            outFillTop: 'rgba(251, 113, 133, 0.20)',
            outFillBot: 'rgba(251, 113, 133, 0.0)',
            pointBorder: '#0b0c0e',
            doughnutBorder: '#15171d',
            tooltipBg: '#17191f',
            tooltipBorder: 'rgba(255, 255, 255, 0.18)',
            tooltipTitle: '#f8fafc',
            tooltipBody: '#e2e8f0',
            tooltipFooter: '#38bdf8',
            tick: '#94a3b8',
            grid: 'rgba(255, 255, 255, 0.06)'
        };
    }

    /* Metode Pembangun Grafik Responsif Chart.js (Canvas 2D Linear Gradient, Intl.NumberFormat('id-ID'), responsive: true, maintainAspectRatio: false) dan theme-change listener dari materi Teori P1 (Client-Side Scripting) dan Praktikum P9 (Canvas Responsif), berfungsi merender grafik garis Arus Kas Masuk vs Keluar yang skalabel dan langsung berubah warna saat mode terang/gelap ditekan. */
    function buildCashFlowChart(canvas, chartData, includeNetFooter) {
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        const ctx = canvas.getContext('2d');
        const formatRp = new Intl.NumberFormat('id-ID');

        function makeGrad(topColor, botColor) {
            const g = ctx.createLinearGradient(0, 0, 0, 270);
            g.addColorStop(0, topColor);
            g.addColorStop(1, botColor);
            return g;
        }

        let c = getChartColors();
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Masuk',
                        data: chartData.masuk,
                        borderColor: c.inStroke,
                        backgroundColor: makeGrad(c.inFillTop, c.inFillBot),
                        borderWidth: 3,
                        tension: 0.42,
                        fill: true,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: c.inStroke,
                        pointBorderColor: c.pointBorder,
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Keluar',
                        data: chartData.keluar,
                        borderColor: c.outStroke,
                        backgroundColor: makeGrad(c.outFillTop, c.outFillBot),
                        borderWidth: 2.8,
                        tension: 0.42,
                        fill: true,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: c.outStroke,
                        pointBorderColor: c.pointBorder,
                        pointBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: c.tooltipBg,
                        borderColor: c.tooltipBorder,
                        borderWidth: 1,
                        titleColor: c.tooltipTitle,
                        bodyColor: c.tooltipBody,
                        footerColor: c.tooltipFooter,
                        padding: 12,
                        callbacks: {
                            label: function (context) {
                                return ' ' + context.dataset.label + ': Rp ' + formatRp.format(context.parsed.y);
                            },
                            footer: includeNetFooter
                                ? function (items) {
                                    if (items.length < 2) return '';
                                    const net = (items[0].parsed.y || 0) - (items[1].parsed.y || 0);
                                    const prefix = net >= 0 ? '+Rp ' : '-Rp ';
                                    return 'Selisih Bersih: ' + prefix + formatRp.format(Math.abs(net));
                                }
                                : undefined
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: c.tick, font: { size: 12 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: c.grid },
                        ticks: {
                            color: c.tick,
                            font: { size: 11 },
                            callback: function (value) {
                                if (value === 0) return '0';
                                if (value >= 1000000) return (value / 1000000).toFixed(1).replace('.0', '') + 'jt';
                                if (value >= 1000) return Math.round(value / 1000) + 'rb';
                                return String(value);
                            }
                        }
                    }
                }
            }
        });

        document.addEventListener('velkasa:themechange', function () {
            c = getChartColors();
            chart.data.datasets[0].borderColor = c.inStroke;
            chart.data.datasets[0].backgroundColor = makeGrad(c.inFillTop, c.inFillBot);
            chart.data.datasets[0].pointBackgroundColor = c.inStroke;
            chart.data.datasets[0].pointBorderColor = c.pointBorder;

            chart.data.datasets[1].borderColor = c.outStroke;
            chart.data.datasets[1].backgroundColor = makeGrad(c.outFillTop, c.outFillBot);
            chart.data.datasets[1].pointBackgroundColor = c.outStroke;
            chart.data.datasets[1].pointBorderColor = c.pointBorder;

            chart.options.plugins.tooltip.backgroundColor = c.tooltipBg;
            chart.options.plugins.tooltip.borderColor = c.tooltipBorder;
            chart.options.plugins.tooltip.titleColor = c.tooltipTitle;
            chart.options.plugins.tooltip.bodyColor = c.tooltipBody;
            chart.options.plugins.tooltip.footerColor = c.tooltipFooter;
            chart.options.scales.x.ticks.color = c.tick;
            chart.options.scales.y.ticks.color = c.tick;
            chart.options.scales.y.grid.color = c.grid;
            chart.update();
        });

        return chart;
    }

    /* Metode Public Module Interface (window.VelkasaTheme) dan DOMContentLoaded Event Binding dari materi Teori P1 (JavaScript Event Handling), berfungsi mengekspos API pengelola tema global serta mengikat event click pada seluruh tombol [data-theme-toggle]. */
    window.VelkasaTheme = {
        get: getTheme,
        chartColors: getChartColors,
        buildCashFlowChart: buildCashFlowChart,
        set: function (theme) {
            applyTheme(theme, true);
        },
        toggle: function () {
            applyTheme(getTheme() === 'light' ? 'dark' : 'light', true);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        syncToggleButtons(getTheme());
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                window.VelkasaTheme.toggle();
            });
        });
    });
})();

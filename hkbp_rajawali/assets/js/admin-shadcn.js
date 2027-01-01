/**
 * HKBP RAJAWALI PADEMANGAN
 * Shadcn Admin Dashboard Interactive Controller
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', initAdminDashboard);

    function initAdminDashboard() {
        // 1. SIDEBAR TOGGLE & STATE
        const sidebarToggle = document.getElementById('sidebarToggle');
        const mobileBackdrop = document.getElementById('sidebarBackdrop');

        // Restore desktop collapsed state
        const isDesktopCollapsed = localStorage.getItem('hkbp_admin_sidebar_collapsed') === 'true';
        if (window.innerWidth > 1024 && isDesktopCollapsed) {
            document.body.classList.add('sidebar-collapsed');
        }

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                if (window.innerWidth <= 1024) {
                    // Mobile Drawer
                    document.body.classList.toggle('mobile-sidebar-open');
                } else {
                    // Desktop Collapsed
                    document.body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('hkbp_admin_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed'));
                }
            });
        }

        if (mobileBackdrop) {
            mobileBackdrop.addEventListener('click', function () {
                document.body.classList.remove('mobile-sidebar-open');
            });
        }

        // Close on ESC
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.body.classList.remove('mobile-sidebar-open');
                closeUserDropdown();
            }
        });

        // 2. USER PROFILE DROPDOWN
        const userBtn = document.getElementById('topbarUserBtn');
        const userMenu = document.getElementById('topbarUserMenu');

        function closeUserDropdown() {
            if (userMenu) userMenu.classList.remove('is-active');
        }

        if (userBtn && userMenu) {
            userBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                userMenu.classList.toggle('is-active');
            });

            document.addEventListener('click', function (e) {
                if (!userMenu.contains(e.target) && !userBtn.contains(e.target)) {
                    closeUserDropdown();
                }
            });
        }

        // 3. TABLE INSTANT SEARCH FILTER
        const tableSearch = document.getElementById('tableSearchInput');
        const servicesTable = document.getElementById('servicesTable');

        if (tableSearch && servicesTable) {
            tableSearch.addEventListener('input', function () {
                const query = this.value.toLowerCase().trim();
                const rows = servicesTable.querySelectorAll('tbody tr');

                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(query)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }

        // 4. CHART.JS VISITOR ANALYTICS
        const chartCanvas = document.getElementById('visitorAnalyticsChart');
        if (chartCanvas && typeof Chart !== 'undefined' && window.HKBP_VISITOR_TRENDS) {
            const rawData = window.HKBP_VISITOR_TRENDS; // array of { date: 'YYYY-MM-DD', label: 'DD/MM', count: N }

            const labels = rawData.map(item => item.label);
            const values = rawData.map(item => item.count);

            const ctx = chartCanvas.getContext('2d');

            // Create gradient fill
            const gradient = ctx.createLinearGradient(0, 0, 0, 260);
            gradient.addColorStop(0, 'rgba(139, 24, 27, 0.18)');
            gradient.addColorStop(1, 'rgba(139, 24, 27, 0.00)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Kunjungan Harian',
                        data: values,
                        borderColor: '#8b181b',
                        borderWidth: 2.5,
                        backgroundColor: gradient,
                        fill: true,
                        tension: 0.38,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#8b181b',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#8b181b',
                        pointHoverBorderColor: '#ffffff',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#ffffff',
                            bodyColor: '#cbd5e1',
                            padding: 10,
                            cornerRadius: 8,
                            boxPadding: 4,
                            usePointStyle: true,
                            callbacks: {
                                label: function (context) {
                                    return context.parsed.y + ' kunjungan';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false,
                                drawBorder: false
                            },
                            ticks: {
                                color: '#64748b',
                                font: { size: 11.5 }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#f1f5f9',
                                drawBorder: false
                            },
                            ticks: {
                                precision: 0,
                                color: '#64748b',
                                font: { size: 11.5 }
                            }
                        }
                    }
                }
            });
        }
    }
})();


document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar drawer
    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');

    function openSidebar() {
        sidebar?.classList.add('sidebar-open');
        overlay?.classList.add('overlay-active');
        document.body.classList.add('sidebar-locked');
    }

    function closeSidebar() {
        sidebar?.classList.remove('sidebar-open');
        overlay?.classList.remove('overlay-active');
        document.body.classList.remove('sidebar-locked');
    }

    toggle?.addEventListener('click', openSidebar);
    overlay?.addEventListener('click', closeSidebar);
    sidebar?.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) closeSidebar();
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeSidebar();
    });

    // 2. Notification button
    document.getElementById('notificationButton')?.addEventListener('click', () => {
        alert('Ada 3 pesanan baru menunggu konfirmasi dan 4 ulasan perlu dibalas.');
    });

    // 3. Export CSV report button
    const exportBtn = document.getElementById('exportReportBtn');
    exportBtn?.addEventListener('click', () => {
        const rows = [
            ['Ringkasan', 'Nilai', 'Catatan'],
            ['Pesanan Hari Ini', '39', '+12% dari kemarin'],
            ['Pendapatan Hari Ini', 'Rp 2.450.000', 'Dari 28 pesanan selesai'],
            ['Rating Rata-rata', '4.7', 'Dari 128 ulasan'],
            ['Review Menunggu', '4', 'Perlu dibalas'],
        ];
        const csvContent = rows.map((row) => row.map((cell) => `"${cell}"`).join(',')).join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'laporan-owner-cafe.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    });

    // 4. 7-Day Revenue Bar Chart with value labels above each bar
    const chartCanvas = document.getElementById('ownerRevenueChart');
    const periodSelect = document.getElementById('ownerRevenuePeriod');
    const chartPayloadEl = document.getElementById('ownerRevenueData');

    if (!chartCanvas || typeof Chart === 'undefined' || !chartPayloadEl) return;

    let chartDatasets = {};
    try {
        chartDatasets = JSON.parse(chartPayloadEl.textContent || '{}');
    } catch {
        return;
    }

    const barTopLabelPlugin = {
        id: 'barTopLabels',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            const meta = chart.getDatasetMeta(0);
            const activeKey = periodSelect?.value || 'this_week';
            const displayLabels = chartDatasets[activeKey]?.display || [];

            ctx.save();
            ctx.font = '600 11.5px "DM Sans", sans-serif';
            ctx.fillStyle = '#4a3527';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';

            meta.data.forEach((bar, index) => {
                const label = displayLabels[index];
                if (label) {
                    ctx.fillText(label, bar.x, bar.y - 7);
                }
            });
            ctx.restore();
        },
    };

    let revenueChart = null;
    function renderRevenueChart(periodKey = 'this_week') {
        const series = chartDatasets[periodKey] || chartDatasets.this_week;
        if (!series) return;

        if (revenueChart) revenueChart.destroy();

        const maxVal = Math.max(...series.values, 3.5);

        revenueChart = new Chart(chartCanvas, {
            type: 'bar',
            data: {
                labels: series.labels,
                datasets: [
                    {
                        label: 'Pendapatan (jt)',
                        data: series.values,
                        backgroundColor: series.values.map((_, idx) =>
                            idx === series.values.length - 1 ? '#c47635' : '#e8c5a5'
                        ),
                        hoverBackgroundColor: series.values.map((_, idx) =>
                            idx === series.values.length - 1 ? '#b06528' : '#deb48e'
                        ),
                        borderRadius: { topLeft: 8, topRight: 8, bottomLeft: 4, bottomRight: 4 },
                        borderSkipped: false,
                        barPercentage: 0.56,
                        categoryPercentage: 0.8,
                    },
                ],
            },
            plugins: [barTopLabelPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 24, left: 4, right: 4, bottom: 0 },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#2d1b10',
                        titleColor: '#ffffff',
                        bodyColor: '#f7e5d2',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label(context) {
                                const text = series.display?.[context.dataIndex] ?? `${context.parsed.y} jt`;
                                return `Pendapatan: Rp ${text}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#8c7a6b',
                            font: { size: 11.5, family: '"DM Sans", sans-serif' },
                        },
                    },
                    y: {
                        display: false,
                        beginAtZero: true,
                        suggestedMax: maxVal * 1.15,
                    },
                },
            },
        });
    }

    renderRevenueChart(periodSelect?.value || 'this_week');
    periodSelect?.addEventListener('change', (event) => {
        renderRevenueChart(event.target.value);
    });
});

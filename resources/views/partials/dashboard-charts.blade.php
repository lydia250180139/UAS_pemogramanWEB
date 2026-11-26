<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartData = @json($charts);

    const statusCanvas = document.getElementById('chartByStatus');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: Object.keys(chartData.by_status),
                datasets: [{
                    data: Object.values(chartData.by_status),
                    backgroundColor: ['#64748B', '#0EA5E9', '#6366F1', '#13B8A6', '#16A34A'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const carrierCanvas = document.getElementById('chartByCarrier');
    if (carrierCanvas) {
        new Chart(carrierCanvas, {
            type: 'bar',
            data: {
                labels: Object.keys(chartData.by_carrier),
                datasets: [{
                    label: 'Shipments',
                    data: Object.values(chartData.by_carrier),
                    backgroundColor: '#101B2D',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const onTimeCanvas = document.getElementById('chartOnTimeVsDelayed');
    if (onTimeCanvas) {
        new Chart(onTimeCanvas, {
            type: 'pie',
            data: {
                labels: Object.keys(chartData.on_time_vs_delayed),
                datasets: [{
                    data: Object.values(chartData.on_time_vs_delayed),
                    backgroundColor: ['#16A34A', '#DC6262'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const monthlyCanvas = document.getElementById('chartMonthlyPerformance');
    if (monthlyCanvas) {
        new Chart(monthlyCanvas, {
            type: 'bar',
            data: {
                labels: chartData.monthly_performance.labels,
                datasets: [
                    {
                        label: 'On-Time Delivered',
                        data: chartData.monthly_performance.on_time,
                        backgroundColor: '#13B8A6',
                        borderRadius: 5
                    },
                    {
                        label: 'Delayed Delivered',
                        data: chartData.monthly_performance.delayed,
                        backgroundColor: '#F59E0B',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const customsCanvas = document.getElementById('chartCustomsHold');
    if (customsCanvas) {
        new Chart(customsCanvas, {
            type: 'bar',
            data: {
                labels: Object.keys(chartData.exceptions_by_type).map(k => k.replace(/_/g, ' ')),
                datasets: [{
                    label: 'Cases',
                    data: Object.values(chartData.exceptions_by_type),
                    backgroundColor: Object.keys(chartData.exceptions_by_type).map(k => k === 'CUSTOMS_HOLD' ? '#DC6262' : '#101B2D'),
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
</script>

Chart.defaults.color = '#aaaaaa';
Chart.defaults.font.family = "'Prompt', sans-serif";

document.addEventListener('DOMContentLoaded', function() {
    if (typeof dailyData !== 'undefined') {
        const ctxDaily = document.getElementById('dailyChart');
        if (ctxDaily) {
            new Chart(ctxDaily, {
                type: 'line',
                data: {
                    labels: dailyData.labels,
                    datasets: [{
                        label: 'ยอดขาย',
                        data: dailyData.sales,
                        borderColor: '#d4af37',
                        backgroundColor: 'rgba(212, 175, 55, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        const ctxMonthly = document.getElementById('monthlyChart');
        if (ctxMonthly) {
            new Chart(ctxMonthly, {
                type: 'bar',
                data: {
                    labels: monthlyData.labels,
                    datasets: [{
                        label: 'ยอดขาย',
                        data: monthlyData.sales,
                        backgroundColor: '#d4af37'
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        const ctxYearly = document.getElementById('yearlyChart');
        if (ctxYearly) {
            new Chart(ctxYearly, {
                type: 'line',
                data: {
                    labels: yearlyData.labels,
                    datasets: [{
                        label: 'ยอดขาย',
                        data: yearlyData.sales,
                        borderColor: '#2ecc71',
                        fill: false
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }
    }
});

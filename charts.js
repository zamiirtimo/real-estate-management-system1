// Charts Configuration
const chartColors = {
    primary: '#667eea',
    success: '#84fab0',
    warning: '#fad961',
    danger: '#f093fb',
    info: '#8fd3f4',
    dark: '#1e1e2d',
    gray: '#a2a3b7'
};

// Chart defaults
Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.plugins.tooltip.backgroundColor = '#1e1e2d';
Chart.defaults.plugins.tooltip.titleColor = '#fff';
Chart.defaults.plugins.tooltip.bodyColor = '#fff';
Chart.defaults.plugins.tooltip.borderColor = 'rgba(255,255,255,0.1)';
Chart.defaults.plugins.tooltip.borderWidth = 1;
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.displayColors = true;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.legend.labels.boxHeight = 8;
Chart.defaults.plugins.legend.labels.padding = 15;

// Initialize all charts on page load
document.addEventListener('DOMContentLoaded', function() {
    // Monthly Payments Chart
    if (document.getElementById('monthlyPaymentsChart')) {
        initMonthlyPaymentsChart();
    }
    
    // Leases vs Maintenance Chart
    if (document.getElementById('leasesRequestsChart')) {
        initLeasesRequestsChart();
    }
    
    // Payment Trends Chart
    if (document.getElementById('paymentTrendsChart')) {
        initPaymentTrendsChart();
    }
    
    // Occupancy Rate Chart
    if (document.getElementById('occupancyRateChart')) {
        initOccupancyRateChart();
    }
    
    // Revenue Distribution Chart
    if (document.getElementById('revenueDistributionChart')) {
        initRevenueDistributionChart();
    }
    
    // Maintenance Chart
    if (document.getElementById('maintenanceChart')) {
        initMaintenanceChart();
    }
});

// Monthly Payments Chart (Bar Chart)
function initMonthlyPaymentsChart() {
    const ctx = document.getElementById('monthlyPaymentsChart').getContext('2d');
    
    // Get data from data attributes
    const canvas = document.getElementById('monthlyPaymentsChart');
    const labels = JSON.parse(canvas.dataset.labels || '["Jan","Feb","Mar","Apr","May","Jun"]');
    const data = JSON.parse(canvas.dataset.values || '[0,0,0,0,0,0]');
    
    window.monthlyPaymentsChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Rent Payments',
                data: data,
                backgroundColor: chartColors.primary,
                borderRadius: 6,
                barPercentage: 0.7,
                categoryPercentage: 0.8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' $' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e0e0e0',
                        drawBorder: false
                    },
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Leases vs Maintenance Chart (Doughnut Chart)
function initLeasesRequestsChart() {
    const ctx = document.getElementById('leasesRequestsChart').getContext('2d');
    
    const canvas = document.getElementById('leasesRequestsChart');
    const activeLeases = parseInt(canvas.dataset.active || '0');
    const maintenanceRequests = parseInt(canvas.dataset.maintenance || '0');
    
    window.leasesRequestsChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Active Leases', 'Maintenance Requests'],
            datasets: [{
                data: [activeLeases, maintenanceRequests],
                backgroundColor: [
                    chartColors.success,
                    chartColors.warning
                ],
                borderColor: 'transparent',
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.parsed || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

// Payment Trends Chart (Line Chart)
function initPaymentTrendsChart() {
    const ctx = document.getElementById('paymentTrendsChart').getContext('2d');
    
    const canvas = document.getElementById('paymentTrendsChart');
    const labels = JSON.parse(canvas.dataset.labels || '["Jan","Feb","Mar","Apr","May","Jun"]');
    const data = JSON.parse(canvas.dataset.values || '[0,0,0,0,0,0]');
    
    window.paymentTrendsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Monthly Payments',
                data: data,
                borderColor: chartColors.primary,
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 3,
                pointBackgroundColor: chartColors.primary,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' $' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e0e0e0',
                        drawBorder: false
                    },
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Occupancy Rate Chart (Doughnut Chart)
function initOccupancyRateChart() {
    const ctx = document.getElementById('occupancyRateChart').getContext('2d');
    
    const canvas = document.getElementById('occupancyRateChart');
    const occupied = parseInt(canvas.dataset.occupied || '0');
    const vacant = parseInt(canvas.dataset.vacant || '0');
    
    window.occupancyRateChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Occupied', 'Vacant'],
            datasets: [{
                data: [occupied, vacant],
                backgroundColor: [
                    chartColors.success,
                    chartColors.warning
                ],
                borderColor: 'transparent',
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.parsed || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

// Revenue Distribution Chart (Pie Chart)
function initRevenueDistributionChart() {
    const ctx = document.getElementById('revenueDistributionChart').getContext('2d');
    
    const canvas = document.getElementById('revenueDistributionChart');
    const data = JSON.parse(canvas.dataset.values || '[]');
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    
    window.revenueDistributionChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: [
                    chartColors.primary,
                    chartColors.success,
                    chartColors.warning,
                    chartColors.danger,
                    chartColors.info,
                    '#9b59b6',
                    '#3498db',
                    '#e67e22',
                    '#2ecc71',
                    '#e74c3c'
                ],
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            size: 11
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.parsed || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: $${value.toLocaleString()} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

// Maintenance Chart (Bar Chart)
function initMaintenanceChart() {
    const ctx = document.getElementById('maintenanceChart').getContext('2d');
    
    const canvas = document.getElementById('maintenanceChart');
    const labels = JSON.parse(canvas.dataset.labels || '["Pending","In Progress","Completed"]');
    const data = JSON.parse(canvas.dataset.values || '[0,0,0]');
    
    window.maintenanceChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Maintenance Requests',
                data: data,
                backgroundColor: [
                    chartColors.warning,
                    chartColors.primary,
                    chartColors.success
                ],
                borderRadius: 6,
                barPercentage: 0.6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e0e0e0',
                        drawBorder: false
                    },
                    ticks: {
                        stepSize: 1
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Update charts with new data (for real-time updates)
function updateCharts(newData) {
    if (window.monthlyPaymentsChart && newData.payments) {
        window.monthlyPaymentsChart.data.datasets[0].data = newData.payments;
        window.monthlyPaymentsChart.update();
    }
    
    if (window.leasesRequestsChart && newData.leases && newData.maintenance) {
        window.leasesRequestsChart.data.datasets[0].data = [
            newData.leases,
            newData.maintenance
        ];
        window.leasesRequestsChart.update();
    }
    
    if (window.occupancyRateChart && newData.occupancy) {
        window.occupancyRateChart.data.datasets[0].data = [
            newData.occupancy.occupied,
            newData.occupancy.vacant
        ];
        window.occupancyRateChart.update();
    }
    
    if (window.revenueDistributionChart && newData.revenue) {
        window.revenueDistributionChart.data.datasets[0].data = newData.revenue;
        window.revenueDistributionChart.update();
    }
}

// Change chart period (for monthly payments chart)
function changeChartPeriod(period) {
    if (!window.monthlyPaymentsChart) return;
    
    let months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    let data = window.monthlyPaymentsChart.data.datasets[0].data;
    
    switch(period) {
        case '6months':
            window.monthlyPaymentsChart.data.labels = months.slice(0, 6);
            window.monthlyPaymentsChart.data.datasets[0].data = data.slice(0, 6);
            break;
        case 'year':
            window.monthlyPaymentsChart.data.labels = months;
            window.monthlyPaymentsChart.data.datasets[0].data = data;
            break;
        case 'month':
            window.monthlyPaymentsChart.data.labels = ['Week 1', 'Week 2', 'Week 3', 'Week 4'];
            // You would need weekly data here
            break;
    }
    
    window.monthlyPaymentsChart.update();
    
    // Update active button state
    $('.btn-group .btn').removeClass('active');
    $(`.btn-group .btn[onclick*="${period}"]`).addClass('active');
}
$(document).ready(function() {
    // Check for saved dark mode preference
    if (localStorage.getItem('darkMode') === 'enabled') {
        enableDarkMode();
    }

    // Check system preference
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches && !localStorage.getItem('darkMode')) {
        enableDarkMode();
    }

    // Dark mode toggle
    $('#darkModeToggle').on('click', function() {
        if (localStorage.getItem('darkMode') !== 'enabled') {
            enableDarkMode();
        } else {
            disableDarkMode();
        }
    });

    // Listen for system theme changes
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
        if (!localStorage.getItem('darkMode')) {
            if (e.matches) {
                enableDarkMode();
            } else {
                disableDarkMode();
            }
        }
    });
});

function enableDarkMode() {
    $('body').addClass('dark-mode');
    localStorage.setItem('darkMode', 'enabled');
    $('#darkModeToggle i').removeClass('fa-moon').addClass('fa-sun');
    
    // Update charts for dark mode
    updateChartsForDarkMode(true);
    
    // Update Select2 theme
    if ($('.select2').length) {
        $('.select2').each(function() {
            $(this).select2({
                theme: 'bootstrap-5'
            });
        });
    }
    
    // Show toast notification
    showToast('Dark mode enabled', 'info');
}

function disableDarkMode() {
    $('body').removeClass('dark-mode');
    localStorage.setItem('darkMode', null);
    $('#darkModeToggle i').removeClass('fa-sun').addClass('fa-moon');
    
    // Update charts for light mode
    updateChartsForDarkMode(false);
    
    // Update Select2 theme
    if ($('.select2').length) {
        $('.select2').each(function() {
            $(this).select2({
                theme: 'bootstrap-5'
            });
        });
    }
    
    // Show toast notification
    showToast('Light mode enabled', 'info');
}

function updateChartsForDarkMode(isDark) {
    // Update Chart.js instances for dark mode
    if (typeof monthlyPaymentsChart !== 'undefined') {
        if (isDark) {
            monthlyPaymentsChart.options.scales.y.grid.color = '#333';
            monthlyPaymentsChart.options.scales.x.grid.color = '#333';
            monthlyPaymentsChart.options.scales.y.ticks.color = '#fff';
            monthlyPaymentsChart.options.scales.x.ticks.color = '#fff';
        } else {
            monthlyPaymentsChart.options.scales.y.grid.color = '#e0e0e0';
            monthlyPaymentsChart.options.scales.x.grid.color = '#e0e0e0';
            monthlyPaymentsChart.options.scales.y.ticks.color = '#666';
            monthlyPaymentsChart.options.scales.x.ticks.color = '#666';
        }
        monthlyPaymentsChart.update();
    }
    
    if (typeof leasesRequestsChart !== 'undefined') {
        if (isDark) {
            leasesRequestsChart.options.plugins.legend.labels.color = '#fff';
        } else {
            leasesRequestsChart.options.plugins.legend.labels.color = '#666';
        }
        leasesRequestsChart.update();
    }
    
    if (typeof paymentTrendsChart !== 'undefined') {
        if (isDark) {
            paymentTrendsChart.options.scales.y.grid.color = '#333';
            paymentTrendsChart.options.scales.x.grid.color = '#333';
            paymentTrendsChart.options.scales.y.ticks.color = '#fff';
            paymentTrendsChart.options.scales.x.ticks.color = '#fff';
        } else {
            paymentTrendsChart.options.scales.y.grid.color = '#e0e0e0';
            paymentTrendsChart.options.scales.x.grid.color = '#e0e0e0';
            paymentTrendsChart.options.scales.y.ticks.color = '#666';
            paymentTrendsChart.options.scales.x.ticks.color = '#666';
        }
        paymentTrendsChart.update();
    }
    
    if (typeof occupancyRateChart !== 'undefined') {
        if (isDark) {
            occupancyRateChart.options.plugins.legend.labels.color = '#fff';
        } else {
            occupancyRateChart.options.plugins.legend.labels.color = '#666';
        }
        occupancyRateChart.update();
    }
    
    if (typeof revenueDistributionChart !== 'undefined') {
        if (isDark) {
            revenueDistributionChart.options.plugins.legend.labels.color = '#fff';
        } else {
            revenueDistributionChart.options.plugins.legend.labels.color = '#666';
        }
        revenueDistributionChart.update();
    }
    
    if (typeof maintenanceChart !== 'undefined') {
        if (isDark) {
            maintenanceChart.options.scales.y.grid.color = '#333';
            maintenanceChart.options.scales.x.grid.color = '#333';
            maintenanceChart.options.scales.y.ticks.color = '#fff';
            maintenanceChart.options.scales.x.ticks.color = '#fff';
        } else {
            maintenanceChart.options.scales.y.grid.color = '#e0e0e0';
            maintenanceChart.options.scales.x.grid.color = '#e0e0e0';
            maintenanceChart.options.scales.y.ticks.color = '#666';
            maintenanceChart.options.scales.x.ticks.color = '#666';
        }
        maintenanceChart.update();
    }
}

// Function to save user preference to database
function saveDarkModePreference(enabled) {
    $.ajax({
        url: 'modules/settings/save_dark_mode.php',
        method: 'POST',
        data: { dark_mode: enabled ? 1 : 0 },
        success: function(response) {
            console.log('Dark mode preference saved');
        },
        error: function(xhr, status, error) {
            console.log('Error saving dark mode preference:', error);
        }
    });
}

// Function to show toast notification
function showToast(message, type = 'info') {
    let toast = `
        <div class="toast align-items-center text-white bg-${type} border-0 position-fixed bottom-0 end-0 m-3" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle'} me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    
    $('body').append(toast);
    $('.toast').toast({ delay: 3000 }).toast('show');
    setTimeout(() => $('.toast').remove(), 4000);
}

// Function to get current theme
function getCurrentTheme() {
    return $('body').hasClass('dark-mode') ? 'dark' : 'light';
}
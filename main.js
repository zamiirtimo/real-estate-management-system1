$(document).ready(function() {
    // Sidebar Toggle
    $('#sidebarCollapse').on('click', function() {
        $('#sidebar').toggleClass('active');
        
        // Save sidebar state to localStorage
        localStorage.setItem('sidebarCollapsed', $('#sidebar').hasClass('active'));
    });

    // Check saved sidebar state
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        $('#sidebar').addClass('active');
    }

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl, {
            trigger: 'hover'
        });
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);

    // Load Notifications
    loadNotifications();

    // Real-time updates every 30 seconds
    setInterval(function() {
        loadNotifications();
        updateDashboardStats();
    }, 30000);

    // Initialize DataTables
    if ($('.datatable').length) {
        $('.datatable').DataTable({
            pageLength: 10,
            responsive: true,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search...",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                infoFiltered: "(filtered from _MAX_ total entries)",
                paginate: {
                    first: '<i class="fas fa-angle-double-left"></i>',
                    previous: '<i class="fas fa-angle-left"></i>',
                    next: '<i class="fas fa-angle-right"></i>',
                    last: '<i class="fas fa-angle-double-right"></i>'
                }
            },
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
        });
    }

    // Image preview for file uploads
    $('#imageUpload').change(function() {
        readURL(this);
    });

    // Multiple image upload preview
    $('#multipleImageUpload').change(function() {
        multipleReadURL(this);
    });

    // Delete confirmation
    $('.delete-btn').click(function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
        }
    });

    // Search functionality
    $('#searchInput').on('keyup', function() {
        let searchTerm = $(this).val().toLowerCase();
        
        $('.searchable-table tbody tr').each(function() {
            let text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(searchTerm) > -1);
        });
    });

    // Print functionality
    $('#printBtn').click(function() {
        window.print();
    });

    // Export to CSV
    $('#exportBtn').click(function() {
        exportTableToCSV('export.csv');
    });

    // Date range picker
    if ($('#daterange').length) {
        $('#daterange').daterangepicker({
            opens: 'left',
            locale: {
                format: 'YYYY-MM-DD'
            }
        });
    }

    // Number formatting
    $('.number-format').each(function() {
        let value = parseFloat($(this).text());
        if (!isNaN(value)) {
            $(this).text('$' + value.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,'));
        }
    });

    // Auto-save forms
    $('.auto-save').on('input change', function() {
        let form = $(this).closest('form');
        let data = form.serialize();
        localStorage.setItem(form.attr('id'), data);
    });

    // Restore auto-saved data
    $('.auto-save-form').each(function() {
        let formId = $(this).attr('id');
        let savedData = localStorage.getItem(formId);
        if (savedData) {
            let data = new URLSearchParams(savedData);
            for (let [key, value] of data) {
                $(`[name="${key}"]`).val(value);
            }
        }
    });
});

// Load notifications function
function loadNotifications() {
    $.ajax({
        url: 'modules/notifications/get_notifications.php',
        method: 'GET',
        dataType: 'json',
        success: function(data) {
            updateNotificationBell(data.count);
            updateNotificationList(data.notifications);
        },
        error: function(xhr, status, error) {
            console.log('Error loading notifications:', error);
        }
    });
}

// Update notification bell
function updateNotificationBell(count) {
    let badge = $('#notificationCount');
    if (count > 0) {
        badge.text(count).removeClass('d-none');
        badge.parent().addClass('animate__animated animate__headShake');
    } else {
        badge.addClass('d-none');
    }
}

// Update notification list
function updateNotificationList(notifications) {
    let html = '';
    if (notifications && notifications.length > 0) {
        notifications.forEach(function(notification, index) {
            let icon = notification.icon || 'bell';
            let color = notification.color || 'primary';
            let time = notification.time || 'Just now';
            html += `
                <a class="dropdown-item notification-item" href="${notification.link || '#'}" style="animation-delay: ${index * 0.1}s">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar avatar-sm bg-${color} bg-opacity-10 rounded-circle">
                                <i class="fas fa-${icon} text-${color}"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-0 small fw-bold">${notification.title}</h6>
                            <small class="text-muted">${time}</small>
                        </div>
                        ${!notification.read ? '<span class="badge bg-primary rounded-pill ms-2">New</span>' : ''}
                    </div>
                </a>
            `;
        });
        html += '<div class="dropdown-divider"></div>';
        html += '<a class="dropdown-item text-center small py-2" href="modules/notifications/all.php">View All Notifications</a>';
    } else {
        html = '<a class="dropdown-item text-center py-3" href="#"><i class="fas fa-bell-slash text-muted mb-2"></i><br>No new notifications</a>';
    }
    $('#notificationList .notification-items').html(html);
}

// Update dashboard statistics
function updateDashboardStats() {
    $.ajax({
        url: 'modules/dashboard/get_stats.php',
        method: 'GET',
        dataType: 'json',
        success: function(data) {
            // Update statistics cards
            $('#totalProperties').text(data.total_properties || 0);
            $('#totalTenants').text(data.total_tenants || 0);
            $('#totalOwners').text(data.total_owners || 0);
            $('#activeLeases').text(data.active_leases || 0);
            $('#monthlyIncome').text('$' + (data.monthly_income || 0).toFixed(2));
            $('#occupancyRate').text((data.occupancy_rate || 0) + '%');
            
            // Update charts if they exist
            if (typeof updateCharts === 'function') {
                updateCharts(data);
            }
        }
    });
}

// Image preview function
function readURL(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        
        reader.onload = function(e) {
            $('#imagePreview').attr('src', e.target.result).show();
            $('.image-placeholder').hide();
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Multiple image preview
function multipleReadURL(input) {
    if (input.files) {
        let files = Array.from(input.files);
        let preview = $('#multipleImagePreview');
        preview.empty();
        
        files.forEach(file => {
            let reader = new FileReader();
            
            reader.onload = function(e) {
                preview.append(`
                    <div class="col-4 col-md-3 mb-2">
                        <img src="${e.target.result}" class="img-fluid rounded" style="height: 100px; object-fit: cover;">
                    </div>
                `);
            }
            
            reader.readAsDataURL(file);
        });
    }
}

// Export table to CSV
function exportTableToCSV(filename) {
    var csv = [];
    var rows = document.querySelectorAll('table.datatable tr');
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (var j = 0; j < cols.length; j++) {
            // Skip action buttons
            if (cols[j].querySelector('.btn-group') || cols[j].querySelector('.btn')) {
                continue;
            }
            row.push(cols[j].innerText.replace(/,/g, ''));
        }
        
        csv.push(row.join(','));
    }
    
    // Download CSV file
    var csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
    var downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        let forms = document.getElementsByClassName('needs-validation');
        Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Global search function
function globalSearch(query) {
    if (query.length < 3) return;
    
    $.ajax({
        url: 'search.php',
        method: 'POST',
        data: { query: query },
        dataType: 'json',
        success: function(results) {
            showSearchResults(results);
        }
    });
}

// Show search results
function showSearchResults(results) {
    // Implementation depends on UI requirements
    console.log('Search results:', results);
}

// Confirm dialog
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Toast notification
function showToast(message, type = 'success') {
    let toast = `
        <div class="toast align-items-center text-white bg-${type} border-0 position-fixed bottom-0 end-0 m-3" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;
    
    $('body').append(toast);
    $('.toast').toast({ delay: 3000 }).toast('show');
    setTimeout(() => $('.toast').remove(), 4000);
}
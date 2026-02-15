<nav id="sidebar" class="bg-dark">
    <div class="sidebar-header p-3">
        <h4 class="text-white"><i class="fas fa-building me-2"></i>REMS</h4>
        <p class="text-white-50 small mb-0">v2.0</p>
    </div>

    <div class="user-info p-3 border-top border-bottom border-secondary">
        <div class="d-flex align-items-center">
            <img src="assets/images/default-avatar.png" class="rounded-circle me-2" width="40" height="40" alt="">
            <div>
                <div class="text-white"><?php echo $_SESSION['full_name'] ?? 'Admin'; ?></div>
                <small class="text-white-50"><?php echo $_SESSION['role'] ?? 'Administrator'; ?></small>
            </div>
        </div>
    </div>

    <ul class="list-unstyled components">
        <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
            <a href="index.php"><i class="fas fa-tachometer-alt me-3"></i>Dashboard</a>
        </li>
        
        <li class="menu-header px-3 py-2 text-white-50 small text-uppercase">Management</li>
        
        <li>
            <a href="#ownersSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="fas fa-user-tie me-3"></i>Owners
                <span class="badge bg-primary ms-auto" id="ownerCount">0</span>
            </a>
            <ul class="collapse list-unstyled" id="ownersSubmenu">
                <li><a href="modules/owners/list.php"><i class="fas fa-list me-2"></i>All Owners</a></li>
                <li><a href="modules/owners/add.php"><i class="fas fa-plus me-2"></i>Add New</a></li>
                <li><a href="modules/owners/reports.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li>
            </ul>
        </li>
        
        <li>
            <a href="#propertiesSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="fas fa-home me-3"></i>Properties
                <span class="badge bg-success ms-auto" id="propertyCount">0</span>
            </a>
            <ul class="collapse list-unstyled" id="propertiesSubmenu">
                <li><a href="modules/properties/list.php"><i class="fas fa-list me-2"></i>All Properties</a></li>
                <li><a href="modules/properties/add.php"><i class="fas fa-plus me-2"></i>Add New</a></li>
                <li><a href="modules/properties/types.php"><i class="fas fa-tag me-2"></i>Property Types</a></li>
                <li><a href="modules/properties/map.php"><i class="fas fa-map me-2"></i>Map View</a></li>
            </ul>
        </li>
        
        <li>
            <a href="#tenantsSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="fas fa-users me-3"></i>Tenants
                <span class="badge bg-info ms-auto" id="tenantCount">0</span>
            </a>
            <ul class="collapse list-unstyled" id="tenantsSubmenu">
                <li><a href="modules/tenants/list.php"><i class="fas fa-list me-2"></i>All Tenants</a></li>
                <li><a href="modules/tenants/add.php"><i class="fas fa-plus me-2"></i>Add New</a></li>
                <li><a href="modules/tenants/leases.php"><i class="fas fa-file-contract me-2"></i>Current Leases</a></li>
            </ul>
        </li>
        
        <li>
            <a href="#leasesSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="fas fa-file-contract me-3"></i>Leases
                <span class="badge bg-warning ms-auto" id="leaseCount">0</span>
            </a>
            <ul class="collapse list-unstyled" id="leasesSubmenu">
                <li><a href="modules/leases/list.php"><i class="fas fa-list me-2"></i>All Leases</a></li>
                <li><a href="modules/leases/add.php"><i class="fas fa-plus me-2"></i>New Lease</a></li>
                <li><a href="modules/leases/expiring.php"><i class="fas fa-clock me-2"></i>Expiring Soon</a></li>
                <li><a href="modules/leases/renewals.php"><i class="fas fa-sync me-2"></i>Renewals</a></li>
            </ul>
        </li>
        
        <li class="menu-header px-3 py-2 text-white-50 small text-uppercase">Financial</li>
        
        <li>
            <a href="#paymentsSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="fas fa-credit-card me-3"></i>Payments
                <span class="badge bg-danger ms-auto" id="paymentCount">0</span>
            </a>
            <ul class="collapse list-unstyled" id="paymentsSubmenu">
                <li><a href="modules/payments/list.php"><i class="fas fa-list me-2"></i>All Payments</a></li>
                <li><a href="modules/payments/collect.php"><i class="fas fa-hand-holding-usd me-2"></i>Collect Payment</a></li>
                <li><a href="modules/payments/reports.php"><i class="fas fa-chart-line me-2"></i>Reports</a></li>
                <li><a href="modules/payments/overdue.php"><i class="fas fa-exclamation-triangle me-2"></i>Overdue</a></li>
            </ul>
        </li>
        
        <li>
            <a href="#maintenanceSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="fas fa-tools me-3"></i>Maintenance
                <span class="badge bg-secondary ms-auto" id="maintenanceCount">0</span>
            </a>
            <ul class="collapse list-unstyled" id="maintenanceSubmenu">
                <li><a href="modules/maintenance/list.php"><i class="fas fa-list me-2"></i>View Requests</a></li>
                <li><a href="modules/maintenance/add.php"><i class="fas fa-plus me-2"></i>New Request</a></li>
                <li><a href="modules/maintenance/schedule.php"><i class="fas fa-calendar me-2"></i>Schedule</a></li>
                <li><a href="modules/maintenance/reports.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li>
            </ul>
        </li>
        
        <li class="menu-header px-3 py-2 text-white-50 small text-uppercase">Reports</li>
        
        <li>
            <a href="#reportsSubmenu" data-bs-toggle="collapse" class="dropdown-toggle">
                <i class="fas fa-chart-bar me-3"></i>Reports
            </a>
            <ul class="collapse list-unstyled" id="reportsSubmenu">
                <li><a href="modules/reports/financial.php"><i class="fas fa-dollar-sign me-2"></i>Financial</a></li>
                <li><a href="modules/reports/occupancy.php"><i class="fas fa-building me-2"></i>Occupancy</a></li>
                <li><a href="modules/reports/maintenance.php"><i class="fas fa-tools me-2"></i>Maintenance</a></li>
                <li><a href="modules/reports/tenant.php"><i class="fas fa-users me-2"></i>Tenant</a></li>
                <li><a href="modules/reports/owner.php"><i class="fas fa-user-tie me-2"></i>Owner</a></li>
            </ul>
        </li>
        
        <li class="menu-header px-3 py-2 text-white-50 small text-uppercase">System</li>
        
        <li>
            <a href="modules/settings/index.php">
                <i class="fas fa-cog me-3"></i>Settings
            </a>
        </li>
        
        <li>
            <a href="modules/backup/index.php">
                <i class="fas fa-database me-3"></i>Backup
            </a>
        </li>
        
        <li>
            <a href="modules/audit-logs/index.php">
                <i class="fas fa-history me-3"></i>Audit Logs
            </a>
        </li>
        
        <li class="text-danger mt-4">
            <a href="logout.php"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
        </li>
    </ul>
</nav>

<script>
$(document).ready(function() {
    // Load counts for badges
    $.ajax({
        url: 'modules/dashboard/get_counts.php',
        method: 'GET',
        dataType: 'json',
        success: function(data) {
            $('#ownerCount').text(data.owners || 0);
            $('#propertyCount').text(data.properties || 0);
            $('#tenantCount').text(data.tenants || 0);
            $('#leaseCount').text(data.leases || 0);
            $('#paymentCount').text(data.payments || 0);
            $('#maintenanceCount').text(data.maintenance || 0);
        }
    });
});
</script>
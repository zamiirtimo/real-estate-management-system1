<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();
$user = getUserData($conn);

// Get dashboard statistics
$stats = [];

// Total Properties
$query = "SELECT COUNT(*) as total FROM properties";
$stmt = $conn->query($query);
$stats['total_properties'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total Tenants
$query = "SELECT COUNT(*) as total FROM tenants";
$stmt = $conn->query($query);
$stats['total_tenants'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Active Leases
$query = "SELECT COUNT(*) as total FROM leases WHERE status = 'active'";
$stmt = $conn->query($query);
$stats['active_leases'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Monthly Income
$query = "SELECT SUM(amount) as total FROM payments 
          WHERE MONTH(payment_date) = MONTH(CURRENT_DATE()) 
          AND YEAR(payment_date) = YEAR(CURRENT_DATE()) 
          AND status = 'paid'";
$stmt = $conn->query($query);
$stats['monthly_income'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Total Owners
$query = "SELECT COUNT(*) as total FROM owners";
$stmt = $conn->query($query);
$stats['total_owners'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Maintenance Requests
$query = "SELECT COUNT(*) as total FROM maintenance_requests WHERE status != 'completed'";
$stmt = $conn->query($query);
$stats['maintenance_requests'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Occupancy Rate
$query = "SELECT 
            SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as occupied,
            COUNT(*) as total
          FROM properties";
$stmt = $conn->query($query);
$occupancy = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['occupancy_rate'] = $occupancy['total'] > 0 ? 
    round(($occupancy['occupied'] / $occupancy['total']) * 100, 2) : 0;

// Get monthly payment data for chart
$query = "SELECT 
            MONTH(payment_date) as month,
            SUM(amount) as total
          FROM payments 
          WHERE YEAR(payment_date) = YEAR(CURRENT_DATE())
          GROUP BY MONTH(payment_date)
          ORDER BY month";
$monthly_payments = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$payment_data = array_fill(0, 12, 0);

foreach ($monthly_payments as $payment) {
    $payment_data[$payment['month'] - 1] = $payment['total'];
}

// Get recent properties
$query = "SELECT p.*, o.full_name as owner_name, o.phone as owner_phone, pt.name as type_name 
          FROM properties p 
          LEFT JOIN owners o ON p.owner_id = o.id 
          LEFT JOIN property_types pt ON p.property_type_id = pt.id 
          ORDER BY p.created_at DESC LIMIT 5";
$recent_properties = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get latest tenants
$query = "SELECT * FROM tenants ORDER BY created_at DESC LIMIT 5";
$latest_tenants = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming payments
$query = "SELECT p.*, t.full_name as tenant_name, pr.name as property_name
          FROM payments p
          JOIN tenants t ON p.tenant_id = t.id
          JOIN leases l ON p.lease_id = l.id
          JOIN properties pr ON l.property_id = pr.id
          WHERE p.status = 'pending' AND p.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
          ORDER BY p.due_date ASC
          LIMIT 5";
$upcoming_payments = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!-- Page Title -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
    </h4>
    <div>
        <span class="text-muted">
            <i class="fas fa-calendar me-1"></i>
            <?php echo date('l, F j, Y'); ?>
        </span>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card gradient-primary h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white text-uppercase mb-2">Properties</h6>
                        <h2 class="text-white mb-0"><?php echo $stats['total_properties']; ?></h2>
                    </div>
                    <div class="icon-circle bg-white text-primary">
                        <i class="fas fa-building fa-2x"></i>
                    </div>
                </div>
                <div class="mt-3 text-white-50 small">
                    <i class="fas fa-arrow-up me-1"></i>12% increase
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card gradient-success h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white text-uppercase mb-2">Tenants</h6>
                        <h2 class="text-white mb-0"><?php echo $stats['total_tenants']; ?></h2>
                    </div>
                    <div class="icon-circle bg-white text-success">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
                <div class="mt-3 text-white-50 small">
                    <i class="fas fa-arrow-up me-1"></i>8% increase
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card gradient-warning h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white text-uppercase mb-2">Owners</h6>
                        <h2 class="text-white mb-0"><?php echo $stats['total_owners']; ?></h2>
                    </div>
                    <div class="icon-circle bg-white text-warning">
                        <i class="fas fa-user-tie fa-2x"></i>
                    </div>
                </div>
                <div class="mt-3 text-white-50 small">
                    <i class="fas fa-arrow-up me-1"></i>5% increase
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card gradient-info h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white text-uppercase mb-2">Active Leases</h6>
                        <h2 class="text-white mb-0"><?php echo $stats['active_leases']; ?></h2>
                    </div>
                    <div class="icon-circle bg-white text-info">
                        <i class="fas fa-file-contract fa-2x"></i>
                    </div>
                </div>
                <div class="mt-3 text-white-50 small">
                    <i class="fas fa-arrow-up me-1"></i>15% increase
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card gradient-danger h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white text-uppercase mb-2">Monthly Income</h6>
                        <h2 class="text-white mb-0">$<?php echo number_format($stats['monthly_income'], 0); ?></h2>
                    </div>
                    <div class="icon-circle bg-white text-danger">
                        <i class="fas fa-dollar-sign fa-2x"></i>
                    </div>
                </div>
                <div class="mt-3 text-white-50 small">
                    <i class="fas fa-arrow-up me-1"></i>20% increase
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card gradient-secondary h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white text-uppercase mb-2">Occupancy</h6>
                        <h2 class="text-white mb-0"><?php echo $stats['occupancy_rate']; ?>%</h2>
                    </div>
                    <div class="icon-circle bg-white text-secondary">
                        <i class="fas fa-chart-pie fa-2x"></i>
                    </div>
                </div>
                <div class="mt-3 text-white-50 small">
                    <i class="fas fa-arrow-up me-1"></i>3% increase
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Monthly Payments</h5>
                <div class="btn-group">
                    <button class="btn btn-sm btn-outline-primary" onclick="changeChartPeriod('year')">Year</button>
                    <button class="btn btn-sm btn-outline-primary active" onclick="changeChartPeriod('6months')">6 Months</button>
                    <button class="btn btn-sm btn-outline-primary" onclick="changeChartPeriod('month')">Month</button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="monthlyPaymentsChart" height="100"
                        data-labels='<?php echo json_encode(array_slice($months, 0, 6)); ?>'
                        data-values='<?php echo json_encode(array_slice($payment_data, 0, 6)); ?>'>
                </canvas>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0">Active Leases & Requests</h5>
            </div>
            <div class="card-body">
                <canvas id="leasesRequestsChart" height="200"
                        data-active="<?php echo $stats['active_leases']; ?>"
                        data-maintenance="<?php echo $stats['maintenance_requests']; ?>">
                </canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tables Section -->
<div class="row g-4">
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Properties</h5>
                <a href="modules/properties/list.php" class="btn btn-link">View All <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($recent_properties as $property): ?>
                    <div class="list-group-item">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-light rounded p-2">
                                    <i class="fas fa-building text-primary"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0"><?php echo htmlspecialchars($property['name']); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($property['type_name'] ?? ''); ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-<?php echo $property['status'] == 'available' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($property['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Latest Tenants</h5>
                <a href="modules/tenants/list.php" class="btn btn-link">View All <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($latest_tenants as $tenant): ?>
                    <div class="list-group-item">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-user-circle fa-2x text-primary"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0"><?php echo htmlspecialchars($tenant['full_name']); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($tenant['email']); ?></small>
                            </div>
                            <div class="text-end">
                                <small class="text-muted"><?php echo htmlspecialchars($tenant['phone']); ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Upcoming Payments</h5>
                <a href="modules/payments/list.php" class="btn btn-link">View All <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($upcoming_payments)): ?>
                        <div class="list-group-item text-center text-muted py-4">
                            <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                            <p class="mb-0">No upcoming payments</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcoming_payments as $payment): ?>
                        <div class="list-group-item">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($payment['tenant_name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($payment['property_name']); ?></small>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-danger">$<?php echo number_format($payment['amount'], 2); ?></div>
                                    <small class="text-muted">Due: <?php echo date('M d', strtotime($payment['due_date'])); ?></small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
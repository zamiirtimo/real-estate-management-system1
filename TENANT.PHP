<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Summary statistics
$query = "SELECT 
            COUNT(*) as total_tenants,
            SUM(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_this_month,
            AVG(credit_score) as avg_credit_score,
            AVG(monthly_income) as avg_income
          FROM tenants";
$summary = $conn->query($query)->fetch(PDO::FETCH_ASSOC);

// Tenants with active leases
$query = "SELECT 
            COUNT(DISTINCT t.id) as tenants_with_leases,
            COUNT(DISTINCT l.id) as active_leases
          FROM tenants t
          LEFT JOIN leases l ON t.id = l.tenant_id AND l.status = 'active'";
$leases_stats = $conn->query($query)->fetch(PDO::FETCH_ASSOC);

// Tenant retention
$query = "SELECT 
            COUNT(DISTINCT tenant_id) as returning_tenants
          FROM leases
          GROUP BY tenant_id
          HAVING COUNT(*) > 1";
$retention = $conn->query($query)->rowCount();

// Top tenants by payment
$query = "SELECT 
            t.id,
            t.full_name,
            t.email,
            t.phone,
            COUNT(p.id) as payment_count,
            SUM(p.amount) as total_paid,
            MAX(l.status = 'active') as has_active_lease
          FROM tenants t
          LEFT JOIN payments p ON t.id = p.tenant_id AND p.status = 'paid'
          LEFT JOIN leases l ON t.id = l.tenant_id
          GROUP BY t.id, t.full_name, t.email, t.phone
          ORDER BY total_paid DESC
          LIMIT 20";
$top_tenants = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Tenant distribution by credit score
$credit_ranges = [
    'Excellent (750+)' => [750, 850],
    'Good (700-749)' => [700, 749],
    'Fair (650-699)' => [650, 699],
    'Poor (<650)' => [300, 649]
];

$credit_distribution = [];
foreach ($credit_ranges as $label => $range) {
    $query = "SELECT COUNT(*) as count FROM tenants 
              WHERE credit_score BETWEEN :min AND :max";
    $stmt = $conn->prepare($query);
    $stmt->execute([':min' => $range[0], ':max' => $range[1]]);
    $credit_distribution[$label] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-users me-2"></i>Tenant Report
    </h4>
    <div>
        <button class="btn btn-primary me-2" onclick="exportReport()">
            <i class="fas fa-download me-2"></i>Export PDF
        </button>
        <button class="btn btn-info" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print
        </button>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card gradient-primary">
            <div class="card-body">
                <h6 class="text-white">Total Tenants</h6>
                <h2 class="text-white"><?php echo $summary['total_tenants']; ?></h2>
                <small class="text-white-50">+<?php echo $summary['new_this_month']; ?> this month</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-success">
            <div class="card-body">
                <h6 class="text-white">With Active Leases</h6>
                <h2 class="text-white"><?php echo $leases_stats['tenants_with_leases']; ?></h2>
                <small class="text-white-50"><?php echo $leases_stats['active_leases']; ?> active leases</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-warning">
            <div class="card-body">
                <h6 class="text-white">Returning Tenants</h6>
                <h2 class="text-white"><?php echo $retention; ?></h2>
                <small class="text-white-50"><?php echo $summary['total_tenants'] > 0 ? round(($retention / $summary['total_tenants']) * 100, 1) : 0; ?>% retention</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-info">
            <div class="card-body">
                <h6 class="text-white">Avg Credit Score</h6>
                <h2 class="text-white"><?php echo round($summary['avg_credit_score'] ?? 0); ?></h2>
                <small class="text-white-50">Avg Income: $<?php echo number_format($summary['avg_income'] ?? 0, 0); ?></small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Credit Score Distribution -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Credit Score Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="creditChart" height="250"></canvas>
                
                <div class="mt-3">
                    <?php foreach ($credit_distribution as $label => $count): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?php echo $label; ?></span>
                        <span class="badge bg-primary"><?php echo $count; ?> tenants</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Tenants Table -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Top Tenants by Payment</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Payments</th>
                                <th>Total Paid</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_tenants as $tenant): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($tenant['full_name']); ?></strong>
                                        <br>
                                        <small><?php echo htmlspecialchars($tenant['email']); ?></small>
                                    </div>
                                </td>
                                <td><?php echo $tenant['payment_count']; ?></td>
                                <td><strong>$<?php echo number_format($tenant['total_paid'] ?? 0, 2); ?></strong></td>
                                <td>
                                    <?php if ($tenant['has_active_lease']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tenant Activity Timeline -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Recent Tenant Activity</h5>
            </div>
            <div class="card-body">
                <?php
                $query = "SELECT 
                            'payment' as type,
                            CONCAT(t.full_name, ' made a payment of $', p.amount) as description,
                            p.created_at as date
                          FROM payments p
                          JOIN tenants t ON p.tenant_id = t.id
                          WHERE p.status = 'paid'
                          UNION
                          SELECT 
                            'lease' as type,
                            CONCAT(t.full_name, ' signed a new lease for ', pr.name) as description,
                            l.created_at as date
                          FROM leases l
                          JOIN tenants t ON l.tenant_id = t.id
                          JOIN properties pr ON l.property_id = pr.id
                          UNION
                          SELECT 
                            'maintenance' as type,
                            CONCAT(t.full_name, ' submitted a maintenance request: ', m.title) as description,
                            m.created_at as date
                          FROM maintenance_requests m
                          JOIN tenants t ON m.tenant_id = t.id
                          ORDER BY date DESC
                          LIMIT 20";
                $activities = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <div class="timeline">
                    <?php foreach ($activities as $activity): ?>
                    <div class="timeline-item">
                        <div class="row">
                            <div class="col-md-2 text-muted">
                                <?php echo date('M d, Y h:i A', strtotime($activity['date'])); ?>
                            </div>
                            <div class="col-md-10">
                                <i class="fas fa-<?php 
                                    echo $activity['type'] == 'payment' ? 'money-bill' : 
                                        ($activity['type'] == 'lease' ? 'file-contract' : 'tools'); 
                                ?> text-<?php 
                                    echo $activity['type'] == 'payment' ? 'success' : 
                                        ($activity['type'] == 'lease' ? 'primary' : 'warning'); 
                                ?> me-2"></i>
                                <?php echo htmlspecialchars($activity['description']); ?>
                            </div>
                        </div>
                        <hr>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Credit Score Chart
const ctx1 = document.getElementById('creditChart').getContext('2d');
new Chart(ctx1, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_keys($credit_distribution)); ?>,
        datasets: [{
            label: 'Number of Tenants',
            data: <?php echo json_encode(array_values($credit_distribution)); ?>,
            backgroundColor: '#17a2b8',
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

function exportReport() {
    window.location.href = 'export_tenant.php';
}
</script>

<?php include '../../includes/footer.php'; ?>
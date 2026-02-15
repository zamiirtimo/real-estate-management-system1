<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Summary statistics
$query = "SELECT 
            COUNT(*) as total_owners,
            SUM(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_this_month
          FROM owners";
$summary = $conn->query($query)->fetch(PDO::FETCH_ASSOC);

// Owners with properties
$query = "SELECT 
            COUNT(DISTINCT owner_id) as owners_with_properties,
            COUNT(*) as total_properties
          FROM properties
          WHERE owner_id IS NOT NULL";
$properties_stats = $conn->query($query)->fetch(PDO::FETCH_ASSOC);

// Top owners by revenue
$query = "SELECT 
            o.id,
            o.full_name,
            o.email,
            o.phone,
            COUNT(DISTINCT p.id) as property_count,
            COUNT(pmt.id) as payment_count,
            SUM(pmt.amount) as total_revenue
          FROM owners o
          LEFT JOIN properties p ON o.id = p.owner_id
          LEFT JOIN leases l ON p.id = l.property_id
          LEFT JOIN payments pmt ON l.id = pmt.lease_id AND pmt.status = 'paid'
          GROUP BY o.id, o.full_name, o.email, o.phone
          HAVING total_revenue > 0 OR property_count > 0
          ORDER BY total_revenue DESC
          LIMIT 20";
$top_owners = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Owner portfolio distribution
$portfolio_ranges = [
    '1 Property' => [1, 1],
    '2-3 Properties' => [2, 3],
    '4-5 Properties' => [4, 5],
    '6-10 Properties' => [6, 10],
    '10+ Properties' => [11, 999]
];

$portfolio_distribution = [];
foreach ($portfolio_ranges as $label => $range) {
    $query = "SELECT COUNT(*) as count FROM (
                SELECT owner_id, COUNT(*) as prop_count
                FROM properties
                WHERE owner_id IS NOT NULL
                GROUP BY owner_id
                HAVING prop_count BETWEEN :min AND :max
              ) as sub";
    $stmt = $conn->prepare($query);
    $stmt->execute([':min' => $range[0], ':max' => $range[1]]);
    $portfolio_distribution[$label] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Monthly owner payouts (if applicable)
$query = "SELECT 
            DATE_FORMAT(p.payment_date, '%Y-%m') as month,
            SUM(p.amount) as total_payout
          FROM payments p
          JOIN leases l ON p.lease_id = l.id
          JOIN properties pr ON l.property_id = pr.id
          WHERE p.status = 'paid'
          AND p.payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
          GROUP BY DATE_FORMAT(p.payment_date, '%Y-%m')
          ORDER BY month";
$monthly_payouts = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-user-tie me-2"></i>Owner Report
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
    <div class="col-md-4">
        <div class="card gradient-primary">
            <div class="card-body">
                <h6 class="text-white">Total Owners</h6>
                <h2 class="text-white"><?php echo $summary['total_owners']; ?></h2>
                <small class="text-white-50">+<?php echo $summary['new_this_month']; ?> this month</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card gradient-success">
            <div class="card-body">
                <h6 class="text-white">Owners with Properties</h6>
                <h2 class="text-white"><?php echo $properties_stats['owners_with_properties']; ?></h2>
                <small class="text-white-50">Managing <?php echo $properties_stats['total_properties']; ?> properties</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card gradient-info">
            <div class="card-body">
                <h6 class="text-white">Avg Properties/Owner</h6>
                <h2 class="text-white">
                    <?php 
                    $avg = $properties_stats['owners_with_properties'] > 0 
                        ? round($properties_stats['total_properties'] / $properties_stats['owners_with_properties'], 1)
                        : 0;
                    echo $avg;
                    ?>
                </h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Portfolio Distribution -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Owner Portfolio Size</h5>
            </div>
            <div class="card-body">
                <canvas id="portfolioChart" height="250"></canvas>
                
                <div class="mt-3">
                    <?php foreach ($portfolio_distribution as $label => $count): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?php echo $label; ?></span>
                        <span class="badge bg-primary"><?php echo $count; ?> owners</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Payouts -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Monthly Owner Payouts</h5>
            </div>
            <div class="card-body">
                <canvas id="payoutChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Top Owners Table -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0">Top Owners by Revenue</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Owner</th>
                                <th>Properties</th>
                                <th>Payments</th>
                                <th>Total Revenue</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_owners as $owner): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($owner['full_name']); ?></strong>
                                        <br>
                                        <small><?php echo htmlspecialchars($owner['email']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $owner['property_count']; ?> properties</span>
                                </td>
                                <td><?php echo $owner['payment_count']; ?> payments</td>
                                <td><strong class="text-success">$<?php echo number_format($owner['total_revenue'] ?? 0, 2); ?></strong></td>
                                <td>
                                    <a href="../owners/view.php?id=<?php echo $owner['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Owner Activity -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Recent Owner Activity</h5>
            </div>
            <div class="card-body">
                <?php
                $query = "SELECT 
                            'property' as type,
                            CONCAT(o.full_name, ' added new property: ', p.name) as description,
                            p.created_at as date
                          FROM properties p
                          JOIN owners o ON p.owner_id = o.id
                          UNION
                          SELECT 
                            'payment' as type,
                            CONCAT('Payment received for ', o.full_name, '\'s property: ', pr.name) as description,
                            pmt.created_at as date
                          FROM payments pmt
                          JOIN leases l ON pmt.lease_id = l.id
                          JOIN properties pr ON l.property_id = pr.id
                          JOIN owners o ON pr.owner_id = o.id
                          WHERE pmt.status = 'paid'
                          ORDER BY date DESC
                          LIMIT 20";
                $activities = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <div class="timeline">
                    <?php foreach ($activities as $activity): ?>
                    <div class="timeline-item">
                        <div class="row">
                            <div class="col-md-2 text-muted">
                                <?php echo date('M d, Y', strtotime($activity['date'])); ?>
                            </div>
                            <div class="col-md-10">
                                <i class="fas fa-<?php echo $activity['type'] == 'property' ? 'home' : 'dollar-sign'; ?> 
                                   text-<?php echo $activity['type'] == 'property' ? 'info' : 'success'; ?> me-2"></i>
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
// Portfolio Chart
const ctx1 = document.getElementById('portfolioChart').getContext('2d');
new Chart(ctx1, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_keys($portfolio_distribution)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_values($portfolio_distribution)); ?>,
            backgroundColor: [
                '#007bff',
                '#28a745',
                '#ffc107',
                '#17a2b8',
                '#dc3545'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Payout Chart
const ctx2 = document.getElementById('payoutChart').getContext('2d');
new Chart(ctx2, {
    type: 'line',
    data: {
        labels: <?php 
            $months = array_map(function($m) {
                return date('M Y', strtotime($m['month'] . '-01'));
            }, $monthly_payouts);
            echo json_encode($months);
        ?>,
        datasets: [{
            label: 'Monthly Payouts',
            data: <?php echo json_encode(array_column($monthly_payouts, 'total_payout')); ?>,
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return '$' + context.parsed.y.toFixed(2);
                    }
                }
            }
        }
    }
});

function exportReport() {
    window.location.href = 'export_owner.php';
}
</script>

<?php include '../../includes/footer.php'; ?>
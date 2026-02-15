<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get date range
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Summary statistics
$query = "SELECT 
            COUNT(DISTINCT p.id) as total_payments,
            SUM(p.amount) as total_collected,
            AVG(p.amount) as avg_payment,
            COUNT(DISTINCT l.id) as active_leases,
            SUM(CASE WHEN p.status = 'pending' THEN p.amount ELSE 0 END) as pending_amount,
            SUM(CASE WHEN p.status = 'overdue' THEN p.amount ELSE 0 END) as overdue_amount
          FROM payments p
          JOIN leases l ON p.lease_id = l.id
          WHERE p.payment_date BETWEEN :start_date AND :end_date";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Daily collection for chart
$query = "SELECT 
            DATE(p.payment_date) as date,
            COUNT(*) as payment_count,
            SUM(p.amount) as daily_total
          FROM payments p
          WHERE p.payment_date BETWEEN :start_date AND :end_date
          AND p.status = 'paid'
          GROUP BY DATE(p.payment_date)
          ORDER BY date";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$daily_collections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Payment by method
$query = "SELECT 
            p.payment_method,
            COUNT(*) as count,
            SUM(p.amount) as total
          FROM payments p
          WHERE p.payment_date BETWEEN :start_date AND :end_date
          AND p.status = 'paid'
          GROUP BY p.payment_method";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top properties by revenue
$query = "SELECT 
            pr.id,
            pr.name as property_name,
            COUNT(p.id) as payment_count,
            SUM(p.amount) as total_revenue
          FROM payments p
          JOIN leases l ON p.lease_id = l.id
          JOIN properties pr ON l.property_id = pr.id
          WHERE p.payment_date BETWEEN :start_date AND :end_date
          AND p.status = 'paid'
          GROUP BY pr.id, pr.name
          ORDER BY total_revenue DESC
          LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$top_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly comparison
$query = "SELECT 
            MONTH(p.payment_date) as month,
            YEAR(p.payment_date) as year,
            SUM(p.amount) as monthly_total
          FROM payments p
          WHERE p.payment_date >= DATE_SUB(:end_date, INTERVAL 12 MONTH)
          AND p.status = 'paid'
          GROUP BY YEAR(p.payment_date), MONTH(p.payment_date)
          ORDER BY year DESC, month DESC";
$stmt = $conn->prepare($query);
$stmt->execute([':end_date' => $end_date]);
$monthly_comparison = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-chart-line me-2"></i>Financial Report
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

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter me-1"></i>Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card gradient-primary">
            <div class="card-body">
                <h6 class="text-white">Total Collected</h6>
                <h2 class="text-white">$<?php echo number_format($summary['total_collected'] ?? 0, 2); ?></h2>
                <small class="text-white-50"><?php echo $summary['total_payments'] ?? 0; ?> payments</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-success">
            <div class="card-body">
                <h6 class="text-white">Average Payment</h6>
                <h2 class="text-white">$<?php echo number_format($summary['avg_payment'] ?? 0, 2); ?></h2>
                <small class="text-white-50">Per transaction</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-warning">
            <div class="card-body">
                <h6 class="text-white">Pending Amount</h6>
                <h2 class="text-white">$<?php echo number_format($summary['pending_amount'] ?? 0, 2); ?></h2>
                <small class="text-white-50">Awaiting payment</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-danger">
            <div class="card-body">
                <h6 class="text-white">Overdue Amount</h6>
                <h2 class="text-white">$<?php echo number_format($summary['overdue_amount'] ?? 0, 2); ?></h2>
                <small class="text-white-50">Past due date</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Daily Collection Chart -->
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Daily Collection</h5>
            </div>
            <div class="card-body">
                <canvas id="dailyChart" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Payment Methods -->
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payment Methods</h5>
            </div>
            <div class="card-body">
                <canvas id="methodChart" height="250"></canvas>
                
                <div class="mt-3">
                    <?php foreach ($payment_methods as $method): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>
                            <i class="fas fa-circle me-2" style="color: <?php 
                                echo $method['payment_method'] == 'cash' ? '#28a745' : 
                                    ($method['payment_method'] == 'check' ? '#17a2b8' : 
                                    ($method['payment_method'] == 'bank_transfer' ? '#ffc107' : '#007bff')); 
                            ?>"></i>
                            <?php echo ucfirst(str_replace('_', ' ', $method['payment_method'])); ?>
                        </span>
                        <strong>$<?php echo number_format($method['total'], 2); ?></strong>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Properties -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Top Properties by Revenue</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Payments</th>
                                <th>Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_properties as $property): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($property['property_name']); ?></td>
                                <td><?php echo $property['payment_count']; ?> payments</td>
                                <td><strong>$<?php echo number_format($property['total_revenue'], 2); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Comparison -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Monthly Comparison</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Year</th>
                                <th>Total</th>
                                <th>Change</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $previous_total = null;
                            foreach ($monthly_comparison as $index => $month): 
                                $change = null;
                                $change_class = '';
                                if ($previous_total !== null) {
                                    $change = (($month['monthly_total'] - $previous_total) / $previous_total) * 100;
                                    $change_class = $change >= 0 ? 'text-success' : 'text-danger';
                                }
                                $previous_total = $month['monthly_total'];
                            ?>
                            <tr>
                                <td><?php echo date('F', mktime(0, 0, 0, $month['month'], 1)); ?></td>
                                <td><?php echo $month['year']; ?></td>
                                <td><strong>$<?php echo number_format($month['monthly_total'], 2); ?></strong></td>
                                <td class="<?php echo $change_class; ?>">
                                    <?php if ($change !== null): ?>
                                        <?php echo $change >= 0 ? '+' : ''; ?><?php echo number_format($change, 1); ?>%
                                    <?php else: ?>
                                        -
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
</div>

<script>
// Daily Collection Chart
const ctx1 = document.getElementById('dailyChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($daily_collections, 'date')); ?>,
        datasets: [{
            label: 'Daily Collection',
            data: <?php echo json_encode(array_column($daily_collections, 'daily_total')); ?>,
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

// Payment Methods Chart
const ctx2 = document.getElementById('methodChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: <?php 
            $labels = array_map(function($m) {
                return ucfirst(str_replace('_', ' ', $m['payment_method']));
            }, $payment_methods);
            echo json_encode($labels);
        ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($payment_methods, 'total')); ?>,
            backgroundColor: [
                '#28a745',
                '#17a2b8',
                '#ffc107',
                '#007bff'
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

function exportReport() {
    window.location.href = 'export_financial.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>';
}
</script>

<?php include '../../includes/footer.php'; ?>
<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get date range
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? '';

// Monthly summary
if ($month) {
    $query = "SELECT 
                DAY(payment_date) as day,
                SUM(amount) as total,
                COUNT(*) as count
              FROM payments
              WHERE YEAR(payment_date) = :year 
              AND MONTH(payment_date) = :month
              AND status = 'paid'
              GROUP BY DAY(payment_date)
              ORDER BY day";
    $stmt = $conn->prepare($query);
    $stmt->execute([':year' => $year, ':month' => $month]);
    $daily_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $query = "SELECT 
                MONTH(payment_date) as month,
                SUM(amount) as total,
                COUNT(*) as count
              FROM payments
              WHERE YEAR(payment_date) = :year
              AND status = 'paid'
              GROUP BY MONTH(payment_date)
              ORDER BY month";
    $stmt = $conn->prepare($query);
    $stmt->execute([':year' => $year]);
    $monthly_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Payment methods breakdown
$query = "SELECT 
            payment_method,
            COUNT(*) as count,
            SUM(amount) as total
          FROM payments
          WHERE YEAR(payment_date) = :year
          AND status = 'paid'
          GROUP BY payment_method";
$stmt = $conn->prepare($query);
$stmt->execute([':year' => $year]);
$method_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top paying tenants
$query = "SELECT 
            t.id,
            t.full_name,
            COUNT(p.id) as payment_count,
            SUM(p.amount) as total_paid
          FROM payments p
          JOIN tenants t ON p.tenant_id = t.id
          WHERE YEAR(p.payment_date) = :year
          AND p.status = 'paid'
          GROUP BY t.id, t.full_name
          ORDER BY total_paid DESC
          LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute([':year' => $year]);
$top_tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Collection efficiency
$query = "SELECT 
            SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected,
            SUM(CASE WHEN status IN ('pending', 'overdue') THEN amount ELSE 0 END) as outstanding
          FROM payments
          WHERE YEAR(payment_date) = :year";
$stmt = $conn->prepare($query);
$stmt->execute([':year' => $year]);
$efficiency = $stmt->fetch(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-chart-bar me-2"></i>Payment Reports
    </h4>
    <div>
        <button class="btn btn-primary me-2" onclick="exportReport()">
            <i class="fas fa-download me-2"></i>Export Report
        </button>
        <button class="btn btn-info" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print
        </button>
    </div>
</div>

<!-- Date Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Year</label>
                <select name="year" class="form-select">
                    <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                        <?php echo $y; ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div class="col-md-4">
                <label class="form-label">Month (Optional)</label>
                <select name="month" class="form-select">
                    <option value="">Full Year</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                    </option>
                    <?php endfor; ?>
                </select>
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
        <div class="card gradient-success">
            <div class="card-body">
                <h6 class="text-white">Total Collected</h6>
                <h2 class="text-white">$<?php echo number_format($efficiency['collected'] ?? 0, 2); ?></h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-danger">
            <div class="card-body">
                <h6 class="text-white">Outstanding</h6>
                <h2 class="text-white">$<?php echo number_format($efficiency['outstanding'] ?? 0, 2); ?></h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-info">
            <div class="card-body">
                <h6 class="text-white">Collection Rate</h6>
                <h2 class="text-white">
                    <?php 
                    $rate = $efficiency['collected'] + $efficiency['outstanding'] > 0 
                        ? round(($efficiency['collected'] / ($efficiency['collected'] + $efficiency['outstanding'])) * 100, 2)
                        : 100;
                    echo $rate; ?>%
                </h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-warning">
            <div class="card-body">
                <h6 class="text-white">Avg. Payment</h6>
                <h2 class="text-white">
                    $<?php 
                    $avg = $efficiency['collected'] > 0 
                        ? $efficiency['collected'] / array_sum(array_column($monthly_data ?? [], 'count'))
                        : 0;
                    echo number_format($avg, 2);
                    ?>
                </h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Chart -->
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $month ? 'Daily' : 'Monthly'; ?> Payment Collection
                </h5>
            </div>
            <div class="card-body">
                <canvas id="paymentChart" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Payment Methods Breakdown -->
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payment Methods</h5>
            </div>
            <div class="card-body">
                <canvas id="methodChart" height="250"></canvas>
                
                <div class="mt-3">
                    <?php foreach ($method_data as $method): ?>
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
    
    <!-- Top Tenants -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Top Paying Tenants</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Payments</th>
                                <th>Total Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_tenants as $tenant): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tenant['full_name']); ?></td>
                                <td><?php echo $tenant['payment_count']; ?> payments</td>
                                <td><strong>$<?php echo number_format($tenant['total_paid'], 2); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Summary Table -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payment Summary by Month</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Payments</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                            foreach ($months as $index => $month_name): 
                                $found = false;
                                foreach ($monthly_data as $data):
                                    if ($data['month'] == $index + 1):
                                        $found = true;
                            ?>
                            <tr>
                                <td><?php echo $month_name; ?></td>
                                <td><?php echo $data['count']; ?></td>
                                <td><strong>$<?php echo number_format($data['total'], 2); ?></strong></td>
                            </tr>
                            <?php 
                                    endif;
                                endforeach;
                                if (!$found):
                            ?>
                            <tr>
                                <td><?php echo $month_name; ?></td>
                                <td>0</td>
                                <td><strong>$0.00</strong></td>
                            </tr>
                            <?php endif; endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Payment Chart
const ctx1 = document.getElementById('paymentChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: <?php 
            if ($month) {
                $days = range(1, cal_days_in_month(CAL_GREGORIAN, $month, $year));
                echo json_encode($days);
            } else {
                echo json_encode(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']);
            }
        ?>,
        datasets: [{
            label: 'Amount Collected',
            data: <?php 
                if ($month) {
                    $values = array_fill(1, cal_days_in_month(CAL_GREGORIAN, $month, $year), 0);
                    foreach ($daily_data as $d) {
                        $values[$d['day']] = $d['total'];
                    }
                    echo json_encode(array_values($values));
                } else {
                    $values = array_fill(0, 12, 0);
                    foreach ($monthly_data as $d) {
                        $values[$d['month'] - 1] = $d['total'];
                    }
                    echo json_encode($values);
                }
            ?>,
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

// Method Chart
const ctx2 = document.getElementById('methodChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: <?php 
            $labels = array_map(function($m) {
                return ucfirst(str_replace('_', ' ', $m['payment_method']));
            }, $method_data);
            echo json_encode($labels);
        ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($method_data, 'total')); ?>,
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
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return '$' + context.parsed.toFixed(2);
                    }
                }
            }
        }
    }
});

function exportReport() {
    window.location.href = 'export_report.php?year=<?php echo $year; ?>&month=<?php echo $month; ?>';
}
</script>

<?php include '../../includes/footer.php'; ?>
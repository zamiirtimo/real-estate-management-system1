<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get date range
$start_date = $_GET['start_date'] ?? date('Y-m-01', strtotime('-3 months'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Summary statistics
$query = "SELECT 
            COUNT(*) as total_requests,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            AVG(DATEDIFF(completed_date, created_at)) as avg_completion_days,
            SUM(actual_cost) as total_cost,
            AVG(actual_cost) as avg_cost
          FROM maintenance_requests
          WHERE created_at BETWEEN :start_date AND :end_date";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Requests by priority
$query = "SELECT 
            priority,
            COUNT(*) as count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
          FROM maintenance_requests
          WHERE created_at BETWEEN :start_date AND :end_date
          GROUP BY priority
          ORDER BY 
            CASE priority 
                WHEN 'emergency' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$by_priority = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Requests by category
$query = "SELECT 
            category,
            COUNT(*) as count,
            SUM(actual_cost) as total_cost
          FROM maintenance_requests
          WHERE created_at BETWEEN :start_date AND :end_date
          AND category IS NOT NULL
          GROUP BY category
          ORDER BY count DESC";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$by_category = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly trend
$query = "SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
          FROM maintenance_requests
          WHERE created_at BETWEEN :start_date AND :end_date
          GROUP BY DATE_FORMAT(created_at, '%Y-%m')
          ORDER BY month";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$monthly_trend = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top properties by requests
$query = "SELECT 
            p.id,
            p.name as property_name,
            COUNT(m.id) as request_count,
            SUM(m.actual_cost) as total_cost
          FROM properties p
          LEFT JOIN maintenance_requests m ON p.id = m.property_id
          AND m.created_at BETWEEN :start_date AND :end_date
          GROUP BY p.id, p.name
          ORDER BY request_count DESC
          LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$top_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-tools me-2"></i>Maintenance Report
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
                <h6 class="text-white">Total Requests</h6>
                <h2 class="text-white"><?php echo $summary['total_requests'] ?? 0; ?></h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-success">
            <div class="card-body">
                <h6 class="text-white">Completed</h6>
                <h2 class="text-white"><?php echo $summary['completed'] ?? 0; ?></h2>
                <small class="text-white-50">
                    <?php 
                    $completion_rate = $summary['total_requests'] > 0 
                        ? round(($summary['completed'] / $summary['total_requests']) * 100, 1) 
                        : 0;
                    echo $completion_rate; ?>% rate
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-warning">
            <div class="card-body">
                <h6 class="text-white">Avg Completion</h6>
                <h2 class="text-white"><?php echo round($summary['avg_completion_days'] ?? 0); ?> days</h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-danger">
            <div class="card-body">
                <h6 class="text-white">Total Cost</h6>
                <h2 class="text-white">$<?php echo number_format($summary['total_cost'] ?? 0, 2); ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Current Status -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Current Status Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" height="250"></canvas>
                
                <div class="row mt-3 text-center">
                    <div class="col-4">
                        <span class="badge bg-warning p-2">Pending: <?php echo $summary['pending'] ?? 0; ?></span>
                    </div>
                    <div class="col-4">
                        <span class="badge bg-info p-2">In Progress: <?php echo $summary['in_progress'] ?? 0; ?></span>
                    </div>
                    <div class="col-4">
                        <span class="badge bg-success p-2">Completed: <?php echo $summary['completed'] ?? 0; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- By Priority -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Requests by Priority</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Priority</th>
                                <th>Total</th>
                                <th>Completed</th>
                                <th>Success Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($by_priority as $priority): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $priority['priority'] == 'emergency' ? 'danger' : 
                                            ($priority['priority'] == 'high' ? 'warning' : 
                                            ($priority['priority'] == 'medium' ? 'info' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst($priority['priority']); ?>
                                    </span>
                                </td>
                                <td><?php echo $priority['count']; ?></td>
                                <td><?php echo $priority['completed']; ?></td>
                                <td>
                                    <?php 
                                    $rate = $priority['count'] > 0 
                                        ? round(($priority['completed'] / $priority['count']) * 100, 1) 
                                        : 0;
                                    echo $rate; ?>%
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Trend -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Monthly Trend</h5>
            </div>
            <div class="card-body">
                <canvas id="trendChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- By Category -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Requests by Category</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Count</th>
                                <th>Total Cost</th>
                                <th>Avg Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($by_category as $category): ?>
                            <tr>
                                <td><strong><?php echo ucfirst($category['category'] ?? 'General'); ?></strong></td>
                                <td><?php echo $category['count']; ?></td>
                                <td>$<?php echo number_format($category['total_cost'] ?? 0, 2); ?></td>
                                <td>
                                    $<?php 
                                    $avg = $category['count'] > 0 
                                        ? $category['total_cost'] / $category['count'] 
                                        : 0;
                                    echo number_format($avg, 2);
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Properties -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0">Top Properties by Maintenance Requests</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Request Count</th>
                                <th>Total Cost</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_properties as $property): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($property['property_name']); ?></strong></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $property['request_count'] > 5 ? 'danger' : 
                                            ($property['request_count'] > 2 ? 'warning' : 'info'); 
                                    ?>">
                                        <?php echo $property['request_count']; ?> requests
                                    </span>
                                </td>
                                <td>$<?php echo number_format($property['total_cost'] ?? 0, 2); ?></td>
                                <td>
                                    <a href="../properties/view.php?id=<?php echo $property['id']; ?>" 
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
</div>

<script>
// Status Chart
const ctx1 = document.getElementById('statusChart').getContext('2d');
new Chart(ctx1, {
    type: 'pie',
    data: {
        labels: ['Pending', 'In Progress', 'Completed', 'Assigned', 'Cancelled'],
        datasets: [{
            data: [
                <?php echo $summary['pending'] ?? 0; ?>,
                <?php echo $summary['in_progress'] ?? 0; ?>,
                <?php echo $summary['completed'] ?? 0; ?>,
                <?php echo $summary['assigned'] ?? 0; ?>,
                <?php echo $summary['cancelled'] ?? 0; ?>
            ],
            backgroundColor: [
                '#ffc107',
                '#17a2b8',
                '#28a745',
                '#007bff',
                '#6c757d'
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

// Trend Chart
const ctx2 = document.getElementById('trendChart').getContext('2d');
new Chart(ctx2, {
    type: 'line',
    data: {
        labels: <?php 
            $months = array_map(function($m) {
                return date('M Y', strtotime($m['month'] . '-01'));
            }, $monthly_trend);
            echo json_encode($months);
        ?>,
        datasets: [{
            label: 'Total Requests',
            data: <?php echo json_encode(array_column($monthly_trend, 'total')); ?>,
            borderColor: '#ffc107',
            backgroundColor: 'rgba(255, 193, 7, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Completed',
            data: <?php echo json_encode(array_column($monthly_trend, 'completed')); ?>,
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.4,
            fill: true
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
    window.location.href = 'export_maintenance.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>';
}
</script>

<?php include '../../includes/footer.php'; ?>
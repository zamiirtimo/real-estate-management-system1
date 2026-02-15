<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Overall occupancy stats
$query = "SELECT 
            COUNT(*) as total_properties,
            SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as occupied,
            SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
            SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
            SUM(CASE WHEN status = 'unavailable' THEN 1 ELSE 0 END) as unavailable
          FROM properties";
$stats = $conn->query($query)->fetch(PDO::FETCH_ASSOC);
$stats['occupancy_rate'] = $stats['total_properties'] > 0 
    ? round(($stats['occupied'] / $stats['total_properties']) * 100, 2) 
    : 0;

// Occupancy by property type
$query = "SELECT 
            pt.name as type_name,
            COUNT(p.id) as total,
            SUM(CASE WHEN p.status = 'rented' THEN 1 ELSE 0 END) as occupied
          FROM property_types pt
          LEFT JOIN properties p ON pt.id = p.property_type_id
          GROUP BY pt.id, pt.name
          ORDER BY total DESC";
$by_type = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Monthly occupancy trend
$query = "SELECT 
            DATE_FORMAT(l.start_date, '%Y-%m') as month,
            COUNT(DISTINCT l.property_id) as occupied_properties
          FROM leases l
          WHERE l.status = 'active'
          AND l.start_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
          GROUP BY DATE_FORMAT(l.start_date, '%Y-%m')
          ORDER BY month";
$monthly_trend = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Properties by city
$query = "SELECT 
            city,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as occupied
          FROM properties
          WHERE city IS NOT NULL AND city != ''
          GROUP BY city
          ORDER BY total DESC";
$by_city = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Vacant properties list
$query = "SELECT p.*, 
          pt.name as type_name,
          DATEDIFF(CURDATE(), p.created_at) as days_vacant
          FROM properties p
          LEFT JOIN property_types pt ON p.property_type_id = pt.id
          WHERE p.status = 'available'
          ORDER BY days_vacant DESC";
$vacant_properties = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-chart-pie me-2"></i>Occupancy Report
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
                <h6 class="text-white">Total Properties</h6>
                <h2 class="text-white"><?php echo $stats['total_properties']; ?></h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-success">
            <div class="card-body">
                <h6 class="text-white">Occupied</h6>
                <h2 class="text-white"><?php echo $stats['occupied']; ?></h2>
                <small class="text-white-50"><?php echo $stats['occupancy_rate']; ?>%</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-warning">
            <div class="card-body">
                <h6 class="text-white">Available</h6>
                <h2 class="text-white"><?php echo $stats['available']; ?></h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card gradient-danger">
            <div class="card-body">
                <h6 class="text-white">Maintenance</h6>
                <h2 class="text-white"><?php echo $stats['maintenance']; ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Occupancy Chart -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Current Occupancy Status</h5>
            </div>
            <div class="card-body">
                <canvas id="occupancyChart" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Occupancy by Type -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Occupancy by Property Type</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Total</th>
                                <th>Occupied</th>
                                <th>Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($by_type as $type): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($type['type_name']); ?></strong></td>
                                <td><?php echo $type['total']; ?></td>
                                <td><?php echo $type['occupied']; ?></td>
                                <td>
                                    <?php 
                                    $rate = $type['total'] > 0 ? round(($type['occupied'] / $type['total']) * 100, 1) : 0;
                                    ?>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $rate; ?>%">
                                            <?php echo $rate; ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Occupancy Trend -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Occupancy Trend (Last 12 Months)</h5>
            </div>
            <div class="card-body">
                <canvas id="trendChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Properties by City -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Properties by City</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>City</th>
                                <th>Total</th>
                                <th>Occupied</th>
                                <th>Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($by_city as $city): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($city['city']); ?></strong></td>
                                <td><?php echo $city['total']; ?></td>
                                <td><?php echo $city['occupied']; ?></td>
                                <td>
                                    <?php 
                                    $rate = $city['total'] > 0 ? round(($city['occupied'] / $city['total']) * 100, 1) : 0;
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
    
    <!-- Vacant Properties -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0">Vacant Properties</h5>
            </div>
            <div class="card-body">
                <?php if (empty($vacant_properties)): ?>
                    <p class="text-center text-muted py-3">No vacant properties</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Property</th>
                                    <th>Type</th>
                                    <th>Address</th>
                                    <th>Monthly Rent</th>
                                    <th>Days Vacant</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vacant_properties as $property): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($property['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($property['type_name']); ?></td>
                                    <td><?php echo htmlspecialchars($property['address']); ?></td>
                                    <td>$<?php echo number_format($property['monthly_rent'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $property['days_vacant'] > 90 ? 'danger' : 
                                                ($property['days_vacant'] > 30 ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo $property['days_vacant']; ?> days
                                        </span>
                                    </td>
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
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Occupancy Chart
const ctx1 = document.getElementById('occupancyChart').getContext('2d');
new Chart(ctx1, {
    type: 'doughnut',
    data: {
        labels: ['Occupied', 'Available', 'Maintenance', 'Unavailable'],
        datasets: [{
            data: [
                <?php echo $stats['occupied']; ?>,
                <?php echo $stats['available']; ?>,
                <?php echo $stats['maintenance']; ?>,
                <?php echo $stats['unavailable']; ?>
            ],
            backgroundColor: [
                '#28a745',
                '#17a2b8',
                '#ffc107',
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
            label: 'Occupied Properties',
            data: <?php echo json_encode(array_column($monthly_trend, 'occupied_properties')); ?>,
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
    window.location.href = 'export_occupancy.php';
}
</script>

<?php include '../../includes/footer.php'; ?>
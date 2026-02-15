<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$counts = [];

// Get counts for sidebar badges
$tables = ['owners', 'properties', 'tenants', 'leases', 'payments', 'maintenance_requests'];

foreach ($tables as $table) {
    $query = "SELECT COUNT(*) as total FROM $table";
    if ($table == 'leases') {
        $query = "SELECT COUNT(*) as total FROM leases WHERE status = 'active'";
    } elseif ($table == 'maintenance_requests') {
        $query = "SELECT COUNT(*) as total FROM maintenance_requests WHERE status != 'completed'";
    } elseif ($table == 'payments') {
        $query = "SELECT COUNT(*) as total FROM payments WHERE status = 'pending'";
    }
    
    $stmt = $conn->query($query);
    $counts[str_replace('_requests', '', $table)] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

echo json_encode($counts);
?>
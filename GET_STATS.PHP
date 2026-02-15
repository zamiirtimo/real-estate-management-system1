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

$stats = [];

// Total Properties
$query = "SELECT COUNT(*) as total FROM properties";
$stmt = $conn->query($query);
$stats['properties'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total Tenants
$query = "SELECT COUNT(*) as total FROM tenants";
$stmt = $conn->query($query);
$stats['tenants'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total Owners
$query = "SELECT COUNT(*) as total FROM owners";
$stmt = $conn->query($query);
$stats['owners'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Active Leases
$query = "SELECT COUNT(*) as total FROM leases WHERE status = 'active'";
$stmt = $conn->query($query);
$stats['leases'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total Payments this month
$query = "SELECT SUM(amount) as total FROM payments 
          WHERE MONTH(payment_date) = MONTH(CURRENT_DATE()) 
          AND YEAR(payment_date) = YEAR(CURRENT_DATE()) 
          AND status = 'paid'";
$stmt = $conn->query($query);
$stats['payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Pending Maintenance
$query = "SELECT COUNT(*) as total FROM maintenance_requests WHERE status != 'completed'";
$stmt = $conn->query($query);
$stats['maintenance'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Occupancy Rate
$query = "SELECT 
            SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as occupied,
            COUNT(*) as total
          FROM properties";
$stmt = $conn->query($query);
$occ = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['occupancy'] = [
    'occupied' => $occ['occupied'],
    'vacant' => $occ['total'] - $occ['occupied'],
    'rate' => $occ['total'] > 0 ? round(($occ['occupied'] / $occ['total']) * 100, 2) : 0
];

echo json_encode($stats);
?>
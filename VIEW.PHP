<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

$id = $_GET['id'] ?? 0;

// Get tenant data
$query = "SELECT * FROM tenants WHERE id = :id";
$stmt = $conn->prepare($query);
$stmt->execute([':id' => $id]);
$tenant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tenant) {
    header("Location: list.php");
    exit();
}

// Get active leases
$query = "SELECT l.*, p.name as property_name, p.address as property_address
          FROM leases l
          JOIN properties p ON l.property_id = p.id
          WHERE l.tenant_id = :id AND l.status = 'active'";
$stmt = $conn->prepare($query);
$stmt->execute([':id' => $id]);
$active_leases = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get lease history
$query = "SELECT l.*, p.name as property_name
          FROM leases l
          JOIN properties p ON l.property_id = p.id
          WHERE l.tenant_id = :id AND l.status != 'active'
          ORDER BY l.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute([':id' => $id]);
$lease_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get payment history
$query = "SELECT p.*, l.property_id, pr.name as property_name
          FROM payments p
          JOIN leases l ON p.lease_id = l.id
          JOIN properties pr ON l.property_id = pr.id
          WHERE p.tenant_id = :id
          ORDER BY p.payment_date DESC
          LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute([':id' => $id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get maintenance requests
$query = "SELECT m.*, p.name as property_name
          FROM maintenance_requests m
          JOIN properties p ON m.property_id = p.id
          WHERE m.tenant_id = :id
          ORDER BY 
            CASE m.priority 
                WHEN 'emergency' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END,
            m.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute([':id' => $id]);
$maintenance = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-users me-2"></i>Tenant Details
    </h4>
    <div>
        <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-warning">
            <i class="fas fa-edit me-2"></i>Edit
        </a>
        <a href="../leases/add.php?tenant_id=<?php echo $id; ?>" class="btn btn-success">
            <i class="fas fa-file-contract me-2"></i>Create Lease
        </a>
        <a href="list.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="row">
    <!-- Tenant Information -->
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="mb-3">
                    <div class="bg-light rounded-circle d-inline-flex p-4">
                        <i class="fas fa-user-circle fa-5x text-primary"></i>
                    </div>
                </div>
                <h4><?php echo htmlspecialchars($tenant['full_name']); ?></h4>
                <p class="text-muted">Tenant ID: #<?php echo $tenant['id']; ?></p>
                
                <hr>
                
                <div class="row text-start">
                    <div class="col-12 mb-2">
                        <i class="fas fa-envelope text-primary me-2"></i>
                        <?php echo htmlspecialchars($tenant['email']); ?>
                    </div>
                    <div class="col-12 mb-2">
                        <i class="fas fa-phone text-primary me-2"></i>
                        <?php echo htmlspecialchars($tenant['phone']); ?>
                    </div>
                    <div class="col-12 mb-2">
                        <i class="fas fa-id-card text-primary me-2"></i>
                        <?php echo htmlspecialchars($tenant['id_number'] ?? 'N/A'); ?>
                    </div>
                    <div class="col-12 mb-2">
                        <i class="fas fa-map-marker-alt text-primary me-2"></i>
                        <?php echo htmlspecialchars($tenant['address'] ?? 'N/A'); ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Emergency Contact -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Emergency Contact</h5>
            </div>
            <div class="card-body">
                <?php if ($tenant['emergency_name']): ?>
                    <div class="mb-2">
                        <strong>Name:</strong> <?php echo htmlspecialchars($tenant['emergency_name']); ?>
                    </div>
                    <div>
                        <strong>Phone:</strong> <?php echo htmlspecialchars($tenant['emergency_contact']); ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No emergency contact information</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Employment Information -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Employment Information</h5>
            </div>
            <div class="card-body">
                <?php if ($tenant['occupation']): ?>
                    <div class="mb-2">
                        <strong>Occupation:</strong> <?php echo htmlspecialchars($tenant['occupation']); ?>
                    </div>
                    <div class="mb-2">
                        <strong>Employer:</strong> <?php echo htmlspecialchars($tenant['employer']); ?>
                    </div>
                    <div class="mb-2">
                        <strong>Monthly Income:</strong> 
                        $<?php echo number_format($tenant['monthly_income'] ?? 0, 2); ?>
                    </div>
                    <div>
                        <strong>Credit Score:</strong>
                        <?php if ($tenant['credit_score']): ?>
                            <span class="badge bg-<?php 
                                echo $tenant['credit_score'] >= 700 ? 'success' : 
                                    ($tenant['credit_score'] >= 600 ? 'warning' : 'danger'); 
                            ?>">
                                <?php echo $tenant['credit_score']; ?>
                            </span>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No employment information</p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($tenant['notes']): ?>
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Notes</h5>
            </div>
            <div class="card-body">
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($tenant['notes'])); ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-8 mb-4">
        <!-- Active Leases -->
        <?php if (!empty($active_leases)): ?>
        <div class="card mb-4 border-success">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Active Leases</h5>
            </div>
            <div class="card-body">
                <?php foreach ($active_leases as $lease): ?>
                <div class="mb-3 p-3 border rounded">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><?php echo htmlspecialchars($lease['property_name']); ?></h6>
                            <p class="text-muted mb-0"><?php echo htmlspecialchars($lease['property_address']); ?></p>
                        </div>
                        <div class="col-md-3">
                            <strong>Period:</strong><br>
                            <?php echo date('M d, Y', strtotime($lease['start_date'])); ?> - 
                            <?php echo date('M d, Y', strtotime($lease['end_date'])); ?>
                        </div>
                        <div class="col-md-2">
                            <strong>Monthly Rent:</strong><br>
                            $<?php echo number_format($lease['monthly_rent'], 2); ?>
                        </div>
                        <div class="col-md-1">
                            <a href="../leases/view.php?id=<?php echo $lease['id']; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Recent Payments -->
        <?php if (!empty($payments)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Recent Payments</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Property</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo htmlspecialchars($payment['property_name']); ?></td>
                                <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $payment['status'] == 'paid' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../payments/view.php?id=<?php echo $payment['id']; ?>" class="btn btn-sm btn-info">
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
        <?php endif; ?>
        
        <!-- Maintenance Requests -->
        <?php if (!empty($maintenance)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Maintenance Requests</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Property</th>
                                <th>Title</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($maintenance as $request): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($request['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($request['property_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['title']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $request['priority'] == 'emergency' ? 'danger' : 
                                            ($request['priority'] == 'high' ? 'warning' : 
                                            ($request['priority'] == 'medium' ? 'info' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst($request['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $request['status'] == 'completed' ? 'success' : 
                                            ($request['status'] == 'in_progress' ? 'info' : 
                                            ($request['status'] == 'assigned' ? 'primary' : 'warning')); 
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../maintenance/view.php?id=<?php echo $request['id']; ?>" class="btn btn-sm btn-info">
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
        <?php endif; ?>
        
        <!-- Lease History -->
        <?php if (!empty($lease_history)): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Lease History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Period</th>
                                <th>Monthly Rent</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lease_history as $lease): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($lease['property_name']); ?></td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($lease['start_date'])); ?> - 
                                    <?php echo date('M d, Y', strtotime($lease['end_date'])); ?>
                                </td>
                                <td>$<?php echo number_format($lease['monthly_rent'], 2); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $lease['status'] == 'expired' ? 'secondary' : 'danger'; 
                                    ?>">
                                        <?php echo ucfirst($lease['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../leases/view.php?id=<?php echo $lease['id']; ?>" class="btn btn-sm btn-info">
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
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if tenant has active leases
    $check = "SELECT COUNT(*) as count FROM leases WHERE tenant_id = :id AND status = 'active'";
    $stmt = $conn->prepare($check);
    $stmt->execute([':id' => $id]);
    $active_leases = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($active_leases > 0) {
        $error = "Cannot delete tenant with active leases";
    } else {
        $query = "DELETE FROM tenants WHERE id = :id";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([':id' => $id])) {
            logActivity($conn, $_SESSION['user_id'], 'DELETE', "Deleted tenant ID: $id");
            header("Location: list.php?msg=deleted");
            exit();
        }
    }
}

// Search
$search = $_GET['search'] ?? '';

$query = "SELECT t.*, 
          (SELECT COUNT(*) FROM leases WHERE tenant_id = t.id AND status = 'active') as active_leases,
          (SELECT COUNT(*) FROM payments WHERE tenant_id = t.id AND status = 'pending') as pending_payments
          FROM tenants t";

$params = [];

if ($search) {
    $query .= " WHERE t.full_name LIKE :search OR t.email LIKE :search OR t.phone LIKE :search";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-users me-2"></i>Tenants Management
    </h4>
    <div>
        <form method="GET" action="" class="d-inline-block me-2">
            <div class="input-group">
                <input type="text" class="form-control" name="search" placeholder="Search tenants..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn btn-outline-primary" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add New Tenant
        </a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php 
        if ($_GET['msg'] == 'added') echo "Tenant added successfully!";
        if ($_GET['msg'] == 'updated') echo "Tenant updated successfully!";
        if ($_GET['msg'] == 'deleted') echo "Tenant deleted successfully!";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tenant</th>
                        <th>Contact</th>
                        <th>Employment</th>
                        <th>Monthly Income</th>
                        <th>Credit Score</th>
                        <th>Active Leases</th>
                        <th>Pending Payments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenants as $tenant): ?>
                    <tr>
                        <td>#<?php echo $tenant['id']; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-2 me-2">
                                    <i class="fas fa-user-circle fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0"><?php echo htmlspecialchars($tenant['full_name']); ?></h6>
                                    <small class="text-muted">ID: <?php echo htmlspecialchars($tenant['id_number'] ?? 'N/A'); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div>
                                <div><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($tenant['email']); ?></div>
                                <small><i class="fas fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($tenant['phone']); ?></small>
                            </div>
                        </td>
                        <td>
                            <?php if ($tenant['occupation']): ?>
                                <strong><?php echo htmlspecialchars($tenant['occupation']); ?></strong>
                                <br>
                                <small><?php echo htmlspecialchars($tenant['employer'] ?? ''); ?></small>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($tenant['monthly_income']): ?>
                                $<?php echo number_format($tenant['monthly_income'], 2); ?>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($tenant['credit_score']): ?>
                                <span class="badge bg-<?php 
                                    echo $tenant['credit_score'] >= 700 ? 'success' : 
                                        ($tenant['credit_score'] >= 600 ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo $tenant['credit_score']; ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-success"><?php echo $tenant['active_leases']; ?></span>
                        </td>
                        <td>
                            <?php if ($tenant['pending_payments'] > 0): ?>
                                <span class="badge bg-danger"><?php echo $tenant['pending_payments']; ?></span>
                            <?php else: ?>
                                <span class="badge bg-success">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="view.php?id=<?php echo $tenant['id']; ?>" 
                                   class="btn btn-sm btn-info" title="View" data-bs-toggle="tooltip">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?php echo $tenant['id']; ?>" 
                                   class="btn btn-sm btn-warning" title="Edit" data-bs-toggle="tooltip">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="../leases/add.php?tenant_id=<?php echo $tenant['id']; ?>" 
                                   class="btn btn-sm btn-success" title="Create Lease" data-bs-toggle="tooltip">
                                    <i class="fas fa-file-contract"></i>
                                </a>
                                <a href="?delete=<?php echo $tenant['id']; ?>" 
                                   class="btn btn-sm btn-danger delete-btn" title="Delete" data-bs-toggle="tooltip">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($tenants)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <i class="fas fa-users fa-4x text-muted mb-3"></i>
                            <h5>No Tenants Found</h5>
                            <p class="text-muted">Get started by adding your first tenant</p>
                            <a href="add.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add New Tenant
                            </a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
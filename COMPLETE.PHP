<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

$id = $_GET['id'] ?? 0;

// Get request data
$query = "SELECT m.*, 
          p.name as property_name,
          t.full_name as tenant_name
          FROM maintenance_requests m
          JOIN properties p ON m.property_id = p.id
          JOIN tenants t ON m.tenant_id = t.id
          WHERE m.id = :id";
$stmt = $conn->prepare($query);
$stmt->execute([':id' => $id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header("Location: list.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $actual_cost = $_POST['actual_cost'] ?: null;
    $completed_date = $_POST['completed_date'];
    $notes = trim($_POST['notes']);
    
    $query = "UPDATE maintenance_requests SET 
              status = 'completed',
              actual_cost = :actual_cost,
              completed_date = :completed_date,
              notes = :notes
              WHERE id = :id";
    
    $stmt = $conn->prepare($query);
    $data = [
        ':id' => $id,
        ':actual_cost' => $actual_cost,
        ':completed_date' => $completed_date,
        ':notes' => $notes
    ];
    
    if ($stmt->execute($data)) {
        logActivity($conn, $_SESSION['user_id'], 'COMPLETE', "Completed maintenance request ID: $id");
        
        // Create notification
        $notify = "INSERT INTO notifications (user_id, title, message, type, link) 
                  VALUES (:user_id, :title, :message, 'maintenance', :link)";
        $stmt = $conn->prepare($notify);
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':title' => 'Maintenance Completed',
            ':message' => "Maintenance request has been completed",
            ':link' => "modules/maintenance/view.php?id=$id"
        ]);
        
        header("Location: view.php?id=$id&msg=completed");
        exit();
    } else {
        $error = "Error completing request";
    }
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-check-circle me-2"></i>Complete Maintenance Request
    </h4>
    <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Request
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Completion Details</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="actual_cost" class="form-label">Actual Cost ($)</label>
                            <input type="number" step="0.01" class="form-control" id="actual_cost" name="actual_cost" 
                                   value="<?php echo $request['estimated_cost']; ?>" min="0">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="completed_date" class="form-label">Completion Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="completed_date" name="completed_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                            <div class="invalid-feedback">Please select completion date</div>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="notes" class="form-label">Completion Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="5"></textarea>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-check-circle me-2"></i>Mark as Completed
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Request Summary</h5>
            </div>
            <div class="card-body">
                <p><strong>Title:</strong> <?php echo htmlspecialchars($request['title']); ?></p>
                <p><strong>Property:</strong> <?php echo htmlspecialchars($request['property_name']); ?></p>
                <p><strong>Tenant:</strong> <?php echo htmlspecialchars($request['tenant_name']); ?></p>
                <p><strong>Priority:</strong> 
                    <span class="badge bg-<?php 
                        echo $request['priority'] == 'emergency' ? 'danger' : 
                            ($request['priority'] == 'high' ? 'warning' : 
                            ($request['priority'] == 'medium' ? 'info' : 'secondary')); 
                    ?>">
                        <?php echo ucfirst($request['priority']); ?>
                    </span>
                </p>
                <p><strong>Estimated Cost:</strong> $<?php echo number_format($request['estimated_cost'] ?? 0, 2); ?></p>
                
                <hr>
                
                <h6>Description</h6>
                <p class="small"><?php echo nl2br(htmlspecialchars($request['description'])); ?></p>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-warning">
                <h5 class="mb-0">Completion Checklist</h5>
            </div>
            <div class="card-body">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="check1">
                    <label class="form-check-label" for="check1">
                        Work completed satisfactorily
                    </label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="check2">
                    <label class="form-check-label" for="check2">
                        Property cleaned up
                    </label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="check3">
                    <label class="form-check-label" for="check3">
                        Tenant notified of completion
                    </label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="check4">
                    <label class="form-check-label" for="check4">
                        Payment processed (if applicable)
                    </label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="check5">
                    <label class="form-check-label" for="check5">
                        Documentation filed
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
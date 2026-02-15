<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

$id = $_GET['id'] ?? 0;

// Get current lease data
$query = "SELECT l.*, 
          p.name as property_name, p.monthly_rent as property_rent,
          t.id as tenant_id, t.full_name as tenant_name
          FROM leases l
          JOIN properties p ON l.property_id = p.id
          JOIN tenants t ON l.tenant_id = t.id
          WHERE l.id = :id";
$stmt = $conn->prepare($query);
$stmt->execute([':id' => $id]);
$current_lease = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current_lease) {
    header("Location: list.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $monthly_rent = $_POST['monthly_rent'];
    $security_deposit = $_POST['security_deposit'] ?: 0;
    $terms = trim($_POST['terms']);
    
    // Validate
    if (empty($start_date) || empty($end_date) || empty($monthly_rent)) {
        $error = "Please fill in all required fields";
    } elseif (strtotime($end_date) <= strtotime($start_date)) {
        $error = "End date must be after start date";
    } else {
        // Create new lease
        $query = "INSERT INTO leases (property_id, tenant_id, start_date, end_date, 
                  monthly_rent, security_deposit, terms, status) 
                  VALUES (:property_id, :tenant_id, :start_date, :end_date, 
                  :monthly_rent, :security_deposit, :terms, 'active')";
        
        $stmt = $conn->prepare($query);
        $data = [
            ':property_id' => $current_lease['property_id'],
            ':tenant_id' => $current_lease['tenant_id'],
            ':start_date' => $start_date,
            ':end_date' => $end_date,
            ':monthly_rent' => $monthly_rent,
            ':security_deposit' => $security_deposit,
            ':terms' => $terms
        ];
        
        if ($stmt->execute($data)) {
            $new_lease_id = $conn->lastInsertId();
            
            // Update old lease status
            $update = "UPDATE leases SET status = 'expired' WHERE id = :id";
            $stmt = $conn->prepare($update);
            $stmt->execute([':id' => $id]);
            
            logActivity($conn, $_SESSION['user_id'], 'RENEW', "Renewed lease ID: $id to new lease ID: $new_lease_id");
            
            header("Location: list.php?msg=renewed");
            exit();
        } else {
            $error = "Error renewing lease";
        }
    }
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-sync me-2"></i>Renew Lease
    </h4>
    <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Lease
    </a>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Current Lease</h5>
            </div>
            <div class="card-body">
                <p><strong>Property:</strong> <?php echo htmlspecialchars($current_lease['property_name']); ?></p>
                <p><strong>Tenant:</strong> <?php echo htmlspecialchars($current_lease['tenant_name']); ?></p>
                <p><strong>Current Rent:</strong> $<?php echo number_format($current_lease['monthly_rent'], 2); ?></p>
                <p><strong>End Date:</strong> <?php echo date('F d, Y', strtotime($current_lease['end_date'])); ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">New Lease Terms</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo date('Y-m-d', strtotime($current_lease['end_date'] . ' +1 day')); ?>" 
                                   required onchange="calculateEndDate()">
                            <div class="invalid-feedback">Please select start date</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" required>
                            <div class="invalid-feedback">Please select end date</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="monthly_rent" class="form-label">Monthly Rent ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" id="monthly_rent" name="monthly_rent" 
                                   value="<?php echo $current_lease['monthly_rent']; ?>" required>
                            <div class="invalid-feedback">Please enter monthly rent</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="security_deposit" class="form-label">Security Deposit ($)</label>
                            <input type="number" step="0.01" class="form-control" id="security_deposit" name="security_deposit" 
                                   value="<?php echo $current_lease['security_deposit']; ?>">
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="terms" class="form-label">Lease Terms & Conditions</label>
                            <textarea class="form-control" id="terms" name="terms" rows="5"><?php echo htmlspecialchars($current_lease['terms']); ?></textarea>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-sync me-2"></i>Renew Lease
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function calculateEndDate() {
    let start = document.getElementById('start_date').value;
    if (start) {
        let date = new Date(start);
        date.setFullYear(date.getFullYear() + 1);
        let year = date.getFullYear();
        let month = String(date.getMonth() + 1).padStart(2, '0');
        let day = String(date.getDate()).padStart(2, '0');
        document.getElementById('end_date').value = year + '-' + month + '-' + day;
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
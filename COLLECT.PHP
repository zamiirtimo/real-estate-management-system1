<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

$error = '';
$success = '';

// Get active leases for dropdown
$query = "SELECT l.id, 
          p.name as property_name, 
          t.full_name as tenant_name,
          l.monthly_rent,
          DATEDIFF(l.end_date, CURDATE()) as days_remaining,
          (SELECT SUM(amount) FROM payments WHERE lease_id = l.id AND status = 'paid') as total_paid
          FROM leases l
          JOIN properties p ON l.property_id = p.id
          JOIN tenants t ON l.tenant_id = t.id
          WHERE l.status = 'active'
          ORDER BY t.full_name";
$leases = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Pre-select lease if passed in URL
$selected_lease = $_GET['lease_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $lease_id = $_POST['lease_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $due_date = $_POST['due_date'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = trim($_POST['transaction_id']);
    $notes = trim($_POST['notes']);
    
    // Handle receipt upload
    $receipt_path = null;
    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
        $upload_dir = '../../uploads/receipts/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
        $file_name = 'receipt_' . time() . '_' . uniqid() . '.' . $file_ext;
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['receipt']['tmp_name'], $file_path)) {
            $receipt_path = 'receipts/' . $file_name;
        }
    }
    
    // Get tenant_id from lease
    $query = "SELECT tenant_id FROM leases WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->execute([':id' => $lease_id]);
    $tenant_id = $stmt->fetch(PDO::FETCH_ASSOC)['tenant_id'];
    
    // Validate
    if (empty($lease_id) || empty($amount) || empty($payment_date) || empty($due_date)) {
        $error = "Please fill in all required fields";
    } else {
        $query = "INSERT INTO payments (lease_id, tenant_id, amount, payment_date, due_date, 
                  payment_method, transaction_id, notes, receipt_path, status, collected_by) 
                  VALUES (:lease_id, :tenant_id, :amount, :payment_date, :due_date, 
                  :payment_method, :transaction_id, :notes, :receipt_path, 'paid', :collected_by)";
        
        $stmt = $conn->prepare($query);
        $data = [
            ':lease_id' => $lease_id,
            ':tenant_id' => $tenant_id,
            ':amount' => $amount,
            ':payment_date' => $payment_date,
            ':due_date' => $due_date,
            ':payment_method' => $payment_method,
            ':transaction_id' => $transaction_id,
            ':notes' => $notes,
            ':receipt_path' => $receipt_path,
            ':collected_by' => $_SESSION['user_id']
        ];
        
        if ($stmt->execute($data)) {
            $payment_id = $conn->lastInsertId();
            logActivity($conn, $_SESSION['user_id'], 'CREATE', "Collected payment ID: $payment_id");
            
            // Create notification
            $notify = "INSERT INTO notifications (user_id, title, message, type, link) 
                      VALUES (:user_id, :title, :message, 'payment', :link)";
            $stmt = $conn->prepare($notify);
            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':title' => 'Payment Collected',
                ':message' => "Payment of $$amount has been collected",
                ':link' => "modules/payments/view.php?id=$payment_id"
            ]);
            
            header("Location: list.php?msg=added");
            exit();
        } else {
            $error = "Error recording payment";
        }
    }
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-hand-holding-usd me-2"></i>Collect Payment
    </h4>
    <a href="list.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="lease_id" class="form-label">Select Lease <span class="text-danger">*</span></label>
                            <select class="form-select select2" id="lease_id" name="lease_id" required onchange="updateRent()">
                                <option value="">Select Lease</option>
                                <?php foreach ($leases as $lease): ?>
                                <option value="<?php echo $lease['id']; ?>" 
                                        data-rent="<?php echo $lease['monthly_rent']; ?>"
                                        <?php echo $selected_lease == $lease['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($lease['tenant_name']); ?> - 
                                    <?php echo htmlspecialchars($lease['property_name']); ?> - 
                                    $<?php echo number_format($lease['monthly_rent'], 2); ?>/mo
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a lease</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="amount" class="form-label">Amount ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
                            <div class="invalid-feedback">Please enter amount</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select class="form-select" id="payment_method" name="payment_method" required>
                                <option value="">Select Method</option>
                                <option value="cash">Cash</option>
                                <option value="check">Check</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="credit_card">Credit Card</option>
                            </select>
                            <div class="invalid-feedback">Please select payment method</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="payment_date" name="payment_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                            <div class="invalid-feedback">Please select payment date</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="due_date" class="form-label">Due Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="due_date" name="due_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                            <div class="invalid-feedback">Please select due date</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="transaction_id" class="form-label">Transaction ID / Check Number</label>
                            <input type="text" class="form-control" id="transaction_id" name="transaction_id">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="receipt" class="form-label">Upload Receipt (Optional)</label>
                            <input type="file" class="form-control" id="receipt" name="receipt" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-check-circle me-2"></i>Record Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Payment Information</h5>
            </div>
            <div class="card-body">
                <h6>Instructions:</h6>
                <ul class="small">
                    <li>Select the active lease from the dropdown</li>
                    <li>Amount will auto-fill with monthly rent</li>
                    <li>You can adjust amount if collecting partial payment</li>
                    <li>Upload receipt for digital record keeping</li>
                    <li>Transaction ID is required for checks and bank transfers</li>
                </ul>
                
                <hr>
                
                <h6>Payment Methods Accepted:</h6>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-success p-2">
                        <i class="fas fa-money-bill-wave me-1"></i>Cash
                    </span>
                    <span class="badge bg-success p-2">
                        <i class="fas fa-money-check me-1"></i>Check
                    </span>
                    <span class="badge bg-success p-2">
                        <i class="fas fa-university me-1"></i>Bank Transfer
                    </span>
                    <span class="badge bg-success p-2">
                        <i class="fas fa-credit-card me-1"></i>Credit Card
                    </span>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-warning">
                <h5 class="mb-0">Quick Tips</h5>
            </div>
            <div class="card-body">
                <p class="small mb-2">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    Always verify the lease is still active
                </p>
                <p class="small mb-2">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    Double-check the amount matches the lease terms
                </p>
                <p class="small mb-2">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    Record transaction ID for checks and transfers
                </p>
                <p class="small mb-0">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    Upload clear receipt images for documentation
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function updateRent() {
    let select = document.getElementById('lease_id');
    let option = select.options[select.selectedIndex];
    let rent = option.dataset.rent;
    if (rent) {
        document.getElementById('amount').value = rent;
    }
}

// Pre-fill rent if lease is pre-selected
document.addEventListener('DOMContentLoaded', function() {
    updateRent();
});
</script>

<?php include '../../includes/footer.php'; ?>
<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $id_number = trim($_POST['id_number']);
    $emergency_contact = trim($_POST['emergency_contact']);
    $emergency_name = trim($_POST['emergency_name']);
    $occupation = trim($_POST['occupation']);
    $employer = trim($_POST['employer']);
    $monthly_income = $_POST['monthly_income'] ?: null;
    $credit_score = $_POST['credit_score'] ?: null;
    $notes = trim($_POST['notes']);
    
    // Validate
    if (empty($full_name) || empty($email) || empty($phone)) {
        $error = "Please fill in all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        // Check if email exists
        $check = "SELECT id FROM tenants WHERE email = :email";
        $stmt = $conn->prepare($check);
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $error = "Email already exists";
        } else {
            $query = "INSERT INTO tenants (full_name, email, phone, address, id_number, 
                      emergency_contact, emergency_name, occupation, employer, 
                      monthly_income, credit_score, notes) 
                      VALUES (:full_name, :email, :phone, :address, :id_number, 
                      :emergency_contact, :emergency_name, :occupation, :employer, 
                      :monthly_income, :credit_score, :notes)";
            
            $stmt = $conn->prepare($query);
            $data = [
                ':full_name' => $full_name,
                ':email' => $email,
                ':phone' => $phone,
                ':address' => $address,
                ':id_number' => $id_number,
                ':emergency_contact' => $emergency_contact,
                ':emergency_name' => $emergency_name,
                ':occupation' => $occupation,
                ':employer' => $employer,
                ':monthly_income' => $monthly_income,
                ':credit_score' => $credit_score,
                ':notes' => $notes
            ];
            
            if ($stmt->execute($data)) {
                $tenant_id = $conn->lastInsertId();
                logActivity($conn, $_SESSION['user_id'], 'CREATE', "Created new tenant ID: $tenant_id");
                header("Location: list.php?msg=added");
                exit();
            } else {
                $error = "Error adding tenant";
            }
        }
    }
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-users me-2"></i>Add New Tenant
    </h4>
    <a href="list.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="needs-validation" novalidate>
            <!-- Personal Information -->
            <h5 class="mb-3">Personal Information</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required>
                    <div class="invalid-feedback">Please enter full name</div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" required>
                    <div class="invalid-feedback">Please enter valid email</div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="phone" name="phone" required>
                    <div class="invalid-feedback">Please enter phone number</div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="id_number" class="form-label">ID Number</label>
                    <input type="text" class="form-control" id="id_number" name="id_number">
                </div>
                
                <div class="col-12 mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                </div>
            </div>
            
            <!-- Emergency Contact -->
            <h5 class="mb-3 mt-4">Emergency Contact</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="emergency_name" class="form-label">Emergency Contact Name</label>
                    <input type="text" class="form-control" id="emergency_name" name="emergency_name">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="emergency_contact" class="form-label">Emergency Contact Phone</label>
                    <input type="text" class="form-control" id="emergency_contact" name="emergency_contact">
                </div>
            </div>
            
            <!-- Employment Information -->
            <h5 class="mb-3 mt-4">Employment Information</h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="occupation" class="form-label">Occupation</label>
                    <input type="text" class="form-control" id="occupation" name="occupation">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="employer" class="form-label">Employer</label>
                    <input type="text" class="form-control" id="employer" name="employer">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="monthly_income" class="form-label">Monthly Income ($)</label>
                    <input type="number" step="0.01" class="form-control" id="monthly_income" name="monthly_income">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="credit_score" class="form-label">Credit Score</label>
                    <input type="number" class="form-control" id="credit_score" name="credit_score" min="300" max="850">
                </div>
            </div>
            
            <!-- Notes -->
            <div class="row">
                <div class="col-12 mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                </div>
            </div>
            
            <hr>
            
            <div class="text-end">
                <button type="reset" class="btn btn-secondary">Reset</button>
                <button type="submit" class="btn btn-primary">Save Tenant</button>
            </div>
        </form>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
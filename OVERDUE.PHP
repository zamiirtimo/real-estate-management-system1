<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get overdue payments
$query = "SELECT p.*, 
          t.full_name as tenant_name, t.email as tenant_email, t.phone as tenant_phone,
          l.property_id,
          pr.name as property_name, pr.address as property_address,
          DATEDIFF(CURDATE(), p.due_date) as days_overdue
          FROM payments p
          JOIN tenants t ON p.tenant_id = t.id
          JOIN leases l ON p.lease_id = l.id
          JOIN properties pr ON l.property_id = pr.id
          WHERE p.status IN ('pending', 'overdue')
          AND p.due_date < CURDATE()
          ORDER BY p.due_date ASC";

$overdue_payments = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Group by tenant
$tenants_overdue = [];
foreach ($overdue_payments as $payment) {
    $tenant_id = $payment['tenant_id'];
    if (!isset($tenants_overdue[$tenant_id])) {
        $tenants_overdue[$tenant_id] = [
            'tenant_name' => $payment['tenant_name'],
            'tenant_email' => $payment['tenant_email'],
            'tenant_phone' => $payment['tenant_phone'],
            'total_overdue' => 0,
            'payments' => []
        ];
    }
    $tenants_overdue[$tenant_id]['total_overdue'] += $payment['amount'];
    $tenants_overdue[$tenant_id]['payments'][] = $payment;
}

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-exclamation-triangle me-2"></i>Overdue Payments
    </h4>
    <div>
        <button class="btn btn-warning me-2" onclick="sendReminders()">
            <i class="fas fa-bell me-2"></i>Send Reminders
        </button>
        <a href="list.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Payments
        </a>
    </div>
</div>

<?php if (empty($overdue_payments)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-check-circle fa-5x text-success mb-4"></i>
            <h4>No Overdue Payments</h4>
            <p class="text-muted">All payments are up to date!</p>
        </div>
    </div>
<?php else: ?>
    <!-- Summary -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card gradient-danger">
                <div class="card-body">
                    <h6 class="text-white">Total Overdue Amount</h6>
                    <h2 class="text-white">$<?php 
                        $total = array_sum(array_column($overdue_payments, 'amount'));
                        echo number_format($total, 2);
                    ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card gradient-warning">
                <div class="card-body">
                    <h6 class="text-white">Number of Overdue Payments</h6>
                    <h2 class="text-white"><?php echo count($overdue_payments); ?></h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card gradient-info">
                <div class="card-body">
                    <h6 class="text-white">Tenants with Overdue</h6>
                    <h2 class="text-white"><?php echo count($tenants_overdue); ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Overdue by Tenant -->
    <?php foreach ($tenants_overdue as $tenant_id => $tenant): ?>
    <div class="card mb-4">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($tenant['tenant_name']); ?>
            </h5>
            <div>
                <span class="badge bg-light text-dark me-2">
                    Total Overdue: $<?php echo number_format($tenant['total_overdue'], 2); ?>
                </span>
                <button class="btn btn-sm btn-light" onclick="contactTenant('<?php echo $tenant['tenant_email']; ?>')">
                    <i class="fas fa-envelope"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Due Date</th>
                            <th>Property</th>
                            <th>Amount</th>
                            <th>Days Overdue</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tenant['payments'] as $payment): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($payment['due_date'])); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($payment['property_name']); ?></strong>
                                <br>
                                <small><?php echo htmlspecialchars($payment['property_address']); ?></small>
                            </td>
                            <td class="text-danger">
                                <strong>$<?php echo number_format($payment['amount'], 2); ?></strong>
                            </td>
                            <td>
                                <span class="badge bg-danger"><?php echo $payment['days_overdue']; ?> days</span>
                            </td>
                            <td>
                                <a href="collect.php?lease_id=<?php echo $payment['lease_id']; ?>" 
                                   class="btn btn-sm btn-success">
                                    <i class="fas fa-hand-holding-usd me-1"></i>Collect Now
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<script>
function sendReminders() {
    if (confirm('Send payment reminders to all tenants with overdue payments?')) {
        $.ajax({
            url: 'send_reminders.php',
            method: 'POST',
            data: { type: 'overdue' },
            success: function(response) {
                alert('Reminders sent successfully!');
            }
        });
    }
}

function contactTenant(email) {
    window.location.href = 'mailto:' + email;
}
</script>

<?php include '../../includes/footer.php'; ?>
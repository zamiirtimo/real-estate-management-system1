<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get leases expiring in next 60 days
$query = "SELECT l.*, 
          p.name as property_name, p.address as property_address,
          t.full_name as tenant_name, t.email as tenant_email, t.phone as tenant_phone,
          DATEDIFF(l.end_date, CURDATE()) as days_remaining
          FROM leases l
          JOIN properties p ON l.property_id = p.id
          JOIN tenants t ON l.tenant_id = t.id
          WHERE l.status = 'active' 
          AND l.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
          ORDER BY l.end_date ASC";

$expiring_leases = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-clock me-2"></i>Leases Expiring Soon
    </h4>
    <a href="list.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Leases
    </a>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0">Expiring in Next 60 Days</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expiring_leases)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                        <h5>No leases expiring soon</h5>
                        <p class="text-muted">All active leases are valid for more than 60 days</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Property</th>
                                    <th>Tenant</th>
                                    <th>End Date</th>
                                    <th>Days Remaining</th>
                                    <th>Monthly Rent</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expiring_leases as $lease): ?>
                                <tr class="<?php echo $lease['days_remaining'] < 30 ? 'table-danger' : 'table-warning'; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($lease['property_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($lease['property_address']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($lease['tenant_name']); ?>
                                        <br>
                                        <small><?php echo htmlspecialchars($lease['tenant_phone']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo date('M d, Y', strtotime($lease['end_date'])); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $lease['days_remaining'] < 30 ? 'danger' : 'warning'; ?>">
                                            <?php echo $lease['days_remaining']; ?> days
                                        </span>
                                    </td>
                                    <td>$<?php echo number_format($lease['monthly_rent'], 2); ?></td>
                                    <td>
                                        <a href="renew.php?id=<?php echo $lease['id']; ?>" class="btn btn-sm btn-success">
                                            <i class="fas fa-sync me-1"></i>Renew
                                        </a>
                                        <a href="view.php?id=<?php echo $lease['id']; ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Send Reminders Button -->
                    <div class="mt-3">
                        <button class="btn btn-primary" onclick="sendReminders()">
                            <i class="fas fa-bell me-2"></i>Send Reminder Notifications
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function sendReminders() {
    if (confirm('Send renewal reminders for all expiring leases?')) {
        $.ajax({
            url: 'send_reminders.php',
            method: 'POST',
            success: function(response) {
                alert('Reminders sent successfully!');
            }
        });
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get pending and in-progress requests
$query = "SELECT m.*, 
          p.name as property_name, p.address as property_address,
          t.full_name as tenant_name, t.phone as tenant_phone,
          u.full_name as assigned_agent
          FROM maintenance_requests m
          JOIN properties p ON m.property_id = p.id
          JOIN tenants t ON m.tenant_id = t.id
          LEFT JOIN users u ON m.agent_id = u.id
          WHERE m.status IN ('pending', 'assigned', 'in_progress')
          ORDER BY 
            CASE m.priority 
                WHEN 'emergency' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END,
            m.scheduled_date ASC,
            m.created_at ASC";

$pending_requests = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get agents for assignment
$agents = $conn->query("SELECT u.id, u.full_name FROM users u 
                        JOIN agents a ON u.id = a.user_id 
                        WHERE a.status = 'active' 
                        ORDER BY u.full_name")->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="fas fa-calendar-alt me-2"></i>Maintenance Schedule
    </h4>
    <a href="list.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<!-- Calendar View -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Schedule Calendar</h5>
            </div>
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>
    </div>
</div>

<!-- Pending Requests List -->
<div class="card">
    <div class="card-header bg-warning">
        <h5 class="mb-0">Pending Schedule</h5>
    </div>
    <div class="card-body">
        <?php if (empty($pending_requests)): ?>
            <div class="text-center py-4">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h5>No pending maintenance requests</h5>
                <p class="text-muted">All requests are scheduled or completed</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th>Request</th>
                            <th>Property</th>
                            <th>Tenant</th>
                            <th>Created</th>
                            <th>Scheduled</th>
                            <th>Assigned To</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_requests as $request): ?>
                        <tr>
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
                                <strong><?php echo htmlspecialchars($request['title']); ?></strong>
                            </td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($request['property_name']); ?></strong>
                                    <br>
                                    <small><?php echo htmlspecialchars($request['property_address']); ?></small>
                                </div>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($request['tenant_name']); ?>
                                <br>
                                <small><?php echo htmlspecialchars($request['tenant_phone']); ?></small>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($request['created_at'])); ?></td>
                            <td>
                                <?php if ($request['scheduled_date']): ?>
                                    <span class="badge bg-success">
                                        <?php echo date('M d, Y', strtotime($request['scheduled_date'])); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning">Not scheduled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <select class="form-select form-select-sm assign-agent" data-request="<?php echo $request['id']; ?>">
                                    <option value="">Unassigned</option>
                                    <?php foreach ($agents as $agent): ?>
                                    <option value="<?php echo $agent['id']; ?>" 
                                            <?php echo $request['agent_id'] == $agent['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($agent['full_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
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
                                <div class="btn-group">
                                    <input type="date" class="form-control form-control-sm date-picker" 
                                           style="width: 140px;" 
                                           value="<?php echo $request['scheduled_date']; ?>"
                                           onchange="scheduleRequest(<?php echo $request['id']; ?>, this.value)">
                                    <a href="view.php?id=<?php echo $request['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- FullCalendar -->
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.js'></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: 'get_events.php',
        eventDidMount: function(info) {
            // Add tooltip
            info.el.setAttribute('title', info.event.title);
            
            // Color by priority
            switch(info.event.extendedProps.priority) {
                case 'emergency':
                    info.el.style.backgroundColor = '#dc3545';
                    break;
                case 'high':
                    info.el.style.backgroundColor = '#fd7e14';
                    break;
                case 'medium':
                    info.el.style.backgroundColor = '#ffc107';
                    break;
                case 'low':
                    info.el.style.backgroundColor = '#6c757d';
                    break;
            }
        },
        dateClick: function(info) {
            // Set date in date picker
            document.getElementById('schedule_date').value = info.dateStr;
        }
    });
    calendar.render();
});

// Assign agent
$('.assign-agent').change(function() {
    let requestId = $(this).data('request');
    let agentId = $(this).val();
    
    $.ajax({
        url: 'assign_agent.php',
        method: 'POST',
        data: {
            request_id: requestId,
            agent_id: agentId
        },
        success: function(response) {
            showToast('Agent assigned successfully');
        }
    });
});

// Schedule request
function scheduleRequest(requestId, date) {
    $.ajax({
        url: 'schedule_request.php',
        method: 'POST',
        data: {
            request_id: requestId,
            scheduled_date: date
        },
        success: function(response) {
            showToast('Request scheduled successfully');
            location.reload();
        }
    });
}

function showToast(message) {
    // Toast notification implementation
    alert(message); // Simple for now
}
</script>

<?php include '../../includes/footer.php'; ?>
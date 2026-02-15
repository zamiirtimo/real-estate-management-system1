<?php
// fix_password.php - Fix admin password issue
session_start();
require_once 'config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$message = '';
$error = '';
$users = [];

// Get database connection
$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("❌ Database connection failed! Please check your database settings in config/database.php");
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'update_password') {
        $username = trim($_POST['username']);
        $new_password = trim($_POST['new_password']);
        
        if (empty($username) || empty($new_password)) {
            $error = "Please enter both username and password";
        } else {
            // Create new password hash
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Check if user exists
            $check = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $check->execute([$username, $username]);
            $user = $check->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Update existing user
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($update->execute([$hash, $user['id']])) {
                    $message = "✅ Password updated successfully for user: <strong>" . htmlspecialchars($user['username']) . "</strong>";
                    $message .= "<br>New password: <strong>" . htmlspecialchars($new_password) . "</strong>";
                    $message .= "<br>You can now login with these credentials.";
                } else {
                    $error = "❌ Failed to update password";
                }
            } else {
                // Create new user
                $insert = $conn->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
                $full_name = ucfirst($username) . " User";
                $email = $username . "@realestate.com";
                
                if ($insert->execute([$username, $email, $hash, $full_name, 'admin'])) {
                    $message = "✅ New admin user created successfully!";
                    $message .= "<br>Username: <strong>" . htmlspecialchars($username) . "</strong>";
                    $message .= "<br>Password: <strong>" . htmlspecialchars($new_password) . "</strong>";
                    $message .= "<br>You can now login with these credentials.";
                } else {
                    $error = "❌ Failed to create new user";
                }
            }
        }
    } elseif ($action == 'delete_user') {
        $user_id = $_POST['user_id'];
        
        $delete = $conn->prepare("DELETE FROM users WHERE id = ?");
        if ($delete->execute([$user_id])) {
            $message = "✅ User deleted successfully";
        } else {
            $error = "❌ Failed to delete user";
        }
    } elseif ($action == 'create_default_admin') {
        // Create default admin with known hash for 'admin123'
        $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // This is hash for 'admin123'
        
        // Delete existing admin first
        $conn->prepare("DELETE FROM users WHERE username = 'admin'")->execute();
        
        // Insert new admin
        $insert = $conn->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
        if ($insert->execute(['admin', 'admin@realestate.com', $hash, 'System Administrator', 'admin'])) {
            $message = "✅ Default admin created successfully!";
            $message .= "<br>Username: <strong>admin</strong>";
            $message .= "<br>Password: <strong>admin123</strong>";
            $message .= "<br>You can now login with these credentials.";
        } else {
            $error = "❌ Failed to create default admin";
        }
    }
}

// Get all users
try {
    $users = $conn->query("SELECT id, username, email, role, created_at FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching users: " . $e->getMessage();
}

// Test admin password
$admin_test = '';
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute(['admin']);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin) {
    if (password_verify('admin123', $admin['password'])) {
        $admin_test = "✅ Admin password 'admin123' is CORRECT! You can login normally.";
    } else {
        $admin_test = "❌ Admin password 'admin123' is INCORRECT. Please update the password.";
    }
} else {
    $admin_test = "❌ Admin user not found. Please create admin user.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Password - Real Estate Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            border: none;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 15px 20px;
            font-weight: 600;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 10px 20px;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .alert {
            border-radius: 10px;
        }
        .password-hash {
            background: #272822;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 8px;
            font-family: monospace;
            word-break: break-all;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85rem;
        }
        .status-good {
            background: #d4edda;
            color: #155724;
        }
        .status-bad {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center mb-4">🔧 Fix Admin Password</h1>
        
        <!-- Status Card -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-info-circle me-2"></i>Current Admin Status
            </div>
            <div class="card-body">
                <div class="p-3 rounded <?php echo strpos($admin_test, '✅') !== false ? 'status-good' : 'status-bad'; ?>">
                    <?php echo $admin_test; ?>
                </div>
                
                <?php if ($admin): ?>
                <div class="mt-3">
                    <strong>Admin Details:</strong>
                    <ul class="mt-2">
                        <li>ID: <?php echo $admin['id']; ?></li>
                        <li>Username: <?php echo $admin['username']; ?></li>
                        <li>Email: <?php echo $admin['email']; ?></li>
                        <li>Role: <?php echo $admin['role']; ?></li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Fix Card -->
        <div class="card">
            <div class="card-header bg-success">
                <i class="fas fa-bolt me-2"></i>Quick Fix - Create Default Admin
            </div>
            <div class="card-body">
                <p>Click the button below to create the default admin user with username <strong>admin</strong> and password <strong>admin123</strong>.</p>
                <form method="POST">
                    <input type="hidden" name="action" value="create_default_admin">
                    <button type="submit" class="btn btn-success btn-lg" onclick="return confirm('This will delete existing admin and create a new one. Continue?')">
                        <i class="fas fa-magic me-2"></i>Create Default Admin (admin/admin123)
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Update Password Card -->
        <div class="card">
            <div class="card-header bg-primary">
                <i class="fas fa-key me-2"></i>Update/Create User Password
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="action" value="update_password">
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username or Email</label>
                        <input type="text" class="form-control" id="username" name="username" value="admin" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="text" class="form-control" id="new_password" name="new_password" value="admin123" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Password
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Users List Card -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <i class="fas fa-users me-2"></i>Users in Database
            </div>
            <div class="card-body">
                <?php if (empty($users)): ?>
                    <p class="text-muted">No users found in database.</p>
                <?php else: ?>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $user['role']; ?></span>
                                </td>
                                <td><?php echo $user['created_at']; ?></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Help Card -->
        <div class="card">
            <div class="card-header bg-warning">
                <i class="fas fa-question-circle me-2"></i>Troubleshooting Steps
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li class="mb-2"><strong>Check the "Current Admin Status"</strong> above to see if admin user exists and password is correct.</li>
                    <li class="mb-2"><strong>Click "Create Default Admin"</strong> for quick fix (creates admin/admin123).</li>
                    <li class="mb-2"><strong>Or use "Update Password"</strong> to set a custom password for any user.</li>
                    <li class="mb-2"><strong>After fixing, go to <a href="login.php">login.php</a> and try again.</strong></li>
                    <li class="mb-2"><strong>If still not working</strong>, check that your database is running and the table 'users' exists.</li>
                </ol>
            </div>
        </div>
        
        <!-- Navigation -->
        <div class="text-center mt-4">
            <a href="login.php" class="btn btn-outline-primary me-2">
                <i class="fas fa-sign-in-alt me-2"></i>Go to Login
            </a>
            <a href="index.php" class="btn btn-outline-success">
                <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
            </a>
        </div>
    </div>
    
    <!-- Font Awesome -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>
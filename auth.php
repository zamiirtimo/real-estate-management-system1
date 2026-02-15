<?php
/**
 * Authentication and Authorization Functions
 * Handles user login, session management, and permissions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set timezone
date_default_timezone_set('Africa/Mogadishu');

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        // Store requested URL for redirect after login
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        
        // Set flash message
        $_SESSION['flash_message'] = "Please login to access this page";
        $_SESSION['flash_type'] = "warning";
        
        // Redirect to login
        header("Location: " . getBaseUrl() . "login.php");
        exit();
    }
}

/**
 * Get current user data
 * @param PDO $conn Database connection
 * @return array|false
 */
function getUserData($conn) {
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        $query = "SELECT * FROM users WHERE id = :id LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting user data: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if user has specific role
 * @param string|array $roles
 * @return bool
 */
function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles);
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Check if user is agent
 * @return bool
 */
function isAgent() {
    return hasRole('agent');
}

/**
 * Check if user is manager
 * @return bool
 */
function isManager() {
    return hasRole('manager');
}

/**
 * Log user activity
 * @param PDO $conn Database connection
 * @param int $user_id
 * @param string $action
 * @param string $description
 * @return bool
 */
function logActivity($conn, $user_id, $action, $description) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $url = $_SERVER['REQUEST_URI'] ?? 'Unknown';
        
        $query = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, url) 
                  VALUES (:user_id, :action, :description, :ip, :user_agent, :url)";
        
        $stmt = $conn->prepare($query);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':description' => $description,
            ':ip' => $ip,
            ':user_agent' => $user_agent,
            ':url' => $url
        ]);
    } catch (PDOException $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Get base URL of the application
 * @return string
 */
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $script_name = $_SERVER['SCRIPT_NAME'];
    
    // Get directory path
    $dir_name = dirname($script_name);
    
    // Remove multiple slashes
    $dir_name = str_replace('\\', '/', $dir_name);
    
    // If we're in a subdirectory, go up one level for modules
    if (strpos($dir_name, '/modules/') !== false) {
        $dir_name = substr($dir_name, 0, strpos($dir_name, '/modules/'));
    }
    
    // Ensure trailing slash
    if (substr($dir_name, -1) !== '/') {
        $dir_name .= '/';
    }
    
    return $protocol . $host . $dir_name;
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token
 * @param int $max_age Maximum age in seconds (default 3600 = 1 hour)
 * @return bool
 */
function verifyCSRFToken($token, $max_age = 3600) {
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    // Check token age
    if (time() - $_SESSION['csrf_token_time'] > $max_age) {
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Refresh CSRF token
 */
function refreshCSRFToken() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
}

/**
 * Check if request is AJAX
 * @return bool
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Return JSON response
 * @param mixed $data
 * @param int $status
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit();
}

/**
 * Redirect with flash message
 * @param string $url
 * @param string $message
 * @param string $type
 */
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: " . $url);
    exit();
}

/**
 * Get flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'text' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        
        // Clear flash message
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        return $message;
    }
    return null;
}

/**
 * Display flash message
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        $icons = [
            'success' => 'fa-check-circle',
            'danger' => 'fa-exclamation-circle',
            'warning' => 'fa-exclamation-triangle',
            'info' => 'fa-info-circle'
        ];
        
        $icon = $icons[$flash['type']] ?? 'fa-info-circle';
        
        echo '<div class="alert alert-' . $flash['type'] . ' alert-dismissible fade show" role="alert">';
        echo '<i class="fas ' . $icon . ' me-2"></i>';
        echo htmlspecialchars($flash['text']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

/**
 * Login user
 * @param PDO $conn
 * @param string $username
 * @param string $password
 * @return array
 */
function loginUser($conn, $username, $password) {
    $result = [
        'success' => false,
        'message' => '',
        'user' => null
    ];
    
    try {
        // Get user by username or email
        $query = "SELECT * FROM users WHERE username = :username OR email = :username LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Update last login
            $update = "UPDATE users SET last_login = NOW() WHERE id = :id";
            $stmt = $conn->prepare($update);
            $stmt->execute([':id' => $user['id']]);
            
            // Log activity
            logActivity($conn, $user['id'], 'LOGIN', "User logged in from IP: " . $_SERVER['REMOTE_ADDR']);
            
            $result['success'] = true;
            $result['message'] = "Login successful";
            $result['user'] = $user;
        } else {
            $result['message'] = "Invalid username or password";
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        $result['message'] = "Login failed. Please try again.";
    }
    
    return $result;
}

/**
 * Logout user
 * @param PDO $conn
 */
function logoutUser($conn) {
    if (isLoggedIn()) {
        logActivity($conn, $_SESSION['user_id'], 'LOGOUT', "User logged out");
    }
    
    // Clear all session data
    $_SESSION = array();
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Check permission
 * @param string $permission
 * @return bool
 */
function hasPermission($permission) {
    // Define role permissions
    $permissions = [
        'admin' => [
            'view_dashboard', 'manage_users', 'manage_properties', 
            'manage_tenants', 'manage_owners', 'manage_leases',
            'manage_payments', 'manage_maintenance', 'view_reports',
            'export_data', 'import_data', 'manage_settings'
        ],
        'manager' => [
            'view_dashboard', 'manage_properties', 'manage_tenants',
            'manage_owners', 'manage_leases', 'manage_payments',
            'manage_maintenance', 'view_reports', 'export_data'
        ],
        'agent' => [
            'view_dashboard', 'view_properties', 'view_tenants',
            'view_leases', 'collect_payments', 'manage_maintenance'
        ]
    ];
    
    if (!isLoggedIn() || !isset($_SESSION['role'])) {
        return false;
    }
    
    $role = $_SESSION['role'];
    return isset($permissions[$role]) && in_array($permission, $permissions[$role]);
}

/**
 * Require permission
 * @param string $permission
 */
function requirePermission($permission) {
    if (!hasPermission($permission)) {
        if (isAjaxRequest()) {
            jsonResponse(['error' => 'Unauthorized'], 403);
        } else {
            redirectWithMessage('index.php', 'You do not have permission to access this page', 'danger');
        }
    }
}
?>
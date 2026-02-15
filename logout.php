<?php
session_start();

// Log activity before destroying session
if (isset($_SESSION['user_id'])) {
    require_once 'config/database.php';
    require_once 'includes/auth.php';
    
    $database = new Database();
    $conn = $database->getConnection();
    
    logActivity($conn, $_SESSION['user_id'], 'LOGOUT', 'User logged out');
}

// Clear all session data
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page with message
header("Location: login.php?msg=loggedout");
exit();
?>
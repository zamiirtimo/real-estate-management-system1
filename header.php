<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real Estate Management System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap5.min.css">
    
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link id="dark-mode-css" rel="stylesheet" href="assets/css/dark-mode.css" disabled>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Page Content -->
        <div id="content">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-link">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <div class="navbar-brand ms-2">
                        <h5 class="mb-0">Real Estate Management</h5>
                    </div>
                    
                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                            <!-- Search -->
                            <li class="nav-item dropdown">
                                <a class="nav-link" href="#" id="searchDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-search"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 300px;">
                                    <form>
                                        <div class="input-group">
                                            <input type="text" class="form-control" placeholder="Search..." id="globalSearch">
                                            <button class="btn btn-primary" type="submit">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </li>
                            
                            <!-- Dark Mode Toggle -->
                            <li class="nav-item">
                                <button class="btn btn-link nav-link" id="darkModeToggle">
                                    <i class="fas fa-moon"></i>
                                </button>
                            </li>
                            
                            <!-- Notifications -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationDropdown" 
                                   role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-bell"></i>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount">
                                        0
                                    </span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end" id="notificationList" style="width: 350px;">
                                    <div class="dropdown-header d-flex justify-content-between align-items-center">
                                        <strong>Notifications</strong>
                                        <a href="#" class="text-primary">Mark all read</a>
                                    </div>
                                    <div class="dropdown-divider"></div>
                                    <div class="notification-items" style="max-height: 300px; overflow-y: auto;">
                                        <a class="dropdown-item" href="#">No notifications</a>
                                    </div>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item text-center" href="modules/notifications/all.php">
                                        View All Notifications
                                    </a>
                                </div>
                            </li>
                            
                            <!-- Settings -->
                            <li class="nav-item">
                                <a class="nav-link" href="modules/settings/index.php">
                                    <i class="fas fa-cog"></i>
                                </a>
                            </li>
                            
                            <!-- Admin Profile -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="profileDropdown" 
                                   role="button" data-bs-toggle="dropdown">
                                    <img src="assets/images/default-avatar.png" class="rounded-circle me-2" 
                                         width="35" height="35" alt="Profile">
                                    <span><?php echo $_SESSION['full_name'] ?? 'Admin'; ?></span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="modules/profile/index.php">
                                            <i class="fas fa-user fa-fw me-2"></i>My Profile
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="modules/profile/change-password.php">
                                            <i class="fas fa-key fa-fw me-2"></i>Change Password
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="modules/settings/index.php">
                                            <i class="fas fa-cog fa-fw me-2"></i>Settings
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item text-danger" href="logout.php">
                                            <i class="fas fa-sign-out-alt fa-fw me-2"></i>Logout
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
            
            <!-- Main Content -->
            <div class="main-content p-4">
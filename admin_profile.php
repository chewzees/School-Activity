<?php
session_start();
// Auto-logout after 5 minutes of inactivity
$timeout_duration = 300;
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: index.php?timeout=1");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Get admin info for sidebar
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND (role = 'admin' OR role = 'principal')");
$admin_info = $admin_query->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = clean_input($_POST['full_name']);

        $update_sql = "UPDATE users SET full_name = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $full_name, $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Profile updated successfully!";
            header("Location: profile.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "Error updating profile.";
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        $verify_sql = "SELECT password FROM users WHERE id = ?";
        $verify_stmt = $conn->prepare($verify_sql);
        $verify_stmt->bind_param("i", $user_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        $user_data = $verify_result->fetch_assoc();
        
        if ($new_password !== $confirm_password) {
            $_SESSION['error_msg'] = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $_SESSION['error_msg'] = "Password must be at least 6 characters long.";
        } elseif ($current_password !== $user_data['password']) {
            $_SESSION['error_msg'] = "Current password is incorrect.";
        } else {
            $password_sql = "UPDATE users SET password = ? WHERE id = ?";
            $password_stmt = $conn->prepare($password_sql);
            $password_stmt->bind_param("si", $new_password, $user_id);
            
            if ($password_stmt->execute()) {
                $_SESSION['success_msg'] = "Password updated successfully!";
                header("Location: profile.php");
                exit();
            } else {
                $_SESSION['error_msg'] = "Error updating password.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - e-RPH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0a0a0a;
            --primary-hover: #2a2a2a;
            --background-color: #fcfaf8;
        }

        /* Fade-in animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.8s ease-out forwards;
        }

        .fade-in-delay-1 {
            animation: fadeIn 0.8s ease-out 0.2s forwards;
            opacity: 0;
        }

        .fade-in-delay-2 {
            animation: fadeIn 0.8s ease-out 0.4s forwards;
            opacity: 0;
        }

        .fade-in-delay-3 {
            animation: fadeIn 0.8s ease-out 0.6s forwards;
            opacity: 0;
        }

        body {
            background-color: var(--background-color);
            font-family: "Syne", "Segoe UI", sans-serif;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background-color: #ffffff;
            position: fixed;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
            transform: none;
        }

        .sidebar.open {
            transform: translateX(0);
        }

        .sidebar-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background: var(--primary-hover);
            transform: scale(1.1);
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .logo-container {
            text-align: center;
            padding: 2rem 1rem;
            border-bottom: 1px solid #eee;
        }

        .logo-container img {
            width: 100px;
            height: auto;
            margin-bottom: 1rem;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .nav-menu {
            padding: 1rem;
        }

        .nav-link {
            color: #000;
            padding: 0.8rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: #000 !important;
            transform: translateX(5px);
        }

        .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 8px;
            color: #000;
        }
        
        /* Front Page Divider Styles */
        .front-page-divider {
            display: flex;
            align-items: center;
            margin: 0.8rem 0;
            padding: 0 0.3rem;
        }
        
        .divider-line {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, #0a0a0a, transparent);
            position: relative;
        }
        
        .divider-text {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 0 8px;
            color: #0a0a0a;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            background: linear-gradient(135deg, rgba(106, 17, 203, 0.1), rgba(37, 117, 252, 0.1));
            border-radius: 15px;
            border: 1px solid rgba(106, 17, 203, 0.2);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .divider-text:hover {
            background: linear-gradient(135deg, rgba(106, 17, 203, 0.15), rgba(37, 117, 252, 0.15));
            border-color: rgba(106, 17, 203, 0.4);
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(106, 17, 203, 0.2);
        }
        
        .divider-text i {
            font-size: 0.8rem;
            color: #0a0a0a;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            padding-top: 5rem;
            background-color: var(--background-color);
            transition: margin-left 0.3s ease-in-out;
        }

        .main-content.sidebar-open {
            margin-left: 280px;
        }

        .header {
            background-color: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .profile-header {
            background: var(--bg-elevated, #fcfaf8);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background-color: white;
            border-radius: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .profile-avatar i {
            font-size: 3rem;
            color: var(--primary-color);
        }

        .card {
            background-color: #ffffff;
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
        }

        .card-header {
            background-color: var(--primary-color) !important;
            color: white;
            padding: 0.8rem 1.2rem;
            font-weight: 500;
            font-size: 1rem;
            border-bottom: none;
        }

        .card-header i {
            color: white;
        }

        .card-body {
            padding: 1rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.6rem 1.5rem;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-1px);
        }

        .form-control {
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            border: 2px solid #eee;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(76, 175, 80, 0.25);
        }

        .table {
            margin-bottom: 0;
        }

        .table td, .table th {
            padding: 0.5rem;
            vertical-align: middle;
            border-bottom: 1px solid #eee;
        }

        .table tr:last-child td,
        .table tr:last-child th {
            border-bottom: none;
        }

        .badge {
            padding: 0.3rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 6px;
            font-weight: 500;
        }

        .alert {
            border-radius: 10px;
            padding: 1rem 1.5rem;
        }

        .form-label {
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .form-text {
            font-size: 0.8rem;
            margin-top: 0.2rem;
        }

        .mb-3 {
            margin-bottom: 0.8rem !important;
        }

        .btn {
            padding: 0.4rem 1rem;
            font-size: 0.9rem;
        }

        .profile-header {
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            margin-bottom: 0.8rem;
        }

        .profile-avatar i {
            font-size: 2rem;
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 180px;
            color: #333;
            display: flex;
            align-items: center;
        }

        .info-label i {
            width: 20px;
            margin-right: 8px;
        }

        .info-value {
            flex: 1;
        }

        .badge-admin {
            background-color: var(--primary-color);
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: normal;
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
       <!-- Sidebar -->
 <div class="sidebar" id="sidebar">
            <div class="logo-container">
                <img src="12345.png" alt="School Logo" class="img-fluid">
                <h4 class="mb-0"><?php echo ucfirst($admin_info['role']); ?></h4>
            </div>
            <ul class="nav-menu list-unstyled">
                <li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text">
                            <i class="fas fa-home"></i>
                            <span>Front Page</span>
                        </div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="dashboard_admin.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard_admin.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text">
                            <i class="fas fa-file-circle-plus"></i>
                            <span>ADD & CREATE REPORTS</span>
                        </div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="create_report.php" class="nav-link d-flex align-items-center">
                        <i class="fas fa-file-circle-plus"></i>
                        <span>Create Report</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports_list.php" class="nav-link d-flex align-items-center">
                        <i class="fas fa-file-alt"></i>
                        <span>View Reports</span>
                    </a>
                </li>
                <li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text">
                            <i class="fas fa-cogs"></i>
                            <span>MANAGEMENT</span>
                        </div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="manage_class.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_class.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-chalkboard"></i>
                        <span>Manage Class</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="manage_student.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_student.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-user-graduate"></i>
                        <span>Manage Students</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="manage_kokurikulum.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_kokurikulum.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-layer-group"></i>
                        <span>Manage Kokurikulum</span>
                    </a>
                </li>
                <li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text">
                            <i class="fas fa-user-plus"></i>
                            <span>ADD ADMIN & TEACHER</span>
                        </div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="manage_users.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-users"></i>
                        <span>Manage Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text">
                            <i class="fas fa-user"></i>
                            <span>OWN PROFILE</span>
                        </div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="admin_profile.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_profile.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-user-circle"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>LOG OUT</span>
                        </div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item mt-4">
                    <a href="logout.php" class="nav-link d-flex align-items-center text-danger">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="row">
                <!-- Account Information -->
                <div class="col-12 mb-4">
                    <div class="card fade-in">
                        <div class="card-header">
                            <i class="fas fa-info-circle me-2"></i>
                            Account Information
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-user"></i>
                                    Username:
                                </div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($user['username']); ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-id-card"></i>
                                    Full Name:
                                </div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-shield-alt"></i>
                                    Role:
                                </div>
                                <div class="info-value">
                                    <span class="badge-admin">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-calendar-alt"></i>
                                    Registration Date:
                                </div>
                                <div class="info-value">
                                    <?php echo date('F d, Y', strtotime($user['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile -->
                <div class="col-12 mb-4">
                    <div class="card fade-in-delay-1">
                        <div class="card-header">
                            <i class="fas fa-edit me-2"></i>
                            Edit Profile
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="username" class="form-label">
                                        <i class="fas fa-user me-2"></i>
                                        Username
                                    </label>
                                    <input type="text" class="form-control bg-light" id="username" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    <div class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Username cannot be changed
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">
                                        <i class="fas fa-id-card me-2"></i>
                                        Full Name
                                    </label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-lock me-2"></i>
                            Change Password
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">
                                        <i class="fas fa-key me-2"></i>
                                        Current Password
                                    </label>
                                    <input type="password" class="form-control" id="current_password" 
                                           name="current_password" required>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">
                                        <i class="fas fa-lock me-2"></i>
                                        New Password
                                    </label>
                                    <input type="password" class="form-control" id="new_password" 
                                           name="new_password" required>
                                    <div class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Password must be at least 6 characters long
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-lock me-2"></i>
                                        Confirm New Password
                                    </label>
                                    <input type="password" class="form-control" id="confirm_password" 
                                           name="confirm_password" required>
                                </div>
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    <i class="fas fa-key me-2"></i>
                                    Update Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const current = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-link').forEach(link => {
                if (link.getAttribute('href') === current) {
                    link.classList.add('active');
                }
            });
        });
    </script>
    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode">
  <i class="fas fa-moon icon-moon" aria-hidden="true"></i>
  <i class="fas fa-sun icon-sun" aria-hidden="true"></i>
</button>
<script src="assets/js/theme.js"></script>
</body>
</html> 
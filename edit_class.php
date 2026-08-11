<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND role = 'admin'");
$admin_info = $admin_query->fetch_assoc();

// Check if class ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_msg'] = "No class selected for editing.";
    header("Location: manage_class.php");
    exit();
}

$class_id = intval($_GET['id']);

// Get class information
$class_query = $conn->prepare("SELECT * FROM classes WHERE id = ?");
$class_query->bind_param("i", $class_id);
$class_query->execute();
$class_result = $class_query->get_result();

if ($class_result->num_rows === 0) {
    $_SESSION['error_msg'] = "Class not found.";
    header("Location: manage_class.php");
    exit();
}

$class_info = $class_result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_class'])) {
    $class_name = clean_input($_POST['class_name']);
    $grade = clean_input($_POST['grade']);
    
    // Check if class name already exists for this grade (excluding current class)
    $check_sql = "SELECT id FROM classes WHERE class_name = ? AND grade = ? AND id != ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ssi", $class_name, $grade, $class_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $_SESSION['error_msg'] = "Class name already exists for this grade.";
    } else {
        // Update class
        $update_sql = "UPDATE classes SET class_name = ?, grade = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssi", $class_name, $grade, $class_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Class updated successfully!";
            header("Location: manage_class.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "Error updating class: " . $conn->error;
        }
    }
}

// Remove duplicate clean_input function - it's already defined in db_connect.php
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Class - e-RPH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0a0a0a;
            --primary-hover: #2a2a2a;
            --background-color: #fcfaf8;
            --blue-color: #1976D2;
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
            color: #333;
            padding: 0.8rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
            transform: translateX(5px);
        }

        .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 8px;
        }

        .main-content {
            flex: 1;
            margin-left: 0;
            padding: 2rem;
            background-color: var(--background-color);
        }

        .page-title {
            margin-bottom: 0.5rem;
            color: #333;
        }

        .page-subtitle {
            color: #666;
            margin-bottom: 2rem;
        }

        .card {
            background-color: #ffffff;
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }

        .card-header {
            background-color: var(--blue-color) !important;
            color: white;
            padding: 1rem 1.5rem;
            font-weight: 500;
            border-bottom: none;
        }

        .card-body {
            padding: 1.5rem;
        }

        .required-field::after {
            content: "*";
            color: red;
            margin-left: 4px;
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="logo-container" style="text-align:center; padding:2rem 1rem; border-bottom:1px solid #eee;">
                <img src="12345.png" alt="School Logo" class="img-fluid" style="width:100px;">
                <h4 class="mb-0">Admin</h4>
            </div>
            <ul class="nav-menu list-unstyled" style="padding:1rem;">
                <li class="nav-item"><a href="dashboard_admin.php" class="nav-link d-flex align-items-center"><i class="fas fa-tachometer-alt" style="width:24px; text-align:center; margin-right:8px;"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="manage_class.php" class="nav-link d-flex align-items-center active"><i class="fas fa-chalkboard" style="width:24px; text-align:center; margin-right:8px;"></i><span>Manage Class</span></a></li>
                <li class="nav-item"><a href="manage_users.php" class="nav-link d-flex align-items-center"><i class="fas fa-users" style="width:24px; text-align:center; margin-right:8px;"></i><span>Manage Users</span></a></li>
                <li class="nav-item"><a href="manage_student.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-graduate" style="width:24px; text-align:center; margin-right:8px;"></i><span>Manage Students</span></a></li>
                <li class="nav-item"><a href="manage_kokurikulum.php" class="nav-link d-flex align-items-center"><i class="fas fa-layer-group" style="width:24px; text-align:center; margin-right:8px;"></i><span>Manage Kokurikulum</span></a></li>
                <li class="nav-item"><a href="create_report.php" class="nav-link d-flex align-items-center"><i class="fas fa-file-circle-plus" style="width:24px; text-align:center; margin-right:8px;"></i><span>Create Report</span></a></li>
                <li class="nav-item"><a href="reports_list.php" class="nav-link d-flex align-items-center"><i class="fas fa-file-alt" style="width:24px; text-align:center; margin-right:8px;"></i><span>View Reports</span></a></li>
                <li class="nav-item"><a href="admin_approve_reports.php" class="nav-link d-flex align-items-center"><i class="fas fa-check-circle" style="width:24px; text-align:center; margin-right:8px;"></i><span>Approve Reports</span></a></li>
                <li class="nav-item"><a href="admin_profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle" style="width:24px; text-align:center; margin-right:8px;"></i><span>Profile</span></a></li>
                <li class="nav-item mt-4"><a href="logout.php" class="nav-link d-flex align-items-center text-danger"><i class="fas fa-sign-out-alt" style="width:24px; text-align:center; margin-right:8px;"></i><span>Logout</span></a></li>
            </ul>
        </div>
        <div class="main-content" style="margin-left:280px;">
            <h1 class="page-title">Edit Class</h1>
            <p class="page-subtitle">Update class information</p>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php 
                    echo $_SESSION['error_msg'];
                    unset($_SESSION['error_msg']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Edit Class Form -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-edit me-2"></i>
                    Edit Class
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="grade" class="form-label required-field">Form</label>
                                <select class="form-select" id="grade" name="grade" required>
                                    <option value="Lower Form" <?php echo ($class_info['grade'] == 'Lower Form') ? 'selected' : ''; ?>>Lower Form</option>
                                    <option value="Upper Form" <?php echo ($class_info['grade'] == 'Upper Form') ? 'selected' : ''; ?>>Upper Form</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="class_name" class="form-label required-field">Class Name</label>
                                <input type="text" class="form-control" id="class_name" name="class_name" value="<?php echo htmlspecialchars($class_info['class_name']); ?>" required>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="manage_class.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" name="update_class" class="btn btn-primary">Update Class</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode">
  <i class="fas fa-moon icon-moon" aria-hidden="true"></i>
  <i class="fas fa-sun icon-sun" aria-hidden="true"></i>
</button>
<script src="assets/js/theme.js"></script>
</body>
</html> 
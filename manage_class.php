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

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND role = 'admin'");
$admin_info = $admin_query->fetch_assoc();

// Create classes table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_name VARCHAR(100) NOT NULL,
    grade VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($create_table_sql);

// Handle class addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_class'])) {
    $class_name = clean_input($_POST['class_name']);
    $grade = clean_input($_POST['grade']);
    
    // Check if class already exists
    $check_sql = "SELECT id FROM classes WHERE class_name = ? AND grade = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ss", $class_name, $grade);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $_SESSION['error_msg'] = "Class already exists for this grade.";
    } else {
        // Insert new class
        $insert_sql = "INSERT INTO classes (class_name, grade) VALUES (?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("ss", $class_name, $grade);
        
        if ($insert_stmt->execute()) {
            $_SESSION['success_msg'] = "Class added successfully!";
        } else {
            $_SESSION['error_msg'] = "Error adding class: " . $conn->error;
        }
    }
}

// Handle class deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $class_id = intval($_GET['id']);
    
    $delete_sql = "DELETE FROM classes WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $class_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success_msg'] = "Class deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting class: " . $conn->error;
    }
}

// Removed legacy delete_id handler that referenced non-existent class_list table

// Get all classes
$classes_sql = "SELECT * FROM classes ORDER BY grade, class_name";
$classes_result = $conn->query($classes_sql);
$classes = [];
while ($row = $classes_result->fetch_assoc()) {
    $classes[] = $row;
}

// Remove duplicate clean_input function - it's already defined in db_connect.php
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Management - e-RPH</title>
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
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-in { animation: fadeIn 0.8s ease-out forwards; }
        .fade-in-delay-1 { animation: fadeIn 0.8s ease-out 0.2s forwards; opacity: 0; }
        .fade-in-delay-2 { animation: fadeIn 0.8s ease-out 0.4s forwards; opacity: 0; }
        .fade-in-delay-3 { animation: fadeIn 0.8s ease-out 0.6s forwards; opacity: 0; }
        body { background-color: var(--background-color); font-family: "Syne", "Segoe UI", sans-serif; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background-color: #ffffff; position: fixed; height: 100vh; box-shadow: 2px 0 10px rgba(0,0,0,0.1); z-index: 1000; transform: none; }
        .sidebar.open { transform: translateX(0); }
        .logo-container { text-align: center; padding: 2rem 1rem; border-bottom: 1px solid #eee; }
        .logo-container img { width: 100px; height: auto; margin-bottom: 1rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .nav-menu { padding: 1rem; }
        .nav-link { color: #333; padding: 0.8rem 1rem; margin-bottom: 0.5rem; border-radius: 8px; transition: all 0.3s ease; display: flex; align-items: center; text-decoration: none; }
        .nav-link span { color: #333 !important; }
        .nav-link:hover, .nav-link.active { background-color: var(--primary-color); color: white !important; transform: translateX(5px); }
        .nav-link i { width: 24px; text-align: center; margin-right: 8px; color: inherit; }
        .front-page-divider { display: flex; align-items: center; margin: 0.8rem 0; padding: 0 0.3rem; }
        .divider-line { flex: 1; height: 1px; background: linear-gradient(90deg, transparent, #0a0a0a, transparent); position: relative; }
        .divider-text { display: flex; align-items: center; gap: 6px; padding: 0 8px; color: #0a0a0a; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.3px; background: linear-gradient(135deg, rgba(106, 17, 203, 0.1), rgba(37, 117, 252, 0.1)); border-radius: 15px; border: 1px solid rgba(106, 17, 203, 0.2); backdrop-filter: blur(10px); transition: all 0.3s ease; }
        .divider-text:hover { background: linear-gradient(135deg, rgba(106, 17, 203, 0.15), rgba(37, 117, 252, 0.15)); border-color: rgba(106, 17, 203, 0.4); transform: translateY(-1px); box-shadow: 0 3px 8px rgba(106, 17, 203, 0.2); }
        .divider-text i { font-size: 0.8rem; color: #0a0a0a; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.7; } }
        .main-content { flex: 1; margin-left: 280px; padding: 2rem; padding-top: 5rem; background-color: var(--background-color); transition: margin-left 0.3s ease-in-out; }
        .main-content.sidebar-open { margin-left: 280px; }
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
                        <div class="divider-text"><i class="fas fa-home"></i><span>Front Page</span></div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="dashboard_admin.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard_admin.php') ? ' active' : ''; ?> d-flex align-items-center"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                </li>
				<li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text"><i class="fas fa-file-circle-plus"></i><span>ADD & CREATE REPORTS</span></div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="create_report.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'create_report.php') ? ' active' : ''; ?> d-flex align-items-center"><i class="fas fa-file-circle-plus"></i><span>Create Report</span></a>
                </li>
                <li class="nav-item">
                    <a href="reports_list.php" class="nav-link d-flex align-items-center"><i class="fas fa-file-alt"></i><span>View Reports</span></a>
                </li>
				<li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text"><i class="fas fa-cogs"></i><span>MANAGEMENT</span></div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="manage_class.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_class.php') ? ' active' : ''; ?> d-flex align-items-center"><i class="fas fa-chalkboard"></i><span>Manage Class</span></a>
                </li>
                <li class="nav-item">
                    <a href="manage_student.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_student.php') ? ' active' : ''; ?> d-flex align-items-center"><i class="fas fa-user-graduate"></i><span>Manage Students</span></a>
                </li>
                <li class="nav-item">
                    <a href="manage_kokurikulum.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_kokurikulum.php') ? ' active' : ''; ?> d-flex align-items-center"><i class="fas fa-layer-group"></i><span>Manage Kokurikulum</span></a>
                </li>
				<li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text"><i class="fas fa-user-plus"></i><span>ADD ADMIN & TEACHER</span></div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="manage_users.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? ' active' : ''; ?> d-flex align-items-center"><i class="fas fa-users"></i><span>Manage Users</span></a>
                </li>
				<li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text"><i class="fas fa-user"></i><span>OWN PROFILE</span></div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="admin_profile.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_profile.php') ? ' active' : ''; ?> d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a>
                </li>
				<li class="nav-item">
                    <div class="front-page-divider">
                        <div class="divider-line"></div>
                        <div class="divider-text"><i class="fas fa-sign-out-alt"></i><span>LOG OUT</span></div>
                        <div class="divider-line"></div>
                    </div>
                </li>
                <li class="nav-item mt-4">
                    <a href="logout.php" class="nav-link d-flex align-items-center text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <h1 class="page-title fade-in">Class Management</h1>
            <p class="page-subtitle fade-in-delay-1">Manage form classes in the system</p>

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show fade-in-delay-1" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php 
                    echo $_SESSION['success_msg'];
                    unset($_SESSION['success_msg']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show fade-in-delay-1" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php 
                    echo $_SESSION['error_msg'];
                    unset($_SESSION['error_msg']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Add New Class -->
            <div class="card fade-in-delay-2">
                <div class="card-header bg-primary">
                    <i class="fas fa-plus me-2"></i>
                    Add New Class
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="grade" class="form-label required-field">Form</label>
                                <select class="form-select" id="grade" name="grade" required>
                                    <option value="Lower Form">Lower Form</option>
                                    <option value="Upper Form">Upper Form</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="class_name" class="form-label required-field">Class Name</label>
                                <input type="text" class="form-control" id="class_name" name="class_name" placeholder="Example: Lower Form Class 1" required>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" name="add_class" class="btn btn-primary">Add Class</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Class List -->
            <div class="card">
                <div class="card-header bg-primary">
                    <i class="fas fa-list me-2"></i>
                    Class List
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <!-- <th>ID</th> --> <!-- Remove this line -->
                                    <th>CLASS NAME</th>
                                    <th>FORM</th>
                                    <th>CREATED ON</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($classes) > 0): ?>
                                    <?php foreach ($classes as $class): ?>
                                        <tr>
                                            <!-- <td><?php echo $class['id']; ?></td> --> <!-- Remove this line -->
                                            <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                            <td><?php echo $class['grade']; ?></td>
                                            <td><?php echo date('Y-m-d H:i', strtotime($class['created_at'])); ?></td>
                                            <td>
                                                <a href="edit_class.php?id=<?php echo $class['id']; ?>" class="btn btn-link p-0 action-btn edit-btn">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="manage_class.php?action=delete&id=<?php echo $class['id']; ?>" class="btn btn-link p-0 action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this class?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No classes found</td> <!-- Change colspan to 4 -->
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
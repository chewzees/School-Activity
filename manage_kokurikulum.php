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

// Flash helpers
$success_msg = $_SESSION['flash_success'] ?? '';
$error_msg   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND role = 'admin'");
$admin_info = $admin_query->fetch_assoc();

// Create kokurikulum table if it doesn't exist
$create_koku_sql = "CREATE TABLE IF NOT EXISTS kokurikulum (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(255) NOT NULL,
	category VARCHAR(100) NOT NULL,
	level VARCHAR(50) NOT NULL DEFAULT 'School',
	teacher_id INT NULL,
	location VARCHAR(255) NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
)";
$conn->query($create_koku_sql);

// Check and add columns if they don't exist (for older deployments)
$check_columns_sql = "SHOW COLUMNS FROM kokurikulum LIKE 'level'";
$level_exists = $conn->query($check_columns_sql)->num_rows > 0;

if (!$level_exists) {
@$conn->query("ALTER TABLE kokurikulum ADD COLUMN level VARCHAR(50) NOT NULL DEFAULT 'School'");
}

$check_location_sql = "SHOW COLUMNS FROM kokurikulum LIKE 'location'";
$location_exists = $conn->query($check_location_sql)->num_rows > 0;

if (!$location_exists) {
@$conn->query("ALTER TABLE kokurikulum ADD COLUMN location VARCHAR(255) NULL");
}

// Fetch teachers for dropdown
$teachers = [];
$teachers_res = $conn->query("SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name ASC");
if ($teachers_res) {
	while ($row = $teachers_res->fetch_assoc()) {
		$teachers[] = $row;
	}
}

$edit_item = null;

// Normalize POST action (some browsers omit the clicked button name)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['add_koku']) && !isset($_POST['update_koku'])) {
	if (isset($_POST['item_id']) && $_POST['item_id'] !== '') {
		$_POST['update_koku'] = 1;
	} else {
		$_POST['add_koku'] = 1;
	}
}

// Add item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_koku'])) {
    $name = clean_input($_POST['name']);
    $category = clean_input($_POST['category']);
    $level = clean_input($_POST['level'] ?? 'School');
    $teacher_id = isset($_POST['teacher_id']) && $_POST['teacher_id'] !== '' ? intval($_POST['teacher_id']) : null;
    $location = clean_input($_POST['location'] ?? '');

    // Validate teacher exists (or null)
    if ($teacher_id !== null) {
        $chk = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'teacher'");
        $chk->bind_param("i", $teacher_id);
        $chk->execute();
        $hasTeacher = $chk->get_result()->num_rows > 0;
        if (!$hasTeacher) { $teacher_id = null; }
    }

    if (empty($name)) {
        $_SESSION['flash_error'] = "Activity title is required.";
    } elseif (empty($category)) {
        $_SESSION['flash_error'] = "Event type is required.";
    } elseif (empty($level)) {
        $_SESSION['flash_error'] = "Level is required.";
    } else {
        $dup_stmt = $conn->prepare("SELECT id FROM kokurikulum WHERE name = ? AND category = ? AND level = ?");
        $dup_stmt->bind_param("sss", $name, $category, $level);
		$dup_stmt->execute();
		$dup_res = $dup_stmt->get_result();
		if ($dup_res->num_rows > 0) {
            $_SESSION['flash_error'] = "This kokurikulum already exists for the selected level.";
        } else {
            if ($teacher_id === null) {
                $ins_stmt = $conn->prepare("INSERT INTO kokurikulum (name, category, level, location, teacher_id) VALUES (?, ?, ?, ?, NULL)");
                $ins_stmt->bind_param("ssss", $name, $category, $level, $location);
		} else {
            $ins_stmt = $conn->prepare("INSERT INTO kokurikulum (name, category, level, location, teacher_id) VALUES (?, ?, ?, ?, ?)");
            $ins_stmt->bind_param("ssssi", $name, $category, $level, $location, $teacher_id);
            }
			if ($ins_stmt->execute()) {
                $_SESSION['flash_success'] = "Kokurikulum added successfully!";
			} else {
                $_SESSION['flash_error'] = "Error adding kokurikulum: " . ($ins_stmt->error ?: $conn->error ?: 'unknown error');
			}
		}
	}
    header('Location: manage_kokurikulum.php');
    exit();
}

// Prepare edit
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
	$edit_id = intval($_GET['id']);
	$sel = $conn->prepare("SELECT * FROM kokurikulum WHERE id = ?");
	$sel->bind_param("i", $edit_id);
	$sel->execute();
	$res = $sel->get_result();
	if ($res->num_rows > 0) {
		$edit_item = $res->fetch_assoc();
	}
}

// Update item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_koku'])) {
    $item_id = intval($_POST['item_id']);
    $name = clean_input($_POST['name']);
    $category = clean_input($_POST['category']);
    $level = clean_input($_POST['level'] ?? 'School');
    $teacher_id = isset($_POST['teacher_id']) && $_POST['teacher_id'] !== '' ? intval($_POST['teacher_id']) : null;
    $location = clean_input($_POST['location'] ?? '');

    // Validate teacher exists (or null)
    if ($teacher_id !== null) {
        $chk = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'teacher'");
        $chk->bind_param("i", $teacher_id);
        $chk->execute();
        $hasTeacher = $chk->get_result()->num_rows > 0;
        if (!$hasTeacher) { $teacher_id = null; }
    }

    if (empty($name)) {
        $_SESSION['flash_error'] = "Activity title is required.";
    } elseif (empty($category)) {
        $_SESSION['flash_error'] = "Event type is required.";
    } elseif (empty($level)) {
        $_SESSION['flash_error'] = "Level is required.";
    } else {
        $dup_stmt = $conn->prepare("SELECT id FROM kokurikulum WHERE name = ? AND category = ? AND level = ? AND id != ?");
        $dup_stmt->bind_param("sssi", $name, $category, $level, $item_id);
		$dup_stmt->execute();
		$dup_res = $dup_stmt->get_result();
		if ($dup_res->num_rows > 0) {
            $_SESSION['flash_error'] = "Another kokurikulum with this name, type and level already exists.";
        } else {
            if ($teacher_id === null) {
                $upd_stmt = $conn->prepare("UPDATE kokurikulum SET name = ?, category = ?, level = ?, location = ?, teacher_id = NULL WHERE id = ?");
                $upd_stmt->bind_param("ssssi", $name, $category, $level, $location, $item_id);
		} else {
            $upd_stmt = $conn->prepare("UPDATE kokurikulum SET name = ?, category = ?, level = ?, location = ?, teacher_id = ? WHERE id = ?");
            $upd_stmt->bind_param("ssssii", $name, $category, $level, $location, $teacher_id, $item_id);
            }
			if ($upd_stmt->execute()) {
                $_SESSION['flash_success'] = "Kokurikulum updated successfully!";
			} else {
                $_SESSION['flash_error'] = "Error updating kokurikulum: " . $conn->error;
			}
		}
	}
    header('Location: manage_kokurikulum.php');
    exit();
}

// Delete item
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
	$del_id = intval($_GET['id']);
	$del = $conn->prepare("DELETE FROM kokurikulum WHERE id = ?");
	$del->bind_param("i", $del_id);
	if ($del->execute()) {
		$_SESSION['flash_success'] = "Kokurikulum deleted successfully!";
	} else {
		$_SESSION['flash_error'] = "Error deleting kokurikulum: " . $conn->error;
	}
	header('Location: manage_kokurikulum.php');
	exit();
}

// Optional: seed sample data when requested (admin utility)
if (isset($_GET['seed']) && $_GET['seed'] === '1') {
    $samples = [
        ['Robotics Club','Club','School','Lab 2', null],
        ['Basketball','Sport','Zone','Sports Complex', null],
        ['Red Crescent','Uniformed Body','State','Hall', null]
    ];
    $ins = $conn->prepare("INSERT INTO kokurikulum (name, category, level, location, teacher_id) VALUES (?,?,?,?,?)");
    foreach ($samples as $s) {
        [$n,$c,$l,$loc,$t] = $s;
        $tid = $t; // can be null
        $ins->bind_param("ssssi", $n,$c,$l,$loc,$tid);
        @$ins->execute();
    }
    header('Location: manage_kokurikulum.php');
    exit();
}

// List items
$items = [];
$list_sql = "SELECT k.*, u.full_name AS teacher_name FROM kokurikulum k LEFT JOIN users u ON k.teacher_id = u.id ORDER BY k.created_at DESC";
$list_res = $conn->query($list_sql);
if ($list_res instanceof mysqli_result) {
	while ($row = $list_res->fetch_assoc()) {
		$items[] = $row;
	}
} else {
	$error_msg = $error_msg ?: 'Unable to load kokurikulum list: ' . $conn->error;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Manage Kokurikulum - e-RPH</title>
    <!-- Bootstrap CSS -->
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css">
	<style>
        :root {
            --primary-color: #0a0a0a;
            --primary-hover: #2a2a2a;
            --background-color: #fcfaf8;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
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
            color: #333 !important;
            padding: 0.8rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .nav-link span {
            color: #333 !important;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
            transform: translateX(5px);
        }

        .nav-link:hover span, .nav-link.active span {
            color: white !important;
        }

        .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 8px;
            color: inherit;
        }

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
            background: transparent;
            border: none;
            color: var(--text-muted, #9a948c);
            border-radius: 15px;
            border: 1px solid rgba(106, 17, 203, 0.2);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .divider-text:hover {
            background: transparent;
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

        .page-title {
            margin-bottom: 0.5rem;
            color: var(--text, #0a0a0a);
            background: transparent;
            padding: 0;
            border-radius: 0;
            font-family: "Cormorant Garamond", Georgia, serif;
            font-weight: 500;
            font-size: 2.4rem;
            letter-spacing: -0.03em;
            box-shadow: none;
        }

        .page-subtitle {
            color: #9a948c;
            margin-bottom: 2rem;
        }

        .card {
            background-color: var(--bg-elevated, #ffffff);
            border: 1px solid var(--border, #e6e0d8);
            border-radius: 0;
            box-shadow: none;
            margin-bottom: 1.5rem;
            transition: border-color 0.2s ease;
        }

        .card:hover {
            transform: none;
            border-color: var(--border-strong, #0a0a0a);
        }

        .card-header {
            background: var(--bg-elevated, #ffffff) !important;
            color: var(--text, #0a0a0a);
            padding: 1rem 1.5rem;
            font-weight: 600;
            border-bottom: 1px solid var(--border, #e6e0d8);
            border-radius: 0 !important;
        }

        .card-header.bg-warning {
            background: linear-gradient(135deg, var(--warning-color), #e0a800) !important;
        }

        .card-body {
            padding: 1.5rem;
        }

        .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            transition: border-color 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(106, 17, 203, 0.25);
        }

        .required-field::after {
            content: '*';
            color: var(--danger-color);
            margin-left: 4px;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #495057;
            padding: 1rem 0.75rem;
        }

        .table td {
            padding: 1rem 0.75rem;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: background-color 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(106, 17, 203, 0.05);
        }

        .action-btn {
            margin: 0.25rem;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            transform: scale(1.05);
        }

        .level-badge {
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .level-school { background-color: #e3f2fd; color: #1976d2; }
        .level-zone { background-color: #f3e5f5; color: #7b1fa2; }
        .level-state { background-color: #e8f5e8; color: #388e3c; }
        .level-national { background-color: #fff3e0; color: #f57c00; }
        .level-international { background-color: #fce4ec; color: #c2185b; }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .dashboard-container {
                position: relative;
            }

            .card-body {
                padding: 1rem;
            }

            .card-header {
                padding: 1rem;
            }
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
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 fade-in">
                <div>
                    <h2 class="mb-1">Kokurikulum Management</h2>
                    <p class="text-muted mb-0">Manage clubs, sports, and uniformed bodies</p>
                </div>
                <a href="dashboard_admin.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>

            <!-- Success/Error Messages -->
			<?php if ($success_msg): ?>
				<div class="alert alert-success alert-dismissible fade show fade-in-delay-1" role="alert">
					<i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
				</div>
			<?php endif; ?>
			<?php if ($error_msg): ?>
				<div class="alert alert-danger alert-dismissible fade show fade-in-delay-1" role="alert">
					<i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
				</div>
			<?php endif; ?>

            <!-- Add/Edit Form -->
			<div class="card fade-in-delay-2">
                <div class="card-header <?php echo $edit_item ? 'bg-warning' : ''; ?>">
                    <i class="fas fa-<?php echo $edit_item ? 'edit' : 'plus'; ?> me-2"></i>
					<?php echo $edit_item ? 'Edit Kokurikulum' : 'Add New Kokurikulum'; ?>
				</div>
				<div class="card-body">
                    <form method="POST" action="" id="kokurikulumForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required-field" for="name">Activity Title</label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       value="<?php echo $edit_item ? htmlspecialchars($edit_item['name']) : ''; ?>"
                                       placeholder="Enter activity title">
							</div>
                            <div class="col-md-6">
                                <label class="form-label required-field" for="category">Event Type</label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="">Select Event Type</option>
                                    <option value="Club" <?php echo ($edit_item && $edit_item['category'] == 'Club') ? 'selected' : ''; ?>>Club</option>
                                    <option value="Sport" <?php echo ($edit_item && $edit_item['category'] == 'Sport') ? 'selected' : ''; ?>>Sport</option>
                                    <option value="Uniformed Body" <?php echo ($edit_item && $edit_item['category'] == 'Uniformed Body') ? 'selected' : ''; ?>>Uniformed Body</option>
								</select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required-field" for="level">Level</label>
                                <?php $lvl = $edit_item ? ($edit_item['level'] ?? 'School') : ($_POST['level'] ?? 'School'); ?>
                                <select class="form-select" id="level" name="level" required>
                                    <option value="School" <?php echo ($lvl == 'School') ? 'selected' : ''; ?>>School</option>
                                    <option value="Zone" <?php echo ($lvl == 'Zone') ? 'selected' : ''; ?>>Zone</option>
                                    <option value="State" <?php echo ($lvl == 'State') ? 'selected' : ''; ?>>State</option>
                                    <option value="National" <?php echo ($lvl == 'National') ? 'selected' : ''; ?>>National</option>
                                    <option value="International" <?php echo ($lvl == 'International') ? 'selected' : ''; ?>>International</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="teacher_id">Teacher-in-charge</label>
                                <select class="form-select" id="teacher_id" name="teacher_id">
                                    <option value="">Select Teacher (Optional)</option>
                                    <?php foreach ($teachers as $t): ?>
                                        <option value="<?php echo $t['id']; ?>" 
                                                <?php echo ($edit_item && (int)$edit_item['teacher_id'] === (int)$t['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($t['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="location">Location</label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       value="<?php echo $edit_item ? htmlspecialchars($edit_item['location'] ?? '') : ''; ?>" 
                                       placeholder="e.g., School Hall, Sports Complex, etc.">
                            </div>
						</div>
                        <div class="text-end mt-3">
							<?php if ($edit_item): ?>
								<input type="hidden" name="item_id" value="<?php echo $edit_item['id']; ?>">
                                <button type="submit" class="btn btn-warning" name="update_koku">
                                    <i class="fas fa-save me-2"></i>Update Kokurikulum
                                </button>
                                <a href="manage_kokurikulum.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
							<?php else: ?>
                                <button type="submit" class="btn btn-primary" name="add_koku" id="submitBtn">
                                    <i class="fas fa-plus me-2"></i>Add Kokurikulum
                                </button>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</div>

            <!-- Kokurikulum List -->
			<div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-list me-2"></i>Kokurikulum List
                        </div>
                        <span class="badge bg-primary"><?php echo count($items); ?> items</span>
                    </div>
				</div>
				<div class="card-body p-0">
					<div class="table-responsive">
                        <table class="table table-hover mb-0">
							<thead>
                                <tr>
                                    <th>#</th>
                                    <th>Activity Title</th>
                                    <th>Event Type</th>
                                    <th>Level</th>
                                    <th>Location</th>
                                    <th>Teacher-in-charge</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
							</thead>
							<tbody>
                                <?php if (empty($items)): ?>
                                    <tr>
                                        <td colspan="8" class="empty-state">
                                            <i class="fas fa-layer-group"></i>
                                            <h5>No kokurikulum found</h5>
                                            <p>Start by adding a new kokurikulum activity above.</p>
                                        </td>
                                    </tr>
								<?php else: ?>
                                    <?php foreach ($items as $index => $it): ?>
                                        <tr class="fade-in">
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($it['name']); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($it['category']); ?></span>
                                            </td>
                                            <td>
                                                <span class="level-badge level-<?php echo strtolower($it['level'] ?? 'school'); ?>">
                                                    <?php echo htmlspecialchars($it['level'] ?? 'School'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo !empty($it['location']) ? htmlspecialchars($it['location']) : '<em class="text-muted">Not specified</em>'; ?>
                                            </td>
                                            <td>
                                                <?php echo $it['teacher_name'] ? htmlspecialchars($it['teacher_name']) : '<em class="text-muted">Unassigned</em>'; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y', strtotime($it['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a class="btn btn-sm btn-outline-warning action-btn" 
                                                       href="?action=edit&id=<?php echo $it['id']; ?>" 
                                                       title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a class="btn btn-sm btn-outline-danger action-btn" 
                                                       href="?action=delete&id=<?php echo $it['id']; ?>" 
                                                       onclick="return confirm('Are you sure you want to delete this kokurikulum? This action cannot be undone.');"
                                                       title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
											</td>
										</tr>
									<?php endforeach; ?>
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
    // Add loading state to form submission
    document.getElementById('kokurikulumForm').addEventListener('submit', function() {
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Adding...';
            submitBtn.disabled = true;
        }
    });

    // Add smooth scrolling and better UX
        document.addEventListener('DOMContentLoaded', function() {
        // Add tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        });
    </script>
	<button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode">
  <i class="fas fa-moon icon-moon" aria-hidden="true"></i>
  <i class="fas fa-sun icon-sun" aria-hidden="true"></i>
</button>
<script src="assets/js/theme.js"></script>
</body>
</html>



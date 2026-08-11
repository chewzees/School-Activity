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

// Create students table if it doesn't exist
$create_students_sql = "CREATE TABLE IF NOT EXISTS students (
	id INT PRIMARY KEY AUTO_INCREMENT,
	student_number VARCHAR(50) NOT NULL UNIQUE,
	full_name VARCHAR(150) NOT NULL,
	gender ENUM('Male','Female') DEFAULT 'Male',
	race VARCHAR(50) DEFAULT 'Malay',
	religion VARCHAR(50) DEFAULT 'Islam',
	class_id INT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
)";
$conn->query($create_students_sql);

// Columns 'race' and 'religion' should be added manually to the database if missing.
// Remove the ALTER TABLE statement to avoid SQL errors.

// Fetch classes for dropdown
$classes = [];
$classes_result = $conn->query("SELECT * FROM classes ORDER BY grade, class_name");
if ($classes_result) {
	while ($row = $classes_result->fetch_assoc()) {
		$classes[] = $row;
	}
}

$success_msg = $error_msg = '';
$edit_student = null;

// Add student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
	$student_number = clean_input($_POST['student_number']);
	$full_name = clean_input($_POST['full_name']);
	$gender = isset($_POST['gender']) ? clean_input($_POST['gender']) : 'Male';
	$race = isset($_POST['race']) ? clean_input($_POST['race']) : 'Malay';
	$religion = isset($_POST['religion']) ? clean_input($_POST['religion']) : 'Islam';
	$class_id = isset($_POST['class_id']) && $_POST['class_id'] !== '' ? intval($_POST['class_id']) : null;

	if (empty($student_number) || empty($full_name)) {
		$error_msg = "Student number and full name are required.";
	} elseif ($class_id === null) {
		$error_msg = "Please select a class.";
	} else {
		$check_sql = "SELECT id FROM students WHERE student_number = ?";
		$check_stmt = $conn->prepare($check_sql);
		$check_stmt->bind_param("s", $student_number);
		$check_stmt->execute();
		$check_res = $check_stmt->get_result();
		if ($check_res->num_rows > 0) {
			$error_msg = "Student number already exists.";
		} else {
			$insert_sql = "INSERT INTO students (student_number, full_name, gender, race, religion, class_id) VALUES (?, ?, ?, ?, ?, ?)";
			$insert_stmt = $conn->prepare($insert_sql);
			$insert_stmt->bind_param("sssssi", $student_number, $full_name, $gender, $race, $religion, $class_id);
			if ($insert_stmt->execute()) {
				$success_msg = "Student added successfully!";
			} else {
				$error_msg = "Error adding student: " . $conn->error;
			}
		}
	}
}

// Prepare edit data
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
	$edit_id = intval($_GET['id']);
	$edit_stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
	$edit_stmt->bind_param("i", $edit_id);
	$edit_stmt->execute();
	$edit_res = $edit_stmt->get_result();
	if ($edit_res->num_rows > 0) {
		$edit_student = $edit_res->fetch_assoc();
	}
}

// Update student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
	$student_id = intval($_POST['student_id']);
	$student_number = clean_input($_POST['student_number']);
	$full_name = clean_input($_POST['full_name']);
	$gender = isset($_POST['gender']) ? clean_input($_POST['gender']) : 'Male';
	$race = isset($_POST['race']) ? clean_input($_POST['race']) : 'Malay';
	$religion = isset($_POST['religion']) ? clean_input($_POST['religion']) : 'Islam';
	$class_id = isset($_POST['class_id']) && $_POST['class_id'] !== '' ? intval($_POST['class_id']) : null;

	if (empty($student_number) || empty($full_name)) {
		$error_msg = "Student number and full name are required.";
	} elseif ($class_id === null) {
		$error_msg = "Please select a class.";
	} else {
		$check_sql = "SELECT id FROM students WHERE student_number = ? AND id != ?";
		$check_stmt = $conn->prepare($check_sql);
		$check_stmt->bind_param("si", $student_number, $student_id);
		$check_stmt->execute();
		$check_res = $check_stmt->get_result();
		if ($check_res->num_rows > 0) {
			$error_msg = "Another student with this number already exists.";
		} else {
			$update_sql = "UPDATE students SET student_number = ?, full_name = ?, gender = ?, race = ?, religion = ?, class_id = ? WHERE id = ?";
			$update_stmt = $conn->prepare($update_sql);
			$update_stmt->bind_param("sssssii", $student_number, $full_name, $gender, $race, $religion, $class_id, $student_id);
			if ($update_stmt->execute()) {
				$success_msg = "Student updated successfully!";
				$edit_student = null;
			} else {
				$error_msg = "Error updating student: " . $conn->error;
			}
		}
	}
}

// Delete student
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
	$delete_id = intval($_GET['id']);
	$delete_stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
	$delete_stmt->bind_param("i", $delete_id);
	if ($delete_stmt->execute()) {
		$success_msg = "Student deleted successfully!";
	} else {
		$error_msg = "Error deleting student: " . $conn->error;
	}
}

// Fetch students list
$students = [];
$students_sql = "SELECT s.*, c.class_name, c.grade FROM students s LEFT JOIN classes c ON s.class_id = c.id ORDER BY s.created_at DESC";
$students_res = $conn->query($students_sql);
if ($students_res) {
	while ($row = $students_res->fetch_assoc()) {
		$students[] = $row;
	}
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Manage Students - e-RPH</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
		.page-title { margin-bottom: 0.5rem; color: white; background: #0a0a0a; padding: 1rem 1.5rem; border-radius: 10px; font-weight: 600; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
		.page-subtitle { color: #666; margin-bottom: 2rem; }
		.card { background-color: #ffffff; border: none; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
		.card-header { background-color: #0a0a0a !important; color: white; padding: 1rem 1.5rem; font-weight: 500; border-bottom: none; }
		.required-field::after { content: "*"; color: #dc3545; margin-left: 4px; }
		.table th { background-color: #f9f9f9; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px; }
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
                    <a href="create_report.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'create_report.php') ? ' active' : ''; ?> d-flex align-items-center">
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
			<h1 class="page-title fade-in">Student Management</h1>
			<p class="page-subtitle fade-in-delay-1">Manage student information in the system</p>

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

			<!-- Add/Edit Student -->
			<div class="card fade-in-delay-2">
				<div class="card-header <?php echo $edit_student ? 'bg-warning' : 'bg-primary'; ?>">
					<i class="fas fa-user-plus me-2"></i>
					<?php echo $edit_student ? 'Edit Student' : 'Add New Student'; ?>
				</div>
				<div class="card-body">
					<form method="POST" action="">
						<div class="row">
							<div class="col-md-3 mb-3">
								<label for="student_number" class="form-label required-field">Student No.</label>
								<input type="text" class="form-control" id="student_number" name="student_number" required value="<?php echo $edit_student ? htmlspecialchars($edit_student['student_number']) : ''; ?>">
							</div>
							<div class="col-md-3 mb-3">
								<label for="full_name" class="form-label required-field">Full Name</label>
								<input type="text" class="form-control" id="full_name" name="full_name" required value="<?php echo $edit_student ? htmlspecialchars($edit_student['full_name']) : ''; ?>">
							</div>
							<div class="col-md-2 mb-3">
								<label for="gender" class="form-label">Gender</label>
								<select class="form-select" id="gender" name="gender">
									<option value="Male" <?php echo ($edit_student && $edit_student['gender']==='Male') ? 'selected' : ''; ?>>Male</option>
									<option value="Female" <?php echo ($edit_student && $edit_student['gender']==='Female') ? 'selected' : ''; ?>>Female</option>
								</select>
							</div>
							<div class="col-md-2 mb-3">
								<label for="race" class="form-label">Race</label>
								<select class="form-select" id="race" name="race">
									<option value="Malay" <?php echo ($edit_student && $edit_student['race']==='Malay') ? 'selected' : ''; ?>>Malay</option>
									<option value="Chinese" <?php echo ($edit_student && $edit_student['race']==='Chinese') ? 'selected' : ''; ?>>Chinese</option>
									<option value="Indian" <?php echo ($edit_student && $edit_student['race']==='Indian') ? 'selected' : ''; ?>>Indian</option>
									<option value="Other" <?php echo ($edit_student && $edit_student['race']==='Other') ? 'selected' : ''; ?>>Other</option>
								</select>
							</div>
							<div class="col-md-2 mb-3">
								<label for="religion" class="form-label">Religion</label>
								<select class="form-select" id="religion" name="religion">
									<option value="Islam" <?php echo ($edit_student && $edit_student['religion']==='Islam') ? 'selected' : ''; ?>>Islam</option>
									<option value="Buddha" <?php echo ($edit_student && $edit_student['religion']==='Buddha') ? 'selected' : ''; ?>>Buddha</option>
									<option value="Christian" <?php echo ($edit_student && $edit_student['religion']==='Christian') ? 'selected' : ''; ?>>Christian</option>
									<option value="Hindu" <?php echo ($edit_student && $edit_student['religion']==='Hindu') ? 'selected' : ''; ?>>Hindu</option>
									<option value="Other" <?php echo ($edit_student && $edit_student['religion']==='Other') ? 'selected' : ''; ?>>Other</option>
								</select>
							</div>
						</div>
						<div class="row">
							<div class="col-md-4 mb-3">
								<label for="class_id" class="form-label">Class</label>
								<select class="form-select" id="class_id" name="class_id" required>
									<option value="" disabled <?php echo (!$edit_student || !$edit_student['class_id']) ? 'selected' : ''; ?>>Select Class</option>
									<?php foreach ($classes as $class): ?>
										<option value="<?php echo $class['id']; ?>" <?php echo ($edit_student && (int)$edit_student['class_id'] === (int)$class['id']) ? 'selected' : ''; ?>>
											<?php echo htmlspecialchars($class['class_name']); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div class="text-end">
							<?php if ($edit_student): ?>
								<input type="hidden" name="student_id" value="<?php echo $edit_student['id']; ?>">
								<button type="submit" name="update_student" class="btn btn-warning">Update Student</button>
								<a href="manage_student.php" class="btn btn-secondary">Cancel</a>
							<?php else: ?>
								<button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</div>

			<!-- Student List -->
			<div class="card">
				<div class="card-header bg-primary">
					<i class="fas fa-list me-2"></i>
					Student List
				</div>
				<div class="card-body p-0">
					<div class="table-responsive">
						<table class="table table-hover table-bordered">
							<thead>
								<tr>
									<th>ID</th>
									<th>STUDENT NO.</th>
									<th>FULL NAME</th>
									<th>GENDER</th>
									<th>RACE</th>
									<th>RELIGION</th>
									<th>CLASS</th>
									<th>CREATED ON</th>
									<th>ACTIONS</th>
								</tr>
							</thead>
							<tbody>
								<?php if (empty($students)): ?>
									<tr><td colspan="9" class="text-center py-4">No students found</td></tr>
								<?php else: ?>
									<?php foreach ($students as $student): ?>
										<tr>
											<td><?php echo $student['id']; ?></td>
											<td><?php echo htmlspecialchars($student['student_number']); ?></td>
											<td><?php echo htmlspecialchars($student['full_name']); ?></td>
											<td><?php echo htmlspecialchars($student['gender']); ?></td>
											<td><?php echo htmlspecialchars($student['race'] ?? 'Malay'); ?></td>
											<td><?php echo htmlspecialchars($student['religion'] ?? 'Islam'); ?></td>
											<td><?php echo $student['class_name'] ? htmlspecialchars($student['class_name']) : 'Unassigned'; ?></td>
											<td><?php echo $student['created_at']; ?></td>
											<td>
												<a href="?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-warning">
													<i class="fas fa-edit"></i> Edit
												</a>
												<a href="?action=delete&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this student?');">
													<i class="fas fa-trash"></i> Delete
												</a>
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



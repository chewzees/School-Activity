<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
	header("Location: index.php");
	exit();
}

$conn->query("CREATE TABLE IF NOT EXISTS reports (
	id INT PRIMARY KEY AUTO_INCREMENT,
	title VARCHAR(255) NOT NULL,
	event_type VARCHAR(100) NOT NULL,
	activity_date DATE NOT NULL,
	end_date DATE NOT NULL,
	location VARCHAR(255) NOT NULL,
	organization VARCHAR(100) NOT NULL,
	other_organizer VARCHAR(255) NULL,
	level VARCHAR(50) NOT NULL,
	achievement VARCHAR(100) NULL,
	other_achievement VARCHAR(255) NULL,
	teacher VARCHAR(150) NOT NULL,
	primary_objective TEXT NULL,
	secondary_objective TEXT NULL,
	main_activities TEXT NULL,
	additional_activities TEXT NULL,
	special_highlights TEXT NULL,
	improvement_needed TEXT NULL,
	next_steps TEXT NULL,
	status ENUM('pending','approved') DEFAULT 'pending',
	created_by ENUM('admin','teacher') NOT NULL,
	approved_by VARCHAR(150) NULL,
	approved_at DATETIME NULL,
	author_id INT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Restrict to admin and principal only
if ($role !== 'admin' && $role !== 'principal') {
	header("Location: reports_list.php");
	exit();
}

// Get admin/principal info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND (role = 'admin' OR role = 'principal')");
$admin_info = $admin_query->fetch_assoc();

// Filters
$q = trim($_GET['q'] ?? '');
$event_type = trim($_GET['event_type'] ?? '');
$status = trim($_GET['status'] ?? '');
$user_filter = trim($_GET['user_filter'] ?? '');

$where = [];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = "(`title` LIKE ? OR `location` LIKE ? OR `organization` LIKE ?)";
	$params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $types .= 'sss';
}
if ($event_type !== '') {
    $where[] = "`event_type` = ?"; $params[] = $event_type; $types .= 's';
}
if ($status !== '') {
    $where[] = "`status` = ?"; $params[] = $status; $types .= 's';
}
if ($user_filter !== '') {
    $where[] = "`author_id` = ?"; $params[] = $user_filter; $types .= 'i';
}

// Access control: admin and principal see all reports
// No additional restrictions needed for admin/principal

$sql = "SELECT `id`, `title`, `event_type`, `activity_date`, `end_date`, `location`, `status`, `teacher`, `created_at`, `rejection_reason`
        FROM `reports`";
if (!empty($where)) {
	$sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Query prepare failed: ' . $conn->error);
}
if ($types !== '') {
	$stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get all users for filter dropdown
$users_sql = "SELECT id, username, full_name FROM users WHERE role = 'teacher' ORDER BY full_name";
$users_result = $conn->query($users_sql);
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin List</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
	<style>
		body { background-color: #f5f5f5; font-family: "Syne", "Segoe UI", sans-serif; }
		.dashboard-container { display:flex; min-height:100vh; }
		.sidebar { width:280px; background:#fff; position:fixed; height:100vh; box-shadow:2px 0 10px rgba(0,0,0,0.1); z-index:1000; overflow-y:auto; }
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
		.nav-menu { padding:1rem; }
		.nav-link { color:#000 !important; padding:0.8rem 1rem; margin-bottom:0.5rem; border-radius:8px; transition:all 0.3s ease; display:flex; align-items:center; }
		.nav-link span { color:#000 !important; }
		.nav-link i { width:24px; text-align:center; margin-right:8px; color:#000 !important; }
		.nav-link:hover, .nav-link.active { background:#0a0a0a; color:#000 !important; transform: translateX(5px); }
		.main-content { flex:1; margin-left:280px; padding:2rem; padding-top:2rem; }
		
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
                            <i class="fas fa-home"></i>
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
                            <i class="fas fa-home"></i>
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
                            <i class="fas fa-home"></i>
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
                            <i class="fas fa-home"></i>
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
                            <i class="fas fa-home"></i>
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

	<div class="main-content">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h3 class="mb-0">All Reports</h3>
		</div>

	<form class="card p-3 mb-3" method="get">
		<div class="row g-2">
			<div class="col-md-4">
				<input class="form-control" type="text" name="q" placeholder="Search title, location, organization" value="<?php echo htmlspecialchars($q); ?>">
			</div>
			<div class="col-md-2">
				<input class="form-control" type="text" name="event_type" placeholder="Event Type" value="<?php echo htmlspecialchars($event_type); ?>">
			</div>
			<div class="col-md-2">
				<select class="form-select" name="status">
					<option value="">Any Status</option>
					<option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option>
					<option value="approved" <?php echo $status==='approved'?'selected':''; ?>>Approved</option>
					<option value="rejected" <?php echo $status==='rejected'?'selected':''; ?>>Rejected</option>
				</select>
			</div>
			<div class="col-md-2">
				<select class="form-select" name="user_filter">
					<option value="">All Users</option>
					<?php foreach ($users as $user): ?>
						<option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
							<?php echo htmlspecialchars($user['full_name']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-2 text-end">
				<button class="btn btn-primary w-100" type="submit">Filter</button>
			</div>
		</div>
	</form>

	<div class="card">
		<div class="card-body p-0">
			<div class="table-responsive">
				<table class="table table-striped mb-0">
					<thead>
						<tr>
							<th>#</th>
							<th>Activity Title</th>
							<th>Event Type</th>
							<th>Date</th>
							<th>Location</th>
							<th>Status</th>
							<th>Teacher-in-charge</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
						<tr><td colspan="8" class="text-center py-4">No reports found</td></tr>
						<?php else: ?>
							<?php foreach ($reports as $i => $r): ?>
							<tr>
								<td><?php echo $i + 1; ?></td>
								<td><?php echo htmlspecialchars($r['title']); ?></td>
								<td><?php echo htmlspecialchars($r['event_type']); ?></td>
								<td><?php echo htmlspecialchars($r['activity_date']); ?><?php if ($r['end_date'] && $r['end_date'] !== $r['activity_date']) echo ' - ' . htmlspecialchars($r['end_date']); ?></td>
								<td><?php echo htmlspecialchars($r['location']); ?></td>
								<td>
									<span class="badge bg-<?php 
										echo $r['status']==='approved'?'success':($r['status']==='rejected'?'danger':'warning'); 
									?> text-dark">
										<?php echo htmlspecialchars(ucfirst($r['status'])); ?>
									</span>
									<?php if ($r['status'] === 'rejected' && !empty($r['rejection_reason'])): ?>
										<br><small class="text-danger"><?php echo htmlspecialchars($r['rejection_reason']); ?></small>
									<?php endif; ?>
								</td>
								<td><?php echo htmlspecialchars($r['teacher']); ?></td>
								<td>
									<a class="btn btn-sm btn-primary" href="view_report.php?id=<?php echo $r['id']; ?>">View</a>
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
<script>
document.addEventListener('DOMContentLoaded', function() {
	const current = window.location.pathname.split('/').pop();
	document.querySelectorAll('.nav-link').forEach(link => {
		if (link.getAttribute('href') === current || (current === 'admin_list.php' && link.getAttribute('href') === 'reports_list.php')) {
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


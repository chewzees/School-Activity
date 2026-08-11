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

// Redirect admins and principals to the admin list page
if ($role === 'admin' || $role === 'principal') {
	header("Location: admin_list.php");
	exit();
}

// Filters
$q = trim($_GET['q'] ?? '');
$event_type = trim($_GET['event_type'] ?? '');
$status = trim($_GET['status'] ?? '');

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

// Access control: admin sees all, teacher only own
if ($role !== 'admin') {
    $where[] = "`author_id` = ?"; $params[] = $user_id; $types .= 'i';
}

$sql = "SELECT `id`, `title`, `event_type`, `activity_date`, `end_date`, `location`, `organization`, `status`, `teacher`, `created_at`, `rejection_reason`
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
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - e-RPH</title>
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
            overflow-y: auto;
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

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-2px);
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #495057;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .status-pending {
            background-color: var(--warning-color);
            color: #212529;
        }

        .status-approved {
            background-color: var(--success-color);
            color: white;
        }

        .status-rejected {
            background-color: var(--danger-color);
            color: white;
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

        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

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
        }

        /* Loading spinner */
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="dashboard-container">
    <div class="sidebar">
        <div class="logo-container">
            <img src="12345.png" alt="School Logo" class="img-fluid">
            <h4 class="mb-0">Teacher</h4>
        </div>
        <ul class="nav-menu list-unstyled">
            <li class="nav-item">
                <a href="dashboard_user.php" class="nav-link d-flex align-items-center">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="create_report_teacher.php" class="nav-link d-flex align-items-center">
                    <i class="fas fa-file-circle-plus"></i>
                    <span>Create Activity Report</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="reports_list.php" class="nav-link d-flex align-items-center active">
                    <i class="fas fa-file-alt"></i>
                    <span>My Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="profile.php" class="nav-link d-flex align-items-center">
                    <i class="fas fa-user-circle"></i>
                    <span>Profile</span>
                </a>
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
        <div class="container-fluid px-0">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 fade-in">
                <div>
                    <h2 class="mb-1">My Reports</h2>
                    <p class="text-muted mb-0">Manage and view your activity reports</p>
                </div>
                <a href="dashboard_user.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
	</div>

            <!-- Search and Filter Form -->
            <div class="card mb-4 fade-in-delay-1">
                <div class="card-body">
                    <form method="get" id="searchForm">
                        <div class="row g-3">
			<div class="col-md-5">
                                <label for="search" class="form-label">Search Reports</label>
                                <input class="form-control" type="text" id="search" name="q" 
                                       placeholder="Search by title, location, or organization" 
                                       value="<?php echo htmlspecialchars($q); ?>">
			</div>
			<div class="col-md-3">
                                <label for="eventType" class="form-label">Event Type</label>
                                <input class="form-control" type="text" id="eventType" name="event_type" 
                                       placeholder="Filter by event type" 
                                       value="<?php echo htmlspecialchars($event_type); ?>">
			</div>
			<div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
					<option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option>
					<option value="approved" <?php echo $status==='approved'?'selected':''; ?>>Approved</option>
					<option value="rejected" <?php echo $status==='rejected'?'selected':''; ?>>Rejected</option>
				</select>
			</div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button class="btn btn-primary w-100" type="submit" id="filterBtn">
                                    <i class="fas fa-search me-2"></i>Filter
                                </button>
			</div>
		</div>
	</form>
                </div>
            </div>

            <!-- Results Table -->
            <div class="card fade-in-delay-2">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Reports List</h5>
                        <span class="badge bg-primary"><?php echo count($reports); ?> reports found</span>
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
							<th>Date</th>
							<th>Location</th>
							<th>Status</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
                                <tr>
                                    <td colspan="7" class="empty-state">
                                        <i class="fas fa-file-alt"></i>
                                        <h5>No reports found</h5>
                                        <p>Try adjusting your search criteria or create a new report.</p>
                                        <a href="create_report_teacher.php" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>Create New Report
                                        </a>
                                    </td>
                                </tr>
						<?php else: ?>
							<?php foreach ($reports as $i => $r): ?>
                                    <tr class="fade-in">
								<td><?php echo $i + 1; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($r['title']); ?></strong>
                                            <?php if ($r['organization']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($r['organization']); ?></small>
                                            <?php endif; ?>
                                        </td>
								<td><?php echo htmlspecialchars($r['event_type']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($r['activity_date']); ?>
                                            <?php if ($r['end_date'] && $r['end_date'] !== $r['activity_date']): ?>
                                                <br><small class="text-muted">to <?php echo htmlspecialchars($r['end_date']); ?></small>
                                            <?php endif; ?>
                                        </td>
								<td><?php echo htmlspecialchars($r['location']); ?></td>
								<td>
                                            <span class="status-badge status-<?php echo $r['status']; ?>">
                                                <i class="fas fa-<?php echo $r['status'] === 'approved' ? 'check' : ($r['status'] === 'rejected' ? 'times' : 'clock'); ?> me-1"></i>
                                                <?php echo ucfirst($r['status']); ?>
									</span>
								</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="view_report.php?id=<?php echo $r['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" 
                                                   title="View Report">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($r['status'] === 'pending'): ?>
                                                <a href="create_report_teacher.php?edit=<?php echo $r['id']; ?>" 
                                                   class="btn btn-sm btn-outline-warning" 
                                                   title="Edit Report">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php endif; ?>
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
</div>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Add loading state to form submission
document.getElementById('searchForm').addEventListener('submit', function() {
    const filterBtn = document.getElementById('filterBtn');
    filterBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
    filterBtn.disabled = true;
});

// Add smooth scrolling and better UX
document.addEventListener('DOMContentLoaded', function() {
    // Add tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Add confirmation for actions
    const actionButtons = document.querySelectorAll('.btn-outline-warning');
    actionButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to edit this report?')) {
                e.preventDefault();
            }
        });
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


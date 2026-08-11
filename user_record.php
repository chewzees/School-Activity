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

// Check if user is logged in and is teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: index.php");
    exit();
}

// Get teacher info
$teacher_id = $_SESSION['user_id'];
$teacher_query = $conn->query("SELECT * FROM users WHERE id = $teacher_id AND role = 'teacher'");
$teacher_info = $teacher_query->fetch_assoc();

// Fetch unique classes and subjects for filter dropdowns (only for this teacher's records)
$class_options = [];
$subject_options = [];
$class_sql = "SELECT DISTINCT class_name FROM teaching_records WHERE teacher_id = ? ORDER BY class_name ASC";
$class_stmt = $conn->prepare($class_sql);
$class_stmt->bind_param('i', $teacher_id);
$class_stmt->execute();
$class_result = $class_stmt->get_result();
while ($row = $class_result->fetch_assoc()) {
    $class_options[] = $row['class_name'];
}
$subject_sql = "SELECT DISTINCT subject FROM teaching_records WHERE teacher_id = ? ORDER BY subject ASC";
$subject_stmt = $conn->prepare($subject_sql);
$subject_stmt->bind_param('i', $teacher_id);
$subject_stmt->execute();
$subject_result = $subject_stmt->get_result();
while ($row = $subject_result->fetch_assoc()) {
    $subject_options[] = $row['subject'];
}

// Handle filters
$class_filter = isset($_GET['class']) ? $_GET['class'] : '';
$subject_filter = isset($_GET['subject']) ? $_GET['subject'] : '';
$week_filter = isset($_GET['week']) ? $_GET['week'] : '';
$start_date_filter = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date_filter = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$search_filter = isset($_GET['search']) ? $_GET['search'] : '';

// Build SQL query for records (only for this teacher)
$sql = "SELECT * FROM teaching_records WHERE teacher_id = ?";
$params = [$teacher_id];
$types = 'i';
if ($class_filter && $class_filter !== 'All Classes') {
    $sql .= " AND class_name = ?";
    $params[] = $class_filter;
    $types .= 's';
}
if ($subject_filter && $subject_filter !== 'All Subjects') {
    $sql .= " AND subject = ?";
    $params[] = $subject_filter;
    $types .= 's';
}
if ($week_filter && $week_filter !== 'All Weeks') {
    $sql .= " AND week = ?";
    $params[] = $week_filter;
    $types .= 's';
}
if ($start_date_filter) {
    $sql .= " AND date >= ?";
    $params[] = $start_date_filter;
    $types .= 's';
}
if ($end_date_filter) {
    $sql .= " AND date <= ?";
    $params[] = $end_date_filter;
    $types .= 's';
}
if ($search_filter) {
    $sql .= " AND (topic LIKE ? OR textbook LIKE ? OR chapter LIKE ? OR notes LIKE ? OR week LIKE ?)";
    for ($i = 0; $i < 5; $i++) {
        $params[] = "%$search_filter%";
        $types .= 's';
    }
}
$sql .= " ORDER BY date DESC, start_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$records = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Teaching Records - e-RPH</title>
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
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-2px);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important;
            color: white;
            padding: 1rem 1.5rem;
            font-weight: 600;
            border-bottom: none;
            border-radius: 15px 15px 0 0 !important;
        }

        .card-body {
            padding: 1.5rem;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: none;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-title {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: var(--success-color);
        }

        .chart-container {
            height: 300px;
            margin-bottom: 2rem;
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
            color: var(--primary-color);
            text-decoration: none;
            transition: all 0.3s ease;
            padding: 0.5rem;
            border-radius: 6px;
        }

        .action-btn:hover {
            background-color: var(--primary-color);
            color: white;
            transform: scale(1.1);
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

            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-container">
                <img src="12345.png" alt="School Logo" class="img-fluid">
                <h4 class="mb-0"><?php echo ucfirst($teacher_info['role']); ?></h4>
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
                    <a href="reports_list.php" class="nav-link d-flex align-items-center">
                        <i class="fas fa-file-alt"></i>
                        <span>My Reports</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="user_record.php" class="nav-link d-flex align-items-center active">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Teaching Records</span>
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

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 fade-in">
                <div>
                    <h2 class="mb-1">My Teaching Records</h2>
                    <p class="text-muted mb-0">Manage and view your teaching sessions</p>
                </div>
                <a href="dashboard_user.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>

            <!-- Filter Form -->
            <div class="card mb-4 fade-in-delay-1">
                <div class="card-header">
                    <i class="fas fa-filter me-2"></i>Filter Records
                </div>
                <div class="card-body">
                    <form class="row g-3 align-items-end" method="GET" id="filterForm">
                        <div class="col-md-2">
                            <label class="form-label">Class:</label>
                            <select class="form-select" name="class">
                                <option value="">All Classes</option>
                                <?php foreach ($class_options as $class): ?>
                                    <option value="<?php echo htmlspecialchars($class); ?>" <?php if ($class_filter == $class) echo 'selected'; ?>><?php echo htmlspecialchars($class); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Subject:</label>
                            <select class="form-select" name="subject">
                                <option value="">All Subjects</option>
                                <?php foreach ($subject_options as $subject): ?>
                                    <option value="<?php echo htmlspecialchars($subject); ?>" <?php if ($subject_filter == $subject) echo 'selected'; ?>><?php echo htmlspecialchars($subject); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Week:</label>
                            <select class="form-select" name="week">
                                <option value="">All Weeks</option>
                                <option value="1st Week" <?php if ($week_filter == '1st Week') echo 'selected'; ?>>1st Week</option>
                                <option value="2nd Week" <?php if ($week_filter == '2nd Week') echo 'selected'; ?>>2nd Week</option>
                                <option value="3rd Week" <?php if ($week_filter == '3rd Week') echo 'selected'; ?>>3rd Week</option>
                                <option value="4th Week" <?php if ($week_filter == '4th Week') echo 'selected'; ?>>4th Week</option>
                                <option value="5th Week" <?php if ($week_filter == '5th Week') echo 'selected'; ?>>5th Week</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Start Date:</label>
                            <input type="date" class="form-control" name="start_date" value="<?php echo htmlspecialchars($start_date_filter); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">End Date:</label>
                            <input type="date" class="form-control" name="end_date" value="<?php echo htmlspecialchars($end_date_filter); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Search:</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Search topics..." value="<?php echo htmlspecialchars($search_filter); ?>">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>
                        </div>
                        <div class="col-md-12 d-flex justify-content-between align-items-center mt-3">
                            <button type="submit" class="btn btn-primary" id="filterBtn">
                                <i class="fas fa-filter me-2"></i>Apply Filters
                            </button>
                            <a href="user_record.php" class="btn btn-outline-secondary">
                                <i class="fas fa-sync-alt me-2"></i>Reset Filters
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Records Table -->
            <div class="card fade-in-delay-2">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-chalkboard-teacher me-2"></i>Teaching Records
                        </div>
                        <span class="badge bg-primary"><?php echo $records->num_rows; ?> records found</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date/Time</th>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th>Textbook/Chapter</th>
                                    <th>Topic</th>
                                    <th>Week</th>
                                    <th>Teacher</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($records->num_rows > 0): ?>
                                <?php while ($row = $records->fetch_assoc()): ?>
                                <tr class="fade-in">
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['date']); ?></strong><br>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo htmlspecialchars(substr($row['start_time'],0,5)); ?> - <?php echo htmlspecialchars(substr($row['end_time'],0,5)); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($row['class_name']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['textbook']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($row['chapter']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['topic']); ?></strong>
                                        <?php if (!empty($row['notes'])): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($row['notes']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($row['week']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($teacher_info['full_name']); ?></td>
                                    <td>
                                        <a href="view_record.php?id=<?php echo $row['id']; ?>" 
                                           class="action-btn" 
                                           title="View Record">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <i class="fas fa-chalkboard-teacher"></i>
                                        <h5>No teaching records found</h5>
                                        <p>Try adjusting your search criteria or create a new teaching record.</p>
                                    </td>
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
    // Add loading state to form submission
    document.getElementById('filterForm').addEventListener('submit', function() {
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
    });
    </script>
    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode">
  <i class="fas fa-moon icon-moon" aria-hidden="true"></i>
  <i class="fas fa-sun icon-sun" aria-hidden="true"></i>
</button>
<script src="assets/js/theme.js"></script>
</body>
</html> 
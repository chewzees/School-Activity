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

// Fetch unique classes and subjects for filter dropdowns
$class_options = [];
$subject_options = [];
$class_sql = "SELECT DISTINCT class_name FROM teaching_records ORDER BY class_name ASC";
$class_result = $conn->query($class_sql);
while ($row = $class_result->fetch_assoc()) {
    $class_options[] = $row['class_name'];
}
$subject_sql = "SELECT DISTINCT subject FROM teaching_records ORDER BY subject ASC";
$subject_result = $conn->query($subject_sql);
while ($row = $subject_result->fetch_assoc()) {
    $subject_options[] = $row['subject'];
}
// Fetch all teachers for filter dropdown
$teacher_options = [];
$teacher_sql = "SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name ASC";
$teacher_result = $conn->query($teacher_sql);
while ($row = $teacher_result->fetch_assoc()) {
    $teacher_options[] = $row;
}

// Handle filters
$class_filter = isset($_GET['class']) ? $_GET['class'] : '';
$subject_filter = isset($_GET['subject']) ? $_GET['subject'] : '';
$week_filter = isset($_GET['week']) ? $_GET['week'] : '';
$start_date_filter = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date_filter = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$search_filter = isset($_GET['search']) ? $_GET['search'] : '';
$teacher_filter = isset($_GET['teacher_id']) ? $_GET['teacher_id'] : '';

// Build SQL query for records
$sql = "SELECT tr.*, u.full_name AS teacher_name FROM teaching_records tr LEFT JOIN users u ON tr.teacher_id = u.id WHERE 1=1";
$params = [];
if ($class_filter && $class_filter !== 'All Classes') {
    $sql .= " AND tr.class_name = ?";
    $params[] = $class_filter;
}
if ($subject_filter && $subject_filter !== 'All Subjects') {
    $sql .= " AND tr.subject = ?";
    $params[] = $subject_filter;
}
if ($week_filter && $week_filter !== 'All Weeks') {
    $sql .= " AND tr.week = ?";
    $params[] = $week_filter;
}
if ($start_date_filter) {
    $sql .= " AND tr.date >= ?";
    $params[] = $start_date_filter;
}
if ($end_date_filter) {
    $sql .= " AND tr.date <= ?";
    $params[] = $end_date_filter;
}
if ($search_filter) {
    $sql .= " AND (tr.topic LIKE ? OR tr.textbook LIKE ? OR tr.chapter LIKE ? OR tr.notes LIKE ? OR tr.week LIKE ?)";
    $params[] = "%$search_filter%";
    $params[] = "%$search_filter%";
    $params[] = "%$search_filter%";
    $params[] = "%$search_filter%";
    $params[] = "%$search_filter%";
}
if ($teacher_filter && $teacher_filter !== 'All Teachers') {
    $sql .= " AND tr.teacher_id = ?";
    $params[] = $teacher_filter;
}
$sql .= " ORDER BY tr.date DESC, tr.start_time DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$records = $stmt->get_result();

// Placeholder data for teaching records
$total_records = 125;
$total_teachers = 8;
$total_classes = 12;
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teaching Records - e-RPH</title>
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
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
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
            padding-top: 5rem;
            background-color: var(--background-color);
            transition: margin-left 0.3s ease-in-out;
        }

        .main-content.sidebar-open {
            margin-left: 280px;
        }

        .page-title {
            margin-bottom: 0.5rem;
            color: white;
            background: #0a0a0a;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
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
            background-color: var(--primary-color) !important;
            color: white;
            padding: 1rem 1.5rem;
            font-weight: 500;
            border-bottom: none;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            border: 1px solid #eee;
        }

        .stat-title {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #4CAF50;
        }

        .chart-container {
            height: 300px;
            margin-bottom: 2rem;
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
                    <a href="dashboard_admin.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard_admin.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="manage_users.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-users"></i>
                        <span>Manage Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="admin_profile.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_profile.php') ? ' active' : ''; ?> d-flex align-items-center">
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
        <div class="main-content" id="mainContent">
            <h1 class="page-title fade-in">Teaching Records</h1>

            <!-- Filter Form -->
            <div class="card mb-4 fade-in-delay-1">
                <div class="card-body">
                    <form class="row g-3 align-items-end" method="GET">
                        <div class="col-md-2">
                            <label class="form-label">Class:</label>
                            <select class="form-select" name="class">
                                <option>All Classes</option>
                                <?php foreach ($class_options as $class): ?>
                                    <option value="<?php echo htmlspecialchars($class); ?>" <?php if ($class_filter == $class) echo 'selected'; ?>><?php echo htmlspecialchars($class); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Subject:</label>
                            <select class="form-select" name="subject">
                                <option>All Subjects</option>
                                <?php foreach ($subject_options as $subject): ?>
                                    <option value="<?php echo htmlspecialchars($subject); ?>" <?php if ($subject_filter == $subject) echo 'selected'; ?>><?php echo htmlspecialchars($subject); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Week:</label>
                            <select class="form-select" name="week">
                                <option>All Weeks</option>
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
                                <input type="text" class="form-control" name="search" placeholder="Search topics, ..." value="<?php echo htmlspecialchars($search_filter); ?>">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Teacher:</label>
                            <select class="form-select" name="teacher_id">
                                <option>All Teachers</option>
                                <?php foreach ($teacher_options as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>" <?php if ($teacher_filter == $teacher['id']) echo 'selected'; ?>><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1 d-grid">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-2"></i>Filter</button>
                        </div>
                        <div class="col-md-12 text-end mt-2">
                            <a href="teach_records.php" class="btn btn-secondary"><i class="fas fa-sync-alt me-2"></i>Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Records Table -->
            <div class="card">
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>DATE/TIME</th>
                                <th>CLASS</th>
                                <th>SUBJECT</th>
                                <th>TEXTBOOK/CHAPTER</th>
                                <th>TOPIC</th>
                                <th>WEEK</th>
                                <th>TEACHER</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($records->num_rows > 0): ?>
                            <?php while ($row = $records->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?><br><span><?php echo htmlspecialchars(substr($row['start_time'],0,5)); ?> - <?php echo htmlspecialchars(substr($row['end_time'],0,5)); ?></span></td>
                                <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                <td><?php echo htmlspecialchars($row['textbook']); ?><br><?php echo htmlspecialchars($row['chapter']); ?></td>
                                <td><?php echo htmlspecialchars($row['topic']); ?><br><span class="text-muted small"><?php echo htmlspecialchars($row['notes']); ?></span></td>
                                <td><?php echo htmlspecialchars($row['week']); ?></td>
                                <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                <td>
                                    <a href="view_record.php?id=<?php echo $row['id']; ?>" class="text-primary me-2" title="View"><i class="fas fa-eye"></i></a>
                                    <a href="#" class="text-danger" title="Delete"><i class="fas fa-trash-alt"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="text-center text-muted">No teaching records found.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar hover functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const mainContent = document.getElementById('mainContent');
            let sidebarTimeout;

            // Show sidebar
            function showSidebar() {
                sidebar.classList.add('open');
                sidebarOverlay.classList.add('active');
                mainContent.classList.add('sidebar-open');
            }
            
            // Hide sidebar
            function hideSidebar() {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('active');
                mainContent.classList.remove('sidebar-open');
            }

            // Create a trigger area on the left side
            const triggerArea = document.createElement('div');
            triggerArea.style.cssText = `
                position: fixed;
                left: 0;
                top: 0;
                width: 20px;
                height: 100vh;
                z-index: 999;
                background: transparent;
            `;
            document.body.appendChild(triggerArea);
            
            // Show sidebar on mouse enter trigger area
            triggerArea.addEventListener('mouseenter', function() {
                clearTimeout(sidebarTimeout);
                showSidebar();
            });
            
            // Hide sidebar on mouse leave trigger area
            triggerArea.addEventListener('mouseleave', function() {
                sidebarTimeout = setTimeout(hideSidebar, 300);
            });
            
            // Keep sidebar open when hovering over it
            sidebar.addEventListener('mouseenter', function() {
                clearTimeout(sidebarTimeout);
            });
            
            sidebar.addEventListener('mouseleave', function() {
                sidebarTimeout = setTimeout(hideSidebar, 300);
            });

            // Add active class to current nav item
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === 'teach_records.php') {
                    link.classList.add('active');
                }
            });

            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    hideSidebar();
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
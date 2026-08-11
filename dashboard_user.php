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

// Get user info
$user_id = $_SESSION['user_id'];
$user_query = $conn->query("SELECT * FROM users WHERE id = $user_id AND role = 'teacher'");
$user_info = $user_query->fetch_assoc();

// Get total classes (placeholder - replace with actual query)
$total_classes = 2; // Example value

// Get total subjects (placeholder - replace with actual query)
$total_subjects = 4; // Example value

// Get total hours (placeholder - replace with actual query)
$total_hours = 12; // Example value
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard — Kokuri.</title>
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
            margin-left: 280px;
            padding: 2rem;
            background-color: var(--background-color);
        }

        .header {
            background-color: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text {
            font-size: 24px;
            color: #333;
        }

        .user-controls {
            display: flex;
            gap: 10px;
        }

        .user-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            text-decoration: none;
        }

        .logout-btn {
            background-color: #4CAF50;
            color: white;
        }

        .logout-btn:hover {
            background-color: #45a049;
        }

        /* Dashboard Stats */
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

        /* Class Schedule Section */
        .schedule-section, .recent-activity {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            border: 1px solid #eee;
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 18px;
            margin-bottom: 20px;
            color: #333;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
        }

        .schedule-table th, .schedule-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .schedule-table th {
            background-color: #f9f9f9;
            font-weight: 600;
            color: #333;
        }

        .schedule-table tr:last-child td {
            border-bottom: none;
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
            color: #333;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: normal;
            color: white;
        }

        .badge-success {
            background-color: #4CAF50;
        }

        .badge-primary {
            background-color: #2196F3;
        }

        .badge-warning {
            background-color: #FFC107;
            color: #333;
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
 <!-- Sidebar -->
 <div class="sidebar">
            <div class="logo-container">
                <img src="12345.png" alt="School Logo" class="img-fluid">
                <div class="brand-lockup">
                    <div class="logo-wordmark">Kokuri<span>.</span></div>
                    <div class="role-label"><?php echo htmlspecialchars(ucfirst($user_info['role'])); ?></div>
                </div>
            </div>
            <ul class="nav-menu list-unstyled">
            <li class="nav-item">
                    <a href="dashboard_user.php" class="nav-link d-flex align-items-center">
                        <i class="fas fa-book"></i>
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
                    <a href="profile.php" class="nav-link d-flex align-items-center">
                        <i class="fas fa-user-circle"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="user_manual.php" class="nav-link d-flex align-items-center" target="_blank">
                        <i class="fas fa-book-open"></i>
                        <span>User Manual</span>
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
            <div class="header">
                <div class="welcome-text">
                    Welcome back, <em><?php echo htmlspecialchars($user_info['full_name']); ?></em>
                </div>
                <div class="user-controls">
                    <a href="logout.php" class="user-btn logout-btn">Logout</a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-title">My Classes</div>
                    <div class="stat-value"><?php echo $total_classes; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-title">My Subjects</div>
                    <div class="stat-value"><?php echo $total_subjects; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-title">Total Hours</div>
                    <div class="stat-value"><?php echo $total_hours; ?></div>
                </div>
            </div>

            <!-- Class Schedule -->
            <div class="schedule-section">
                <h3 class="section-title">Today's Schedule</h3>
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>08:00 - 09:30</td>
                            <td>Class 10A</td>
                            <td>Mathematics</td>
                            <td><span class="badge badge-success">Completed</span></td>
                        </tr>
                        <tr>
                            <td>10:00 - 11:30</td>
                            <td>Class 11B</td>
                            <td>Physics</td>
                            <td><span class="badge badge-primary">Current</span></td>
                        </tr>
                        <tr>
                            <td>13:00 - 14:30</td>
                            <td>Class 12C</td>
                            <td>Chemistry</td>
                            <td><span class="badge badge-warning">Upcoming</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Recent Activity -->
            <div class="recent-activity">
                <h3 class="section-title">Recent Activity</h3>
                <ul class="activity-list">
                    <li class="activity-item">Lesson plan for Class 10A submitted</li>
                    <li class="activity-item">Attendance for Class 11B recorded</li>
                    <li class="activity-item">New teaching material uploaded for Chemistry</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add active class to current nav item
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === 'dashboard_user.php') {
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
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

// Get all subjects for dropdown
$subjects = [];
$subjects_sql = "SELECT * FROM subjects ORDER BY name ASC";
$subjects_result = $conn->query($subjects_sql);
while ($row = $subjects_result->fetch_assoc()) {
    $subjects[] = $row;
}

// Handle add chapter
$success_msg = $error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_chapter'])) {
    $subject_id = intval($_POST['subject_id']);
    $textbook = clean_input($_POST['textbook']);
    $chapter_number = clean_input($_POST['chapter_number']);
    $chapter_title = clean_input($_POST['chapter_title']);
    if (empty($subject_id) || empty($textbook) || empty($chapter_number) || empty($chapter_title)) {
        $error_msg = "All fields are required.";
    } else {
        $insert_sql = "INSERT INTO chapters (subject_id, textbook, chapter_number, chapter_title) VALUES (?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        if (!$insert_stmt) {
            die("Prepare failed (insert chapter): " . $conn->error);
        }
        $insert_stmt->bind_param("isss", $subject_id, $textbook, $chapter_number, $chapter_title);
        if ($insert_stmt->execute()) {
            $success_msg = "Chapter added successfully!";
        } else {
            $error_msg = "Error adding chapter: " . $conn->error;
        }
    }
}

// Handle delete chapter
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $chapter_id = intval($_GET['id']);
    $delete_sql = "DELETE FROM chapters WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    if (!$delete_stmt) {
        die("Prepare failed (delete chapter): " . $conn->error);
    }
    $delete_stmt->bind_param("i", $chapter_id);
    if ($delete_stmt->execute()) {
        $success_msg = "Chapter deleted successfully!";
    } else {
        $error_msg = "Error deleting chapter: " . $conn->error;
    }
}

// Get all chapters
$chapters = [];
$chapters_sql = "SELECT c.*, s.name AS subject_name FROM chapters c LEFT JOIN subjects s ON c.subject_id = s.id ORDER BY c.created_at DESC";
$chapters_result = $conn->query($chapters_sql);
while ($row = $chapters_result->fetch_assoc()) {
    $chapters[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Chapter - e-RPH</title>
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
        .card-header.bg-primary, .card-header.bg-primary h5 {
            background-color: #4CAF50 !important;
            color: #fff !important;
        }
        .required-field:after {
            content: '*';
            color: red;
            margin-left: 2px;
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
                    <a href="manage_class.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_class.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-chalkboard"></i>
                        <span>Manage Class</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="manage_users.php" class="nav-link<?php echo (basename($_SERVER['PHP_SELF']) == 'manage_users.php') ? ' active' : ''; ?> d-flex align-items-center">
                        <i class="fas fa-users"></i>
                        <span>Manage Users</span>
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
            <h1 class="page-title fade-in">Chapter Management</h1>
            <p class="mb-4 fade-in-delay-1">Manage chapter information for all textbooks in the system</p>

            <!-- Add New Chapter -->
            <div class="card mb-4 fade-in-delay-2">
                <div class="card-header bg-primary">
                    <h5 class="mb-0">Add New Chapter</h5>
                </div>
                <div class="card-body">
                    <?php if ($success_msg): ?>
                        <div class="alert alert-success"> <?php echo $success_msg; ?> </div>
                    <?php endif; ?>
                    <?php if ($error_msg): ?>
                        <div class="alert alert-danger"> <?php echo $error_msg; ?> </div>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label for="subject_id" class="form-label required-field">Subject</label>
                                <select class="form-select" id="subject_id" name="subject_id" required>
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label for="textbook" class="form-label required-field">Textbook</label>
                                <input type="text" class="form-control" id="textbook" name="textbook" placeholder="Select Textbook" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="chapter_number" class="form-label required-field">Chapter Number</label>
                                <input type="text" class="form-control" id="chapter_number" name="chapter_number" placeholder="Example: Chapter 1 or Unit 1" required>
                            </div>
                            <div class="col-md-6">
                                <label for="chapter_title" class="form-label required-field">Chapter Title</label>
                                <input type="text" class="form-control" id="chapter_title" name="chapter_title" placeholder="Example: Introduction to Numbers" required>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" name="add_chapter" class="btn btn-primary">Add Chapter</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Chapter List -->
            <div class="card">
                <div class="card-header bg-primary">
                    <h5 class="mb-0">Chapter List</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>SUBJECT</th>
                                    <th>TEXTBOOK</th>
                                    <th>CHAPTER NUMBER</th>
                                    <th>CHAPTER TITLE</th>
                                    <th>CREATED ON</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($chapters)): ?>
                                    <tr><td colspan="7" class="text-center">No chapters found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($chapters as $chapter): ?>
                                        <tr>
                                            <td><?php echo $chapter['id']; ?></td>
                                            <td><?php echo htmlspecialchars($chapter['subject_name']); ?></td>
                                            <td><?php echo htmlspecialchars($chapter['textbook']); ?></td>
                                            <td><?php echo htmlspecialchars($chapter['chapter_number']); ?></td>
                                            <td><?php echo htmlspecialchars($chapter['chapter_title']); ?></td>
                                            <td><?php echo $chapter['created_at']; ?></td>
                                            <td>
                                                <a href="?action=delete&id=<?php echo $chapter['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this chapter?');">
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
                if (link.getAttribute('href') === 'manage_chapter.php') {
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

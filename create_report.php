<?php
if (session_status() === PHP_SESSION_NONE) {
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
}
// Admin-only access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}
require 'db_connect.php';

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND role = 'admin'");
$admin_info = $admin_query->fetch_assoc();

// Fetch kokurikulum list and teachers for selection
$kokurikulum_list = [];
$koku_res = $conn->query("SELECT k.id, k.name, k.category, k.level, k.location, u.full_name AS teacher_name FROM kokurikulum k LEFT JOIN users u ON u.id = k.teacher_id ORDER BY k.name");
if ($koku_res) {
    while ($row = $koku_res->fetch_assoc()) { $kokurikulum_list[] = $row; }
}

$teacher_list = [];
$t_res = $conn->query("SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name");
if ($t_res) { while ($row = $t_res->fetch_assoc()) { $teacher_list[] = $row; } }

// Initialize variables
$errors = [];
$success = false;

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Basic Info
    $title = $_POST['title'] ?? '';
    $event_type = $_POST['event_type'] ?? '';
    $activity_date = $_POST['activity_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $location = $_POST['location'] ?? '';
    $organization = $_POST['organization'] ?? '';
    $other_organizer = $_POST['other_organizer'] ?? '';
    $level = $_POST['level'] ?? '';
    $achievement = $_POST['achievement'] ?? '';
    $other_achievement = $_POST['other_achievement'] ?? '';
    $teacher = $_POST['teacher'] ?? '';
    
    // Participant Info
    $total_participants = $_POST['total_participants'] ?? 0;
    $malay_m = $_POST['malay_m'] ?? 0;
    $malay_f = $_POST['malay_f'] ?? 0;
    $chinese_m = $_POST['chinese_m'] ?? 0;
    $chinese_f = $_POST['chinese_f'] ?? 0;
    $indian_m = $_POST['indian_m'] ?? 0;
    $indian_f = $_POST['indian_f'] ?? 0;
    $other_m = $_POST['other_m'] ?? 0;
    $other_f = $_POST['other_f'] ?? 0;
    
    // Activity Details
    $objective = $_POST['objective'] ?? '';
    $activities_conducted = $_POST['activities_conducted'] ?? '';
    $improvement_followup = $_POST['improvement_followup'] ?? '';
    
    // Validate required fields
    if (empty($title)) {
        $errors[] = "Activity Title is required";
    }
    if (empty($activity_date)) {
        $errors[] = "Start Date is required";
    }
    if (empty($end_date)) {
        $errors[] = "End Date is required";
    }
    if (!empty($activity_date) && !empty($end_date) && $activity_date > $end_date) {
        $errors[] = "End Date must be after or equal to Start Date";
    }
    if (empty($location)) {
        $errors[] = "Location is required";
    }
    if (empty($teacher)) {
        $errors[] = "Teacher in charge is required";
    }
    
    // Check for duplicate reports with same combination of fields
    if (empty($errors)) {
        $duplicate_check_sql = "SELECT id FROM reports WHERE 
            title = ? AND 
            event_type = ? AND 
            `level` = ? AND 
            `location` = ? AND 
            teacher = ? AND 
            activity_date = ?";
        
        $duplicate_stmt = $conn->prepare($duplicate_check_sql);
        if ($duplicate_stmt) {
            $duplicate_stmt->bind_param("ssssss", 
                $title, $event_type, $level, $location, $teacher, $activity_date
            );
            $duplicate_stmt->execute();
            $duplicate_result = $duplicate_stmt->get_result();
            
            if ($duplicate_result->num_rows > 0) {
                $errors[] = "Error: No repeat same Activity, Please check if this is a duplicate or modify the details.";
            }
            $duplicate_stmt->close();
        }
    }
    
    if (empty($errors)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Always set admin-created reports as approved
            $created_by = 'admin';
            $status = 'approved';
            $approved_by = $_SESSION['admin_name'] ?? 'Admin';
            $approved_at = date('Y-m-d H:i:s');
            $author_id = $_SESSION['user_id'] ?? null;
            
            // Insert main report
            $sql = "INSERT INTO reports (
                title, event_type, activity_date, end_date, `location`, organization, other_organizer,
                `level`, achievement, other_achievement, teacher,
                objective, activities_conducted, improvement_followup,
                status, created_by, approved_by, approved_at, author_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: (" . $conn->errno . ") " . $conn->error);
            }

            $stmt->bind_param(
                "sssssssssssssssssss",
                $title, $event_type, $activity_date, $end_date, $location, $organization, $other_organizer,
                $level, $achievement, $other_achievement, $teacher,
                $objective, $activities_conducted, $improvement_followup,
                $status, $created_by, $approved_by, $approved_at, $author_id
            );

            if (!$stmt->execute()) {
                throw new Exception("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
            }
            
            $report_id = $conn->insert_id;
            
            // Insert participant demographics
            $demo_sql = "INSERT INTO report_demographics (
                report_id, total_participants, malay_m, malay_f, 
                chinese_m, chinese_f, indian_m, indian_f, other_m, other_f
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($demo_sql);
            if (!$stmt) {
                throw new Exception("Demographics prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param("iiiiiiiiii", 
                $report_id, $total_participants, $malay_m, $malay_f, 
                $chinese_m, $chinese_f, $indian_m, $indian_f, $other_m, $other_f
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Demographics execute failed: " . $stmt->error);
            }
            
            // Insert individual participants if any
            if (isset($_POST['student_name']) && is_array($_POST['student_name'])) {
                $student_names = $_POST['student_name'];
                $chinese_names = $_POST['chinese_name'] ?? array_fill(0, count($student_names), '');
                $classes = $_POST['class'] ?? array_fill(0, count($student_names), '');
                $student_ids = $_POST['student_id'] ?? array_fill(0, count($student_names), '');
                $genders = $_POST['gender'] ?? array_fill(0, count($student_names), '');
                $races = $_POST['race'] ?? array_fill(0, count($student_names), '');
                $religions = $_POST['religion'] ?? array_fill(0, count($student_names), '');
                $student_achievements = $_POST['student_achievement'] ?? array_fill(0, count($student_names), '');
                
                // Convert gender values from L/P to M/F for database
                $genders = array_map(function($gender) {
                    return $gender === 'L' ? 'M' : ($gender === 'P' ? 'F' : $gender);
                }, $genders);
                
                // First verify the table exists and check its structure
                $check_table = $conn->query("SHOW TABLES LIKE 'student_participants'");
                if ($check_table->num_rows == 0) {
                    throw new Exception("Table 'student_participants' does not exist. Please create it first.");
                }
                
                // Check if the required columns exist
                $table_info = $conn->query("DESCRIBE student_participants");
                $columns = [];
                while ($row = $table_info->fetch_assoc()) {
                    $columns[] = $row['Field'];
                }
                
                $required_columns = ['report_id', 'student_name', 'chinese_name', 'class', 'student_id', 'gender', 'race', 'religion', 'achievement'];
                $missing_columns = array_diff($required_columns, $columns);
                
                if (!empty($missing_columns)) {
                    throw new Exception("Missing columns in student_participants table: " . implode(', ', $missing_columns));
                }
                
                // Now insert the participants
                $part_sql = "INSERT INTO student_participants (
                    report_id, student_name, chinese_name, `class`, 
                    student_id, gender, race, religion, achievement
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($part_sql);
                if (!$stmt) {
                    throw new Exception("Participants prepare failed: " . $conn->error);
                }
                
                for ($i = 0; $i < count($student_names); $i++) {
                    if (!empty($student_names[$i])) {
                        $stmt->bind_param("issssssss", 
                            $report_id, 
                            $student_names[$i], 
                            $chinese_names[$i], 
                            $classes[$i], 
                            $student_ids[$i], 
                            $genders[$i], 
                            $races[$i], 
                            $religions[$i], 
                            $student_achievements[$i]
                        );
                        
                        if (!$stmt->execute()) {
                            throw new Exception("Participant execute failed for row $i: " . $stmt->error);
                        }
                    }
                }
            }
            
            // Handle file uploads
            if (!empty($_FILES['achievement_files']['name'][0])) {
                $upload_dir = "uploads/achievements/$report_id/";
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_sql = "INSERT INTO report_files (report_id, file_path, file_type) VALUES (?, ?, 'achievement')";
                $stmt = $conn->prepare($file_sql);
                if (!$stmt) {
                    throw new Exception("File prepare failed: " . $conn->error);
                }
                
                foreach ($_FILES['achievement_files']['tmp_name'] as $key => $tmp_name) {
                    if (!empty($tmp_name)) {
                        $file_name = basename($_FILES['achievement_files']['name'][$key]);
                        $target_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($tmp_name, $target_path)) {
                            $stmt->bind_param("is", $report_id, $target_path);
                            if (!$stmt->execute()) {
                                throw new Exception("File execute failed: " . $stmt->error);
                            }
                        }
                    }
                }
            }
            
            if (!empty($_FILES['activity_photos']['name'][0])) {
                $upload_dir = "uploads/photos/$report_id/";
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_sql = "INSERT INTO report_files (report_id, file_path, file_type) VALUES (?, ?, 'photo')";
                $stmt = $conn->prepare($file_sql);
                if (!$stmt) {
                    throw new Exception("File prepare failed: " . $conn->error);
                }
                
                foreach ($_FILES['activity_photos']['tmp_name'] as $key => $tmp_name) {
                    if (!empty($tmp_name)) {
                        $file_name = basename($_FILES['activity_photos']['name'][$key]);
                        $target_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($tmp_name, $target_path)) {
                            $stmt->bind_param("is", $report_id, $target_path);
                            if (!$stmt->execute()) {
                                throw new Exception("File execute failed: " . $stmt->error);
                            }
                        }
                    }
                }
            }
            
            // Commit transaction
            $conn->commit();
            
            // Set success flag
            $success = true;
            
            // Redirect to view page
            header("Location: view_report.php?id=$report_id");
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = "Error creating report: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <title>Create Activity Report - School Report System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css">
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
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .step {
            text-align: center;
            flex: 1;
            padding: 10px;
            position: relative;
        }
        .step.active {
            font-weight: bold;
            color: var(--text, #0a0a0a);
            background: var(--bg-muted, #f3efe9);
            border: 1px solid var(--border, #e6e0d8);
        }
        .step.completed {
            color: var(--success, #1f7a4c);
        }
        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 50%;
            right: 0;
            width: 100%;
            height: 2px;
            background-color: var(--border, #dee2e6);
            z-index: -1;
        }
        .step.active:not(:last-child)::after {
            background-color: var(--text-muted, #9a948c);
        }
        .step.completed:not(:last-child)::after {
            background-color: #28a745;
        }
        .form-section {
            display: none;
        }
        .form-section.active {
            display: block;
        }
        .demographics-table td, .demographics-table th {
            text-align: center;
        }
        .participants-table th {
            white-space: nowrap;
        }
        .btn-view {
            background-color: #17a2b8;
            color: white;
        }
        .student-search-container {
            position: relative;
        }
        .search-results {
            position: absolute;
            z-index: 1000;
            width: 100%;
            max-height: 200px;
            overflow-y: auto;
            background: white;
            border: 1px solid #ddd;
            border-radius: 0 0 4px 4px;
            display: none;
        }
        .search-result-item {
            padding: 8px 12px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }
        .search-result-item:hover {
            background-color: #f5f5f5;
        }
        .search-result-item:last-child {
            border-bottom: none;
        }
        .search-student {
            white-space: nowrap;
        }
        .btn-outline-light {
            margin-left: 8px;
        }
        .custom-stepper {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin: 40px 0 30px 0;
  background: transparent;
  gap: 0.35rem;
  padding: 0;
}
.custom-step {
  flex: 1;
  text-align: center;
  position: relative;
  background: transparent !important;
  border: none !important;
  padding: 0.35rem 0.25rem !important;
}
.custom-step .circle {
  width: 36px;
  height: 36px;
  background: var(--bg-elevated, #fff);
  border: 2px solid var(--border, #bfc7d1);
  color: var(--text-muted, #bfc7d1);
  border-radius: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  font-size: 18px;
  margin-bottom: 6px;
  z-index: 1;
  position: relative;
  transition: all 0.2s;
}
.custom-step.active .circle {
  background: var(--text, #0a0a0a);
  color: var(--bg, #fcfaf8);
  border-color: var(--text, #0a0a0a);
}
.custom-step .label {
  color: var(--text, #0a0a0a);
  font-size: 15px;
  font-weight: 500;
  margin-top: 2px;
}
.custom-step:not(:last-child)::after {
  content: "";
  position: absolute;
  top: 18px;
  left: 50%;
  width: 100%;
  height: 2px;
  background: var(--border, #e5eaf1);
  z-index: 0;
  transform: translateX(18px);
}
.custom-step.active .label {
  font-weight: 700;
  color: var(--text, #0a0a0a);
}
.custom-step:not(.active) .label {
  color: var(--text-muted, #9a948c);
}
.custom-step.completed .circle {
  background: var(--success, #1f7a4c);
  color: #fff;
  border-color: var(--success, #1f7a4c);
  box-shadow: none;
  transition: all 0.2s;
}
.custom-step.completed .label {
  color: var(--success, #1f7a4c);
  font-weight: 700;
  text-shadow: none;
}
        /* Lock controls from manual editing */
        .locked-control { pointer-events: none; background-color: var(--bg-muted, #e9ecef) !important; color: var(--text-secondary, #6b6560) !important; }
        /* Hide native dropdown caret when locked */
        select.locked-control { -webkit-appearance: none; -moz-appearance: none; appearance: none; background-image: none !important; }
        select.locked-control::-ms-expand { display: none; }
        #level_group.locked-control { pointer-events: none; }
        #level_group.locked-control .btn {
          background: var(--bg-muted, #e9ecef) !important;
          color: var(--text-secondary, #6b6560) !important;
          border-color: var(--border, #e6e0d8) !important;
        }
        
        /* Readonly field styling */
        .form-control[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
            border-color: #dee2e6;
        }
        
        .form-control[readonly]:focus {
            border-color: #dee2e6;
            box-shadow: none;
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>

<style>
    .dashboard-container { display:flex; min-height: 100vh; }
    .sidebar { width:280px; background:#fff; position:fixed; height:100vh; box-shadow:2px 0 10px rgba(0,0,0,0.1); z-index:1000; overflow-y:auto; }
    .main-content { flex:1; margin-left:280px; padding:2rem; padding-top:2rem; background-color: var(--background-color); }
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
</style>
<div class="dashboard-container">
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
    <div class="main-content" id="mainContent">
        <div class="container-fluid px-0">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <h5>Error Summary:</h5>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <h5>Success!</h5>
            <p>Your activity report has been created successfully.</p>
        </div>
    <?php endif; ?>
    
    <form id="reportForm" method="POST" enctype="multipart/form-data">
        <!-- Step Indicator -->
        <div class="custom-stepper mb-4" id="customStepper">
            <div class="custom-step active" data-step="1">
                <div class="circle">1</div>
                <div class="label">Basic Info</div>
            </div>
            <div class="custom-step" data-step="2">
                <div class="circle">2</div>
                <div class="label">Participants</div>
            </div>
            <div class="custom-step" data-step="3">
                <div class="circle">3</div>
                <div class="label">Objectif</div>
            </div>
            <div class="custom-step" data-step="4">
                <div class="circle">4</div>
                <div class="label">Media</div>
            </div>
        </div>
        
        <!-- Section 1: Basic Info -->
        <div class="form-section active" id="section1">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Basic Information</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="koku_select" class="form-label">Select Kokurikulum (optional)</label>
                            <select id="koku_select" class="form-select">
                                <option value="">Choose activity...</option>
                                <?php foreach ($kokurikulum_list as $k): ?>
                                    <option value="<?php echo (int)$k['id']; ?>" data-name="<?php echo htmlspecialchars($k['name'], ENT_QUOTES); ?>" data-category="<?php echo htmlspecialchars($k['category'], ENT_QUOTES); ?>" data-teacher="<?php echo htmlspecialchars($k['teacher_name'] ?? '', ENT_QUOTES); ?>" data-location="<?php echo htmlspecialchars($k['location'] ?? '', ENT_QUOTES); ?>" data-level="<?php echo htmlspecialchars($k['level'] ?? '', ENT_QUOTES); ?>">
                                        <?php echo htmlspecialchars($k['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="title" class="form-label">Activity Title *</label>
                            <input type="text" class="form-control locked-control" id="title" name="title" required readonly
                                   value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="event_type" class="form-label">Event Type *</label>
                            <select class="form-select locked-control" id="event_type" name="event_type" required>
                                <option value="">Select event type</option>
                                <option value="Club" <?= ($_POST['event_type'] ?? '') == 'Club' ? 'selected' : '' ?>>Club</option>
                                <option value="Sport" <?= ($_POST['event_type'] ?? '') == 'Sport' ? 'selected' : '' ?>>Sport</option>
                                <option value="Uniformed Body" <?= ($_POST['event_type'] ?? '') == 'Uniformed Body' ? 'selected' : '' ?>>Uniformed Body</option>
                                <option value="Other" <?= ($_POST['event_type'] ?? '') == 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="activity_date" class="form-label">Start Date *</label>
                            <input type="date" class="form-control" id="activity_date" name="activity_date" required
                                   value="<?= htmlspecialchars($_POST['activity_date'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">End Date *</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required
                                   value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="location" class="form-label">Location *</label>
                            <input type="text" class="form-control locked-control" id="location" name="location" required
                                   value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="teacher" class="form-label">Teacher in Charge *</label>
                            <select class="form-select locked-control" id="teacher" name="teacher" required>
                                <option value="">Select Teacher</option>
                                <?php foreach ($teacher_list as $t): ?>
                                    <option value="<?php echo htmlspecialchars($t['full_name'], ENT_QUOTES); ?>" <?= (($_POST['teacher'] ?? '') === $t['full_name']) ? 'selected' : '' ?>><?php echo htmlspecialchars($t['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="organization" class="form-label">Organization *</label>
                            <select class="form-select" id="organization" name="organization" required>
                                <option value="">Select organization</option>
                                <option value="KPM" <?= ($_POST['organization'] ?? '') == 'KPM' ? 'selected' : '' ?>>KPM</option>
                                <option value="School" <?= ($_POST['organization'] ?? '') == 'School' ? 'selected' : '' ?>>School</option>
                                <option value="PPD" <?= ($_POST['organization'] ?? '') == 'PPD' ? 'selected' : '' ?>>PPD</option>
                                <option value="JPN" <?= ($_POST['organization'] ?? '') == 'JPN' ? 'selected' : '' ?>>JPN</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="other_organizer" class="form-label">Other Organizer</label>
                            <input type="text" class="form-control" id="other_organizer" name="other_organizer" 
                                   value="<?= htmlspecialchars($_POST['other_organizer'] ?? '') ?>" placeholder="Specify other organizer">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Level *</label>
                            <div class="btn-group w-100 locked-control" role="group" id="level_group">
                                <input type="radio" class="btn-check" name="level" id="level_school" 
                                       value="School" <?= ($_POST['level'] ?? '') == 'School' ? 'checked' : '' ?> required>
                                <label class="btn btn-outline-primary" for="level_school">School</label>
                                
                                <input type="radio" class="btn-check" name="level" id="level_zone" 
                                       value="Zone" <?= ($_POST['level'] ?? '') == 'Zone' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary" for="level_zone">Zone</label>
                                
                                <input type="radio" class="btn-check" name="level" id="level_state" 
                                       value="State" <?= ($_POST['level'] ?? '') == 'State' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary" for="level_state">State</label>
                                
                                <input type="radio" class="btn-check" name="level" id="level_national" 
                                       value="National" <?= ($_POST['level'] ?? '') == 'National' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary" for="level_national">National</label>
                                
                                <input type="radio" class="btn-check" name="level" id="level_international" 
                                       value="International" <?= ($_POST['level'] ?? '') == 'International' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary" for="level_international">International</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="achievement" class="form-label">Achievement</label>
                            <select class="form-select" id="achievement" name="achievement">
                                <option value="">Select achievement</option>
                                <option value="Champion" <?= ($_POST['achievement'] ?? '') == 'Champion' ? 'selected' : '' ?>>Champion</option>
                                <option value="Runner-up" <?= ($_POST['achievement'] ?? '') == 'Runner-up' ? 'selected' : '' ?>>Runner-up</option>
                                <option value="Third" <?= ($_POST['achievement'] ?? '') == 'Third' ? 'selected' : '' ?>>Third</option>
                                <option value="4th Place" <?= ($_POST['achievement'] ?? '') == '4th Place' ? 'selected' : '' ?>>4th Place</option>
                                <option value="5th Place" <?= ($_POST['achievement'] ?? '') == '5th Place' ? 'selected' : '' ?>>5th Place</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="other_achievement" class="form-label">Other Achievement</label>
                        <input type="text" class="form-control" id="other_achievement" name="other_achievement" 
                               value="<?= htmlspecialchars($_POST['other_achievement'] ?? '') ?>" placeholder="Specify other achievement">
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-secondary" disabled>Previous</button>
                <button type="button" class="btn btn-primary next-section" data-next="2">Next →</button>
            </div>
        </div>
        
        <!-- Section 2: Participants -->
        <div class="form-section" id="section2">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Participant Information</h5>
                </div>
                <div class="card-body">
                    <!-- Demographics Table -->
                    <h6 class="mb-3">Participant Demographics</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered demographics-table">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2">Total</th>
                                    <th colspan="2">Malay</th>
                                    <th colspan="2">Chinese</th>
                                    <th colspan="2">Indian</th>
                                    <th colspan="2">Other</th>
                                </tr>
                                <tr>
                                    <th>M</th>
                                    <th>F</th>
                                    <th>M</th>
                                    <th>F</th>
                                    <th>M</th>
                                    <th>F</th>
                                    <th>M</th>
                                    <th>F</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><input type="number" class="form-control" name="total_participants" id="total_participants" min="0" value="<?= htmlspecialchars($_POST['total_participants'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="malay_m" id="malay_m" min="0" value="<?= htmlspecialchars($_POST['malay_m'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="malay_f" id="malay_f" min="0" value="<?= htmlspecialchars($_POST['malay_f'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="chinese_m" id="chinese_m" min="0" value="<?= htmlspecialchars($_POST['chinese_m'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="chinese_f" id="chinese_f" min="0" value="<?= htmlspecialchars($_POST['chinese_f'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="indian_m" id="indian_m" min="0" value="<?= htmlspecialchars($_POST['indian_m'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="indian_f" id="indian_f" min="0" value="<?= htmlspecialchars($_POST['indian_f'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="other_m" id="other_m" min="0" value="<?= htmlspecialchars($_POST['other_m'] ?? 0) ?>"></td>
                                    <td><input type="number" class="form-control" name="other_f" id="other_f" min="0" value="<?= htmlspecialchars($_POST['other_f'] ?? 0) ?>"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Student Search Section -->
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white">
                            <h6> (Select Students)</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="studentSearch" class="form-label">(Search Student)</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="studentSearch" placeholder="Name or Student No.">
                                        <button class="btn btn-primary" type="button" id="searchStudentBtn">
                                            <i class="bi bi-search"></i> Find
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                        <table class="table table-bordered" id="studentSelectionTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Student No.</th>
                                            <th>Class</th>
                                            <th>Gender</th>
                                            <th>Race</th>
                                            <th>Religon</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="searchResults">
                                        <!-- Search results will appear here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Selected Students Section -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h6>Participant List</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="participantsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No.</th>
                                            <th>Student Name</th>
                                            <th>Class</th>
                                            <th>Student No</th>
                                            <th>Gender</th>
                                            <th>Race</th>
                                            <th>Religion</th>
                                            <th>Achiever</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (isset($_POST['student_name']) && is_array($_POST['student_name'])): ?>
                                            <?php foreach ($_POST['student_name'] as $index => $name): ?>
                                                <?php if (!empty($name)): ?>
                                                    <tr>
                                                        <td><?= $index + 1 ?></td>
                                                        <td><input type="text" class="form-control" name="student_name[]" value="<?= htmlspecialchars($name) ?>" readonly></td>
                                                        <td><input type="text" class="form-control" name="class[]" value="<?= htmlspecialchars($_POST['class'][$index] ?? '') ?>" readonly></td>
                                                        <td><input type="text" class="form-control" name="student_id[]" value="<?= htmlspecialchars($_POST['student_id'][$index] ?? '') ?>" readonly></td>
                                                        <td><input type="text" class="form-control" name="gender[]" value="<?= htmlspecialchars($_POST['gender'][$index] ?? '') ?>" placeholder="Male/Female" readonly></td>
                                                        <td><input type="text" class="form-control" name="race[]" value="<?= htmlspecialchars($_POST['race'][$index] ?? '') ?>" placeholder="e.g. Malay, Chinese, Indian" readonly></td>
                                                        <td><input type="text" class="form-control" name="religion[]" value="<?= htmlspecialchars($_POST['religion'][$index] ?? '') ?>" placeholder="e.g. Islam, Buddhism, Christianity" readonly></td>
                                                        <td><input type="text" class="form-control" name="student_achievement[]" 
                                                                   value="<?= htmlspecialchars($_POST['student_achievement'][$index] ?? '') ?>" placeholder="Sila nyatakan"></td>
                                                        <td><button type="button" class="btn btn-danger btn-sm remove-row">Padam</button></td>
                                                    </tr>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="d-flex justify-content-between mt-3">
                                <button type="button" class="btn btn-success" id="addEmptyRow">Add Row</button>
                                <div>
                                    <input type="file" id="excelImport" accept=".csv,.xlsx,.xls" style="display: none;">
                                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('excelImport').click()">Import to Excel</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-secondary prev-section" data-prev="1">← Previous</button>
                <button type="button" class="btn btn-primary next-section" data-next="3">Next →</button>
            </div>
        </div>
        
        <!-- Section 3: Details -->
        <div class="form-section" id="section3">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Activity Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="objective" class="form-label">a) Objective</label>
                                <textarea class="form-control" id="objective" name="objective" rows="4" 
                                          placeholder="Enter the main objective of this activity"><?= htmlspecialchars($_POST['objective'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="activities_conducted" class="form-label">b) Activities Conducted</label>
                                <textarea class="form-control" id="activities_conducted" name="activities_conducted" rows="4" 
                                          placeholder="Describe the activities conducted"><?= htmlspecialchars($_POST['activities_conducted'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="improvement_followup" class="form-label">c) Improvement / Follow-up</label>
                                <textarea class="form-control" id="improvement_followup" name="improvement_followup" rows="4" 
                                          placeholder="What could be improved and next steps?"><?= htmlspecialchars($_POST['improvement_followup'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-secondary prev-section" data-prev="2">← Previous</button>
                <button type="button" class="btn btn-primary next-section" data-next="4">Next →</button>
            </div>
        </div>
        
        <!-- Section 4: Media -->
        <div class="form-section" id="section4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Media & Submission</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h6>Evidence of Achievement</h6>
                        <div class="mb-3">
                            <label class="form-label">Upload certificates, medals, or other proof of achievement</label>
                            <input type="file" class="form-control" name="achievement_files[]" multiple accept=".jpg,.jpeg,.png,.pdf">
                            <small class="text-muted">You can upload multiple files (JPG, PNG, PDF)</small>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <h6>Activity Photos</h6>
                        <div class="mb-3">
                            <label class="form-label">Upload at least 3 photos showing the activity in progress</label>
                            <input type="file" class="form-control" name="activity_photos[]" multiple accept=".jpg,.jpeg,.png">
                            <small class="text-muted">Maximum 8 photos (JPG, PNG)</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-secondary prev-section" data-prev="3">← Previous</button>
                <button type="submit" class="btn btn-success">Submit Report</button>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
<script>
// Prefill fields from Kokurikulum selector
(function(){
  document.addEventListener('DOMContentLoaded', function(){
    const koku = document.getElementById('koku_select');
    const titleEl = document.getElementById('title');
    const typeEl = document.getElementById('event_type');
    const teacherEl = document.getElementById('teacher');
    const locEl = document.getElementById('location');

    function setLevel(level){
      const map = {
        'school':'level_school',
        'zone':'level_zone',
        'state':'level_state',
        'national':'level_national',
        'international':'level_international'
      };
      ['level_school','level_zone','level_state','level_national','level_international']
        .forEach(id => { const el = document.getElementById(id); if (el) el.checked = false; });
      if (!level) return;
      const id = map[(level||'').toString().toLowerCase()];
      if (id){ const el = document.getElementById(id); if (el) el.checked = true; }
    }

    function clearPrefill(){
      if (titleEl) titleEl.value = '';
      if (typeEl) typeEl.value = '';
      if (teacherEl) teacherEl.value = '';
      if (locEl) locEl.value = '';
      setLevel('');
    }

    if (koku){
      koku.addEventListener('change', function(){
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value){ clearPrefill(); return; }
        const name = opt.getAttribute('data-name') || '';
        const category = opt.getAttribute('data-category') || '';
        const teacherName = opt.getAttribute('data-teacher') || '';
        const location = opt.getAttribute('data-location') || '';
        const level = opt.getAttribute('data-level') || '';

        if (titleEl) titleEl.value = name;
        if (typeEl){
          let matched = false;
          for (const o of typeEl.options){
            if (o.value.toLowerCase() === category.toLowerCase()) { o.selected = true; matched = true; break; }
          }
          if (!matched) typeEl.value = '';
        }
        if (teacherEl){
          let matchedT = false;
          for (const o of teacherEl.options){
            if (o.value === teacherName) { o.selected = true; matchedT = true; break; }
          }
          if (!matchedT) teacherEl.value = '';
        }
        if (locEl) locEl.value = location;
        setLevel(level);
      });
    }
  });
})();

// Navigation between sections
// === DYNAMIC STEPPER ===
function updateCustomStepper(activeStep) {
      document.querySelectorAll('#customStepper .custom-step').forEach(step => {
        const stepNum = parseInt(step.getAttribute('data-step'));
        step.classList.remove('active', 'completed');
        if (stepNum < activeStep) {
          step.classList.add('completed');
        } else if (stepNum === parseInt(activeStep)) {
          step.classList.add('active');
        }
      });
    }
    // Update stepper on navigation
    function getCurrentSectionStep(sectionId) {
      // section1, section2, ...
      return sectionId.replace('section', '');
    }
    document.querySelectorAll('.next-section').forEach(button => {
      button.addEventListener('click', function() {
        const currentSection = this.closest('.form-section');
        const nextSectionId = this.dataset.next;
        if (validateSection(currentSection.id)) {
          currentSection.classList.remove('active');
          document.getElementById(`section${nextSectionId}`).classList.add('active');
          updateCustomStepper(nextSectionId);
        }
      });
    });
    document.querySelectorAll('.prev-section').forEach(button => {
      button.addEventListener('click', function() {
        const currentSection = this.closest('.form-section');
        const prevSectionId = this.dataset.prev;
        currentSection.classList.remove('active');
        document.getElementById(`section${prevSectionId}`).classList.add('active');
        updateCustomStepper(prevSectionId);
      });
    });
    // On page load, set stepper to first step
    window.addEventListener('DOMContentLoaded', function() {
      updateCustomStepper(1);
    });
    
    // Basic section validation
    function validateSection(sectionId) {
        const section = document.getElementById(sectionId);
        const requiredInputs = section.querySelectorAll('[required]');
        let isValid = true;
        
        requiredInputs.forEach(input => {
            if (!input.value.trim()) {
                input.classList.add('is-invalid');
                isValid = false;
            } else {
                input.classList.remove('is-invalid');
            }
        });
        
        // Additional date validation for section 1
        if (sectionId === 'section1') {
            const startDate = document.getElementById('activity_date').value;
            const endDate = document.getElementById('end_date').value;
            
            if (startDate && endDate && startDate > endDate) {
                alert('End Date must be after or equal to Start Date');
                document.getElementById('end_date').classList.add('is-invalid');
                isValid = false;
            } else {
                document.getElementById('end_date').classList.remove('is-invalid');
            }
        }
        
        if (!isValid) {
            alert('Please fill in all required fields before proceeding.');
        }
        
        return isValid;
    }
    
    // Date validation on input change
    document.getElementById('activity_date').addEventListener('change', function() {
        const startDate = this.value;
        const endDate = document.getElementById('end_date').value;
        
        if (startDate && endDate && startDate > endDate) {
            document.getElementById('end_date').classList.add('is-invalid');
        } else {
            document.getElementById('end_date').classList.remove('is-invalid');
        }
    });
    
    document.getElementById('end_date').addEventListener('change', function() {
        const startDate = document.getElementById('activity_date').value;
        const endDate = this.value;
        
        if (startDate && endDate && startDate > endDate) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
    
// Student search functionality
document.getElementById('searchStudentBtn').addEventListener('click', searchStudents);
document.getElementById('studentSearch').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
        searchStudents();
    }
});

function searchStudents() {
    const query = document.getElementById('studentSearch').value.trim();
    if (query.length < 2) {
        alert('Please enter at least 2 characters to search');
        return;
    }

    fetch(`get_students.php?search=${encodeURIComponent(query)}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(students => {
            const resultsContainer = document.getElementById('searchResults');
            resultsContainer.innerHTML = '';

            if (students.error) {
                resultsContainer.innerHTML = '<tr><td colspan="7" class="text-center">Error: ' + students.error + '</td></tr>';
                return;
            }

            if (students.length === 0) {
                resultsContainer.innerHTML = '<tr><td colspan="7" class="text-center">No students found</td></tr>';
            } else {
                students.forEach(student => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${student.name || ''}</td>
                        <td>${student.student_id || ''}</td>
                        <td>${student.class || ''}</td>
                        <td>${student.gender || ''}</td>
                        <td>${translateRace(student.race) || ''}</td>
                        <td>${translateReligion(student.religion) || ''}</td>
                        <td><button type="button" class="btn btn-primary btn-sm select-student" data-student='${JSON.stringify(student)}'>Select</button></td>
                    `;
                    resultsContainer.appendChild(row);
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('searchResults').innerHTML = '<tr><td colspan="7" class="text-center">Error searching students</td></tr>';
        });
}

// Helper function to translate race to Malay
function translateRace(race) {
    const races = {
        'Malay': 'Melayu',
        'Chinese': 'Cina',
        'Indian': 'India',
        'Other': 'Other'
    };
    return races[race] || race;
}

// Helper function to translate religion to Malay
function translateReligion(religion) {
    const religions = {
        'Islam': 'Islam',
        'Buddhism': 'Buddha',
        'Christianity': 'Kristian',
        'Hinduism': 'Hindu',
        'Other': 'Other'
    };
    return religions[religion] || religion;
}

// Handle student selection
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('select-student')) {
        const student = JSON.parse(e.target.dataset.student);
        addStudentToParticipantList(student);
    }
});

function addStudentToParticipantList(student) {
    const table = document.querySelector('#participantsTable tbody');
    const newRow = table.insertRow();
    const rowCount = table.rows.length;
    
    // Map race and religion to match the form options
    const raceMapping = {
        'Malay': 'Melayu',
        'Chinese': 'Cina', 
        'Indian': 'India',
        'Other': 'Other'
    };
    
    const religionMapping = {
        'Islam': 'Islam',
        'Buddhism': 'Buddha',
        'Christianity': 'Kristian',
        'Hinduism': 'Hindu',
        'Other': 'Other'
    };
    
    const mappedRace = raceMapping[student.race] || 'Melayu';
    const mappedReligion = religionMapping[student.religion] || 'Islam';
    
    // Handle gender mapping properly
    let genderValue = 'L'; // Default to Male
    if (student.gender === 'Female' || student.gender === 'P' || student.gender === 'F') {
        genderValue = 'P';
    }
    
    newRow.innerHTML = `
        <td>${rowCount}</td>
        <td><input type="text" class="form-control" name="student_name[]" value="${student.name || ''}" readonly></td>
        <td><input type="text" class="form-control" name="class[]" value="${student.class || ''}" readonly></td>
        <td><input type="text" class="form-control" name="student_id[]" value="${student.student_id || ''}" readonly></td>
        <td><input type="text" class="form-control" name="gender[]" value="${student.gender || ''}" placeholder="Male/Female" readonly></td>
        <td><input type="text" class="form-control" name="race[]" value="${student.race || ''}" placeholder="e.g. Malay, Chinese, Indian" readonly></td>
        <td><input type="text" class="form-control" name="religion[]" value="${student.religion || ''}" placeholder="e.g. Islam, Buddhism, Christianity" readonly></td>
        <td><input type="text" class="form-control" name="student_achievement[]" placeholder="Please Specify"></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-row">Delete</button></td>
    `;
    
    // Update demographics after adding student
    updateDemographics();
}

// === AUTO-COUNT DEMOGRAPHICS ===
function updateDemographics() {
    let counts = {
        malay_m: 0, malay_f: 0,
        chinese_m: 0, chinese_f: 0,
        indian_m: 0, indian_f: 0,
        other_m: 0, other_f: 0,
        total: 0
    };
    
    document.querySelectorAll('#participantsTable tbody tr').forEach(row => {
        const race = row.querySelector('input[name="race[]"]')?.value;
        const gender = row.querySelector('input[name="gender[]"]')?.value;
        const name = row.querySelector('input[name="student_name[]"]')?.value;
        
        if (name && race && gender) {
            let key = '';
            // Convert race to lowercase for comparison
            const raceLower = race.toLowerCase();
            if (raceLower.includes('malay') || raceLower.includes('melayu')) key = 'malay_';
            else if (raceLower.includes('chinese') || raceLower.includes('cina')) key = 'chinese_';
            else if (raceLower.includes('indian') || raceLower.includes('india')) key = 'indian_';
            else key = 'other_';
            
            // Convert gender to lowercase for comparison
            const genderLower = gender.toLowerCase();
            if (genderLower.includes('male') || genderLower.includes('l')) key += 'm';
            else if (genderLower.includes('female') || genderLower.includes('p')) key += 'f';
            
            if (counts.hasOwnProperty(key)) {
                counts[key]++;
                counts.total++;
            }
        }
    });
    
    // Update the demographics table
    document.getElementById('total_participants').value = counts.total;
    document.getElementById('malay_m').value = counts.malay_m;
    document.getElementById('malay_f').value = counts.malay_f;
    document.getElementById('chinese_m').value = counts.chinese_m;
    document.getElementById('chinese_f').value = counts.chinese_f;
    document.getElementById('indian_m').value = counts.indian_m;
    document.getElementById('indian_f').value = counts.indian_f;
    document.getElementById('other_m').value = counts.other_m;
    document.getElementById('other_f').value = counts.other_f;
}

// Add empty row button
document.getElementById('addEmptyRow').addEventListener('click', function() {
    const table = document.querySelector('#participantsTable tbody');
    const newRow = table.insertRow();
    const rowCount = table.rows.length;
    
    newRow.innerHTML = `
        <td>${rowCount}</td>
        <td><input type="text" class="form-control" name="student_name[]" readonly></td>
        <td><input type="text" class="form-control" name="class[]" readonly></td>
        <td><input type="text" class="form-control" name="student_id[]" readonly></td>
        <td><input type="text" class="form-control" name="gender[]" placeholder="Male/Female" readonly></td>
        <td><input type="text" class="form-control" name="race[]" placeholder="e.g. Malay, Chinese, Indian" readonly></td>
        <td><input type="text" class="form-control" name="religion[]" placeholder="e.g. Islam, Buddhism, Christianity" readonly></td>
        <td><input type="text" class="form-control" name="student_achievement[]" placeholder="Please Specify"></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-row">Delete</button></td>
    `;
    
    // Update demographics after adding empty row
    updateDemographics();
});

// Remove row functionality
document.getElementById('participantsTable').addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-row')) {
        const row = e.target.closest('tr');
        row.remove();
        
        // Update row numbers
        const table = document.querySelector('#participantsTable tbody');
        Array.from(table.rows).forEach((row, index) => {
            row.cells[0].textContent = index + 1;
        });
        
        // Update demographics after removing row
        updateDemographics();
    }
});

// Add event listeners for demographics updates
document.addEventListener('DOMContentLoaded', function() {
    const participantsTable = document.getElementById('participantsTable');
    if (participantsTable) {
        participantsTable.addEventListener('input', function(e) {
            if (
                e.target.name === 'race[]' ||
                e.target.name === 'gender[]' ||
                e.target.name === 'student_name[]'
            ) {
                updateDemographics();
            }
        });
    }
    
    // Initial demographics calculation
    updateDemographics();
});

// Excel/CSV Import functionality
document.getElementById('excelImport').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(e) {
        try {
            const csv = e.target.result;
            const lines = csv.split('\n');
            const headers = lines[0].split(',').map(h => h.trim());
            
            // Skip header row and process data
            for (let i = 1; i < lines.length; i++) {
                if (lines[i].trim()) {
                    const values = lines[i].split(',').map(v => v.trim());
                    const studentData = {
                        name: values[0] || '',
                        class: values[1] || '',
                        student_id: values[2] || '',
                        gender: values[3] || 'L',
                        race: values[4] || 'Melayu',
                        religion: values[5] || 'Islam',
                        achievement: values[6] || ''
                    };
                    
                    addStudentToParticipantList(studentData);
                }
            }
            
            alert('Excel/CSV data imported successfully!');
        } catch (error) {
            alert('Error importing file: ' + error.message);
        }
    };
    
    if (file.name.endsWith('.csv')) {
        reader.readAsText(file);
    } else {
        alert('Please use CSV format for import. Excel files (.xlsx, .xls) are not directly supported.');
    }
    
    // Reset file input
    e.target.value = '';
});

// Form submission
document.getElementById('reportForm').addEventListener('submit', function(e) {
    // Final validation before submission
    const sections = document.querySelectorAll('.form-section');
    let isValid = true;
    
    sections.forEach(section => {
        const requiredInputs = section.querySelectorAll('[required]');
        requiredInputs.forEach(input => {
            if (!input.value.trim()) {
                input.classList.add('is-invalid');
                isValid = false;
            }
        });
    });
    
    if (!isValid) {
        e.preventDefault();
        alert('Please fill in all required fields before submitting the form.');
    }
});
</script>
<button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode">
  <i class="fas fa-moon icon-moon" aria-hidden="true"></i>
  <i class="fas fa-sun icon-sun" aria-hidden="true"></i>
</button>
<script src="assets/js/theme.js"></script>
</body>
</html>
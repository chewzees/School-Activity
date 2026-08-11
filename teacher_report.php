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

// Fetch all classes for the dropdown
$classes_result = $conn->query("SELECT id, class_name FROM classes ORDER BY class_name");
$classes = [];
while ($row = $classes_result->fetch_assoc()) {
    $classes[] = $row;
}

// Fetch all subjects for the dropdown
$subjects_result = $conn->query("SELECT id, name FROM subjects ORDER BY name");
$subjects = [];
while ($row = $subjects_result->fetch_assoc()) {
    $subjects[] = $row;
}

// Fetch all chapters with subject and textbook info
$chapters_result = $conn->query("SELECT * FROM chapters");
$chapters = [];
$textbooks = [];
while ($row = $chapters_result->fetch_assoc()) {
    $chapters[] = $row;
    // Collect unique textbooks per subject
    $textbooks[$row['subject_id']][] = $row['textbook'];
}
foreach ($textbooks as $subject_id => $books) {
    $textbooks[$subject_id] = array_unique($books);
}

// Fetch recent teaching records for Quick Fill (only for this teacher)
$records_sql = "SELECT * FROM teaching_records WHERE teacher_id = $teacher_id ORDER BY date DESC, start_time DESC LIMIT 10";
$records_result = $conn->query($records_sql);
$records = [];
while ($row = $records_result->fetch_assoc()) {
    $records[] = $row;
}

// Function to get week text from date
function getWeekText($date) {
    $day = (int)date('j', strtotime($date));
    $weekNum = ceil($day / 7);
    switch ($weekNum) {
        case 1: return '1st Week';
        case 2: return '2nd Week';
        case 3: return '3rd Week';
        case 4: return '4th Week';
        case 5: return '5th Week';
        default: return '';
    }
}

$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = $_POST['class_id'];
    $subject_id = $_POST['subject_id'];
    $textbook = $_POST['textbook'];
    $chapter = $_POST['chapter'];
    $topic = $_POST['topic'];
    $date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $notes = $_POST['notes'];

    // Calculate week from date
    $week = getWeekText($date);

    // Get class_name and subject name from their IDs
    $class_name = '';
    $subject_name = '';
    foreach ($classes as $c) {
        if ($c['id'] == $class_id) {
            $class_name = $c['class_name'];
            break;
        }
    }
    foreach ($subjects as $s) {
        if ($s['id'] == $subject_id) {
            $subject_name = $s['name'];
            break;
        }
    }

    $stmt = $conn->prepare("INSERT INTO teaching_records (class_name, subject, textbook, chapter, topic, week, date, start_time, end_time, notes, teacher_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssssi", $class_name, $subject_name, $textbook, $chapter, $topic, $week, $date, $start_time, $end_time, $notes, $teacher_id);
    if ($stmt->execute()) {
        $success_msg = 'Teaching record saved successfully!';
        echo '<script>window.location = window.location.pathname + "?success=1";</script>';
        exit();
    } else {
        $success_msg = 'Error saving record: ' . $stmt->error;
    }
}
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
 <div class="sidebar">
            <div class="logo-container">
                <img src="12345.png" alt="School Logo" class="img-fluid">
                <h4 class="mb-0"><?php echo ucfirst($teacher_info['role']); ?></h4>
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
            <h2 class="page-title">Add Teaching Record</h2>
            <a href="#" onclick="window.history.back(); return false;" class="mb-3 d-inline-block text-decoration-none"><i class="fas fa-arrow-left me-2"></i>Back to Records List</a>

            <!-- Quick Fill Table -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    Quick Fill (Select from Recent Records)
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>DATE/TIME</th>
                                <th>WEEK</th>
                                <th>CLASS</th>
                                <th>SUBJECT</th>
                                <th>TEXTBOOK/CHAPTER</th>
                                <th>TOPIC</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($records)): ?>
                                <tr><td colspan="7" class="text-center">No recent records found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($records as $rec): ?>
                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($rec['date']); ?><br>
                                            <?php echo htmlspecialchars($rec['start_time']) . ' - ' . htmlspecialchars($rec['end_time']); ?>
                                        </td>
                                        <td><?php echo getWeekText($rec['date']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['subject']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($rec['textbook']); ?><br>
                                            <?php echo htmlspecialchars($rec['chapter']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($rec['topic']); ?></td>
                                        <td>
                                            <button 
                                                class="btn btn-sm btn-primary fill-btn"
                                                data-class="<?php echo htmlspecialchars($rec['class_name']); ?>"
                                                data-subject="<?php echo htmlspecialchars($rec['subject']); ?>"
                                                data-textbook="<?php echo htmlspecialchars($rec['textbook']); ?>"
                                                data-chapter="<?php echo htmlspecialchars($rec['chapter']); ?>"
                                                data-topic="<?php echo htmlspecialchars($rec['topic']); ?>"
                                                data-date="<?php echo htmlspecialchars($rec['date']); ?>"
                                                data-start_time="<?php echo htmlspecialchars($rec['start_time']); ?>"
                                                data-end_time="<?php echo htmlspecialchars($rec['end_time']); ?>"
                                            >
                                                Fill
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Add Teaching Record Form -->
            <form class="card p-4" method="POST">
                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Class <span class="text-danger">*</span></label>
                        <select class="form-select" name="class_id" id="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Subject <span class="text-danger">*</span></label>
                        <select class="form-select" name="subject_id" id="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Textbook <span class="text-danger">*</span></label>
                        <select class="form-select" name="textbook" id="textbook" required>
                            <option value="">Please select subject first</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Chapter <span class="text-danger">*</span></label>
                        <select class="form-select" name="chapter" id="chapter" required>
                            <option value="">Please select textbook first</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Topic <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="topic" name="topic" placeholder="Example: Quadratic Functions and Their Properties" required>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="dateInput" name="date" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Start Time <span class="text-danger">*</span></label>
                        <input type="time" class="form-control" id="startTimeInput" name="start_time" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">End Time <span class="text-danger">*</span></label>
                        <input type="time" class="form-control" id="endTimeInput" name="end_time" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Week</label>
                        <input type="text" class="form-control" id="weekDisplay" placeholder="Auto-generated" readonly>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="notes"></textarea>
                </div>
                <div class="text-end">
                    <button type="submit" class="btn btn-success">Save Record</button>
                </div>
            </form>
            <?php if ($success_msg): ?>
                <div class="alert alert-success mt-3"><?php echo $success_msg; ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add active class to current nav item
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === 'teacher_report.php') {
                    link.classList.add('active');
                }
            });

            // Week auto-generation logic
            const dateInput = document.getElementById('dateInput');
            const weekDisplay = document.getElementById('weekDisplay');
            if (dateInput && weekDisplay) {
                dateInput.addEventListener('change', function() {
                    const dateValue = this.value;
                    if (dateValue) {
                        const dateObj = new Date(dateValue);
                        const day = dateObj.getDate();
                        // Get week number (1-4, or 5 if needed)
                        const weekNum = Math.ceil(day / 7);
                        let weekText = '';
                        switch (weekNum) {
                            case 1: weekText = '1st Week'; break;
                            case 2: weekText = '2nd Week'; break;
                            case 3: weekText = '3rd Week'; break;
                            case 4: weekText = '4th Week'; break;
                            case 5: weekText = '5th Week'; break;
                            default: weekText = '';
                        }
                        weekDisplay.value = weekText;
                    } else {
                        weekDisplay.value = '';
                    }
                });
            }
        });

        // Dynamic textbook and chapter dropdowns
        document.addEventListener('DOMContentLoaded', function() {
            const textbooks = <?php echo json_encode($textbooks); ?>;
            const chapters = <?php echo json_encode($chapters); ?>;
            const subjectSelect = document.querySelector('select[name="subject_id"]');
            const textbookSelect = document.querySelector('select[name="textbook"]');
            const chapterSelect = document.querySelector('select[name="chapter"]');

            if (subjectSelect && textbookSelect && chapterSelect) {
                subjectSelect.addEventListener('change', function() {
                    const subjectId = this.value;
                    textbookSelect.innerHTML = '<option value="">Select Textbook</option>';
                    chapterSelect.innerHTML = '<option value="">Please select textbook first</option>';
                    if (textbooks[subjectId]) {
                        textbooks[subjectId].forEach(function(book) {
                            textbookSelect.innerHTML += `<option value="${book}">${book}</option>`;
                        });
                    }
                });

                textbookSelect.addEventListener('change', function() {
                    const subjectId = subjectSelect.value;
                    const textbook = this.value;
                    chapterSelect.innerHTML = '<option value="">Select Chapter</option>';
                    chapters.forEach(function(chap) {
                        if (chap.subject_id == subjectId && chap.textbook == textbook) {
                            chapterSelect.innerHTML += `<option value="${chap.chapter_number}">${chap.chapter_number} ${chap.chapter_title}</option>`;
                        }
                    });
                });
            }
        });

        // Fill button logic
        document.querySelectorAll('.fill-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('class_id').value = this.dataset.class;
                document.getElementById('subject_id').value = this.dataset.subject;
                document.getElementById('subject_id').dispatchEvent(new Event('change'));
                setTimeout(() => {
                    document.getElementById('textbook').value = this.dataset.textbook;
                    document.getElementById('textbook').dispatchEvent(new Event('change'));
                    setTimeout(() => {
                        document.getElementById('chapter').value = this.dataset.chapter;
                    }, 100);
                }, 100);
                document.getElementById('topic').value = this.dataset.topic;
                document.getElementById('dateInput').value = this.dataset.date;
                document.getElementById('startTimeInput').value = this.dataset.start_time;
                document.getElementById('endTimeInput').value = this.dataset.end_time;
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

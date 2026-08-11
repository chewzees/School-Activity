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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid record ID.');
}
$record_id = intval($_GET['id']);

// Fetch the record and teacher name
$sql = "SELECT tr.*, u.full_name AS teacher_name FROM teaching_records tr LEFT JOIN users u ON tr.teacher_id = u.id WHERE tr.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $record_id);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
if (!$record) {
    die('Record not found.');
}

// Calculate duration
$start = strtotime($record['start_time']);
$end = strtotime($record['end_time']);
$duration = ($end && $start) ? round(($end - $start) / 60) : 0;

?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Teaching Record - e-RPH</title>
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

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            margin-bottom: 1.5rem;
        }

        .card:hover {
            transform: translateY(-2px);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
            padding: 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .info-row {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
            min-width: 120px;
        }

        .info-value {
            color: #212529;
            font-weight: 500;
        }

        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            font-size: 1.1rem;
        }

        .section-title i {
            margin-right: 0.5rem;
        }

        .notes-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            min-height: 60px;
            border-left: 4px solid var(--primary-color);
        }

        .duration-badge {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-left: 1rem;
        }

        .action-bar {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .breadcrumb-link {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .breadcrumb-link:hover {
            color: var(--primary-hover);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }

            .card-header {
                padding: 1rem;
            }

            .action-bar {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }

            .info-label {
                min-width: 100px;
            }
        }

        /* Print styles */
        @media print {
            .action-bar {
                display: none;
            }

            .breadcrumb-link {
                display: none;
            }

            .card {
                box-shadow: none;
                border: 1px solid #dee2e6;
            }
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="container py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 fade-in">
        <div>
            <a href="teach_records.php" class="breadcrumb-link mb-2 d-inline-block">
                <i class="fas fa-arrow-left me-2"></i>Back to Records List
            </a>
            <h2 class="mb-1">Teaching Record Details</h2>
            <p class="text-muted mb-0">View detailed information about this teaching session</p>
        </div>
    </div>

    <!-- Main Record Card -->
    <div class="card fade-in-delay-1">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="mb-2"><?php echo htmlspecialchars($record['topic']); ?></h4>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-calendar me-2"></i>
                        <?php echo htmlspecialchars($record['date']); ?>
                        <span class="mx-2">•</span>
                        <i class="fas fa-clock me-2"></i>
                        <?php echo htmlspecialchars($record['start_time']); ?> - <?php echo htmlspecialchars($record['end_time']); ?>
                        <span class="duration-badge">
                            <i class="fas fa-hourglass-half me-1"></i><?php echo $duration; ?> minutes
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <!-- Basic Information Section -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <h6 class="section-title">
                        <i class="fas fa-info-circle"></i>Basic Information
                    </h6>
                    <div class="info-row d-flex">
                        <span class="info-label">Class:</span>
                        <span class="info-value"><?php echo htmlspecialchars($record['class_name']); ?></span>
                    </div>
                    <div class="info-row d-flex">
                        <span class="info-label">Subject:</span>
                        <span class="info-value"><?php echo htmlspecialchars($record['subject']); ?></span>
                    </div>
                    <div class="info-row d-flex">
                        <span class="info-label">Week:</span>
                        <span class="info-value"><?php echo htmlspecialchars($record['week']); ?></span>
                    </div>
                    <div class="info-row d-flex">
                        <span class="info-label">Teacher:</span>
                        <span class="info-value"><?php echo htmlspecialchars($record['teacher_name']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <h6 class="section-title">
                        <i class="fas fa-book"></i>Teaching Content
                    </h6>
                    <div class="info-row d-flex">
                        <span class="info-label">Textbook:</span>
                        <span class="info-value"><?php echo htmlspecialchars($record['textbook']); ?></span>
                    </div>
                    <div class="info-row d-flex">
                        <span class="info-label">Chapter:</span>
                        <span class="info-value"><?php echo htmlspecialchars($record['chapter']); ?></span>
                    </div>
                    <div class="info-row d-flex">
                        <span class="info-label">Created:</span>
                        <span class="info-value"><?php echo htmlspecialchars($record['created_at']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Notes Section -->
            <div class="mb-4 fade-in-delay-2">
                <h6 class="section-title">
                    <i class="fas fa-sticky-note"></i>Teaching Notes
                </h6>
                <div class="notes-box">
                    <?php if (!empty($record['notes'])): ?>
                        <?php echo nl2br(htmlspecialchars($record['notes'])); ?>
                    <?php else: ?>
                        <em class="text-muted">No notes provided for this session.</em>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-bar">
                <a href="edit_record.php?id=<?php echo $record['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit me-2"></i>Edit Record
                </a>
                <button onclick="window.print();" class="btn btn-outline-secondary">
                    <i class="fas fa-print me-2"></i>Print Record
                </button>
                <a href="delete_record.php?id=<?php echo $record['id']; ?>" 
                   class="btn btn-outline-danger" 
                   onclick="return confirm('Are you sure you want to delete this teaching record? This action cannot be undone.');">
                    <i class="fas fa-trash-alt me-2"></i>Delete Record
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Stats Card -->
    <div class="row">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-clock fa-2x text-primary mb-2"></i>
                    <h5 class="card-title">Duration</h5>
                    <p class="card-text"><?php echo $duration; ?> minutes</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-chalkboard-teacher fa-2x text-success mb-2"></i>
                    <h5 class="card-title">Teacher</h5>
                    <p class="card-text"><?php echo htmlspecialchars($record['teacher_name']); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-graduation-cap fa-2x text-warning mb-2"></i>
                    <h5 class="card-title">Class</h5>
                    <p class="card-text"><?php echo htmlspecialchars($record['class_name']); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Add smooth scrolling and better UX
document.addEventListener('DOMContentLoaded', function() {
    // Add tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Add confirmation for delete action
    const deleteBtn = document.querySelector('.btn-outline-danger');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this teaching record? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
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
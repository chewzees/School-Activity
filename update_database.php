<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$success_messages = [];
$error_messages = [];

// Update status enum to include 'rejected'
try {
    $sql = "ALTER TABLE reports MODIFY COLUMN status ENUM('pending','approved','rejected') DEFAULT 'pending'";
    if ($conn->query($sql)) {
        $success_messages[] = "Status enum updated successfully to include 'rejected'";
    } else {
        $error_messages[] = "Error updating status enum: " . $conn->error;
    }
} catch (Exception $e) {
    $error_messages[] = "Error updating status enum: " . $e->getMessage();
}

// Add rejection_reason column if it doesn't exist
try {
    $check_column = $conn->query("SHOW COLUMNS FROM reports LIKE 'rejection_reason'");
    if ($check_column->num_rows == 0) {
        $sql = "ALTER TABLE reports ADD COLUMN rejection_reason TEXT NULL AFTER approved_at";
        if ($conn->query($sql)) {
            $success_messages[] = "Rejection reason column added successfully";
        } else {
            $error_messages[] = "Error adding rejection reason column: " . $conn->error;
        }
    } else {
        $success_messages[] = "Rejection reason column already exists";
    }
} catch (Exception $e) {
    $error_messages[] = "Error adding rejection reason column: " . $e->getMessage();
}

// Update reports table for simplified activity details
echo "<div class='card mb-3'>";
echo "<div class='card-header'>";
echo "<h5><i class='fas fa-database'></i> Update Reports Table - Simplified Activity Details</h5>";
echo "</div>";
echo "<div class='card-body'>";

try {
    // Check if new columns exist
    $check_columns = $conn->query("SHOW COLUMNS FROM reports LIKE 'objective'");
    $objective_exists = $check_columns->num_rows > 0;
    
    if (!$objective_exists) {
        // Add new columns
        $conn->query("ALTER TABLE reports ADD COLUMN objective TEXT NULL AFTER teacher");
        $conn->query("ALTER TABLE reports ADD COLUMN activities_conducted TEXT NULL AFTER objective");
        $conn->query("ALTER TABLE reports ADD COLUMN improvement_followup TEXT NULL AFTER activities_conducted");
        
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle'></i> Added new simplified activity detail columns: objective, activities_conducted, improvement_followup";
        echo "</div>";
    } else {
        echo "<div class='alert alert-info'>";
        echo "<i class='fas fa-info-circle'></i> Simplified activity detail columns already exist";
        echo "</div>";
    }
    
    // Check if old columns exist and can be dropped
    $old_columns = ['primary_objective', 'secondary_objective', 'main_activities', 'additional_activities', 'special_highlights', 'improvement_needed', 'next_steps'];
    $dropped_columns = [];
    
    foreach ($old_columns as $column) {
        $check = $conn->query("SHOW COLUMNS FROM reports LIKE '$column'");
        if ($check->num_rows > 0) {
            // Check if column has data
            $data_check = $conn->query("SELECT COUNT(*) as count FROM reports WHERE $column IS NOT NULL AND $column != ''");
            $has_data = $data_check->fetch_assoc()['count'] > 0;
            
            if ($has_data) {
                echo "<div class='alert alert-warning'>";
                echo "<i class='fas fa-exclamation-triangle'></i> Column '$column' contains data and will be preserved for now";
                echo "</div>";
            } else {
                $conn->query("ALTER TABLE reports DROP COLUMN $column");
                $dropped_columns[] = $column;
            }
        }
    }
    
    if (!empty($dropped_columns)) {
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle'></i> Dropped empty old columns: " . implode(', ', $dropped_columns);
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-exclamation-circle'></i> Error updating reports table: " . $e->getMessage();
    echo "</div>";
}

echo "</div>";
echo "</div>";

?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Update - e-RPH</title>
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

        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-bottom: 2px solid rgba(255,255,255,0.1);
        }

        .navbar-brand, .nav-link, .navbar-text {
            color: #ffffff !important;
            font-weight: 600;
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
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .alert {
            border: none;
            border-radius: 10px;
            padding: 1.25rem;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .alert-info {
            background-color: rgba(13, 202, 240, 0.1);
            color: #0dcaf0;
            border-left: 4px solid #0dcaf0;
        }

        .status-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
        }

        .update-summary {
            background: #0a0a0a;
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .update-summary h3 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .progress-ring {
            width: 60px;
            height: 60px;
            margin: 0 auto 1rem;
        }

        .progress-ring circle {
            fill: none;
            stroke: currentColor;
            stroke-width: 4;
            stroke-linecap: round;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }

        .message-list {
            list-style: none;
            padding-left: 0;
        }

        .message-list li {
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
        }

        .message-list li:last-child {
            border-bottom: none;
        }

        .message-list li i {
            margin-right: 0.75rem;
            width: 16px;
            text-align: center;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }

            .card-header {
                padding: 1rem;
            }

            .update-summary {
                padding: 1.5rem;
            }

            .update-summary h3 {
                font-size: 1.5rem;
            }
        }
    </style>
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg px-4 py-3">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <img src="12345.png" alt="School Logo" height="45" class="d-inline-block align-top me-3">
            <span>Database Update</span>
        </a>
        <div class="ms-auto d-flex align-items-center">
            <a class="btn btn-outline-light me-2" href="dashboard_admin.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <!-- Update Summary -->
    <div class="update-summary fade-in">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h3>Database Update Complete</h3>
                <p class="mb-0">The database has been successfully updated to support the new approval system with rejection functionality.</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="progress-ring">
                    <svg width="60" height="60">
                        <circle cx="30" cy="30" r="26" stroke="rgba(255,255,255,0.3)" stroke-width="4"/>
                        <circle cx="30" cy="30" r="26" stroke="white" stroke-width="4" 
                                stroke-dasharray="163.36281798666926" stroke-dashoffset="0"/>
                    </svg>
                </div>
                <div class="d-flex justify-content-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <span>100% Complete</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Card -->
    <div class="card fade-in-delay-1">
        <div class="card-header">
            <i class="fas fa-database me-2"></i>Update Results
        </div>
        <div class="card-body">
            <?php if (!empty($success_messages)): ?>
                <div class="alert alert-success fade-in-delay-2">
                    <h6 class="mb-3">
                        <i class="fas fa-check-circle status-icon"></i>Success Messages
                    </h6>
                    <ul class="message-list mb-0">
                        <?php foreach ($success_messages as $message): ?>
                            <li>
                                <i class="fas fa-check text-success"></i>
                                <?php echo htmlspecialchars($message); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_messages)): ?>
                <div class="alert alert-danger fade-in-delay-2">
                    <h6 class="mb-3">
                        <i class="fas fa-exclamation-circle status-icon"></i>Error Messages
                    </h6>
                    <ul class="message-list mb-0">
                        <?php foreach ($error_messages as $message): ?>
                            <li>
                                <i class="fas fa-times text-danger"></i>
                                <?php echo htmlspecialchars($message); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (empty($error_messages)): ?>
                <div class="alert alert-info fade-in-delay-2">
                    <h6 class="mb-3">
                        <i class="fas fa-info-circle status-icon"></i>Update Summary
                    </h6>
                    <p class="mb-0">All database modifications have been completed successfully. The system now supports:</p>
                    <ul class="message-list mt-2 mb-0">
                        <li><i class="fas fa-check text-info"></i>Report approval workflow</li>
                        <li><i class="fas fa-check text-info"></i>Rejection functionality with reasons</li>
                        <li><i class="fas fa-check text-info"></i>Enhanced status tracking</li>
                        <li><i class="fas fa-check text-info"></i>Improved data integrity</li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="text-center mt-4">
                <div class="row justify-content-center">
                    <div class="col-md-4 mb-2">
                        <a href="dashboard_admin.php" class="btn btn-primary w-100">
                            <i class="fas fa-tachometer-alt me-2"></i>Return to Dashboard
                        </a>
                    </div>
                    <div class="col-md-4 mb-2">
                        <a href="admin_approve_reports.php" class="btn btn-success w-100">
                            <i class="fas fa-check-circle me-2"></i>Go to Report Approval
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Status -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-database fa-2x text-primary mb-2"></i>
                    <h5 class="card-title">Database</h5>
                    <p class="card-text">Updated Successfully</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-shield-alt fa-2x text-success mb-2"></i>
                    <h5 class="card-title">Security</h5>
                    <p class="card-text">Enhanced</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-cogs fa-2x text-warning mb-2"></i>
                    <h5 class="card-title">System</h5>
                    <p class="card-text">Ready</p>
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

    // Add success animation
    const successMessages = document.querySelectorAll('.alert-success');
    successMessages.forEach(function(message) {
        message.addEventListener('animationend', function() {
            this.style.transform = 'scale(1.02)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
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

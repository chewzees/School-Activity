<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
	header("Location: index.php");
	exit();
}

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($report_id <= 0) {
	die('Invalid report id');
}

// Fetch report
$stmt = $conn->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
if (!$report) {
	die('Report not found');
}

// Access control: admin can view all; teacher can view only own
$role = $_SESSION['role'] ?? '';
$user_id = $_SESSION['user_id'];
if ($role !== 'admin') {
	if ($role !== 'teacher' || (int)$report['author_id'] !== (int)$user_id) {
		die('Access denied');
	}
}

// Fetch demographics
$demo_stmt = $conn->prepare("SELECT * FROM report_demographics WHERE report_id = ?");
$demo_stmt->bind_param("i", $report_id);
$demo_stmt->execute();
$demo = $demo_stmt->get_result()->fetch_assoc();

// Fetch participants
$parts_stmt = $conn->prepare("SELECT * FROM student_participants WHERE report_id = ? ORDER BY id");
$parts_stmt->bind_param("i", $report_id);
$parts_stmt->execute();
$participants = $parts_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch files
$files_stmt = $conn->prepare("SELECT * FROM report_files WHERE report_id = ? ORDER BY id");
$files_stmt->bind_param("i", $report_id);
$files_stmt->execute();
$files = $files_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Separate photos and achievements
$photos = array_filter($files, function($f) { return isset($f['file_type']) && $f['file_type'] === 'photo'; });
$achievements = array_filter($files, function($f) { return isset($f['file_type']) && $f['file_type'] === 'achievement'; });
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>(function(){try{var t=localStorage.getItem("kokurikulum-theme");if(t!=="light"&&t!=="dark"){t=(window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light";}document.documentElement.setAttribute("data-theme",t);}catch(e){document.documentElement.setAttribute("data-theme","light");}})();</script>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Report - e-RPH</title>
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
            padding: 1rem 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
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

		.image-card {
			transition: transform 0.3s ease, box-shadow 0.3s ease;
			cursor: pointer;
            border-radius: 12px;
            overflow: hidden;
		}

		.image-card:hover {
			transform: translateY(-5px);
			box-shadow: 0 8px 25px rgba(0,0,0,0.15);
		}

		.image-card img {
			transition: transform 0.3s ease;
            width: 100%;
            height: 200px;
            object-fit: cover;
		}

		.image-card:hover img {
			transform: scale(1.05);
		}

		.file-type-badge {
			position: absolute;
			top: 10px;
			right: 10px;
			background: rgba(0,0,0,0.7);
			color: white;
			padding: 2px 8px;
			border-radius: 12px;
			font-size: 11px;
			text-transform: uppercase;
            font-weight: 500;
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
            min-width: 140px;
        }

        .info-value {
            color: #212529;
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

        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 0.5rem;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 2rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }

            .info-label {
                min-width: 120px;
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
            <h2 class="mb-1">Activity Report</h2>
            <p class="text-muted mb-0">Detailed view of the activity report</p>
        </div>
        <a href="<?php echo ($role==='admin'?'dashboard_admin.php':'dashboard_user.php'); ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
        </a>
	</div>

    <!-- Basic Info Card -->
    <div class="card fade-in-delay-1">
        <div class="card-header">
            <i class="fas fa-info-circle me-2"></i>Basic Information
        </div>
		<div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Activity Title:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['title']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Event Type:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['event_type']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="status-badge status-<?php echo $report['status']; ?>">
                                <i class="fas fa-<?php echo $report['status'] === 'approved' ? 'check' : ($report['status'] === 'rejected' ? 'times' : 'clock'); ?> me-1"></i>
                                <?php echo ucfirst($report['status']); ?>
					</span>
					<?php if ($report['status'] === 'rejected' && !empty($report['rejection_reason'])): ?>
                                <br><small class="text-danger mt-1 d-block"><strong>Reason:</strong> <?php echo htmlspecialchars($report['rejection_reason']); ?></small>
					<?php endif; ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Teacher in Charge:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['teacher']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Start Date:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['activity_date']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">End Date:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['end_date']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Location:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['location']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Level:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['level']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Organization:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['organization']); ?></span>
                    </div>
				</div>
				<?php if (!empty($report['other_organizer'])): ?>
                <div class="col-md-6">
                    <div class="info-row d-flex">
                        <span class="info-label">Other Organizer:</span>
                        <span class="info-value"><?php echo htmlspecialchars($report['other_organizer']); ?></span>
                    </div>
                </div>
				<?php endif; ?>
			</div>
		</div>
	</div>

    <!-- Objectives & Details Card -->
    <div class="card fade-in-delay-2">
        <div class="card-header">
            <i class="fas fa-bullseye me-2"></i>Objectives & Details
        </div>
		<div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="section-title">
                            <i class="fas fa-target"></i>Primary Objective
                        </h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($report['primary_objective'] ?? '')); ?></p>
                    </div>
                    <div class="mb-3">
                        <h6 class="section-title">
                            <i class="fas fa-bullseye"></i>Secondary Objective
                        </h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($report['secondary_objective'] ?? '')); ?></p>
                    </div>
                    <div class="mb-3">
                        <h6 class="section-title">
                            <i class="fas fa-tasks"></i>Main Activities
                        </h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($report['main_activities'] ?? '')); ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="section-title">
                            <i class="fas fa-star"></i>Special Highlights
                        </h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($report['special_highlights'] ?? '')); ?></p>
                    </div>
                    <div class="mb-3">
                        <h6 class="section-title">
                            <i class="fas fa-tools"></i>Improvement Needed
                        </h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($report['improvement_needed'] ?? '')); ?></p>
                    </div>
                    <div class="mb-3">
                        <h6 class="section-title">
                            <i class="fas fa-arrow-right"></i>Next Steps
                        </h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($report['next_steps'] ?? '')); ?></p>
                    </div>
                </div>
            </div>
		</div>
	</div>

	<div class="row">
        <!-- Demographics Card -->
		<div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-users me-2"></i>Participant Demographics
                </div>
				<div class="card-body">
					<?php if ($demo): ?>
                    <div class="table-responsive">
					<table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Male</th>
                                    <th>Female</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Malay</strong></td>
                                    <td><?php echo (int)$demo['malay_m']; ?></td>
                                    <td><?php echo (int)$demo['malay_f']; ?></td>
                                    <td><strong><?php echo (int)$demo['malay_m'] + (int)$demo['malay_f']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Chinese</strong></td>
                                    <td><?php echo (int)$demo['chinese_m']; ?></td>
                                    <td><?php echo (int)$demo['chinese_f']; ?></td>
                                    <td><strong><?php echo (int)$demo['chinese_m'] + (int)$demo['chinese_f']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Indian</strong></td>
                                    <td><?php echo (int)$demo['indian_m']; ?></td>
                                    <td><?php echo (int)$demo['indian_f']; ?></td>
                                    <td><strong><?php echo (int)$demo['indian_m'] + (int)$demo['indian_f']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Other</strong></td>
                                    <td><?php echo (int)$demo['other_m']; ?></td>
                                    <td><?php echo (int)$demo['other_f']; ?></td>
                                    <td><strong><?php echo (int)$demo['other_m'] + (int)$demo['other_f']; ?></strong></td>
                                </tr>
                                <tr class="table-primary">
                                    <td><strong>Total</strong></td>
                                    <td><strong><?php echo (int)$demo['malay_m'] + (int)$demo['chinese_m'] + (int)$demo['indian_m'] + (int)$demo['other_m']; ?></strong></td>
                                    <td><strong><?php echo (int)$demo['malay_f'] + (int)$demo['chinese_f'] + (int)$demo['indian_f'] + (int)$demo['other_f']; ?></strong></td>
                                    <td><strong><?php echo (int)$demo['total_participants']; ?></strong></td>
                                </tr>
                            </tbody>
					</table>
                    </div>
					<?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <h6>No demographic data available</h6>
                        <p class="mb-0">Demographic information was not provided for this report.</p>
                    </div>
					<?php endif; ?>
				</div>
			</div>
		</div>
        <!-- Achievements Card -->
        <div class="col-md-6">
            <?php if (!empty($achievements)): ?>
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-trophy me-2"></i>Achievements
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach ($achievements as $achievement): ?>
                        <div class="col-md-4">
                            <div class="image-card position-relative" onclick="openImageModal('<?php echo htmlspecialchars($achievement['file_path']); ?>')">
                                <img src="<?php echo htmlspecialchars($achievement['file_path']); ?>" alt="Achievement" class="img-fluid">
                                <div class="file-type-badge">Achievement</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-trophy me-2"></i>Achievements
                </div>
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fas fa-trophy"></i>
                        <h6>No achievements available</h6>
                        <p class="mb-0">No achievements were uploaded for this activity.</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Activity Photos Card at the bottom -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-images me-2"></i>Activity Photos
        </div>
        <div class="card-body">
            <?php if (!empty($photos)): ?>
            <div class="row g-3">
                <?php foreach ($photos as $photo): ?>
                <div class="col-md-3">
                    <div class="image-card position-relative" onclick="openImageModal('<?php echo htmlspecialchars($photo['file_path']); ?>')">
                        <img src="<?php echo htmlspecialchars($photo['file_path']); ?>" alt="Activity Photo" class="img-fluid">
                        <div class="file-type-badge">Photo</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-images"></i>
                <h6>No photos available</h6>
                <p class="mb-0">No photos were uploaded for this activity.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalLabel">Activity Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" alt="Activity Image" class="img-fluid" style="max-height: 70vh;">
            </div>
		</div>
	</div>
</div>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openImageModal(imageSrc) {
    document.getElementById('modalImage').src = imageSrc;
    var modal = new bootstrap.Modal(document.getElementById('imageModal'));
    modal.show();
}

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


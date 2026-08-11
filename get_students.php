<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get search query
$search = $_GET['search'] ?? '';

if (empty($search) || strlen($search) < 2) {
    echo json_encode([]);
    exit();
}

try {
    // Search students by name or student number
    $sql = "SELECT s.*, c.class_name, c.grade 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.full_name LIKE ? OR s.student_number LIKE ? 
            ORDER BY s.full_name 
            LIMIT 20";
    
    $stmt = $conn->prepare($sql);
    $searchTerm = "%$search%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
                    $students[] = [
                'id' => $row['id'],
                'name' => $row['full_name'],
                'student_id' => $row['student_number'],
                'class' => $row['class_name'] ? $row['class_name'] : 'Unassigned',
                'gender' => $row['gender'],
                'race' => $row['race'] ?? 'Malay',
                'religion' => $row['religion'] ?? 'Islam'
            ];
    }
    
    echo json_encode($students);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>

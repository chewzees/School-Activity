<?php
session_start();
require_once 'db_connect.php';

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = clean_input($_POST['username']);
    $password = clean_input($_POST['password']);
    
    // Query to check user credentials
    $query = "SELECT * FROM users WHERE username = ? AND password = ? AND status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        // Login successful
        $user = $result->fetch_assoc();
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Update last login timestamp
        $update_query = "UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("i", $user['id']);
        $update_stmt->execute();
        
        // Redirect based on role
        if ($user['role'] == 'admin') {
            header("Location: dashboard_admin.php");
        } elseif ($user['role'] == 'principal') {
            header("Location: dashboard_principal.php");
        } else {
            header("Location: dashboard_user.php");
        }
        exit();
    } else {
        // Login failed
        header("Location: index.php?error=1");
        exit();
    }
} else {
    // If someone tries to access this file directly
    header("Location: index.php");
    exit();
}
?> 
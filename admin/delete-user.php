<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Don't allow deleting yourself
    if ($id != $_SESSION['user_id']) {
        // Get user info first
        $user_check = $database->query("SELECT role_id FROM users WHERE id = $id");
        if ($user_check && $user_check->num_rows > 0) {
            $user_data = $user_check->fetch_assoc();
            
            // Delete from users table (cascade will handle related tables)
            $database->query("DELETE FROM users WHERE id = $id");
            
            // Log the action
            $log_stmt = $database->prepare("
                INSERT INTO audit_logs (user_id, action, table_name, record_id) 
                VALUES (?, 'Delete', 'users', ?)
            ");
            $log_stmt->bind_param("ii", $_SESSION['user_id'], $id);
            $log_stmt->execute();
        }
    }
}

header("location: users.php");
exit;
?>
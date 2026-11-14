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
    
    // Update appointment status to Cancelled instead of deleting
    $database->query("UPDATE appointments SET status = 'Cancelled' WHERE id = $id");
    
    // Log the action
    $log_stmt = $database->prepare("
        INSERT INTO audit_logs (user_id, action, table_name, record_id) 
        VALUES (?, 'Update', 'appointments', ?)
    ");
    $log_stmt->bind_param("ii", $_SESSION['user_id'], $id);
    $log_stmt->execute();
    
    header("location: appointment.php?cancelled=1");
    exit;
}

header("location: appointment.php");
exit;
?>
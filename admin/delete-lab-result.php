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
    
    // Get file path to delete file if exists
    $result = $database->query("SELECT file_path FROM laboratory_results WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($row['file_path'] && file_exists('../' . $row['file_path'])) {
            unlink('../' . $row['file_path']);
        }
    }
    
    // Delete from database
    $database->query("DELETE FROM laboratory_results WHERE id = $id");
    
    // Log the action
    $log_stmt = $database->prepare("
        INSERT INTO audit_logs (user_id, action, table_name, record_id) 
        VALUES (?, 'Delete', 'laboratory_results', ?)
    ");
    $log_stmt->bind_param("ii", $_SESSION['user_id'], $id);
    $log_stmt->execute();
    
    header("location: lab-results.php?deleted=1");
    exit;
}

header("location: lab-results.php");
exit;
?>
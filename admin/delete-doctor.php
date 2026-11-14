<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

if ($_GET) {
    // Import database
    include("../connection.php");
    $id = $_GET["id"];
    
    // FIX: Get user_id from doctors table
    $result = $database->query("SELECT user_id FROM doctors WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $user_id = $row["user_id"];
        
        // Delete from doctors table
        $database->query("DELETE FROM doctors WHERE id = $id");
        
        // Delete from users table (cascade will handle rest)
        $database->query("DELETE FROM users WHERE id = $user_id");
    }
    
    header("location: doctors.php");
}
?>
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
    
    // FIX: Use schedules table (plural) with scheduleid
    $sql = $database->query("DELETE FROM schedules WHERE scheduleid = '$id'");
    
    header("location: schedule.php");
}
?>
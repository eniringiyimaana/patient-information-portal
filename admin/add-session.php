<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

if ($_POST) {
    // Import database
    include("../connection.php");
    
    $title = $_POST["title"];
    $docid = $_POST["docid"];
    $nop = $_POST["nop"];
    $date = $_POST["date"];
    $time = $_POST["time"];
    
    // Insert into schedules table
    $sql = "INSERT INTO schedules (doctor_id, title, scheduledate, scheduletime, capacity) 
            VALUES ($docid, '$title', '$date', '$time', $nop)";
    $database->query($sql);
    
    header("location: schedule.php?action=session-added&title=" . urlencode($title));
    exit;
}
?>
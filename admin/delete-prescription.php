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
    $database->query("DELETE FROM prescriptions WHERE id = $id");
}

header("location: prescriptions.php?deleted=1");
exit;
?>
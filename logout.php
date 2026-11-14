<?php
session_start();

// Import database and functions
include("connection.php");
include("includes/functions.php");

// Log logout if user is logged in
if (isset($_SESSION['user_id'])) {
    logLogout($database, $_SESSION['user_id']);
}

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login
header('Location: login.php');
exit;
?>
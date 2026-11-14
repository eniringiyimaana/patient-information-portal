<?php
// Database configuration
// For XAMPP: use "localhost"
// For Docker: use "db"

$servername = "localhost";  // Changed from "db"
$username = "root";  
$password = ""; 
$dbname = "edoc"; 

// Create connection
$database = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($database->connect_error) {
    die("Connection failed: " . $database->connect_error);
}

// Set charset to UTF-8 for proper data handling
$database->set_charset("utf8");
?>
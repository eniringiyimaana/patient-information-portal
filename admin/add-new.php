<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

if ($_POST) {
    $name = $_POST['name'];
    $nic = $_POST['nic'];
    $spec = $_POST['spec'];
    $email = $_POST['email'];
    $tele = $_POST['Tele'];
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    
    if ($password == $cpassword) {
        $error = '3';
        
        // Check if email already exists in users table
        $result = $database->query("SELECT * FROM users WHERE email = '$email'");
        if ($result && $result->num_rows == 1) {
            $error = '1';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert into users table
            $sql1 = "INSERT INTO users (email, password, first_name, last_name, phone, role_id, is_active) 
                     VALUES ('$email', '$hashed_password', '$name', '', '$tele', 3, 1)";
            $database->query($sql1);
            
            // Get the user_id
            $user_id = $database->insert_id;
            
            // Insert into doctors table
            $sql2 = "INSERT INTO doctors (user_id, doctor_number, specialization, license_number, phone) 
                     VALUES ($user_id, CONCAT('DOC-', $user_id), $spec, '$nic', '$tele')";
            $database->query($sql2);
            
            $error = '4';
        }
    } else {
        $error = '2';
    }
} else {
    $error = '3';
}

header("location: doctors.php?action=add&error=" . $error);
exit;
?>
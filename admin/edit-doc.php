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
    $oldemail = $_POST["oldemail"];
    $spec = $_POST['spec'];
    $email = $_POST['email'];
    $tele = $_POST['Tele'];
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    $id = $_POST['id00'];
    
    if ($password == $cpassword) {
        $error = '3';
        
        // FIX: Check if email already exists for another user
        $result = $database->query("SELECT id FROM users WHERE email = '$email' AND email != '$oldemail'");
        if ($result && $result->num_rows > 0) {
            $error = '1';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update users table
            $sql1 = "UPDATE users SET email = '$email', password = '$hashed_password', 
                     first_name = '$name', phone = '$tele' WHERE email = '$oldemail'";
            $database->query($sql1);
            
            // Get user_id
            $result = $database->query("SELECT id FROM users WHERE email = '$email'");
            if ($result && $result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $user_id = $user['id'];
                
                // Update doctors table
                $sql2 = "UPDATE doctors SET specialization = $spec, license_number = '$nic', phone = '$tele' 
                         WHERE user_id = $user_id";
                $database->query($sql2);
            }
            
            $error = '4';
        }
    } else {
        $error = '2';
    }

    header("location: doctors.php?action=edit&error=" . $error . "&id=" . $id);
}
?>
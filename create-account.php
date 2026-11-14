<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/animations.css">  
    <link rel="stylesheet" href="css/main.css">  
    <link rel="stylesheet" href="css/signup.css">
        
    <title>Create Account</title>
    <style>
        .container{
            animation: transitionIn-X 0.5s;
        }
    </style>
</head>
<body>
<?php

//learn from w3schools.com
//Unset all the server side variables

session_start();

$_SESSION["user"]="";
$_SESSION["usertype"]="";

// Set the new timezone
date_default_timezone_set('Africa/Kampala');
$date = date('Y-m-d');

$_SESSION["date"]=$date;

//import database
include("connection.php");

if($_POST){

    $fname = $_SESSION['personal']['fname'] ?? '';
    $lname = $_SESSION['personal']['lname'] ?? '';
    $name = $fname." ".$lname;
    $address = $_SESSION['personal']['address'] ?? '';
    $nic = $_SESSION['personal']['nic'] ?? '';
    $dob = $_SESSION['personal']['dob'] ?? '';
    $email = $_POST['newemail'] ?? '';
    $tele = $_POST['tele'] ?? '';
    $newpassword = $_POST['newpassword'] ?? '';
    $cpassword = $_POST['cpassword'] ?? '';
    
    if ($newpassword == $cpassword) {
        // Check if email already exists in users table
        $sqlmain = "SELECT id FROM users WHERE email = ?";
        $stmt = $database->prepare($sqlmain);
        
        if ($stmt === false) {
            $error = '<label for="promter" class="form-label" style="color:rgb(255, 62, 62);text-align:center;">Database error: ' . $database->error . '</label>';
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $error = '<label for="promter" class="form-label" style="color:rgb(255, 62, 62);text-align:center;">Already have an account for this Email address.</label>';
            } else {
                // Hash the password
                $hashed_password = password_hash($newpassword, PASSWORD_DEFAULT);
                
                // Start transaction
                $database->begin_transaction();
                
                try {
                    // Insert into users table
                    $sql = "INSERT INTO users (email, password, first_name, last_name, phone, role_id, is_active, created_at) 
                            VALUES (?, ?, ?, ?, ?, 2, 1, NOW())";
                    $stmt = $database->prepare($sql);
                    
                    if ($stmt === false) {
                        throw new Exception("Failed to prepare user insert: " . $database->error);
                    }
                    
                    $stmt->bind_param("sssss", $email, $hashed_password, $fname, $lname, $tele);
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to insert user: " . $stmt->error);
                    }
                    
                    $user_id = $database->insert_id;
                    
                    // Generate patient number
                    $patient_number = 'PAT-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                    
                    // Insert into patients table
                    $sql_patient = "INSERT INTO patients (user_id, patient_number, date_of_birth, gender, address, phone, registration_date, admission_status) 
                                   VALUES (?, ?, ?, 'Other', ?, ?, CURDATE(), 'Outpatient')";
                    $stmt_patient = $database->prepare($sql_patient);
                    
                    if ($stmt_patient === false) {
                        throw new Exception("Failed to prepare patient insert: " . $database->error);
                    }
                    
                    $stmt_patient->bind_param("issss", $user_id, $patient_number, $dob, $address, $tele);
                    
                    if (!$stmt_patient->execute()) {
                        throw new Exception("Failed to insert patient: " . $stmt_patient->error);
                    }
                    
                    // Commit transaction
                    $database->commit();
                    
                    // Set session variables
                    $_SESSION["user"] = $email;
                    $_SESSION["usertype"] = "p";
                    $_SESSION["username"] = $fname;
                    $_SESSION["user_id"] = $user_id;
                    $_SESSION["role"] = "patient";
                    
                    // Redirect to patient dashboard
                    header('Location: patient/index.php');
                    exit();
                    
                } catch (Exception $e) {
                    // Rollback on error
                    $database->rollback();
                    $error = '<label for="promter" class="form-label" style="color:rgb(255, 62, 62);text-align:center;">Error: ' . $e->getMessage() . '</label>';
                }
            }
            $stmt->close();
        }
    } else {
        $error = '<label for="promter" class="form-label" style="color:rgb(255, 62, 62);text-align:center;">Password Confirmation Error! Reconfirm Password</label>';
    }
} else {
    $error = '<label for="promter" class="form-label"></label>';
}

?>

<center>
<div class="container">
    <table border="0" style="width: 69%;">
        <tr>
            <td colspan="2">
                <p class="header-text">Let's Get Started</p>
                <p class="sub-text">It's Okay, Now Create User Account.</p>
            </td>
        </tr>
        <tr>
            <form action="" method="POST">
            <td class="label-td" colspan="2">
                <label for="newemail" class="form-label">Email: </label>
            </td>
        </tr>
        <tr>
            <td class="label-td" colspan="2">
                <input type="email" name="newemail" class="input-text" placeholder="Email Address" required>
            </td>
        </tr>
        <tr>
            <td class="label-td" colspan="2">
                <label for="tele" class="form-label">Mobile Number: </label>
            </td>
        </tr>
        <tr>
            <td class="label-td" colspan="2">
                <input type="tel" name="tele" class="input-text" placeholder="ex: 0712345678" pattern="[0]{1}[0-9]{9}">
            </td>
        </tr>
        <tr>
            <td class="label-td" colspan="2">
                <label for="newpassword" class="form-label">Create New Password: </label>
            </td>
        </tr>
        <tr>
            <td class="label-td" colspan="2">
                <input type="password" name="newpassword" class="input-text" placeholder="New Password" required>
            </td>
        </tr>
        <tr>
            <td class="label-td" colspan="2">
                <label for="cpassword" class="form-label">Confirm Password: </label>
            </td>
        </tr>
        <tr>
            <td class="label-td" colspan="2">
                <input type="password" name="cpassword" class="input-text" placeholder="Confirm Password" required>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <?php echo $error ?? ''; ?>
            </td>
        </tr>
        <tr>
            <td>
                <input type="reset" value="Reset" class="login-btn btn-primary-soft btn">
            </td>
            <td>
                <input type="submit" value="Sign Up" class="login-btn btn-primary btn">
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <br>
                <label for="" class="sub-text" style="font-weight: 280;">Already have an account? </label>
                <a href="login.php" class="hover-link1 non-style-link">Login</a>
                <br><br><br>
            </td>
        </tr>
        </form>
        </tr>
    </table>
</div>
</center>
</body>
</html>
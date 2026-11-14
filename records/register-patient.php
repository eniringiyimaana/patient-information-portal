<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Register Patient';

// Include header
include('includes/header.php');

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['register'])) {
    $first_name = $database->real_escape_string($_POST['first_name']);
    $last_name = $database->real_escape_string($_POST['last_name']);
    $email = $database->real_escape_string($_POST['email']);
    $phone = $database->real_escape_string($_POST['phone']);
    $gender = $database->real_escape_string($_POST['gender']);
    $date_of_birth = $database->real_escape_string($_POST['date_of_birth']);
    $address = $database->real_escape_string($_POST['address']);
    $city = $database->real_escape_string($_POST['city']);
    $district = $database->real_escape_string($_POST['district']);
    $emergency_name = $database->real_escape_string($_POST['emergency_name']);
    $emergency_phone = $database->real_escape_string($_POST['emergency_phone']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    
    // Validate password
    if ($password != $cpassword) {
        $error = "❌ Passwords do not match!";
    } elseif (strlen($password) < 3) {
        $error = "❌ Password must be at least 3 characters long!";
    } else {
        // Check if email already exists
        $check = $database->query("SELECT id FROM users WHERE email = '$email'");
        if ($check && $check->num_rows > 0) {
            $error = "❌ Email already exists!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert into users table (role_id = 2 for patient)
            $sql1 = "INSERT INTO users (email, password, first_name, last_name, phone, role_id, is_active) 
                     VALUES ('$email', '$hashed_password', '$first_name', '$last_name', '$phone', 2, 1)";
            $database->query($sql1);
            
            // Get user_id
            $user_id = $database->insert_id;
            
            // Generate patient number
            $patient_number = 'PAT-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
            
            // Insert into patients table
            $sql2 = "INSERT INTO patients (
                user_id, patient_number, date_of_birth, gender, 
                address, city, district, phone,
                emergency_contact_name, emergency_contact_phone
            ) VALUES (
                $user_id, '$patient_number', '$date_of_birth', '$gender',
                '$address', '$city', '$district', '$phone',
                '$emergency_name', '$emergency_phone'
            )";
            
            if ($database->query($sql2)) {
                $success = "✅ Patient registered successfully! Patient #: $patient_number";
            } else {
                $error = "❌ Error: " . $database->error;
            }
        }
    }
}
?>

<div class="page-header">
    <h1>📝 Register Patient</h1>
    <div class="header-actions">
        <a href="patients.php" class="btn btn-secondary">← Back to Patients</a>
    </div>
</div>

<?php if ($success): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:800px; margin:0 auto;">
    <form action="" method="POST">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">First Name *</label>
                <input type="text" name="first_name" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Last Name *</label>
                <input type="text" name="last_name" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Email *</label>
            <input type="email" name="email" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Phone</label>
            <input type="tel" name="phone" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Gender</label>
                <select name="gender" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Date of Birth</label>
                <input type="date" name="date_of_birth" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">District</label>
                <input type="text" name="district" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Address</label>
            <textarea name="address" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:60px; resize:vertical;"></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">City</label>
            <input type="text" name="city" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Emergency Contact Name</label>
                <input type="text" name="emergency_name" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Emergency Contact Phone</label>
                <input type="tel" name="emergency_phone" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <hr style="margin:20px 0; border:1px solid #eee;">
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Password *</label>
                <input type="password" name="password" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Confirm Password *</label>
                <input type="password" name="cpassword" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="register" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Register Patient</button>
            <a href="patients.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
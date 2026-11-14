<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Edit Profile';

// Include header
include('includes/header.php');

// Get patient info
$stmt = $database->prepare("
    SELECT u.*, p.* 
    FROM users u 
    JOIN patients p ON u.id = p.user_id 
    WHERE u.id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['update'])) {
    $first_name = $database->real_escape_string($_POST['first_name']);
    $last_name = $database->real_escape_string($_POST['last_name']);
    $phone = $database->real_escape_string($_POST['phone']);
    $address = $database->real_escape_string($_POST['address']);
    $city = $database->real_escape_string($_POST['city']);
    $district = $database->real_escape_string($_POST['district']);
    $gender = $database->real_escape_string($_POST['gender']);
    $date_of_birth = $database->real_escape_string($_POST['date_of_birth']);
    $emergency_name = $database->real_escape_string($_POST['emergency_name']);
    $emergency_phone = $database->real_escape_string($_POST['emergency_phone']);
    $email = $database->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    
    // Check if email exists for another user
    $check = $database->query("SELECT id FROM users WHERE email = '$email' AND id != " . $_SESSION['user_id']);
    if ($check && $check->num_rows > 0) {
        $error = "❌ Email already used by another account.";
    } else {
        // Update users table
        $sql = "UPDATE users SET email = '$email', first_name = '$first_name', last_name = '$last_name', phone = '$phone'";
        
        // Update password if provided
        if (!empty($password)) {
            if ($password == $cpassword) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $sql .= ", password = '$hashed'";
            } else {
                $error = "❌ Passwords do not match!";
            }
        }
        
        if (empty($error)) {
            $sql .= " WHERE id = " . $_SESSION['user_id'];
            $database->query($sql);
            
            // Update patients table
            $sql2 = "UPDATE patients SET 
                        address = '$address', city = '$city', district = '$district', 
                        gender = '$gender', date_of_birth = '$date_of_birth',
                        emergency_contact_name = '$emergency_name', 
                        emergency_contact_phone = '$emergency_phone'
                     WHERE user_id = " . $_SESSION['user_id'];
            $database->query($sql2);
            
            $success = "✅ Profile updated successfully!";
            
            // Refresh data
            $stmt = $database->prepare("SELECT u.*, p.* FROM users u JOIN patients p ON u.id = p.user_id WHERE u.id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        }
    }
}
?>

<div class="page-header">
    <h1>✏️ Edit Profile</h1>
    <div class="header-actions">
        <a href="profile.php" class="btn btn-secondary">← Back to Profile</a>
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
                <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Last Name *</label>
                <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Email *</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Phone</label>
            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Gender</label>
                <select name="gender" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Male" <?php echo ($user['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($user['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo ($user['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Date of Birth</label>
                <input type="date" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">District</label>
                <input type="text" name="district" value="<?php echo htmlspecialchars($user['district'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Address</label>
            <textarea name="address" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:60px; resize:vertical;"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">City</label>
            <input type="text" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Emergency Contact Name</label>
                <input type="text" name="emergency_name" value="<?php echo htmlspecialchars($user['emergency_contact_name'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Emergency Contact Phone</label>
                <input type="tel" name="emergency_phone" value="<?php echo htmlspecialchars($user['emergency_contact_phone'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <hr style="margin:20px 0; border:1px solid #eee;">
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">New Password (leave blank to keep current)</label>
                <input type="password" name="password" placeholder="Enter new password" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Confirm Password</label>
                <input type="password" name="cpassword" placeholder="Confirm new password" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="update" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Update Profile</button>
            <a href="profile.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Settings';

// Include header
include('includes/header.php');

// Get doctor info
$stmt = $database->prepare("
    SELECT u.*, d.* 
    FROM users u 
    JOIN doctors d ON u.id = d.user_id 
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
    $email = $database->real_escape_string($_POST['email']);
    $specialization = intval($_POST['specialization']);
    $license_number = $database->real_escape_string($_POST['license_number']);
    $years_of_experience = intval($_POST['years_of_experience']);
    $consultation_fee = floatval($_POST['consultation_fee']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    
    // Check if email exists for another user
    $check = $database->query("SELECT id FROM users WHERE email = '$email' AND id != " . $_SESSION['user_id']);
    if ($check && $check->num_rows > 0) {
        $error = "❌ Email already used by another account.";
    } else {
        // Update users table
        $sql = "UPDATE users SET email = '$email', first_name = '$first_name', last_name = '$last_name', phone = '$phone'";
        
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
            
            // Update doctors table
            $sql2 = "UPDATE doctors SET 
                        specialization = $specialization,
                        license_number = '$license_number',
                        years_of_experience = $years_of_experience,
                        consultation_fee = $consultation_fee
                     WHERE user_id = " . $_SESSION['user_id'];
            $database->query($sql2);
            
            $success = "✅ Profile updated successfully!";
            
            // Refresh data
            $stmt = $database->prepare("SELECT u.*, d.* FROM users u JOIN doctors d ON u.id = d.user_id WHERE u.id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        }
    }
}

// Get specialties for dropdown
$specialties = $database->query("SELECT * FROM specialties ORDER BY sname ASC");
?>

<div class="page-header">
    <h1>⚙️ Settings</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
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
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Specialization</label>
                <select name="specialization" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="0">Select Specialization</option>
                    <?php while ($s = $specialties->fetch_assoc()): ?>
                        <option value="<?php echo $s['id']; ?>" <?php echo ($user['specialization'] ?? 0) == $s['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($s['sname']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">License Number</label>
                <input type="text" name="license_number" value="<?php echo htmlspecialchars($user['license_number'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Years of Experience</label>
                <input type="number" name="years_of_experience" value="<?php echo htmlspecialchars($user['years_of_experience'] ?? 0); ?>" min="0" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Consultation Fee (LKR)</label>
            <input type="number" name="consultation_fee" value="<?php echo htmlspecialchars($user['consultation_fee'] ?? 0); ?>" min="0" step="0.01" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <hr style="margin:20px 0; border:1px solid #eee;">
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">New Password</label>
                <input type="password" name="password" placeholder="Enter new password" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Confirm Password</label>
                <input type="password" name="cpassword" placeholder="Confirm new password" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="update" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Update Profile</button>
            <a href="index.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
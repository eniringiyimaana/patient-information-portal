<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

// Set compatibility session variables
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = $_SESSION['email'] ?? 'admin@edoc.com';
}
if (!isset($_SESSION['usertype'])) {
    $_SESSION['usertype'] = 'a';
}

$page_title = 'Edit User';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: users.php");
    exit;
}

// Get user data
$sql = "SELECT u.*, r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.id = $id";
$result = $database->query($sql);

if (!$result || $result->num_rows == 0) {
    header("location: users.php");
    exit;
}
$user = $result->fetch_assoc();

// Get user profile data if exists (patient, doctor, or nurse)
$profile_data = null;
$profile_table = '';

// Determine which profile table to use
if ($user['role_id'] == 2) { // Patient
    $profile_result = $database->query("SELECT * FROM patients WHERE user_id = $id");
    if ($profile_result && $profile_result->num_rows > 0) {
        $profile_data = $profile_result->fetch_assoc();
        $profile_table = 'patients';
    }
} elseif ($user['role_id'] == 3) { // Doctor
    $profile_result = $database->query("SELECT * FROM doctors WHERE user_id = $id");
    if ($profile_result && $profile_result->num_rows > 0) {
        $profile_data = $profile_result->fetch_assoc();
        $profile_table = 'doctors';
    }
} elseif ($user['role_id'] == 4) { // Nurse
    $profile_result = $database->query("SELECT * FROM nurses WHERE user_id = $id");
    if ($profile_result && $profile_result->num_rows > 0) {
        $profile_data = $profile_result->fetch_assoc();
        $profile_table = 'nurses';
    }
}

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['update'])) {
    $first_name = $database->real_escape_string($_POST['first_name']);
    $last_name = $database->real_escape_string($_POST['last_name']);
    $email = $database->real_escape_string($_POST['email']);
    $phone = $database->real_escape_string($_POST['phone']);
    $role_id = intval($_POST['role_id']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    
    // Check if email already exists for another user
    $check = $database->query("SELECT id FROM users WHERE email = '$email' AND id != $id");
    if ($check && $check->num_rows > 0) {
        $error = "❌ Email already used by another account!";
    } else {
        // Build update query
        $update_fields = "first_name = '$first_name', last_name = '$last_name', email = '$email', phone = '$phone', role_id = $role_id, is_active = $is_active";
        
        // Update password if provided
        if (!empty($password)) {
            if ($password == $cpassword) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_fields .= ", password = '$hashed_password'";
            } else {
                $error = "❌ Passwords do not match!";
            }
        }
        
        if (empty($error)) {
            $sql = "UPDATE users SET $update_fields WHERE id = $id";
            if ($database->query($sql)) {
                $success = "✅ User updated successfully!";
                // Refresh user data
                $sql = "SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = $id";
                $result = $database->query($sql);
                $user = $result->fetch_assoc();
                
                // Log the action
                $log_stmt = $database->prepare("
                    INSERT INTO audit_logs (user_id, action, table_name, record_id) 
                    VALUES (?, 'Update', 'users', ?)
                ");
                $log_stmt->bind_param("ii", $_SESSION['user_id'], $id);
                $log_stmt->execute();
            } else {
                $error = "❌ Error: " . $database->error;
            }
        }
    }
}

// Get all roles for dropdown
$roles = $database->query("SELECT * FROM roles ORDER BY role_name");
?>

<div class="page-header">
    <h1>✏️ Edit User</h1>
    <div class="header-actions">
        <a href="users.php" class="btn btn-secondary">← Back to Users</a>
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
    <div style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:8px;">
        <p style="margin:0;"><strong>User ID:</strong> #<?php echo $user['id']; ?></p>
        <p style="margin:0;"><strong>Current Role:</strong> <?php echo ucfirst(str_replace('_', ' ', $user['role_name'])); ?></p>
        <p style="margin:0;"><strong>Status:</strong> <?php echo $user['is_active'] ? '✅ Active' : '❌ Inactive'; ?></p>
        <p style="margin:0;"><strong>Joined:</strong> <?php echo $user['created_at']; ?></p>
    </div>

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

        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Role *</label>
            <select name="role_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <?php while ($role = $roles->fetch_assoc()): ?>
                    <option value="<?php echo $role['id']; ?>" <?php echo $role['id'] == $user['role_id'] ? 'selected' : ''; ?>>
                        <?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div style="margin-bottom:20px; display:flex; align-items:center; gap:10px;">
            <input type="checkbox" name="is_active" id="is_active" value="1" <?php echo $user['is_active'] ? 'checked' : ''; ?> style="width:20px; height:20px; cursor:pointer;">
            <label for="is_active" style="font-weight:600; color:#333; cursor:pointer;">✅ Active Account</label>
        </div>

        <?php if ($profile_data && $profile_table == 'patients'): ?>
            <hr style="margin:20px 0; border:1px solid #eee;">
            <h3 style="color:#1a3a5c;">👤 Patient Details</h3>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Patient #</label>
                    <p style="padding:10px 15px; background:#f8f9fa; border-radius:8px; margin:0;"><?php echo htmlspecialchars($profile_data['patient_number']); ?></p>
                </div>
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Date of Birth</label>
                    <p style="padding:10px 15px; background:#f8f9fa; border-radius:8px; margin:0;"><?php echo htmlspecialchars($profile_data['date_of_birth'] ?? 'N/A'); ?></p>
                </div>
            </div>
        <?php elseif ($profile_data && $profile_table == 'doctors'): ?>
            <hr style="margin:20px 0; border:1px solid #eee;">
            <h3 style="color:#1a3a5c;">👨‍⚕️ Doctor Details</h3>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-bottom:20px;">
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Doctor #</label>
                    <p style="padding:10px 15px; background:#f8f9fa; border-radius:8px; margin:0;"><?php echo htmlspecialchars($profile_data['doctor_number']); ?></p>
                </div>
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">License</label>
                    <p style="padding:10px 15px; background:#f8f9fa; border-radius:8px; margin:0;"><?php echo htmlspecialchars($profile_data['license_number'] ?? 'N/A'); ?></p>
                </div>
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Experience</label>
                    <p style="padding:10px 15px; background:#f8f9fa; border-radius:8px; margin:0;"><?php echo htmlspecialchars($profile_data['years_of_experience'] ?? '0'); ?> years</p>
                </div>
            </div>
        <?php elseif ($profile_data && $profile_table == 'nurses'): ?>
            <hr style="margin:20px 0; border:1px solid #eee;">
            <h3 style="color:#1a3a5c;">👩‍⚕️ Nurse Details</h3>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Nurse #</label>
                    <p style="padding:10px 15px; background:#f8f9fa; border-radius:8px; margin:0;"><?php echo htmlspecialchars($profile_data['nurse_number']); ?></p>
                </div>
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Unit</label>
                    <p style="padding:10px 15px; background:#f8f9fa; border-radius:8px; margin:0;"><?php echo htmlspecialchars($profile_data['unit'] ?? 'N/A'); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <hr style="margin:20px 0; border:1px solid #eee;">

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">New Password</label>
                <input type="password" name="password" placeholder="Enter new password (leave blank to keep current)" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Confirm Password</label>
                <input type="password" name="cpassword" placeholder="Confirm new password" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:flex; gap:15px;">
            <button type="submit" name="update" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Save Changes</button>
            <a href="users.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
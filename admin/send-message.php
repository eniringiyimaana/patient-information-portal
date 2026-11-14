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

$page_title = 'Send Notification';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$success = '';
$error = '';

// Get users for dropdown
$users = $database->query("
    SELECT id, first_name, last_name, email, role_id 
    FROM users 
    WHERE is_active = 1 
    ORDER BY first_name ASC
");

// Get roles for dropdown
$roles = $database->query("SELECT * FROM roles ORDER BY role_name");

// Handle form submission
if ($_POST && isset($_POST['submit'])) {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $role_id = isset($_POST['role_id']) ? intval($_POST['role_id']) : 0;
    $title = $database->real_escape_string($_POST['title']);
    $message = $database->real_escape_string($_POST['message']);
    $type = $database->real_escape_string($_POST['type']);
    $link = $database->real_escape_string($_POST['link'] ?? '');
    
    // Determine which users to send to
    $target_users = [];
    
    if ($user_id > 0) {
        // Send to specific user
        $target_users[] = $user_id;
    } elseif ($role_id > 0) {
        // Send to all users with specific role
        $role_users = $database->query("SELECT id FROM users WHERE role_id = $role_id AND is_active = 1");
        while ($u = $role_users->fetch_assoc()) {
            $target_users[] = $u['id'];
        }
    } else {
        // Send to all users
        $all_users = $database->query("SELECT id FROM users WHERE is_active = 1");
        while ($u = $all_users->fetch_assoc()) {
            $target_users[] = $u['id'];
        }
    }
    
    if (empty($target_users)) {
        $error = "❌ No users found to send notification to.";
    } else {
        $sent_count = 0;
        foreach ($target_users as $uid) {
            $stmt = $database->prepare("
                INSERT INTO notifications (user_id, title, message, type, link) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issss", $uid, $title, $message, $type, $link);
            if ($stmt->execute()) {
                $sent_count++;
            }
        }
        
        if ($sent_count > 0) {
            $success = "✅ Notification sent to $sent_count user(s)!";
        } else {
            $error = "❌ Failed to send notifications.";
        }
    }
}
?>

<div class="page-header">
    <h1>📨 Send Notification</h1>
    <div class="header-actions">
        <a href="notifications.php" class="btn btn-secondary" style="padding:8px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">← Back</a>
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

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:700px; margin:0 auto;">
    <p style="color:#6c7a8a; margin-bottom:20px;">Send notifications to patients, doctors, or all users</p>
    
    <div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px; border-left:4px solid #4a90d9;">
        <p style="margin:5px 0; font-size:14px; color:#555;">
            <strong>📌 Tip:</strong> Select "Specific User" to send to one person, "Role" to send to all users with that role, or leave both empty to send to everyone.
        </p>
    </div>
    
    <form action="" method="POST">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label for="user_id" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👤 Specific User</label>
                <select name="user_id" id="user_id" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="0">-- All Users --</option>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <option value="<?php echo $u['id']; ?>">
                            <?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name'] . ' (' . $u['email'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label for="role_id" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👥 Or Send to Role</label>
                <select name="role_id" id="role_id" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="0">-- All Roles --</option>
                    <?php while ($r = $roles->fetch_assoc()): ?>
                        <option value="<?php echo $r['id']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $r['role_name'])); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="title" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📌 Title *</label>
            <input type="text" name="title" id="title" placeholder="Notification title" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label for="type" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📂 Type</label>
                <select name="type" id="type" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="General">General</option>
                    <option value="Appointment">Appointment</option>
                    <option value="Lab Result">Lab Result</option>
                    <option value="Prescription">Prescription</option>
                    <option value="System">System</option>
                </select>
            </div>
            <div>
                <label for="link" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">🔗 Link (Optional)</label>
                <input type="text" name="link" id="link" placeholder="e.g., appointment.php" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="message" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Message *</label>
            <textarea name="message" id="message" placeholder="Write your notification message..." required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:120px; resize:vertical;"></textarea>
        </div>
        
        <div style="display:flex; gap:15px; margin-top:20px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">📨 Send Notification</button>
            <a href="notifications.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
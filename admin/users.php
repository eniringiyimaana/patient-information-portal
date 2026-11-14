<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

// ============================================
// PROCESS ACTIONS BEFORE ANY OUTPUT
// ============================================

// Handle user activation/deactivation
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($id != $_SESSION['user_id']) {
        $database->query("UPDATE users SET is_active = NOT is_active WHERE id = $id");
    }
    header("location: users.php");
    exit;
}

// Handle user deletion
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($id != $_SESSION['user_id']) {
        $user_check = $database->query("SELECT role_id FROM users WHERE id = $id");
        if ($user_check && $user_check->num_rows > 0) {
            $database->query("DELETE FROM users WHERE id = $id");
        }
    }
    header("location: users.php");
    exit;
}

// Handle Add User
// ============================================
// HANDLE ADD USER - FIXED VERSION
// ============================================

if ($_POST && isset($_POST['add_user'])) {
    $first_name = $database->real_escape_string($_POST['first_name']);
    $last_name = $database->real_escape_string($_POST['last_name']);
    $email = $database->real_escape_string($_POST['email']);
    $phone = $database->real_escape_string($_POST['phone']);
    $role_id = intval($_POST['role_id']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validate
    $error = '';
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error = "❌ Please fill in all required fields!";
    } elseif ($password != $cpassword) {
        $error = "❌ Passwords do not match!";
    } elseif (strlen($password) < 3) {
        $error = "❌ Password must be at least 3 characters!";
    } else {
        // Check if email already exists
        $check = $database->query("SELECT id FROM users WHERE email = '$email'");
        if ($check && $check->num_rows > 0) {
            $error = "❌ Email already exists!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Start transaction
            $database->begin_transaction();
            
            try {
                // Insert user
                $sql = "INSERT INTO users (email, password, first_name, last_name, phone, role_id, is_active) 
                        VALUES ('$email', '$hashed_password', '$first_name', '$last_name', '$phone', $role_id, $is_active)";
                
                if (!$database->query($sql)) {
                    throw new Exception("Failed to create user: " . $database->error);
                }
                
                $user_id = $database->insert_id;
                
                // Get role name
                $role_result = $database->query("SELECT role_name FROM roles WHERE id = $role_id");
                if (!$role_result || $role_result->num_rows == 0) {
                    throw new Exception("Invalid role selected!");
                }
                
                $role_data = $role_result->fetch_assoc();
                $role_name = $role_data['role_name'];
                
                // Create role-specific record based on role
                $role_success = true;
                $role_error = '';
                
                switch ($role_name) {
                    case 'patient':
                        // Generate patient number
                        $patient_number = 'PAT-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                        $sql_role = "INSERT INTO patients (user_id, patient_number, registration_date, admission_status) 
                                   VALUES ($user_id, '$patient_number', CURDATE(), 'Outpatient')";
                        if (!$database->query($sql_role)) {
                            $role_success = false;
                            $role_error = "Failed to create patient record: " . $database->error;
                        }
                        break;
                        
                    case 'doctor':
                        // Generate doctor number
                        $doctor_number = 'DOC-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                        $sql_role = "INSERT INTO doctors (user_id, doctor_number) 
                                   VALUES ($user_id, '$doctor_number')";
                        if (!$database->query($sql_role)) {
                            $role_success = false;
                            $role_error = "Failed to create doctor record: " . $database->error;
                        }
                        break;
                        
                    case 'nurse':
                        // Generate nurse number
                        $nurse_number = 'NUR-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                        $sql_role = "INSERT INTO nurses (user_id, nurse_number) 
                                   VALUES ($user_id, '$nurse_number')";
                        if (!$database->query($sql_role)) {
                            $role_success = false;
                            $role_error = "Failed to create nurse record: " . $database->error;
                        }
                        break;
                        
                    case 'records_officer':
                        // No separate table for records officer
                        break;
                        
                    case 'lab_technician':
                        // No separate table for lab technician
                        break;
                        
                    case 'pharmacist':
                        // No separate table for pharmacist
                        break;
                        
                    default:
                        // No specific table for this role
                        break;
                }
                
                if (!$role_success) {
                    throw new Exception($role_error);
                }
                
                // Log the action
                $log_stmt = $database->prepare("
                    INSERT INTO audit_logs (user_id, action, table_name, record_id) 
                    VALUES (?, 'Insert', 'users', ?)
                ");
                $log_stmt->bind_param("ii", $_SESSION['user_id'], $user_id);
                $log_stmt->execute();
                
                // Commit transaction
                $database->commit();
                
                $success_message = "✅ User added successfully! (ID: $user_id)";
                
                // Clear form data
                $first_name = $last_name = $email = $phone = '';
                
            } catch (Exception $e) {
                // Rollback on error
                $database->rollback();
                $error = "❌ Error: " . $e->getMessage();
            }
        }
    }
}

// Set compatibility session variables
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = $_SESSION['email'] ?? 'admin@edoc.com';
}
if (!isset($_SESSION['usertype'])) {
    $_SESSION['usertype'] = 'a';
}

$page_title = 'User Management';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get statistics
$total_users = $database->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$active_users = $database->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch_assoc()['count'];
$inactive_users = $database->query("SELECT COUNT(*) as count FROM users WHERE is_active = 0")->fetch_assoc()['count'];

// Get roles for dropdown
$roles = $database->query("SELECT * FROM roles ORDER BY role_name");

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(u.email LIKE '%$search%' OR u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR r.role_name LIKE '%$search%')";
}
if (isset($_GET['role']) && !empty($_GET['role'])) {
    $role = $database->real_escape_string($_GET['role']);
    $where[] = "r.role_name = '$role'";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = $_GET['status'] == 'active' ? 1 : 0;
    $where[] = "u.is_active = $status";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT u.*, r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        $where_clause
        ORDER BY u.id DESC";
$result = $database->query($sql);

$updated = isset($_GET['updated']) ? true : false;
?>

<div class="page-header">
    <h1>👥 User Management</h1>
    <div class="header-actions">
        <button onclick="openAddUserForm()" class="btn btn-success">➕ Add User</button>
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<?php if (isset($success_message)): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        <?php echo $success_message; ?>
    </div>
<?php endif; ?>

<?php if (isset($error) && !empty($error)): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<?php if ($updated): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ User updated successfully!
    </div>
<?php endif; ?>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_users; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Users</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $active_users; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Active</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $inactive_users; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Inactive</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search users..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="flex:1; min-width:150px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <select name="role" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Roles</option>
            <option value="admin" <?php echo (isset($_GET['role']) && $_GET['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
            <option value="patient" <?php echo (isset($_GET['role']) && $_GET['role'] == 'patient') ? 'selected' : ''; ?>>Patient</option>
            <option value="doctor" <?php echo (isset($_GET['role']) && $_GET['role'] == 'doctor') ? 'selected' : ''; ?>>Doctor</option>
            <option value="nurse" <?php echo (isset($_GET['role']) && $_GET['role'] == 'nurse') ? 'selected' : ''; ?>>Nurse</option>
            <option value="records_officer" <?php echo (isset($_GET['role']) && $_GET['role'] == 'records_officer') ? 'selected' : ''; ?>>Records Officer</option>
            <option value="lab_technician" <?php echo (isset($_GET['role']) && $_GET['role'] == 'lab_technician') ? 'selected' : ''; ?>>Lab Technician</option>
            <option value="pharmacist" <?php echo (isset($_GET['role']) && $_GET['role'] == 'pharmacist') ? 'selected' : ''; ?>>Pharmacist</option>
        </select>
        <select name="status" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Status</option>
            <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo (isset($_GET['status']) && $_GET['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
        </select>
        <button type="submit" style="padding:10px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="users.php" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Users Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">ID</th>
                <th class="table-headin">Name</th>
                <th class="table-headin">Email</th>
                <th class="table-headin">Role</th>
                <th class="table-headin">Status</th>
                <th class="table-headin">Last Login</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $is_self = ($row['id'] == $_SESSION['user_id']);
                    $status_class = $row['is_active'] ? '#28a745' : '#dc3545';
                    $status_text = $row['is_active'] ? '✅ Active' : '❌ Inactive';
                    $role_class = str_replace('_', ' ', $row['role_name']);
                ?>
                    <tr>
                        <td style="text-align:center;"><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td>
                            <span style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:12px; font-weight:600; background:<?php echo $row['role_name'] == 'admin' ? '#dc3545' : ($row['role_name'] == 'patient' ? '#28a745' : ($row['role_name'] == 'doctor' ? '#4a90d9' : ($row['role_name'] == 'nurse' ? '#17a2b8' : '#6c7a8a'))); ?>; color:white;">
                                <?php echo ucfirst($role_class); ?>
                            </span>
                        </td>
                        <td><span style="color:<?php echo $status_class; ?>; font-weight:600;"><?php echo $status_text; ?></span></td>
                        <td style="font-size:12px;"><?php echo $row['last_login'] ?? 'Never'; ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">
                                <a href="edit-user.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-primary" style="padding:4px 12px; font-size:12px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">✏️ Edit</button>
                                </a>
                                <?php if (!$is_self): ?>
                                    <a href="users.php?toggle=1&id=<?php echo $row['id']; ?>" class="non-style-link">
                                        <button class="btn <?php echo $row['is_active'] ? 'btn-danger' : 'btn-success'; ?>" style="padding:4px 12px; font-size:12px; background:<?php echo $row['is_active'] ? '#dc3545' : '#28a745'; ?>; color:white; border:none; border-radius:5px; cursor:pointer;">
                                            <?php echo $row['is_active'] ? '🔴 Deactivate' : '🟢 Activate'; ?>
                                        </button>
                                    </a>
                                    <a href="users.php?delete=1&id=<?php echo $row['id']; ?>" class="non-style-link" onclick="return confirm('Delete this user? This action cannot be undone!')">
                                        <button class="btn btn-danger" style="padding:4px 12px; font-size:12px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️</button>
                                    </a>
                                <?php else: ?>
                                    <span style="font-size:11px; color:#6c7a8a;">(You)</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:#6c7a8a;">No users found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ============================================ -->
<!-- ADD USER POPUP FORM -->
<!-- ============================================ -->
<div id="addUserPopup" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; overflow-y:auto; padding:50px 20px;">
    <div style="max-width:600px; margin:0 auto; background:white; border-radius:12px; padding:30px; position:relative; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
        <button onclick="closeAddUserForm()" style="position:absolute; top:15px; right:20px; background:transparent; border:none; font-size:28px; cursor:pointer; color:#999;">&times;</button>
        <h2 style="margin:0 0 20px 0; color:#1a3a5c;">➕ Add New User</h2>
        
        <form action="" method="POST">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">First Name *</label>
                    <input type="text" name="first_name" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Last Name *</label>
                    <input type="text" name="last_name" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                </div>
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Email *</label>
                <input type="email" name="email" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Phone</label>
                <input type="tel" name="phone" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Role *</label>
                <select name="role_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Role</option>
                    <?php 
                    $roles_query = $database->query("SELECT * FROM roles ORDER BY role_name");
                    while ($role = $roles_query->fetch_assoc()): ?>
                        <option value="<?php echo $role['id']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Password *</label>
                    <input type="password" name="password" required minlength="3" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Confirm Password *</label>
                    <input type="password" name="cpassword" required minlength="3" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                </div>
            </div>
            
            <div style="margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                <input type="checkbox" name="is_active" id="is_active" value="1" checked style="width:20px; height:20px; cursor:pointer;">
                <label for="is_active" style="font-weight:600; color:#333; cursor:pointer;">✅ Active Account</label>
            </div>
            
            <div style="display:flex; gap:15px;">
                <button type="submit" name="add_user" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Add User</button>
                <button type="reset" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">🔄 Reset</button>
                <button type="button" onclick="closeAddUserForm()" style="padding:12px 30px; background:#dc3545; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- JavaScript -->
<script>
function openAddUserForm() {
    document.getElementById('addUserPopup').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeAddUserForm() {
    document.getElementById('addUserPopup').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close popup when clicking outside
document.getElementById('addUserPopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddUserForm();
    }
});
</script>

<?php include('includes/footer.php'); ?>
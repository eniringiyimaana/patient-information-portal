<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Settings';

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

// Handle delete account request
if (isset($_GET['delete_account']) && $_GET['delete_account'] == 1) {
    // Delete patient record
    $database->query("DELETE FROM patients WHERE user_id = " . $_SESSION['user_id']);
    // Delete user record
    $database->query("DELETE FROM users WHERE id = " . $_SESSION['user_id']);
    // Logout
    session_destroy();
    header("Location: ../login.php");
    exit;
}
?>

<div class="page-header">
    <h1>⚙️ Settings</h1>
    <div class="header-actions">
        <a href="profile.php" class="btn btn-secondary">← Back</a>
    </div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
    <!-- Account Settings -->
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:25px;">
        <h3 style="margin:0 0 15px 0; color:#1a3a5c;">👤 Account Settings</h3>
        <div style="display:grid; gap:10px;">
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <span style="color:#6c7a8a;">Name</span>
                <span style="font-weight:500;"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <span style="color:#6c7a8a;">Email</span>
                <span style="font-weight:500;"><?php echo htmlspecialchars($user['email']); ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <span style="color:#6c7a8a;">Phone</span>
                <span style="font-weight:500;"><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <span style="color:#6c7a8a;">Patient #</span>
                <span style="font-weight:500;"><?php echo htmlspecialchars($user['patient_number']); ?></span>
            </div>
            <div style="margin-top:15px;">
                <a href="edit-profile.php" class="btn btn-primary" style="display:block; text-align:center; padding:10px; background:#4a90d9; color:white; text-decoration:none; border-radius:5px;">✏️ Edit Profile</a>
            </div>
        </div>
    </div>

    <!-- Account Actions -->
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:25px;">
        <h3 style="margin:0 0 15px 0; color:#1a3a5c;">🔒 Account Actions</h3>
        <div style="display:grid; gap:10px;">
            <div style="padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <p style="margin:0 0 5px 0; font-weight:600; color:#333;">Change Password</p>
                <p style="font-size:13px; color:#6c7a8a; margin:0 0 10px 0;">Update your password for better security</p>
                <a href="edit-profile.php#password" class="btn btn-secondary" style="display:inline-block; padding:8px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">🔑 Change Password</a>
            </div>
            <div style="padding:10px 0;">
                <p style="margin:0 0 5px 0; font-weight:600; color:#dc3545;">⚠️ Delete Account</p>
                <p style="font-size:13px; color:#6c7a8a; margin:0 0 10px 0;">Permanently delete your account and all data. This action cannot be undone.</p>
                <button onclick="confirmDelete()" class="btn btn-danger" style="padding:8px 20px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️ Delete Account</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; display:none; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:12px; padding:30px; max-width:400px; text-align:center;">
        <h2 style="color:#dc3545;">⚠️ Confirm Delete</h2>
        <p style="color:#6c7a8a; margin:15px 0;">Are you sure you want to delete your account? All your data will be permanently removed.</p>
        <div style="display:flex; gap:15px; justify-content:center;">
            <a href="settings.php?delete_account=1" class="btn btn-danger" style="padding:10px 25px; background:#dc3545; color:white; text-decoration:none; border-radius:5px;">Yes, Delete</a>
            <button onclick="closeDeleteModal()" class="btn btn-secondary" style="padding:10px 25px; background:#6c7a8a; color:white; border:none; border-radius:5px; cursor:pointer;">Cancel</button>
        </div>
    </div>
</div>

<script>
function confirmDelete() {
    document.getElementById('deleteModal').style.display = 'flex';
}
function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}
// Close when clicking outside
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});
</script>

<?php include('includes/footer.php'); ?>
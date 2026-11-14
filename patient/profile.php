<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'My Profile';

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

$full_name = $user['first_name'] . ' ' . $user['last_name'];
$address = ($user['address'] ?? '') . ($user['city'] ? ', ' . $user['city'] : '') . ($user['district'] ? ', ' . $user['district'] : '');
?>

<div class="page-header">
    <h1>👤 My Profile</h1>
    <div class="header-actions">
        <a href="edit-profile.php" class="btn btn-primary">✏️ Edit Profile</a>
    </div>
</div>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:700px; margin:0 auto;">
    <div style="text-align:center; margin-bottom:30px;">
        <img src="../img/user.png" alt="Profile" style="width:120px; height:120px; border-radius:50%;">
        <h2 style="margin:10px 0 5px 0; color:#1a3a5c;"><?php echo htmlspecialchars($full_name); ?></h2>
        <p style="color:#6c7a8a; margin:0;"><?php echo htmlspecialchars($user['patient_number']); ?></p>
    </div>
    
    <div style="display:grid; gap:15px;">
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📧 Email</div>
            <div style="color:#555;"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📞 Phone</div>
            <div style="color:#555;"><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📍 Address</div>
            <div style="color:#555;"><?php echo htmlspecialchars($address ?: 'N/A'); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">⚥ Gender</div>
            <div style="color:#555;"><?php echo htmlspecialchars($user['gender'] ?? 'Not specified'); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">🎂 Date of Birth</div>
            <div style="color:#555;"><?php echo htmlspecialchars($user['date_of_birth'] ?? 'N/A'); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📅 Registered</div>
            <div style="color:#555;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
        </div>
        <?php if ($user['emergency_contact_name']): ?>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">🚨 Emergency Contact</div>
            <div style="color:#555;">
                <?php echo htmlspecialchars($user['emergency_contact_name']); ?>
                <?php if ($user['emergency_contact_phone']): ?>
                    (<?php echo htmlspecialchars($user['emergency_contact_phone']); ?>)
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include('includes/footer.php'); ?>
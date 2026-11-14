<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($patient_id == 0) {
    header("location: patients.php");
    exit;
}

$page_title = 'Verify Patient';

// Include header
include('includes/header.php');

// Get patient info
$patient_info = $database->query("
    SELECT p.*, u.first_name, u.last_name, u.email, u.phone
    FROM patients p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = $patient_id
");
$patient = $patient_info->fetch_assoc();
$full_name = $patient['first_name'] . ' ' . $patient['last_name'];
$is_verified = ($patient['date_of_birth'] && $patient['address']);

$success = '';
$error = '';

// Handle verification
if ($_POST && isset($_POST['verify'])) {
    $date_of_birth = $database->real_escape_string($_POST['date_of_birth']);
    $gender = $database->real_escape_string($_POST['gender']);
    $address = $database->real_escape_string($_POST['address']);
    $city = $database->real_escape_string($_POST['city']);
    $district = $database->real_escape_string($_POST['district']);
    $emergency_name = $database->real_escape_string($_POST['emergency_name']);
    $emergency_phone = $database->real_escape_string($_POST['emergency_phone']);
    
    $sql = "UPDATE patients SET 
                date_of_birth = '$date_of_birth',
                gender = '$gender',
                address = '$address',
                city = '$city',
                district = '$district',
                emergency_contact_name = '$emergency_name',
                emergency_contact_phone = '$emergency_phone'
            WHERE id = $patient_id";
    
    if ($database->query($sql)) {
        $success = "✅ Patient verified successfully!";
        // Refresh data
        $patient_info = $database->query("
            SELECT p.*, u.first_name, u.last_name, u.email, u.phone
            FROM patients p
            JOIN users u ON p.user_id = u.id
            WHERE p.id = $patient_id
        ");
        $patient = $patient_info->fetch_assoc();
        $is_verified = true;
    } else {
        $error = "❌ Error: " . $database->error;
    }
}
?>

<div class="page-header">
    <h1>✅ Verify Patient</h1>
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
    <div style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:8px;">
        <p style="margin:0;"><strong>Patient:</strong> <?php echo htmlspecialchars($full_name); ?></p>
        <p style="margin:0;"><strong>Email:</strong> <?php echo htmlspecialchars($patient['email']); ?></p>
        <p style="margin:0;"><strong>Patient #:</strong> <?php echo htmlspecialchars($patient['patient_number']); ?></p>
        <p style="margin:5px 0 0 0;">
            <span class="status-badge <?php echo $is_verified ? 'status-verified' : 'status-pending'; ?>">
                <?php echo $is_verified ? '✅ Verified' : '⏳ Pending Verification'; ?>
            </span>
        </p>
    </div>
    
    <form action="" method="POST">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Date of Birth *</label>
                <input type="date" name="date_of_birth" value="<?php echo htmlspecialchars($patient['date_of_birth'] ?? ''); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Gender *</label>
                <select name="gender" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Male" <?php echo ($patient['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($patient['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo ($patient['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Address *</label>
            <textarea name="address" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:60px; resize:vertical;"><?php echo htmlspecialchars($patient['address'] ?? ''); ?></textarea>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">City</label>
                <input type="text" name="city" value="<?php echo htmlspecialchars($patient['city'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">District</label>
                <input type="text" name="district" value="<?php echo htmlspecialchars($patient['district'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Emergency Contact Name</label>
                <input type="text" name="emergency_name" value="<?php echo htmlspecialchars($patient['emergency_contact_name'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Emergency Contact Phone</label>
                <input type="tel" name="emergency_phone" value="<?php echo htmlspecialchars($patient['emergency_contact_phone'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="verify" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">✅ Verify Patient</button>
            <a href="patients.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
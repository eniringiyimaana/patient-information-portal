<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Upload Reports';

// Include header
include('includes/header.php');

$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$patient = null;
if ($patient_id > 0) {
    $patient_info = $database->query("
        SELECT p.*, u.first_name, u.last_name
        FROM patients p
        JOIN users u ON p.user_id = u.id
        WHERE p.id = $patient_id
    ");
    if ($patient_info && $patient_info->num_rows > 0) {
        $patient = $patient_info->fetch_assoc();
    }
}

// Get patients for dropdown
$patients = $database->query("
    SELECT p.id, u.first_name, u.last_name, p.patient_number
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name ASC
");

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['upload'])) {
    $patient_id = intval($_POST['patient_id']);
    $report_type = $database->real_escape_string($_POST['report_type']);
    $description = $database->real_escape_string($_POST['description']);
    
    // Handle file upload
    $file_path = '';
    if (isset($_FILES['report_file']) && $_FILES['report_file']['error'] == 0) {
        $upload_dir = '../uploads/reports/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES['report_file']['name']);
        $file_path = 'uploads/reports/' . $file_name;
        move_uploaded_file($_FILES['report_file']['tmp_name'], '../' . $file_path);
        
        $success = "✅ Report uploaded successfully!";
    } else {
        $error = "❌ Please select a file to upload.";
    }
}
?>

<div class="page-header">
    <h1>📤 Upload Reports</h1>
    <div class="header-actions">
        <a href="patients.php" class="btn btn-secondary">← Back</a>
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
    <form action="" method="POST" enctype="multipart/form-data">
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👤 Patient *</label>
            <?php if ($patient): ?>
                <input type="hidden" name="patient_id" value="<?php echo $patient['id']; ?>">
                <p style="background:#f8f9fa; padding:10px; border-radius:5px; margin:0;">
                    <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?>
                    (#<?php echo htmlspecialchars($patient['patient_number']); ?>)
                </p>
            <?php else: ?>
                <select name="patient_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Patient</option>
                    <?php while ($p = $patients->fetch_assoc()): ?>
                        <option value="<?php echo $p['id']; ?>">
                            <?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name'] . ' (#' . $p['patient_number'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            <?php endif; ?>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📂 Report Type *</label>
            <select name="report_type" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <option value="">Select Report Type</option>
                <option value="Lab Report">Lab Report</option>
                <option value="Imaging Report">Imaging Report</option>
                <option value="Medical Summary">Medical Summary</option>
                <option value="Prescription">Prescription</option>
                <option value="Discharge Summary">Discharge Summary</option>
                <option value="Referral Letter">Referral Letter</option>
                <option value="Other">Other</option>
            </select>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Description</label>
            <textarea name="description" placeholder="Brief description of the report..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📎 Select File *</label>
            <input type="file" name="report_file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            <p style="font-size:12px; color:#6c7a8a; margin-top:5px;">Allowed formats: PDF, DOC, DOCX, JPG, PNG (Max 5MB)</p>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="upload" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">📤 Upload Report</button>
            <a href="patients.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
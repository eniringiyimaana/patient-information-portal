<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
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

$page_title = 'Add Medical Record';

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// Get patient info
$patient_info = $database->query("
    SELECT p.*, u.first_name, u.last_name
    FROM patients p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = $patient_id
");
$patient = $patient_info->fetch_assoc();
$full_name = $patient['first_name'] . ' ' . $patient['last_name'];

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['submit'])) {
    $visit_date = $database->real_escape_string($_POST['visit_date']);
    $visit_type = $database->real_escape_string($_POST['visit_type']);
    $diagnosis = $database->real_escape_string($_POST['diagnosis']);
    $symptoms = $database->real_escape_string($_POST['symptoms']);
    $blood_pressure = $database->real_escape_string($_POST['blood_pressure']);
    $heart_rate = $database->real_escape_string($_POST['heart_rate']);
    $temperature = $database->real_escape_string($_POST['temperature']);
    $weight = $database->real_escape_string($_POST['weight']);
    $height = $database->real_escape_string($_POST['height']);
    $notes = $database->real_escape_string($_POST['notes']);
    
    $sql = "INSERT INTO medical_records (
        patient_id, doctor_id, visit_date, visit_type, 
        diagnosis, symptoms, blood_pressure, heart_rate, 
        temperature, weight, height, notes
    ) VALUES (
        $patient_id, $doctor_id, '$visit_date', '$visit_type',
        '$diagnosis', '$symptoms', '$blood_pressure', '$heart_rate',
        '$temperature', '$weight', '$height', '$notes'
    )";
    
    if ($database->query($sql)) {
        $success = "✅ Medical record added successfully!";
    } else {
        $error = "❌ Error: " . $database->error;
    }
}
?>

<div class="page-header">
    <h1>📋 Add Medical Record</h1>
    <div class="header-actions">
        <a href="patient-records.php?id=<?php echo $patient_id; ?>" class="btn btn-secondary">← Back to Patient</a>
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
    <p style="color:#6c7a8a; margin-bottom:20px;">
        <strong>Patient:</strong> <?php echo htmlspecialchars($full_name); ?>
        (<?php echo htmlspecialchars($patient['patient_number']); ?>)
    </p>
    
    <form action="" method="POST">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Visit Date *</label>
                <input type="date" name="visit_date" value="<?php echo date('Y-m-d'); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Visit Type *</label>
                <select name="visit_type" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Outpatient">Outpatient</option>
                    <option value="Inpatient">Inpatient</option>
                    <option value="Emergency">Emergency</option>
                    <option value="Follow-up">Follow-up</option>
                </select>
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Diagnosis</label>
            <input type="text" name="diagnosis" placeholder="Diagnosis" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Symptoms</label>
            <input type="text" name="symptoms" placeholder="Symptoms" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:15px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Blood Pressure</label>
                <input type="text" name="blood_pressure" placeholder="e.g., 120/80" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Heart Rate</label>
                <input type="text" name="heart_rate" placeholder="e.g., 72" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Temperature</label>
                <input type="text" name="temperature" placeholder="e.g., 36.5" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Weight</label>
                    <input type="text" name="weight" placeholder="kg" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Height</label>
                    <input type="text" name="height" placeholder="cm" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                </div>
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Notes</label>
            <textarea name="notes" placeholder="Additional notes..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Save Record</button>
            <a href="patient-records.php?id=<?php echo $patient_id; ?>" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
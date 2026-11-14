<?php
session_start();

// Check if logged in as nurse
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'nurse') {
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

$page_title = 'Add Nursing Note';

// Include header
include('includes/header.php');

$nurse_id = $_SESSION['nurse_id'];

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
    $note_date = $database->real_escape_string($_POST['note_date']);
    $note_time = $database->real_escape_string($_POST['note_time']);
    $subjective = $database->real_escape_string($_POST['subjective']);
    $objective = $database->real_escape_string($_POST['objective']);
    $assessment = $database->real_escape_string($_POST['assessment']);
    $plan = $database->real_escape_string($_POST['plan']);
    $vital_signs = $database->real_escape_string($_POST['vital_signs']);
    
    $sql = "INSERT INTO nursing_notes (
        patient_id, nurse_id, note_date, note_time, 
        subjective, objective, assessment, plan, vital_signs
    ) VALUES (
        $patient_id, $nurse_id, '$note_date', '$note_time',
        '$subjective', '$objective', '$assessment', '$plan', '$vital_signs'
    )";
    
    if ($database->query($sql)) {
        $success = "✅ Nursing note added successfully!";
    } else {
        $error = "❌ Error: " . $database->error;
    }
}
?>

<div class="page-header">
    <h1>📝 Add Nursing Note</h1>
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
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Note Date *</label>
                <input type="date" name="note_date" value="<?php echo date('Y-m-d'); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Note Time *</label>
                <input type="time" name="note_time" value="<?php echo date('H:i'); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Subjective (Patient's reported symptoms)</label>
            <textarea name="subjective" placeholder="What the patient told you..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Objective (What you observed)</label>
            <textarea name="objective" placeholder="Physical findings, observations..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Assessment</label>
            <textarea name="assessment" placeholder="Your clinical assessment..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Plan</label>
            <textarea name="plan" placeholder="Next steps, interventions..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Vital Signs</label>
            <textarea name="vital_signs" placeholder="BP: 120/80, HR: 72, Temp: 36.5, RR: 16, O2: 98%" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:60px; resize:vertical;"></textarea>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Save Note</button>
            <a href="patient-records.php?id=<?php echo $patient_id; ?>" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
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

$page_title = 'Add Prescription';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$success = '';
$error = '';

// Get patients for dropdown
$patients = $database->query("
    SELECT p.id, u.first_name, u.last_name, u.email 
    FROM patients p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY u.first_name ASC
");

// Get doctors for dropdown
$doctors = $database->query("
    SELECT d.id, u.first_name, u.last_name, u.email 
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    ORDER BY u.first_name ASC
");

// Handle form submission
if ($_POST && isset($_POST['submit'])) {
    $patient_id = intval($_POST['patient_id']);
    $doctor_id = intval($_POST['doctor_id']);
    $medication_name = $database->real_escape_string($_POST['medication_name']);
    $dosage = $database->real_escape_string($_POST['dosage']);
    $frequency = $database->real_escape_string($_POST['frequency']);
    $duration = $database->real_escape_string($_POST['duration']);
    $quantity = intval($_POST['quantity']);
    $instructions = $database->real_escape_string($_POST['instructions']);
    $status = $database->real_escape_string($_POST['status']);
    $prescription_date = $database->real_escape_string($_POST['prescription_date']);
    
    // Generate prescription number
    $prescription_number = 'RX-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $sql = "INSERT INTO prescriptions (
        patient_id, doctor_id, prescription_number, prescription_date, 
        medication_name, dosage, frequency, duration, quantity, 
        instructions, status
    ) VALUES (
        '$patient_id', '$doctor_id', '$prescription_number', '$prescription_date',
        '$medication_name', '$dosage', '$frequency', '$duration', '$quantity',
        '$instructions', '$status'
    )";
    
    if ($database->query($sql)) {
        $success = "✅ Prescription added successfully!";
    } else {
        $error = "❌ Error: " . $database->error;
    }
}
?>

<div class="page-header">
    <h1>💊 Add Prescription</h1>
    <div class="header-actions">
        <a href="prescriptions.php" class="btn btn-secondary" style="padding:8px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">← Back to Prescriptions</a>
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
                <label for="patient_id" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👤 Patient *</label>
                <select name="patient_id" id="patient_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Patient</option>
                    <?php while ($p = $patients->fetch_assoc()): ?>
                        <option value="<?php echo $p['id']; ?>">
                            <?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name'] . ' (' . $p['email'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label for="doctor_id" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👨‍⚕️ Doctor *</label>
                <select name="doctor_id" id="doctor_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Doctor</option>
                    <?php while ($d = $doctors->fetch_assoc()): ?>
                        <option value="<?php echo $d['id']; ?>">
                            <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="medication_name" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">💊 Medication Name *</label>
            <input type="text" name="medication_name" id="medication_name" placeholder="e.g., Amoxicillin 500mg" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label for="dosage" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Dosage</label>
                <input type="text" name="dosage" id="dosage" placeholder="e.g., 500mg" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label for="frequency" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">🔄 Frequency</label>
                <input type="text" name="frequency" id="frequency" placeholder="e.g., Twice daily" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label for="duration" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">⏱️ Duration</label>
                <input type="text" name="duration" id="duration" placeholder="e.g., 7 days" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label for="quantity" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📦 Quantity</label>
                <input type="number" name="quantity" id="quantity" placeholder="Number of pills/units" min="0" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label for="prescription_date" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📅 Prescription Date *</label>
                <input type="date" name="prescription_date" id="prescription_date" value="<?php echo date('Y-m-d'); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="status" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Status</label>
            <select name="status" id="status" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <option value="Active">Active</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
                <option value="Expired">Expired</option>
            </select>
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="instructions" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Instructions / Notes</label>
            <textarea name="instructions" id="instructions" placeholder="Special instructions for the patient..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="display:flex; gap:15px; margin-top:20px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Save Prescription</button>
            <a href="prescriptions.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
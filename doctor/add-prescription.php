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

$page_title = 'Add Prescription';

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// If patient ID is provided, get patient info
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

// Get all patients for dropdown if no patient selected
$patients = $database->query("
    SELECT p.id, u.first_name, u.last_name
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name ASC
");

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['submit'])) {
    $patient_id = intval($_POST['patient_id']);
    $medication_name = $database->real_escape_string($_POST['medication_name']);
    $dosage = $database->real_escape_string($_POST['dosage']);
    $frequency = $database->real_escape_string($_POST['frequency']);
    $duration = $database->real_escape_string($_POST['duration']);
    $quantity = intval($_POST['quantity']);
    $instructions = $database->real_escape_string($_POST['instructions']);
    $status = $database->real_escape_string($_POST['status']);
    $prescription_date = $database->real_escape_string($_POST['prescription_date']);
    
    $prescription_number = 'RX-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $sql = "INSERT INTO prescriptions (
        patient_id, doctor_id, prescription_number, prescription_date, 
        medication_name, dosage, frequency, duration, quantity, 
        instructions, status
    ) VALUES (
        $patient_id, $doctor_id, '$prescription_number', '$prescription_date',
        '$medication_name', '$dosage', '$frequency', '$duration', $quantity,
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
        <a href="prescriptions.php" class="btn btn-secondary">← Back</a>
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
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👤 Patient *</label>
            <select name="patient_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <?php if ($patient): ?>
                    <option value="<?php echo $patient['id']; ?>" selected>
                        <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?>
                    </option>
                <?php else: ?>
                    <option value="">Select Patient</option>
                    <?php while ($p = $patients->fetch_assoc()): ?>
                        <option value="<?php echo $p['id']; ?>">
                            <?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">💊 Medication Name *</label>
            <input type="text" name="medication_name" placeholder="e.g., Amoxicillin 500mg" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Dosage</label>
                <input type="text" name="dosage" placeholder="e.g., 500mg" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">🔄 Frequency</label>
                <input type="text" name="frequency" placeholder="e.g., Twice daily" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">⏱️ Duration</label>
                <input type="text" name="duration" placeholder="e.g., 7 days" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📦 Quantity</label>
                <input type="number" name="quantity" placeholder="Number of pills/units" min="0" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📅 Prescription Date *</label>
                <input type="date" name="prescription_date" value="<?php echo date('Y-m-d'); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Status</label>
            <select name="status" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <option value="Active">Active</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
                <option value="Expired">Expired</option>
            </select>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Instructions</label>
            <textarea name="instructions" placeholder="Special instructions for the patient..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Save Prescription</button>
            <a href="prescriptions.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
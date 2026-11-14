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

$page_title = 'Patient Records';

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// Get patient info
$patient_info = $database->query("
    SELECT p.*, u.first_name, u.last_name, u.email, u.phone
    FROM patients p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = $patient_id
");

if (!$patient_info || $patient_info->num_rows == 0) {
    header("location: patients.php");
    exit;
}

$patient = $patient_info->fetch_assoc();
$full_name = $patient['first_name'] . ' ' . $patient['last_name'];

// Get medical records
$records = $database->query("
    SELECT mr.*, 
           u_d.first_name as doctor_first, u_d.last_name as doctor_last
    FROM medical_records mr
    LEFT JOIN doctors d ON mr.doctor_id = d.id
    LEFT JOIN users u_d ON d.user_id = u_d.id
    WHERE mr.patient_id = $patient_id
    ORDER BY mr.visit_date DESC
");

// Get lab results
$lab_results = $database->query("
    SELECT * FROM laboratory_results 
    WHERE patient_id = $patient_id
    ORDER BY created_at DESC
    LIMIT 5
");

// Get prescriptions
$prescriptions = $database->query("
    SELECT * FROM prescriptions 
    WHERE patient_id = $patient_id
    ORDER BY prescription_date DESC
    LIMIT 5
");
?>

<div class="page-header">
    <h1>📋 Patient Records</h1>
    <div class="header-actions">
        <a href="patients.php" class="btn btn-secondary">← Back to Patients</a>
        <a href="add-record.php?id=<?php echo $patient_id; ?>" class="btn btn-primary">➕ Add Record</a>
        <a href="add-prescription.php?id=<?php echo $patient_id; ?>" class="btn btn-success">💊 Prescribe</a>
    </div>
</div>

<!-- Patient Info -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px; margin-bottom:20px;">
    <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0; color:#1a3a5c;"><?php echo htmlspecialchars($full_name); ?></h2>
            <p style="color:#6c7a8a; margin:5px 0 0 0;">
                <span>📧 <?php echo htmlspecialchars($patient['email']); ?></span>
                <?php if ($patient['phone']): ?>
                    <span style="margin-left:15px;">📞 <?php echo htmlspecialchars($patient['phone']); ?></span>
                <?php endif; ?>
                <span style="margin-left:15px;">🆔 <?php echo htmlspecialchars($patient['patient_number']); ?></span>
            </p>
        </div>
        <div style="text-align:right;">
            <span style="font-size:13px; color:#6c7a8a;">📅 <?php echo date('M d, Y', strtotime($patient['created_at'] ?? 'now')); ?></span>
            <?php if ($patient['gender']): ?>
                <div style="font-size:13px; color:#6c7a8a;">⚥ <?php echo htmlspecialchars($patient['gender']); ?></div>
            <?php endif; ?>
            <?php if ($patient['date_of_birth']): ?>
                <div style="font-size:13px; color:#6c7a8a;">🎂 <?php echo htmlspecialchars($patient['date_of_birth']); ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $records ? $records->num_rows : 0; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📋 Medical Records</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $lab_results ? $lab_results->num_rows : 0; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">🔬 Lab Results</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $prescriptions ? $prescriptions->num_rows : 0; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">💊 Prescriptions</div>
    </div>
</div>

<!-- Medical Records -->
<h3 style="color:#1a3a5c; margin:20px 0 10px 0;">📋 Medical Records</h3>
<div class="abc scroll">
    <?php if ($records && $records->num_rows > 0): ?>
        <?php while ($row = $records->fetch_assoc()): 
            $doc_name = ($row['doctor_first'] ?? '') . ' ' . ($row['doctor_last'] ?? '');
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:12px 15px; margin-bottom:10px; border-left:4px solid <?php echo $row['visit_type'] == 'Emergency' ? '#dc3545' : ($row['visit_type'] == 'Inpatient' ? '#ffc107' : '#4a90d9'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; color:#1a3a5c;">
                            <?php echo date('M d, Y', strtotime($row['visit_date'])); ?>
                            <span style="font-weight:400; color:#6c7a8a; font-size:13px; margin-left:10px;"><?php echo $row['visit_type']; ?></span>
                        </div>
                        <?php if ($doc_name): ?>
                            <div style="font-size:13px; color:#6c7a8a;">👨‍⚕️ Dr. <?php echo htmlspecialchars($doc_name); ?></div>
                        <?php endif; ?>
                        <?php if ($row['diagnosis']): ?>
                            <div style="font-size:13px; color:#555; margin-top:3px;"><strong>Diagnosis:</strong> <?php echo htmlspecialchars($row['diagnosis']); ?></div>
                        <?php endif; ?>
                        <?php if ($row['symptoms']): ?>
                            <div style="font-size:12px; color:#6c7a8a;"><strong>Symptoms:</strong> <?php echo htmlspecialchars($row['symptoms']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:12px; color:#6c7a8a; text-align:right;">
                        <?php if ($row['blood_pressure']): ?>
                            <div>🩸 BP: <?php echo $row['blood_pressure']; ?></div>
                        <?php endif; ?>
                        <?php if ($row['heart_rate']): ?>
                            <div>❤️ HR: <?php echo $row['heart_rate']; ?></div>
                        <?php endif; ?>
                        <?php if ($row['temperature']): ?>
                            <div>🌡️ Temp: <?php echo $row['temperature']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">No medical records found</div>
    <?php endif; ?>
</div>

<!-- Lab Results -->
<h3 style="color:#1a3a5c; margin:20px 0 10px 0;">🔬 Lab Results</h3>
<div class="abc scroll">
    <?php if ($lab_results && $lab_results->num_rows > 0): ?>
        <?php while ($row = $lab_results->fetch_assoc()): ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:12px 15px; margin-bottom:10px; border-left:4px solid <?php echo strtolower($row['status']) == 'verified' ? '#28a745' : '#ffc107'; ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; color:#1a3a5c;">🧪 <?php echo htmlspecialchars($row['test_name']); ?></div>
                        <div style="font-size:13px; color:#6c7a8a;">📂 <?php echo htmlspecialchars($row['test_category'] ?? 'General'); ?></div>
                        <?php if ($row['result_value']): ?>
                            <div style="font-size:13px; color:#555;"><strong>Result:</strong> <?php echo htmlspecialchars($row['result_value']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;"><?php echo $row['created_at'] ? date('M d, Y', strtotime($row['created_at'])) : ''; ?></div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">No lab results found</div>
    <?php endif; ?>
</div>

<!-- Prescriptions -->
<h3 style="color:#1a3a5c; margin:20px 0 10px 0;">💊 Prescriptions</h3>
<div class="abc scroll">
    <?php if ($prescriptions && $prescriptions->num_rows > 0): ?>
        <?php while ($row = $prescriptions->fetch_assoc()): ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:12px 15px; margin-bottom:10px; border-left:4px solid <?php echo strtolower($row['status']) == 'active' ? '#28a745' : '#6c7a8a'; ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; color:#1a3a5c;">💊 <?php echo htmlspecialchars($row['medication_name']); ?></div>
                        <div style="font-size:13px; color:#6c7a8a;">
                            <?php if ($row['dosage']): ?><strong>Dosage:</strong> <?php echo htmlspecialchars($row['dosage']); ?> <?php endif; ?>
                            <?php if ($row['frequency']): ?>• <strong>Frequency:</strong> <?php echo htmlspecialchars($row['frequency']); ?> <?php endif; ?>
                            <?php if ($row['duration']): ?>• <strong>Duration:</strong> <?php echo htmlspecialchars($row['duration']); ?> <?php endif; ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;">📅 <?php echo $row['prescription_date']; ?></div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">No prescriptions found</div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
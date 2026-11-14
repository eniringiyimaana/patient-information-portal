<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Medical Records';

// Include header
include('includes/header.php');

// Get patient ID
$pat_result = $database->query("SELECT id FROM patients WHERE user_id = " . $_SESSION['user_id']);
$patient_id = $pat_result->fetch_assoc()['id'];

// Get medical records
$records = $database->query("
    SELECT mr.*, u.first_name, u.last_name
    FROM medical_records mr
    LEFT JOIN doctors d ON mr.doctor_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    WHERE mr.patient_id = $patient_id
    ORDER BY mr.visit_date DESC
");

$count = $records ? $records->num_rows : 0;
?>

<div class="page-header">
    <h1>📋 Medical Records</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Records</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM medical_records WHERE patient_id = $patient_id AND visit_type = 'Outpatient'")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Outpatient</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM medical_records WHERE patient_id = $patient_id AND visit_type = 'Follow-up'")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Follow-up</div>
    </div>
</div>

<!-- Records List -->
<div class="abc scroll">
    <?php if ($records && $records->num_rows > 0): ?>
        <?php while ($row = $records->fetch_assoc()): 
            $doctor_name = ($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '');
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $row['visit_type'] == 'Emergency' ? '#dc3545' : ($row['visit_type'] == 'Inpatient' ? '#ffc107' : '#4a90d9'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            <?php echo date('M d, Y', strtotime($row['visit_date'])); ?>
                            <span style="font-size:13px; font-weight:400; color:#6c7a8a; margin-left:10px;">
                                <?php echo $row['visit_type']; ?>
                            </span>
                        </div>
                        <?php if ($doctor_name): ?>
                            <div style="font-size:14px; color:#555;">👨‍⚕️ Dr. <?php echo htmlspecialchars($doctor_name); ?></div>
                        <?php endif; ?>
                        <?php if ($row['diagnosis']): ?>
                            <div style="font-size:14px; color:#555; margin-top:5px;">
                                <strong>Diagnosis:</strong> <?php echo htmlspecialchars($row['diagnosis']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($row['symptoms']): ?>
                            <div style="font-size:13px; color:#6c7a8a;">
                                <strong>Symptoms:</strong> <?php echo htmlspecialchars($row['symptoms']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($row['notes']): ?>
                            <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                                <strong>Notes:</strong> <?php echo htmlspecialchars($row['notes']); ?>
                            </div>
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
                        <?php if ($row['weight']): ?>
                            <div>⚖️ Weight: <?php echo $row['weight']; ?>kg</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No medical records found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
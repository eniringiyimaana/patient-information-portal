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

$page_title = 'Patient Records';

// Include header
include('includes/header.php');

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

// Get nursing notes
$nursing_notes = $database->query("
    SELECT nn.*, 
           u_n.first_name as nurse_first, u_n.last_name as nurse_last
    FROM nursing_notes nn
    LEFT JOIN nurses n ON nn.nurse_id = n.id
    LEFT JOIN users u_n ON n.user_id = u_n.id
    WHERE nn.patient_id = $patient_id
    ORDER BY nn.note_date DESC, nn.note_time DESC
");

// Get medical records
$medical_records = $database->query("
    SELECT mr.*, 
           u_d.first_name as doctor_first, u_d.last_name as doctor_last
    FROM medical_records mr
    LEFT JOIN doctors d ON mr.doctor_id = d.id
    LEFT JOIN users u_d ON d.user_id = u_d.id
    WHERE mr.patient_id = $patient_id
    ORDER BY mr.visit_date DESC
    LIMIT 5
");
?>

<div class="page-header">
    <h1>📋 Patient Records</h1>
    <div class="header-actions">
        <a href="patients.php" class="btn btn-secondary">← Back to Patients</a>
        <a href="add-nursing-note.php?id=<?php echo $patient_id; ?>" class="btn btn-primary">📝 Add Nursing Note</a>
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
<div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php 
            $note_count = 0;
            if ($nursing_notes) {
                $note_count = $nursing_notes->num_rows;
            }
            echo $note_count; 
            ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">📝 Nursing Notes</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php 
            $med_count = 0;
            if ($medical_records) {
                $med_count = $medical_records->num_rows;
            }
            echo $med_count; 
            ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">📋 Medical Records</div>
    </div>
</div>

<!-- Nursing Notes -->
<h3 style="color:#1a3a5c; margin:20px 0 10px 0;">📝 Nursing Notes</h3>
<div class="abc scroll">
    <?php if ($nursing_notes && $nursing_notes->num_rows > 0): ?>
        <?php while ($row = $nursing_notes->fetch_assoc()): 
            $nurse_name = ($row['nurse_first'] ?? '') . ' ' . ($row['nurse_last'] ?? '');
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:12px 15px; margin-bottom:10px; border-left:4px solid #4a90d9;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; color:#1a3a5c;">
                            📅 <?php echo date('M d, Y', strtotime($row['note_date'])); ?>
                            at <?php echo substr($row['note_time'], 0, 5); ?>
                        </div>
                        <?php if ($nurse_name): ?>
                            <div style="font-size:13px; color:#6c7a8a;">👩‍⚕️ Nurse <?php echo htmlspecialchars($nurse_name); ?></div>
                        <?php endif; ?>
                        <?php if ($row['subjective']): ?>
                            <div style="font-size:13px; color:#555; margin-top:3px;"><strong>Subjective:</strong> <?php echo htmlspecialchars($row['subjective']); ?></div>
                        <?php endif; ?>
                        <?php if ($row['objective']): ?>
                            <div style="font-size:13px; color:#555;"><strong>Objective:</strong> <?php echo htmlspecialchars($row['objective']); ?></div>
                        <?php endif; ?>
                        <?php if ($row['assessment']): ?>
                            <div style="font-size:13px; color:#555;"><strong>Assessment:</strong> <?php echo htmlspecialchars($row['assessment']); ?></div>
                        <?php endif; ?>
                        <?php if ($row['plan']): ?>
                            <div style="font-size:13px; color:#555;"><strong>Plan:</strong> <?php echo htmlspecialchars($row['plan']); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($row['vital_signs']): ?>
                        <div style="font-size:12px; color:#6c7a8a; text-align:right;">
                            <strong>Vitals:</strong><br>
                            <?php echo nl2br(htmlspecialchars($row['vital_signs'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">No nursing notes found</div>
    <?php endif; ?>
</div>

<!-- Medical Records -->
<h3 style="color:#1a3a5c; margin:20px 0 10px 0;">📋 Recent Medical Records</h3>
<div class="abc scroll">
    <?php if ($medical_records && $medical_records->num_rows > 0): ?>
        <?php while ($row = $medical_records->fetch_assoc()): 
            $doc_name = ($row['doctor_first'] ?? '') . ' ' . ($row['doctor_last'] ?? '');
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:12px 15px; margin-bottom:10px; border-left:4px solid <?php echo $row['visit_type'] == 'Emergency' ? '#dc3545' : '#4a90d9'; ?>;">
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
                            <div style="font-size:13px; color:#555;"><strong>Diagnosis:</strong> <?php echo htmlspecialchars($row['diagnosis']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:12px; color:#6c7a8a; text-align:right;">
                        <?php if ($row['blood_pressure']): ?>
                            <div>🩸 BP: <?php echo $row['blood_pressure']; ?></div>
                        <?php endif; ?>
                        <?php if ($row['heart_rate']): ?>
                            <div>❤️ HR: <?php echo $row['heart_rate']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">No medical records found</div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
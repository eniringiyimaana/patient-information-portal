<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Prescriptions';

// Include header
include('includes/header.php');

// Get patient ID
$pat_result = $database->query("SELECT id FROM patients WHERE user_id = " . $_SESSION['user_id']);
$patient_id = $pat_result->fetch_assoc()['id'];

// Get prescriptions
$prescriptions = $database->query("
    SELECT p.*, u.first_name, u.last_name
    FROM prescriptions p
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE p.patient_id = $patient_id
    ORDER BY p.prescription_date DESC
");

$count = $prescriptions ? $prescriptions->num_rows : 0;
$active = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE patient_id = $patient_id AND status = 'Active'")->fetch_assoc()['count'];
$completed = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE patient_id = $patient_id AND status = 'Completed'")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>💊 Prescriptions</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $active; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Active</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6c7a8a;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Completed</div>
    </div>
</div>

<!-- Prescriptions List -->
<div class="abc scroll">
    <?php if ($prescriptions && $prescriptions->num_rows > 0): ?>
        <?php while ($row = $prescriptions->fetch_assoc()): 
            $doctor_name = ($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '');
            $status_class = strtolower($row['status']);
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $status_class == 'active' ? '#28a745' : ($status_class == 'completed' ? '#4a90d9' : '#6c7a8a'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            💊 <?php echo htmlspecialchars($row['medication_name']); ?>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            <?php if ($row['dosage']): ?>
                                <strong>Dosage:</strong> <?php echo htmlspecialchars($row['dosage']); ?>
                            <?php endif; ?>
                            <?php if ($row['frequency']): ?>
                                <span style="margin-left:10px;"><strong>Frequency:</strong> <?php echo htmlspecialchars($row['frequency']); ?></span>
                            <?php endif; ?>
                            <?php if ($row['duration']): ?>
                                <span style="margin-left:10px;"><strong>Duration:</strong> <?php echo htmlspecialchars($row['duration']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($doctor_name): ?>
                            <div style="font-size:13px; color:#6c7a8a;">👨‍⚕️ Dr. <?php echo htmlspecialchars($doctor_name); ?></div>
                        <?php endif; ?>
                        <?php if ($row['instructions']): ?>
                            <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                                <strong>Instructions:</strong> <?php echo htmlspecialchars($row['instructions']); ?>
                            </div>
                        <?php endif; ?>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;">
                            📅 <?php echo date('M d, Y', strtotime($row['prescription_date'])); ?>
                            <?php if ($row['prescription_number']): ?>
                                <span style="margin-left:15px;">#<?php echo htmlspecialchars($row['prescription_number']); ?></span>
                            <?php endif; ?>
                            <?php if ($row['quantity']): ?>
                                <span style="margin-left:15px;">📦 Qty: <?php echo $row['quantity']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No prescriptions found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
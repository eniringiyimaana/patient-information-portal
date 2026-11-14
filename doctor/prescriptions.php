<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Prescriptions';

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// Get prescriptions
$prescriptions = $database->query("
    SELECT p.*, 
           u_p.first_name as patient_first, u_p.last_name as patient_last,
           p.patient_id
    FROM prescriptions p
    JOIN patients pat ON p.patient_id = pat.id
    JOIN users u_p ON pat.user_id = u_p.id
    WHERE p.doctor_id = $doctor_id
    ORDER BY p.prescription_date DESC
");

$total = $prescriptions ? $prescriptions->num_rows : 0;
$active = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE doctor_id = $doctor_id AND status = 'Active'")->fetch_assoc()['count'];
$completed = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE doctor_id = $doctor_id AND status = 'Completed'")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>💊 Prescriptions</h1>
    <div class="header-actions">
        <a href="add-prescription.php" class="btn btn-success">➕ New Prescription</a>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total; ?></div>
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
            $pat_full = $row['patient_first'] . ' ' . $row['patient_last'];
            $status_class = strtolower($row['status']);
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $status_class == 'active' ? '#28a745' : ($status_class == 'completed' ? '#4a90d9' : '#6c7a8a'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            💊 <?php echo htmlspecialchars($row['medication_name']); ?>
                            <span style="font-weight:400; font-size:13px; color:#6c7a8a; margin-left:10px;">
                                <?php echo htmlspecialchars($row['dosage']); ?>
                            </span>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            👤 <?php echo htmlspecialchars($pat_full); ?>
                        </div>
                        <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                            <?php if ($row['frequency']): ?>
                                <span>🔄 <?php echo htmlspecialchars($row['frequency']); ?></span>
                            <?php endif; ?>
                            <?php if ($row['duration']): ?>
                                <span style="margin-left:10px;">⏱️ <?php echo htmlspecialchars($row['duration']); ?></span>
                            <?php endif; ?>
                            <?php if ($row['quantity']): ?>
                                <span style="margin-left:10px;">📦 Qty: <?php echo $row['quantity']; ?></span>
                            <?php endif; ?>
                            <span style="margin-left:10px;">📅 <?php echo $row['prescription_date']; ?></span>
                        </div>
                        <?php if ($row['instructions']): ?>
                            <div style="font-size:12px; color:#6c7a8a; margin-top:3px;">
                                📝 <?php echo htmlspecialchars($row['instructions']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                        <div style="margin-top:8px;">
                            <a href="patient-records.php?id=<?php echo $row['patient_id']; ?>" class="non-style-link">
                                <button class="btn btn-info" style="padding:4px 12px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer; font-size:11px;">👁️ Patient</button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No prescriptions found.</p>
            <a href="add-prescription.php" style="color:#4a90d9;">Add your first prescription</a>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
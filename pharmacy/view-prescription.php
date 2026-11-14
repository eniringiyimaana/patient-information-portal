<?php
session_start();

// Check if logged in as pharmacist
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pharmacist') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: prescriptions.php");
    exit;
}

// Get prescription details
$prescription = $database->query("
    SELECT p.*, 
           u_p.first_name as patient_first, u_p.last_name as patient_last,
           u_p.email as patient_email, u_p.phone as patient_phone,
           u_d.first_name as doctor_first, u_d.last_name as doctor_last,
           u_d.email as doctor_email,
           pat.patient_number, pat.address as patient_address
    FROM prescriptions p
    JOIN patients pat ON p.patient_id = pat.id
    JOIN users u_p ON pat.user_id = u_p.id
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users u_d ON d.user_id = u_d.id
    WHERE p.id = $id
");

if (!$prescription || $prescription->num_rows == 0) {
    header("location: prescriptions.php");
    exit;
}

$row = $prescription->fetch_assoc();
$page_title = 'View Prescription';

// Include header
include('includes/header.php');

$patient_name = $row['patient_first'] . ' ' . $row['patient_last'];
$doctor_name = $row['doctor_first'] . ' ' . $row['doctor_last'];
$status_class = strtolower($row['status']);
?>

<div class="page-header">
    <h1>💊 Prescription Details</h1>
    <div class="header-actions">
        <a href="prescriptions.php" class="btn btn-secondary">← Back</a>
        <?php if ($row['status'] == 'Active'): ?>
            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Completed" class="btn btn-success" onclick="return confirm('Mark as completed?')">✅ Complete</a>
        <?php endif; ?>
    </div>
</div>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:800px; margin:0 auto;">
    <!-- Header -->
    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; margin-bottom:20px; border-bottom:2px solid #f0f4f8; padding-bottom:15px;">
        <div>
            <div style="font-size:20px; font-weight:700; color:#1a3a5c;">
                💊 <?php echo htmlspecialchars($row['medication_name']); ?>
                <?php if ($row['dosage']): ?>
                    <span style="font-size:16px; font-weight:400; color:#6c7a8a;">
                        <?php echo htmlspecialchars($row['dosage']); ?>
                    </span>
                <?php endif; ?>
            </div>
            <div style="color:#6c7a8a; font-size:14px; margin-top:5px;">
                📋 #<?php echo htmlspecialchars($row['prescription_number'] ?? 'N/A'); ?>
            </div>
        </div>
        <div style="text-align:right;">
            <span class="status-badge status-<?php echo $status_class; ?>" style="font-size:16px; padding:6px 20px;">
                <?php echo $row['status']; ?>
            </span>
        </div>
    </div>

    <!-- Patient Info -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
        <div style="padding:15px; background:#f8f9fa; border-radius:8px;">
            <h4 style="margin:0 0 10px 0; color:#6c7a8a; font-size:14px;">👤 Patient</h4>
            <p style="margin:5px 0; font-weight:600; color:#1a3a5c;"><?php echo htmlspecialchars($patient_name); ?></p>
            <p style="margin:5px 0; color:#6c7a8a; font-size:13px;">#<?php echo htmlspecialchars($row['patient_number']); ?></p>
            <p style="margin:5px 0; color:#6c7a8a; font-size:13px;">📧 <?php echo htmlspecialchars($row['patient_email']); ?></p>
            <?php if ($row['patient_phone']): ?>
                <p style="margin:5px 0; color:#6c7a8a; font-size:13px;">📞 <?php echo htmlspecialchars($row['patient_phone']); ?></p>
            <?php endif; ?>
        </div>
        <div style="padding:15px; background:#f8f9fa; border-radius:8px;">
            <h4 style="margin:0 0 10px 0; color:#6c7a8a; font-size:14px;">👨‍⚕️ Prescribing Doctor</h4>
            <p style="margin:5px 0; font-weight:600; color:#1a3a5c;">Dr. <?php echo htmlspecialchars($doctor_name); ?></p>
            <p style="margin:5px 0; color:#6c7a8a; font-size:13px;">📧 <?php echo htmlspecialchars($row['doctor_email']); ?></p>
        </div>
    </div>

    <!-- Prescription Details -->
    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px; margin-bottom:20px;">
        <div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:8px;">
            <div style="font-size:12px; color:#6c7a8a;">Frequency</div>
            <div style="font-size:18px; font-weight:600; color:#1a3a5c;"><?php echo htmlspecialchars($row['frequency'] ?? 'N/A'); ?></div>
        </div>
        <div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:8px;">
            <div style="font-size:12px; color:#6c7a8a;">Duration</div>
            <div style="font-size:18px; font-weight:600; color:#1a3a5c;"><?php echo htmlspecialchars($row['duration'] ?? 'N/A'); ?></div>
        </div>
        <div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:8px;">
            <div style="font-size:12px; color:#6c7a8a;">Quantity</div>
            <div style="font-size:18px; font-weight:600; color:#1a3a5c;"><?php echo htmlspecialchars($row['quantity'] ?? 'N/A'); ?></div>
        </div>
    </div>

    <?php if ($row['instructions']): ?>
        <div style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:8px;">
            <h4 style="margin:0 0 10px 0; color:#6c7a8a; font-size:14px;">📝 Instructions</h4>
            <p style="margin:0; color:#555; line-height:1.6;"><?php echo nl2br(htmlspecialchars($row['instructions'])); ?></p>
        </div>
    <?php endif; ?>

    <div style="margin-top:20px; padding-top:20px; border-top:2px solid #f0f4f8; display:flex; gap:10px; flex-wrap:wrap;">
        <a href="prescriptions.php" class="btn btn-secondary" style="padding:10px 25px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">← Back</a>
        <?php if ($row['status'] == 'Active'): ?>
            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Completed" class="btn btn-success" style="padding:10px 25px; background:#28a745; color:white; text-decoration:none; border-radius:5px;" onclick="return confirm('Mark as completed?')">✅ Complete</a>
            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Cancelled" class="btn btn-danger" style="padding:10px 25px; background:#dc3545; color:white; text-decoration:none; border-radius:5px;" onclick="return confirm('Cancel this prescription?')">❌ Cancel</a>
        <?php endif; ?>
    </div>
</div>

<?php include('includes/footer.php'); ?>
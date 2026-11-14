<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Lab Results';

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// Get lab results for patients of this doctor
$results = $database->query("
    SELECT l.*, 
           u_p.first_name as patient_first, u_p.last_name as patient_last,
           u_p.email as patient_email,
           p.patient_number
    FROM laboratory_results l
    JOIN patients p ON l.patient_id = p.id
    JOIN users u_p ON p.user_id = u_p.id
    JOIN appointments a ON a.patient_id = p.id
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id
    GROUP BY l.id
    ORDER BY l.created_at DESC
");

$total = $results ? $results->num_rows : 0;
$pending = $database->query("
    SELECT COUNT(*) as count FROM laboratory_results l
    JOIN patients p ON l.patient_id = p.id
    JOIN appointments a ON a.patient_id = p.id
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id AND l.status = 'Pending'
")->fetch_assoc()['count'];
$verified = $database->query("
    SELECT COUNT(*) as count FROM laboratory_results l
    JOIN patients p ON l.patient_id = p.id
    JOIN appointments a ON a.patient_id = p.id
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id AND l.status = 'Verified'
")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>🔬 Lab Results</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Results</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $pending; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Pending</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $verified; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Verified</div>
    </div>
</div>

<!-- Results List -->
<div class="abc scroll">
    <?php if ($results && $results->num_rows > 0): ?>
        <?php while ($row = $results->fetch_assoc()): 
            $pat_full = $row['patient_first'] . ' ' . $row['patient_last'];
            $status_class = strtolower($row['status']);
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $status_class == 'verified' ? '#28a745' : ($status_class == 'pending' ? '#ffc107' : '#4a90d9'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            🧪 <?php echo htmlspecialchars($row['test_name']); ?>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            👤 <?php echo htmlspecialchars($pat_full); ?>
                            <span style="color:#6c7a8a; font-size:12px; margin-left:5px;">#<?php echo htmlspecialchars($row['patient_number']); ?></span>
                        </div>
                        <?php if ($row['test_category']): ?>
                            <div style="font-size:13px; color:#6c7a8a;">📂 <?php echo htmlspecialchars($row['test_category']); ?></div>
                        <?php endif; ?>
                        <?php if ($row['result_value']): ?>
                            <div style="font-size:13px; color:#555; margin-top:3px;">
                                <strong>Result:</strong> <?php echo htmlspecialchars($row['result_value']); ?>
                                <?php if ($row['reference_range']): ?>
                                    <span style="color:#6c7a8a;">(Ref: <?php echo htmlspecialchars($row['reference_range']); ?>)</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($row['interpretation']): ?>
                            <div style="font-size:12px; color:#6c7a8a; margin-top:3px;">
                                <strong>Interpretation:</strong> <?php echo htmlspecialchars($row['interpretation']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;">
                            <?php echo $row['result_date'] ? '📅 ' . $row['result_date'] : 'Pending'; ?>
                        </div>
                        <?php if ($row['file_path']): ?>
                            <div style="margin-top:5px;">
                                <a href="../<?php echo $row['file_path']; ?>" target="_blank" style="color:#4a90d9; text-decoration:none; font-size:12px;">📄 View File</a>
                            </div>
                        <?php endif; ?>
                        <div style="margin-top:5px;">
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
            <p>No lab results found for your patients.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
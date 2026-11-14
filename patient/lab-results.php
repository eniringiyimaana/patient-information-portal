<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Lab Results';

// Include header
include('includes/header.php');

// Get patient ID
$pat_result = $database->query("SELECT id FROM patients WHERE user_id = " . $_SESSION['user_id']);
$patient_id = $pat_result->fetch_assoc()['id'];

// Get lab results
$results = $database->query("
    SELECT l.*, u.first_name, u.last_name
    FROM laboratory_results l
    LEFT JOIN doctors d ON l.doctor_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    WHERE l.patient_id = $patient_id
    ORDER BY l.created_at DESC
");

$count = $results ? $results->num_rows : 0;
$pending = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE patient_id = $patient_id AND status = 'Pending'")->fetch_assoc()['count'];
$verified = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE patient_id = $patient_id AND status = 'Verified'")->fetch_assoc()['count'];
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
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $count; ?></div>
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
            $status_class = strtolower($row['status']);
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $status_class == 'verified' ? '#28a745' : ($status_class == 'pending' ? '#ffc107' : '#4a90d9'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            🧪 <?php echo htmlspecialchars($row['test_name']); ?>
                        </div>
                        <?php if ($row['test_category']): ?>
                            <div style="font-size:14px; color:#555;">📂 <?php echo htmlspecialchars($row['test_category']); ?></div>
                        <?php endif; ?>
                        <?php if ($row['result_value']): ?>
                            <div style="font-size:14px; color:#555; margin-top:5px;">
                                <strong>Result:</strong> <?php echo htmlspecialchars($row['result_value']); ?>
                                <?php if ($row['reference_range']): ?>
                                    <span style="color:#6c7a8a;">(Ref: <?php echo htmlspecialchars($row['reference_range']); ?>)</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($row['interpretation']): ?>
                            <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                                <strong>Interpretation:</strong> <?php echo htmlspecialchars($row['interpretation']); ?>
                            </div>
                        <?php endif; ?>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;">
                            📅 <?php echo $row['collection_date'] ? 'Collected: ' . $row['collection_date'] : ''; ?>
                            <?php if ($row['result_date']): ?>
                                <span style="margin-left:15px;">✅ Result: <?php echo $row['result_date']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                        <?php if ($row['file_path']): ?>
                            <div style="margin-top:10px;">
                                <a href="../<?php echo $row['file_path']; ?>" target="_blank" style="color:#4a90d9; text-decoration:none; font-size:13px;">📄 View File</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No lab results found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
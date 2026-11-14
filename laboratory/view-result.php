<?php
session_start();

// Check if logged in as lab technician
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lab_technician') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// ============================================
// PROCESS ACTIONS BEFORE ANY OUTPUT
// ============================================
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['status'])) {
    $action_id = intval($_GET['id']);
    $status = $database->real_escape_string($_GET['status']);
    $database->query("UPDATE laboratory_results SET status = '$status' WHERE id = $action_id");
    header("location: results.php");
    exit;
}

if ($id == 0) {
    header("location: results.php");
    exit;
}

// Get result details
$result = $database->query("
    SELECT l.*, u.first_name, u.last_name, u.email, u.phone, p.patient_number
    FROM laboratory_results l
    JOIN patients p ON l.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE l.id = $id
");

if (!$result || $result->num_rows == 0) {
    header("location: results.php");
    exit;
}

$row = $result->fetch_assoc();
$page_title = 'View Result';

// Include header
include('includes/header.php');

$full_name = $row['first_name'] . ' ' . $row['last_name'];
$status_class = strtolower($row['status']);
?>

<div class="page-header">
    <h1>🔬 Result Details</h1>
    <div class="header-actions">
        <a href="results.php" class="btn btn-secondary">← Back to Results</a>
        <?php if ($row['status'] != 'Verified'): ?>
            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Verified" class="btn btn-success" onclick="return confirm('Verify this result?')">✅ Verify</a>
        <?php endif; ?>
        <a href="edit-result.php?id=<?php echo $row['id']; ?>" class="btn btn-primary">✏️ Edit</a>
    </div>
</div>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:800px; margin:0 auto;">
    <!-- Patient Info -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
        <div>
            <h3 style="margin:0 0 10px 0; color:#6c7a8a; font-size:14px;">👤 Patient</h3>
            <p style="font-size:18px; font-weight:600; color:#1a3a5c; margin:0;"><?php echo htmlspecialchars($full_name); ?></p>
            <p style="color:#6c7a8a; margin:5px 0 0 0;">#<?php echo htmlspecialchars($row['patient_number']); ?></p>
        </div>
        <div style="text-align:right;">
            <h3 style="margin:0 0 10px 0; color:#6c7a8a; font-size:14px;">📊 Status</h3>
            <span class="status-badge status-<?php echo $status_class; ?>" style="font-size:16px; padding:6px 20px;">
                <?php echo $row['status']; ?>
            </span>
        </div>
    </div>

    <hr style="border:1px solid #eee; margin:15px 0;">

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
        <div>
            <p><strong>🧪 Test Name:</strong><br><?php echo htmlspecialchars($row['test_name']); ?></p>
            <p><strong>📂 Category:</strong><br><?php echo htmlspecialchars($row['test_category'] ?? 'N/A'); ?></p>
            <p><strong>💉 Sample Type:</strong><br><?php echo htmlspecialchars($row['sample_type'] ?? 'N/A'); ?></p>
        </div>
        <div>
            <p><strong>📅 Collection Date:</strong><br><?php echo $row['collection_date'] ?? 'N/A'; ?></p>
            <p><strong>📅 Result Date:</strong><br><?php echo $row['result_date'] ?? 'Pending'; ?></p>
            <p><strong>📅 Uploaded:</strong><br><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></p>
        </div>
    </div>

    <hr style="border:1px solid #eee; margin:15px 0;">

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
        <div>
            <p><strong>📊 Result Value:</strong></p>
            <p style="font-size:20px; font-weight:700; color:#1a3a5c;"><?php echo htmlspecialchars($row['result_value'] ?? 'Pending'); ?></p>
            <?php if ($row['reference_range']): ?>
                <p style="color:#6c7a8a; font-size:13px;">Reference Range: <?php echo htmlspecialchars($row['reference_range']); ?></p>
            <?php endif; ?>
        </div>
        <div>
            <?php if ($row['file_path']): ?>
                <p><strong>📎 Attachment:</strong></p>
                <a href="../<?php echo $row['file_path']; ?>" target="_blank" style="color:#6f42c1; text-decoration:underline;">View File</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($row['interpretation']): ?>
        <hr style="border:1px solid #eee; margin:15px 0;">
        <p><strong>📝 Interpretation:</strong></p>
        <p style="color:#555; line-height:1.6;"><?php echo nl2br(htmlspecialchars($row['interpretation'])); ?></p>
    <?php endif; ?>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:25px; padding-top:20px; border-top:2px solid #f0f4f8;">
        <a href="results.php" class="btn btn-secondary" style="padding:10px 25px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">← Back</a>
        <a href="edit-result.php?id=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding:10px 25px; background:#6f42c1; color:white; text-decoration:none; border-radius:5px;">✏️ Edit</a>
        <?php if ($row['status'] != 'Verified'): ?>
            <a href="?action=update&id=<?php echo $row['id']; ?>&status=Verified" class="btn btn-success" style="padding:10px 25px; background:#28a745; color:white; text-decoration:none; border-radius:5px;" onclick="return confirm('Verify this result?')">✅ Verify</a>
        <?php endif; ?>
    </div>
</div>

<?php include('includes/footer.php'); ?>
<?php
session_start();

// Check if logged in as lab technician
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lab_technician') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// Get user info
$stmt = $database->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Set session variables
$_SESSION['user'] = $user['email'];
$_SESSION['usertype'] = 'l';
$_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];

$page_title = 'Dashboard';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get counts
$total_tests = $database->query("SELECT COUNT(*) as count FROM laboratory_results")->fetch_assoc()['count'];
$pending_tests = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Pending'")->fetch_assoc()['count'];
$processing_tests = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Processing'")->fetch_assoc()['count'];
$completed_tests = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Completed'")->fetch_assoc()['count'];
$verified_tests = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Verified'")->fetch_assoc()['count'];
$today_tests = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

// Get recent results
$recent_results = $database->query("
    SELECT l.*, u.first_name, u.last_name, p.patient_number
    FROM laboratory_results l
    JOIN patients p ON l.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 10
");
?>

<div class="page-header">
    <h1>🔬 Dashboard</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
        <a href="upload-results.php" class="btn btn-success">➕ Upload Results</a>
    </div>
</div>

<!-- Welcome -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0; color:#1a3a5c;">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>! 👋</h2>
    <p style="color:#6c7a8a; margin:5px 0 0 0;">Manage laboratory tests and results efficiently.</p>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(5, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_tests; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">🧪 Total Tests</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $pending_tests; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">⏳ Pending</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #17a2b8;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $processing_tests; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">⚙️ Processing</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed_tests; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✅ Completed</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $verified_tests; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">🔬 Verified</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:15px; margin-bottom:20px;">
    <a href="upload-results.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">📤</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Upload Results</div>
        </div>
    </a>
    <a href="results.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">🔬</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">View Results</div>
        </div>
    </a>
</div>

<!-- Recent Results -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="margin:0; color:#1a3a5c;">🧪 Recent Results</h3>
        <a href="results.php" style="color:#6f42c1; text-decoration:none; font-size:13px;">View All →</a>
    </div>
    <?php if ($recent_results && $recent_results->num_rows > 0): ?>
        <?php while ($row = $recent_results->fetch_assoc()): 
            $full_name = $row['first_name'] . ' ' . $row['last_name'];
            $status_class = strtolower($row['status']);
        ?>
            <div style="padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <strong><?php echo htmlspecialchars($row['test_name']); ?></strong>
                        <div style="color:#6c7a8a; font-size:13px;">
                            👤 <?php echo htmlspecialchars($full_name); ?>
                            <span style="margin-left:10px;">#<?php echo htmlspecialchars($row['patient_number']); ?></span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;">
                            📅 <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">
            No results found.
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
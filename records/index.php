<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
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
$_SESSION['usertype'] = 'r';
$_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];

$page_title = 'Dashboard';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get counts
$total_patients = $database->query("SELECT COUNT(*) as count FROM patients")->fetch_assoc()['count'];
$pending_patients = $database->query("SELECT COUNT(*) as count FROM patients WHERE date_of_birth IS NULL OR address IS NULL OR address = ''")->fetch_assoc()['count'];
$verified_patients = $database->query("SELECT COUNT(*) as count FROM patients WHERE date_of_birth IS NOT NULL AND address IS NOT NULL AND address != ''")->fetch_assoc()['count'];
$today_registrations = $database->query("SELECT COUNT(*) as count FROM patients WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];
$total_appointments = $database->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'];

// Get recent registrations
$recent_registrations = $database->query("
    SELECT p.*, u.first_name, u.last_name, u.email, u.phone
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 10
");
?>

<div class="page-header">
    <h1>📊 Dashboard</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
        <a href="register-patient.php" class="btn btn-success">➕ Register Patient</a>
    </div>
</div>

<!-- Welcome -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0; color:#1a3a5c;">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>! 👋</h2>
    <p style="color:#6c7a8a; margin:5px 0 0 0;">Manage patient records, verify information, and upload reports.</p>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(5, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_patients; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">👤 Total Patients</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $pending_patients; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">⏳ Pending Verification</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $verified_patients; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✅ Verified</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $today_registrations; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Today</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📋 Appointments</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <a href="register-patient.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">📝</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Register Patient</div>
        </div>
    </a>
    <a href="patients.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">👤</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">View Patients</div>
        </div>
    </a>
    <a href="search.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">🔍</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Search Records</div>
        </div>
    </a>
    <a href="upload-reports.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">📤</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Upload Reports</div>
        </div>
    </a>
</div>

<!-- Recent Registrations -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="margin:0; color:#1a3a5c;">📋 Recent Registrations</h3>
        <a href="patients.php" style="color:#4a90d9; text-decoration:none; font-size:13px;">View All →</a>
    </div>
    <?php if ($recent_registrations && $recent_registrations->num_rows > 0): ?>
        <?php while ($row = $recent_registrations->fetch_assoc()): 
            $full_name = $row['first_name'] . ' ' . $row['last_name'];
            $is_verified = ($row['date_of_birth'] && $row['address']);
        ?>
            <div style="padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <strong><?php echo htmlspecialchars($full_name); ?></strong>
                        <span style="color:#6c7a8a; font-size:13px; margin-left:10px;">#<?php echo htmlspecialchars($row['patient_number']); ?></span>
                        <div style="color:#6c7a8a; font-size:12px;">📧 <?php echo htmlspecialchars($row['email']); ?></div>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge <?php echo $is_verified ? 'status-verified' : 'status-pending'; ?>">
                            <?php echo $is_verified ? '✅ Verified' : '⏳ Pending'; ?>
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
            No registrations yet.
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
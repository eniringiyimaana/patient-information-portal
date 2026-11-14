<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// Get admin info
$stmt = $database->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Set session variables for compatibility
$_SESSION['user'] = $user['email'];
$_SESSION['usertype'] = 'a';
$_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];

// Get counts
$patient_count = $database->query("SELECT COUNT(*) as count FROM patients")->fetch_assoc()['count'];
$doctor_count = $database->query("SELECT COUNT(*) as count FROM doctors")->fetch_assoc()['count'];
$appointment_count = $database->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'];
$schedule_count = $database->query("SELECT COUNT(*) as count FROM schedules")->fetch_assoc()['count'];
$lab_count = $database->query("SELECT COUNT(*) as count FROM laboratory_results")->fetch_assoc()['count'];
$prescription_count = $database->query("SELECT COUNT(*) as count FROM prescriptions")->fetch_assoc()['count'];
$resource_count = $database->query("SELECT COUNT(*) as count FROM health_resources")->fetch_assoc()['count'];
$user_count = $database->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];  // NEW
$pending_lab = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Pending'")->fetch_assoc()['count'];
$today_appointments = $database->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = CURDATE()")->fetch_assoc()['count'];
$unread_notifications = $database->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];
$unread_messages = $database->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0")->fetch_assoc()['count'];

$page_title = 'Dashboard';
$today = date('Y-m-d');

// Include header
include('includes/header.php');
?>

<div class="page-header">
    <h1>📊 Dashboard</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<!-- ============================================ -->
<!-- MAIN STATISTICS GRID (6 cards) -->
<!-- ============================================ -->
<div style="display:grid; grid-template-columns: repeat(6, 1fr); gap:15px; margin-bottom:20px;">
    <div class="stat-card" style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9;">
        <div style="font-size:24px;">👨‍⚕️</div>
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo $doctor_count; ?></div>
        <div style="color:#6c7a8a; font-size:13px;">Doctors</div>
    </div>
    <div class="stat-card" style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745;">
        <div style="font-size:24px;">👤</div>
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo $patient_count; ?></div>
        <div style="color:#6c7a8a; font-size:13px;">Patients</div>
    </div>
    <div class="stat-card" style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1;">
        <div style="font-size:24px;">👥</div>
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo $user_count; ?></div>
        <div style="color:#6c7a8a; font-size:13px;">Total Users</div>
    </div>
    <div class="stat-card" style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #ffc107;">
        <div style="font-size:24px;">📅</div>
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo $appointment_count; ?></div>
        <div style="color:#6c7a8a; font-size:13px;">Appointments</div>
    </div>
    <div class="stat-card" style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1;">
        <div style="font-size:24px;">🔬</div>
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo $lab_count; ?></div>
        <div style="color:#6c7a8a; font-size:13px;">Lab Results</div>
    </div>
    <div class="stat-card" style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #dc3545;">
        <div style="font-size:24px;">💊</div>
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo $prescription_count; ?></div>
        <div style="color:#6c7a8a; font-size:13px;">Prescriptions</div>
    </div>
</div>

<!-- ============================================ -->
<!-- QUICK STATS -->
<!-- ============================================ -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:12px 15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:20px; font-weight:700; color:#1a3a5c;"><?php echo $today_appointments; ?></div>
        <div style="font-size:12px; color:#6c7a8a;">📅 Today's Appointments</div>
    </div>
    <div style="background:white; padding:12px 15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #dc3545;">
        <div style="font-size:20px; font-weight:700; color:#1a3a5c;"><?php echo $pending_lab; ?></div>
        <div style="font-size:12px; color:#6c7a8a;">⏳ Pending Lab Results</div>
    </div>
    <div style="background:white; padding:12px 15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:20px; font-weight:700; color:#1a3a5c;"><?php echo $resource_count; ?></div>
        <div style="font-size:12px; color:#6c7a8a;">📚 Health Resources</div>
    </div>
    <div style="background:white; padding:12px 15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:20px; font-weight:700; color:#1a3a5c;"><?php echo $schedule_count; ?></div>
        <div style="font-size:12px; color:#6c7a8a;">📅 Schedules</div>
    </div>
</div>

<!-- ============================================ -->
<!-- QUICK ACTIONS -->
<!-- ============================================ -->
<div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:center; margin-top:10px;">
    <a href="appointment.php" class="btn" style="padding:10px 25px; background:#4a90d9; color:white; text-decoration:none; border-radius:5px;">📋 Appointments</a>
    <a href="lab-results.php" class="btn" style="padding:10px 25px; background:#6f42c1; color:white; text-decoration:none; border-radius:5px;">🔬 Lab Results</a>
    <a href="prescriptions.php" class="btn" style="padding:10px 25px; background:#dc3545; color:white; text-decoration:none; border-radius:5px;">💊 Prescriptions</a>
    <a href="health-resources.php" class="btn" style="padding:10px 25px; background:#28a745; color:white; text-decoration:none; border-radius:5px;">📚 Resources</a>
    <a href="notifications.php" class="btn" style="padding:10px 25px; background:#ffc107; color:#333; text-decoration:none; border-radius:5px;">🔔 Notifications</a>
    <a href="users.php" class="btn" style="padding:10px 25px; background:#6f42c1; color:white; text-decoration:none; border-radius:5px;">👥 Users</a>
    <a href="reports.php" class="btn" style="padding:10px 25px; background:#17a2b8; color:white; text-decoration:none; border-radius:5px;">📊 Reports</a>
</div>

<!-- ============================================ -->
<!-- WELCOME MESSAGE -->
<!-- ============================================ -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px; margin-top:20px;">
    <h3 style="margin:0 0 10px 0; color:#1a3a5c;">👋 Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</h3>
    <p style="color:#6c7a8a; margin:0;">
        You have <strong><?php echo $appointment_count; ?></strong> total appointments,
        <strong><?php echo $patient_count; ?></strong> registered patients,
        and <strong><?php echo $user_count; ?></strong> system users.
    </p>
    <?php if ($pending_lab > 0): ?>
        <p style="color:#dc3545; margin:5px 0 0 0;">
            ⚠️ <strong><?php echo $pending_lab; ?></strong> lab results are pending verification.
        </p>
    <?php endif; ?>
    <?php if ($unread_notifications > 0 || $unread_messages > 0): ?>
        <p style="color:#ffc107; margin:5px 0 0 0;">
            🔔 You have <strong><?php echo $unread_notifications; ?></strong> unread notifications
            and <strong><?php echo $unread_messages; ?></strong> unread messages.
        </p>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// Get patient info
$stmt = $database->prepare("
    SELECT u.*, p.* 
    FROM users u 
    JOIN patients p ON u.id = p.user_id 
    WHERE u.id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Set session variables for compatibility
$_SESSION['user'] = $user['email'];
$_SESSION['usertype'] = 'p';
$_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['first_name'] = $user['first_name'];  // ADD THIS LINE
$_SESSION['patient_id'] = $user['id'];

$page_title = 'Dashboard';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get counts
$patient_id = $user['id'];

// Appointments count
$appointment_count = $database->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $patient_id")->fetch_assoc()['count'] ?? 0;
$upcoming_count = $database->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $patient_id AND appointment_date >= CURDATE() AND status IN ('Scheduled', 'Confirmed')")->fetch_assoc()['count'] ?? 0;

// Lab results count
$lab_count = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE patient_id = $patient_id")->fetch_assoc()['count'] ?? 0;

// Prescriptions count
$prescription_count = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE patient_id = $patient_id")->fetch_assoc()['count'] ?? 0;

// Unread messages
$unread_messages = $database->query("SELECT COUNT(*) as count FROM messages WHERE receiver_id = " . $_SESSION['user_id'] . " AND is_read = 0")->fetch_assoc()['count'] ?? 0;

// Upcoming appointments
$upcoming_appointments = $database->query("
    SELECT a.*, s.title, s.scheduledate, s.scheduletime,
           u_d.first_name as doctor_first, u_d.last_name as doctor_last
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    JOIN doctors d ON s.doctor_id = d.id
    JOIN users u_d ON d.user_id = u_d.id
    WHERE a.patient_id = $patient_id AND a.appointment_date >= CURDATE() AND a.status IN ('Scheduled', 'Confirmed')
    ORDER BY a.appointment_date ASC
    LIMIT 5
");
?>

<div class="page-header">
    <h1>📊 Dashboard</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<!-- Welcome -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0; color:#1a3a5c;">Welcome, <?php echo htmlspecialchars($_SESSION['first_name'] ?? $user['first_name'] ?? 'User'); ?>! 👋</h2>
    <p style="color:#6c7a8a; margin:5px 0 0 0;">Manage your health records, appointments, and communicate with your doctors.</p>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $appointment_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Total Appointments</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $upcoming_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Upcoming</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $lab_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">🔬 Lab Results</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $prescription_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">💊 Prescriptions</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <a href="book-appointment.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">📅</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Book Appointment</div>
        </div>
    </a>
    <a href="medical-records.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">📋</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Medical Records</div>
        </div>
    </a>
    <a href="lab-results.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">🔬</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Lab Results</div>
        </div>
    </a>
    <a href="prescriptions.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">💊</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Prescriptions</div>
        </div>
    </a>
</div>

<!-- Upcoming Appointments -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px; margin-bottom:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="margin:0; color:#1a3a5c;">📅 Upcoming Appointments</h3>
        <a href="appointments.php" style="color:#4a90d9; text-decoration:none;">View All →</a>
    </div>
    <?php if ($upcoming_appointments && $upcoming_appointments->num_rows > 0): ?>
        <?php while ($app = $upcoming_appointments->fetch_assoc()): 
            $doc_full = ($app['doctor_first'] ?? '') . ' ' . ($app['doctor_last'] ?? '');
        ?>
            <div style="padding:12px 0; border-bottom:1px solid #f0f4f8;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <strong><?php echo htmlspecialchars($app['title'] ?? 'Appointment'); ?></strong>
                        <div style="color:#6c7a8a; font-size:14px;">
                            👨‍⚕️ Dr. <?php echo htmlspecialchars($doc_full ?: 'Unknown'); ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:600; color:#1a3a5c;">
                            <?php echo date('M d, Y', strtotime($app['scheduledate'] ?? 'now')); ?>
                        </div>
                        <div style="color:#6c7a8a; font-size:14px;">
                            <?php echo substr($app['scheduletime'] ?? '00:00:00', 0, 5); ?>
                        </div>
                        <span class="status-badge status-<?php echo strtolower($app['status'] ?? 'scheduled'); ?>">
                            <?php echo $app['status'] ?? 'Scheduled'; ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">
            No upcoming appointments. <a href="book-appointment.php" style="color:#4a90d9;">Book now</a>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Stats -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
        <h4 style="margin:0 0 10px 0; color:#1a3a5c;">💬 Messages</h4>
        <?php if ($unread_messages > 0): ?>
            <p style="color:#dc3545; font-weight:600;">You have <?php echo $unread_messages; ?> unread message(s)</p>
            <a href="messages.php" style="color:#4a90d9; text-decoration:none;">View Messages →</a>
        <?php else: ?>
            <p style="color:#6c7a8a;">No unread messages</p>
        <?php endif; ?>
    </div>
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
        <h4 style="margin:0 0 10px 0; color:#1a3a5c;">📚 Health Resources</h4>
        <p style="color:#6c7a8a;">Access health education materials</p>
        <a href="health-resources.php" style="color:#4a90d9; text-decoration:none;">View Resources →</a>
    </div>
</div>

<?php include('includes/footer.php'); ?>
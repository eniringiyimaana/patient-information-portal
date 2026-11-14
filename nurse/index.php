<?php
session_start();

// Check if logged in as nurse
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'nurse') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// Get nurse info - FIX: Get nurse.id as nurse_id
$stmt = $database->prepare("
    SELECT u.*, n.id as nurse_id, n.nurse_number, n.unit 
    FROM users u 
    JOIN nurses n ON u.id = n.user_id 
    WHERE u.id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Set session variables
$_SESSION['user'] = $user['email'];
$_SESSION['usertype'] = 'n';
$_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['nurse_id'] = $user['nurse_id'];  // FIX: Use nurse_id from the query

$page_title = 'Dashboard';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$nurse_id = $user['nurse_id'];  // FIX: Use nurse_id
$unit = $user['unit'] ?? 'General Ward';

// Get counts - patients
$patient_count = $database->query("
    SELECT COUNT(DISTINCT a.patient_id) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE a.appointment_date >= CURDATE()
")->fetch_assoc()['count'];

$today_appointments = $database->query("
    SELECT COUNT(*) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE a.appointment_date = '$today'
")->fetch_assoc()['count'];

$upcoming_appointments = $database->query("
    SELECT COUNT(*) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE a.appointment_date >= CURDATE() AND a.status IN ('Scheduled', 'Confirmed')
")->fetch_assoc()['count'];

$completed_appointments = $database->query("
    SELECT COUNT(*) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE a.status = 'Completed'
")->fetch_assoc()['count'];

$unread_messages = $database->query("
    SELECT COUNT(*) as count FROM messages WHERE receiver_id = " . $_SESSION['user_id'] . " AND is_read = 0
")->fetch_assoc()['count'];

// Get today's appointments
$today_list = $database->query("
    SELECT a.*, s.title, s.scheduledate, s.scheduletime,
           u_p.first_name as patient_first, u_p.last_name as patient_last,
           p.patient_number,
           u_d.first_name as doctor_first, u_d.last_name as doctor_last
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    JOIN patients p ON a.patient_id = p.id
    JOIN users u_p ON p.user_id = u_p.id
    JOIN doctors d ON s.doctor_id = d.id
    JOIN users u_d ON d.user_id = u_d.id
    WHERE a.appointment_date = '$today'
    ORDER BY a.appointment_time ASC
    LIMIT 10
");
?>

<div class="page-header">
    <h1>📊 Dashboard</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
        <span style="color:#6c7a8a; font-size:14px; margin-left:15px;">🏥 <?php echo htmlspecialchars($unit); ?></span>
    </div>
</div>

<!-- Welcome -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0; color:#1a3a5c;">Welcome, Nurse <?php echo htmlspecialchars($_SESSION['first_name']); ?>! 👋</h2>
    <p style="color:#6c7a8a; margin:5px 0 0 0;">Manage patient care, track appointments, and document nursing notes.</p>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $patient_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">👤 Total Patients</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $today_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Today</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $upcoming_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Upcoming</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6c7a8a;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✅ Completed</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <a href="appointments.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">📅</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">View Appointments</div>
        </div>
    </a>
    <a href="patients.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">👤</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">My Patients</div>
        </div>
    </a>
    <a href="messages.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">💬</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Messages</div>
            <?php if ($unread_messages > 0): ?>
                <div style="color:#dc3545; font-size:12px;"><?php echo $unread_messages; ?> unread</div>
            <?php endif; ?>
        </div>
    </a>
</div>

<!-- Today's Appointments -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="margin:0; color:#1a3a5c;">📅 Today's Appointments</h3>
        <a href="appointments.php" style="color:#4a90d9; text-decoration:none; font-size:13px;">View All →</a>
    </div>
    <?php if ($today_list && $today_list->num_rows > 0): ?>
        <?php while ($app = $today_list->fetch_assoc()): 
            $pat_full = $app['patient_first'] . ' ' . $app['patient_last'];
            $doc_full = $app['doctor_first'] . ' ' . $app['doctor_last'];
        ?>
            <div style="padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <strong><?php echo htmlspecialchars($app['title']); ?></strong>
                        <div style="color:#6c7a8a; font-size:13px;">
                            👤 <?php echo htmlspecialchars($pat_full); ?>
                            <span style="margin-left:10px;">#<?php echo htmlspecialchars($app['patient_number']); ?></span>
                        </div>
                        <div style="color:#6c7a8a; font-size:12px;">
                            👨‍⚕️ Dr. <?php echo htmlspecialchars($doc_full); ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:600; color:#1a3a5c;">
                            <?php echo substr($app['scheduletime'], 0, 5); ?>
                        </div>
                        <span class="status-badge status-<?php echo strtolower($app['status']); ?>">
                            <?php echo $app['status']; ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:20px; color:#6c7a8a;">
            No appointments scheduled for today.
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
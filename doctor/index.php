<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// Get doctor info
$stmt = $database->prepare("
    SELECT u.*, d.* 
    FROM users u 
    JOIN doctors d ON u.id = d.user_id 
    WHERE u.id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Set session variables for compatibility
$_SESSION['user'] = $user['email'];
$_SESSION['usertype'] = 'd';
$_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['doctor_id'] = $user['id'];

$page_title = 'Dashboard';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$doctor_id = $user['id'];

// Get counts
$patient_count = $database->query("
    SELECT COUNT(DISTINCT a.patient_id) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id
")->fetch_assoc()['count'];

$appointment_count = $database->query("
    SELECT COUNT(*) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id
")->fetch_assoc()['count'];

$today_appointments = $database->query("
    SELECT COUNT(*) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id AND s.scheduledate = '$today' AND a.status IN ('Scheduled', 'Confirmed')
")->fetch_assoc()['count'];

$upcoming_appointments = $database->query("
    SELECT COUNT(*) as count 
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id AND s.scheduledate >= CURDATE() AND a.status IN ('Scheduled', 'Confirmed')
")->fetch_assoc()['count'];

$schedule_count = $database->query("
    SELECT COUNT(*) as count FROM schedules WHERE doctor_id = $doctor_id
")->fetch_assoc()['count'];

$unread_messages = $database->query("
    SELECT COUNT(*) as count FROM messages WHERE receiver_id = " . $_SESSION['user_id'] . " AND is_read = 0
")->fetch_assoc()['count'];

// Get upcoming appointments list
$upcoming_list = $database->query("
    SELECT a.*, s.title, s.scheduledate, s.scheduletime,
           u_p.first_name as patient_first, u_p.last_name as patient_last,
           p.patient_number
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    JOIN patients p ON a.patient_id = p.id
    JOIN users u_p ON p.user_id = u_p.id
    WHERE s.doctor_id = $doctor_id AND s.scheduledate >= CURDATE() AND a.status IN ('Scheduled', 'Confirmed')
    ORDER BY s.scheduledate ASC, s.scheduletime ASC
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
    <h2 style="margin:0; color:#1a3a5c;">Welcome, Dr. <?php echo htmlspecialchars($_SESSION['first_name']); ?>! 👋</h2>
    <p style="color:#6c7a8a; margin:5px 0 0 0;">Manage your patients, appointments, and schedule.</p>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(5, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $patient_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">👤 My Patients</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $appointment_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Total Appointments</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $today_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Today</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $upcoming_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Upcoming</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $schedule_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📋 Schedules</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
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
    <a href="schedule.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">📋</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Manage Schedule</div>
        </div>
    </a>
    <a href="prescriptions.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">💊</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">Prescribe</div>
        </div>
    </a>
</div>

<!-- Quick Stats -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h4 style="margin:0; color:#1a3a5c;">📅 Upcoming Appointments</h4>
            <a href="appointments.php" style="color:#4a90d9; text-decoration:none; font-size:13px;">View All →</a>
        </div>
        <?php if ($upcoming_list && $upcoming_list->num_rows > 0): ?>
            <?php while ($app = $upcoming_list->fetch_assoc()): 
                $pat_full = $app['patient_first'] . ' ' . $app['patient_last'];
            ?>
                <div style="padding:10px 0; border-bottom:1px solid #f0f4f8;">
                    <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                        <div>
                            <strong><?php echo htmlspecialchars($app['title']); ?></strong>
                            <div style="color:#6c7a8a; font-size:13px;">
                                👤 <?php echo htmlspecialchars($pat_full); ?>
                            </div>
                        </div>
                        <div style="text-align:right; font-size:13px;">
                            <div style="font-weight:600; color:#1a3a5c;"><?php echo date('M d', strtotime($app['scheduledate'])); ?></div>
                            <div style="color:#6c7a8a;"><?php echo substr($app['scheduletime'], 0, 5); ?></div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align:center; padding:20px; color:#6c7a8a;">
                No upcoming appointments
            </div>
        <?php endif; ?>
    </div>
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
        <h4 style="margin:0 0 15px 0; color:#1a3a5c;">💬 Messages</h4>
        <?php if ($unread_messages > 0): ?>
            <p style="color:#dc3545; font-weight:600;">You have <?php echo $unread_messages; ?> unread message(s)</p>
            <a href="messages.php" style="color:#4a90d9; text-decoration:none;">View Messages →</a>
        <?php else: ?>
            <p style="color:#6c7a8a;">No unread messages</p>
        <?php endif; ?>
    </div>
</div>

<?php include('includes/footer.php'); ?>
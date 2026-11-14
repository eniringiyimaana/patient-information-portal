<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// ============================================
// PROCESS ACTIONS BEFORE ANY OUTPUT
// ============================================
if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['status'])) {
    $id = intval($_GET['id']);
    $status = $database->real_escape_string($_GET['status']);
    $database->query("UPDATE appointments SET status = '$status' WHERE id = $id");
    header("location: appointments.php");
    exit;
}

$page_title = 'My Appointments';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// Get appointments
$appointments = $database->query("
    SELECT a.*, s.title, s.scheduledate, s.scheduletime,
           u_p.first_name as patient_first, u_p.last_name as patient_last,
           p.patient_number, p.phone as patient_phone,
           (SELECT COUNT(*) FROM appointments WHERE schedule_id = a.schedule_id) as booked
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    JOIN patients p ON a.patient_id = p.id
    JOIN users u_p ON p.user_id = u_p.id
    WHERE s.doctor_id = $doctor_id
    ORDER BY s.scheduledate DESC, s.scheduletime DESC
");

$total = $appointments ? $appointments->num_rows : 0;
$today_count = $database->query("SELECT COUNT(*) as count FROM appointments a JOIN schedules s ON a.schedule_id = s.scheduleid WHERE s.doctor_id = $doctor_id AND s.scheduledate = '$today' AND a.status IN ('Scheduled', 'Confirmed')")->fetch_assoc()['count'];
$upcoming_count = $database->query("SELECT COUNT(*) as count FROM appointments a JOIN schedules s ON a.schedule_id = s.scheduleid WHERE s.doctor_id = $doctor_id AND s.scheduledate >= CURDATE() AND a.status IN ('Scheduled', 'Confirmed')")->fetch_assoc()['count'];
$completed_count = $database->query("SELECT COUNT(*) as count FROM appointments a JOIN schedules s ON a.schedule_id = s.scheduleid WHERE s.doctor_id = $doctor_id AND a.status = 'Completed'")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>📅 My Appointments</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $today_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Today</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $upcoming_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Upcoming</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6c7a8a;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Completed</div>
    </div>
</div>

<!-- Appointments List -->
<div class="abc scroll">
    <?php if ($appointments && $appointments->num_rows > 0): ?>
        <?php while ($app = $appointments->fetch_assoc()): 
            $pat_full = $app['patient_first'] . ' ' . $app['patient_last'];
            $is_upcoming = $app['scheduledate'] >= $today && $app['status'] != 'Cancelled' && $app['status'] != 'Completed';
            $is_today = $app['scheduledate'] == $today;
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $is_today && $is_upcoming ? '#ffc107' : ($is_upcoming ? '#28a745' : ($app['status'] == 'Cancelled' ? '#dc3545' : '#6c7a8a')); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            <?php echo htmlspecialchars($app['title']); ?>
                            <?php if ($is_today): ?>
                                <span style="font-size:12px; background:#ffc107; color:#333; padding:2px 10px; border-radius:10px; margin-left:10px;">TODAY</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            👤 <?php echo htmlspecialchars($pat_full); ?>
                            <span style="color:#6c7a8a; font-size:12px; margin-left:5px;">#<?php echo htmlspecialchars($app['patient_number']); ?></span>
                        </div>
                        <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                            📅 <?php echo date('M d, Y', strtotime($app['scheduledate'])); ?>
                            at <?php echo substr($app['scheduletime'], 0, 5); ?>
                            <span style="margin-left:15px;">#<?php echo $app['appointment_number']; ?></span>
                            <?php if (!empty($app['patient_phone'])): ?>
                                <span style="margin-left:15px;">📞 <?php echo htmlspecialchars($app['patient_phone']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($app['reason']): ?>
                            <div style="font-size:12px; color:#6c7a8a; margin-top:3px;">
                                <strong>Reason:</strong> <?php echo htmlspecialchars($app['reason']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo strtolower($app['status']); ?>">
                            <?php echo $app['status']; ?>
                        </span>
                        <div style="margin-top:8px; display:flex; gap:5px; flex-wrap:wrap; justify-content:flex-end;">
                            <?php if ($is_upcoming): ?>
                                <a href="?action=update&id=<?php echo $app['id']; ?>&status=Completed" class="non-style-link" onclick="return confirm('Mark as completed?')">
                                    <button class="btn btn-success" style="padding:4px 12px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:11px;">✅ Complete</button>
                                </a>
                                <a href="?action=update&id=<?php echo $app['id']; ?>&status=Cancelled" class="non-style-link" onclick="return confirm('Cancel this appointment?')">
                                    <button class="btn btn-danger" style="padding:4px 12px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer; font-size:11px;">❌ Cancel</button>
                                </a>
                            <?php endif; ?>
                            <a href="patient-records.php?id=<?php echo $app['patient_id']; ?>" class="non-style-link">
                                <button class="btn btn-info" style="padding:4px 12px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer; font-size:11px;">👁️ Patient</button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No appointments found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
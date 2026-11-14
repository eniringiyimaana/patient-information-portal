<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'My Appointments';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get patient ID
$pat_result = $database->query("SELECT id FROM patients WHERE user_id = " . $_SESSION['user_id']);
$patient_id = $pat_result->fetch_assoc()['id'];

// Get appointments
$appointments = $database->query("
    SELECT a.*, s.title, s.scheduledate, s.scheduletime,
           u_d.first_name as doctor_first, u_d.last_name as doctor_last,
           d.specialization
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    JOIN doctors d ON s.doctor_id = d.id
    JOIN users u_d ON d.user_id = u_d.id
    WHERE a.patient_id = $patient_id
    ORDER BY a.appointment_date DESC
");

$upcoming_count = $database->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $patient_id AND appointment_date >= CURDATE() AND status IN ('Scheduled', 'Confirmed')")->fetch_assoc()['count'];
$past_count = $database->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $patient_id AND appointment_date < CURDATE()")->fetch_assoc()['count'];
$cancelled_count = $database->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $patient_id AND status = 'Cancelled'")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>📅 My Appointments</h1>
    <div class="header-actions">
        <a href="book-appointment.php" class="btn btn-success">➕ Book Appointment</a>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $upcoming_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Upcoming</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $past_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Completed</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $cancelled_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Cancelled</div>
    </div>
</div>

<!-- Appointments List -->
<div class="abc scroll">
    <?php if ($appointments && $appointments->num_rows > 0): ?>
        <?php while ($app = $appointments->fetch_assoc()): 
            $doc_full = $app['doctor_first'] . ' ' . $app['doctor_last'];
            $is_upcoming = $app['appointment_date'] >= $today && $app['status'] != 'Cancelled';
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $is_upcoming ? '#28a745' : ($app['status'] == 'Cancelled' ? '#dc3545' : '#6c7a8a'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            <?php echo htmlspecialchars($app['title']); ?>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            👨‍⚕️ Dr. <?php echo htmlspecialchars($doc_full); ?>
                            <?php if ($app['specialization']): ?>
                                <span style="color:#6c7a8a;">(<?php echo $database->query("SELECT sname FROM specialties WHERE id = " . $app['specialization'])->fetch_assoc()['sname'] ?? ''; ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                            📅 <?php echo date('M d, Y', strtotime($app['appointment_date'])); ?>
                            at <?php echo substr($app['scheduletime'], 0, 5); ?>
                            <span style="margin-left:15px;">#<?php echo $app['appointment_number']; ?></span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo strtolower($app['status']); ?>">
                            <?php echo $app['status']; ?>
                        </span>
                        <?php if ($is_upcoming && $app['status'] != 'Cancelled'): ?>
                            <div style="margin-top:10px;">
                                <a href="?action=cancel&id=<?php echo $app['id']; ?>" class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; text-decoration:none; border-radius:5px; font-size:12px;" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No appointments found.</p>
            <a href="book-appointment.php" style="color:#4a90d9;">Book your first appointment</a>
        </div>
    <?php endif; ?>
</div>

<?php 
// Handle cancellation
if (isset($_GET['action']) && $_GET['action'] == 'cancel' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $database->query("UPDATE appointments SET status = 'Cancelled' WHERE id = $id AND patient_id = $patient_id");
    header("location: appointments.php");
    exit;
}

include('includes/footer.php'); 
?>
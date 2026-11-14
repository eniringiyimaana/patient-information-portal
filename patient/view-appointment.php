<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: appointments.php");
    exit;
}

// Get patient ID
$pat_result = $database->query("SELECT id FROM patients WHERE user_id = " . $_SESSION['user_id']);
$patient_id = $pat_result->fetch_assoc()['id'];

// Get appointment details
$appointment = $database->query("
    SELECT a.*, s.title, s.scheduledate, s.scheduletime,
           u_d.first_name as doctor_first, u_d.last_name as doctor_last,
           d.specialization, d.license_number, d.phone as doctor_phone,
           s.capacity,
           (SELECT COUNT(*) FROM appointments WHERE schedule_id = a.schedule_id) as booked
    FROM appointments a
    JOIN schedules s ON a.schedule_id = s.scheduleid
    JOIN doctors d ON s.doctor_id = d.id
    JOIN users u_d ON d.user_id = u_d.id
    WHERE a.id = $id AND a.patient_id = $patient_id
");

if (!$appointment || $appointment->num_rows == 0) {
    header("location: appointments.php");
    exit;
}

$app = $appointment->fetch_assoc();
$page_title = 'Appointment Details';

// Include header
include('includes/header.php');

$doc_full = $app['doctor_first'] . ' ' . $app['doctor_last'];
$is_upcoming = $app['appointment_date'] >= date('Y-m-d') && $app['status'] != 'Cancelled';
?>

<div class="page-header">
    <h1>📅 Appointment Details</h1>
    <div class="header-actions">
        <a href="appointments.php" class="btn btn-secondary">← Back</a>
    </div>
</div>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:700px; margin:0 auto;">
    <!-- Status -->
    <div style="text-align:center; margin-bottom:25px;">
        <span class="status-badge status-<?php echo strtolower($app['status']); ?>" style="font-size:16px; padding:8px 25px;">
            <?php echo $app['status']; ?>
        </span>
        <?php if ($is_upcoming && $app['status'] != 'Cancelled'): ?>
            <div style="margin-top:10px;">
                <a href="appointments.php?action=cancel&id=<?php echo $app['id']; ?>" class="btn btn-danger" style="padding:8px 20px; background:#dc3545; color:white; text-decoration:none; border-radius:5px;" onclick="return confirm('Cancel this appointment?')">Cancel Appointment</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Appointment Info -->
    <div style="display:grid; gap:15px;">
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📋 Appointment #</div>
            <div style="color:#555;"><?php echo htmlspecialchars($app['appointment_number']); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📅 Session</div>
            <div style="color:#555; font-weight:500;"><?php echo htmlspecialchars($app['title']); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">👨‍⚕️ Doctor</div>
            <div style="color:#555;">
                <strong>Dr. <?php echo htmlspecialchars($doc_full); ?></strong>
                <?php if ($app['specialization']): ?>
                    <br><span style="font-size:13px; color:#6c7a8a;">
                        <?php echo $database->query("SELECT sname FROM specialties WHERE id = " . $app['specialization'])->fetch_assoc()['sname'] ?? ''; ?>
                    </span>
                <?php endif; ?>
                <?php if ($app['license_number']): ?>
                    <br><span style="font-size:12px; color:#6c7a8a;">License: <?php echo htmlspecialchars($app['license_number']); ?></span>
                <?php endif; ?>
                <?php if ($app['doctor_phone']): ?>
                    <br><span style="font-size:12px; color:#6c7a8a;">📞 <?php echo htmlspecialchars($app['doctor_phone']); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📅 Date</div>
            <div style="color:#555;"><?php echo date('l, M d, Y', strtotime($app['appointment_date'])); ?></div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">⏰ Time</div>
            <div style="color:#555;"><?php echo date('h:i A', strtotime($app['scheduletime'])); ?></div>
        </div>
        <?php if ($app['reason']): ?>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📝 Reason</div>
            <div style="color:#555;"><?php echo htmlspecialchars($app['reason']); ?></div>
        </div>
        <?php endif; ?>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📊 Slots</div>
            <div style="color:#555;">
                <?php echo $app['booked']; ?> / <?php echo $app['capacity']; ?> booked
            </div>
        </div>
        <div style="display:flex; padding:10px 0; border-bottom:1px solid #f0f4f8;">
            <div style="font-weight:600; width:150px; color:#333;">📅 Booked On</div>
            <div style="color:#555;"><?php echo date('M d, Y h:i A', strtotime($app['created_at'])); ?></div>
        </div>
    </div>

    <div style="margin-top:25px; text-align:center;">
        <a href="appointments.php" class="btn btn-primary" style="padding:10px 30px; background:#4a90d9; color:white; text-decoration:none; border-radius:5px; display:inline-block;">Back to Appointments</a>
    </div>
</div>

<?php include('includes/footer.php'); ?>
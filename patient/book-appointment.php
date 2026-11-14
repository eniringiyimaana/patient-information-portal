<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Book Appointment';

// Include header
include('includes/header.php');

// Get patient ID
$pat_result = $database->query("SELECT id FROM patients WHERE user_id = " . $_SESSION['user_id']);
$patient_id = $pat_result->fetch_assoc()['id'];

$success = '';
$error = '';

// Handle booking
if ($_POST && isset($_POST['book'])) {
    $schedule_id = intval($_POST['schedule_id']);
    $reason = $database->real_escape_string($_POST['reason']);
    
    // Check if slot is available
    $check = $database->query("SELECT * FROM schedules WHERE scheduleid = $schedule_id");
    if ($check && $check->num_rows > 0) {
        $schedule = $check->fetch_assoc();
        $booked = $database->query("SELECT COUNT(*) as count FROM appointments WHERE schedule_id = $schedule_id")->fetch_assoc()['count'];
        
        if ($booked < $schedule['capacity']) {
            // Generate appointment number
            $app_number = 'APP-' . date('Ymd') . '-' . rand(1000, 9999);
            
            $sql = "INSERT INTO appointments (patient_id, schedule_id, appointment_number, appointment_date, appointment_time, reason, status) 
                    VALUES ($patient_id, $schedule_id, '$app_number', '{$schedule['scheduledate']}', '{$schedule['scheduletime']}', '$reason', 'Scheduled')";
            
            if ($database->query($sql)) {
                $success = "✅ Appointment booked successfully! Your appointment number is " . $app_number;
            } else {
                $error = "❌ Error: " . $database->error;
            }
        } else {
            $error = "❌ This session is fully booked.";
        }
    } else {
        $error = "❌ Invalid session selected.";
    }
}

// Get available schedules
$schedules = $database->query("
    SELECT s.*, u.first_name, u.last_name, d.specialization,
           (SELECT COUNT(*) FROM appointments WHERE schedule_id = s.scheduleid) as booked
    FROM schedules s
    JOIN doctors d ON s.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE s.scheduledate >= CURDATE() 
    AND s.capacity > (SELECT COUNT(*) FROM appointments WHERE schedule_id = s.scheduleid)
    ORDER BY s.scheduledate ASC, s.scheduletime ASC
");
?>

<div class="page-header">
    <h1>📅 Book Appointment</h1>
    <div class="header-actions">
        <a href="appointments.php" class="btn btn-secondary">← Back to Appointments</a>
    </div>
</div>

<?php if ($success): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
    <h3 style="margin:0 0 15px 0; color:#1a3a5c;">Available Sessions</h3>
    
    <?php if ($schedules && $schedules->num_rows > 0): ?>
        <div style="display:grid; gap:15px;">
            <?php while ($s = $schedules->fetch_assoc()): 
                $doc_full = $s['first_name'] . ' ' . $s['last_name'];
                $available = $s['capacity'] - $s['booked'];
            ?>
                <div style="border:1px solid #e9ecef; border-radius:8px; padding:15px; transition:all 0.3s;">
                    <form action="" method="POST" style="display:flex; justify-content:space-between; flex-wrap:wrap; align-items:center; gap:10px;">
                        <div>
                            <div style="font-weight:600; color:#1a3a5c;"><?php echo htmlspecialchars($s['title']); ?></div>
                            <div style="font-size:14px; color:#555;">
                                👨‍⚕️ Dr. <?php echo htmlspecialchars($doc_full); ?>
                                <?php if ($s['specialization']): ?>
                                    <span style="color:#6c7a8a;">(<?php echo $database->query("SELECT sname FROM specialties WHERE id = " . $s['specialization'])->fetch_assoc()['sname'] ?? ''; ?>)</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:13px; color:#6c7a8a;">
                                📅 <?php echo date('M d, Y', strtotime($s['scheduledate'])); ?>
                                at <?php echo substr($s['scheduletime'], 0, 5); ?>
                                <span style="margin-left:15px;">📊 <?php echo $available; ?> slots available</span>
                            </div>
                        </div>
                        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                            <input type="hidden" name="schedule_id" value="<?php echo $s['scheduleid']; ?>">
                            <input type="text" name="reason" placeholder="Reason for visit" style="padding:8px; border:1px solid #ddd; border-radius:5px; min-width:150px;" required>
                            <button type="submit" name="book" style="padding:10px 25px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-weight:600;">Book Now</button>
                        </div>
                    </form>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div style="text-align:center; padding:30px; color:#6c7a8a;">
            <p>No available sessions at the moment. Please check back later.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
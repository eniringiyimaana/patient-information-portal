<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

// ============================================
// PROCESS ACTIONS BEFORE ANY OUTPUT
// ============================================

// Handle appointment cancellation via delete-appointment.php
// This is now handled by delete-appointment.php

// Set compatibility session variables
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = $_SESSION['email'] ?? 'admin@edoc.com';
}
if (!isset($_SESSION['usertype'])) {
    $_SESSION['usertype'] = 'a';
}

$page_title = 'Appointments';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Show cancellation message
$cancelled = isset($_GET['cancelled']) ? true : false;

// Process filter
$where = array();
if ($_POST && isset($_POST["filter"])) {
    if (!empty($_POST["sheduledate"])) {
        $sheduledate = $database->real_escape_string($_POST["sheduledate"]);
        $where[] = "s.scheduledate = '$sheduledate'";
    }
    if (!empty($_POST["docid"])) {
        $docid = intval($_POST["docid"]);
        $where[] = "d.id = $docid";
    }
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sqlmain = "SELECT a.*, s.title, s.scheduledate, s.scheduletime, 
                   p.patient_number, 
                   u_p.first_name as patient_first, u_p.last_name as patient_last,
                   u_d.first_name as doctor_first, u_d.last_name as doctor_last
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN users u_p ON p.user_id = u_p.id
            JOIN schedules s ON a.schedule_id = s.scheduleid
            JOIN doctors d ON s.doctor_id = d.id
            JOIN users u_d ON d.user_id = u_d.id
            $where_clause
            ORDER BY s.scheduledate DESC";

$result = $database->query($sqlmain);

// Get doctors for filter dropdown
$doctors = $database->query("
    SELECT d.id, u.first_name, u.last_name 
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    ORDER BY u.first_name ASC
");

// Count appointments
$count_query = $database->query("SELECT COUNT(*) as total FROM appointments");
$total_appointments = $count_query ? $count_query->fetch_assoc()['total'] : 0;
?>

<div class="page-header">
    <h1>📋 Appointment Manager</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<?php if ($cancelled): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Appointment cancelled successfully!
    </div>
<?php endif; ?>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Appointments</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'Confirmed'")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Confirmed</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'Scheduled'")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Scheduled</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'Cancelled'")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Cancelled</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="post" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <label style="font-weight:600;">Date:</label>
        <input type="date" name="sheduledate" class="input-text" style="padding:8px 12px; border:1px solid #ddd; border-radius:5px;">
        <label style="font-weight:600;">Doctor:</label>
        <select name="docid" class="box" style="padding:8px 12px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Doctors</option>
            <?php while ($d = $doctors->fetch_assoc()): ?>
                <option value="<?php echo $d['id']; ?>"><?php echo $d['first_name'] . ' ' . $d['last_name']; ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" name="filter" class="btn" style="padding:8px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="appointment.php" class="btn" style="padding:8px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">Patient</th>
                <th class="table-headin">Appointment #</th>
                <th class="table-headin">Doctor</th>
                <th class="table-headin">Session</th>
                <th class="table-headin">Date & Time</th>
                <th class="table-headin">Status</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td style="font-weight:600;"><?php echo substr($row['patient_first'] . ' ' . $row['patient_last'], 0, 25); ?></td>
                        <td style="text-align:center;font-size:23px;font-weight:500;color:var(--btnnicetext);"><?php echo $row['appointment_number']; ?></td>
                        <td><?php echo substr($row['doctor_first'] . ' ' . $row['doctor_last'], 0, 25); ?></td>
                        <td><?php echo substr($row['title'], 0, 15); ?></td>
                        <td style="text-align:center;font-size:12px;"><?php echo substr($row['scheduledate'], 0, 10) . ' <br>' . substr($row['scheduletime'], 0, 5); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($row['status']); ?>" style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:12px; font-weight:600; background:<?php echo $row['status'] == 'Cancelled' ? '#f8d7da' : ($row['status'] == 'Confirmed' ? '#d4edda' : ($row['status'] == 'Completed' ? '#c3e6cb' : '#cce5ff')); ?>; color:<?php echo $row['status'] == 'Cancelled' ? '#721c24' : ($row['status'] == 'Confirmed' ? '#155724' : ($row['status'] == 'Completed' ? '#0b5e1e' : '#004085')); ?>;">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center;">
                                <?php if ($row['status'] != 'Cancelled' && $row['status'] != 'Completed'): ?>
                                    <a href="delete-appointment.php?id=<?php echo $row['id']; ?>&name=<?php echo urlencode($row['patient_first'] . ' ' . $row['patient_last']); ?>&apponum=<?php echo $row['appointment_number']; ?>" class="non-style-link" onclick="return confirm('Cancel this appointment?\nPatient: <?php echo $row['patient_first'] . ' ' . $row['patient_last']; ?>\nAppointment #: <?php echo $row['appointment_number']; ?>')">
                                        <button class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">Cancel</button>
                                    </a>
                                <?php else: ?>
                                    <span style="font-size:12px; color:#6c7a8a;">No actions</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:#6c7a8a;">No appointments found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include('includes/footer.php'); ?>
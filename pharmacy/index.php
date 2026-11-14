<?php
session_start();

// Check if logged in as pharmacist
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pharmacist') {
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
$_SESSION['usertype'] = 'p';
$_SESSION['username'] = $user['first_name'] . ' ' . $user['last_name'];

$page_title = 'Dashboard';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get counts
$total_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions")->fetch_assoc()['count'];
$active_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Active'")->fetch_assoc()['count'];
$completed_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Completed'")->fetch_assoc()['count'];
$cancelled_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Cancelled'")->fetch_assoc()['count'];
$expired_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Expired'")->fetch_assoc()['count'];
$today_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

// Get recent prescriptions
$recent_prescriptions = $database->query("
    SELECT p.*, 
           u_p.first_name as patient_first, u_p.last_name as patient_last,
           u_d.first_name as doctor_first, u_d.last_name as doctor_last,
           pat.patient_number
    FROM prescriptions p
    JOIN patients pat ON p.patient_id = pat.id
    JOIN users u_p ON pat.user_id = u_p.id
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users u_d ON d.user_id = u_d.id
    ORDER BY p.created_at DESC
    LIMIT 10
");
?>

<div class="page-header">
    <h1>💊 Dashboard</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<!-- Welcome -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0; color:#1a3a5c;">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>! 👋</h2>
    <p style="color:#6c7a8a; margin:5px 0 0 0;">Manage prescriptions and medication dispensing efficiently.</p>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(5, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📋 Total</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $active_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✅ Active</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✔️ Completed</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $cancelled_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">❌ Cancelled</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6c7a8a;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $expired_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">⏳ Expired</div>
    </div>
</div>

<!-- Quick Stats -->
<div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $today_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Today</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php 
            $this_month = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetch_assoc()['count'];
            echo $this_month;
            ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">📊 This Month</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: repeat(1, 1fr); gap:15px; margin-bottom:20px;">
    <a href="prescriptions.php" style="text-decoration:none;">
        <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; transition:all 0.3s; cursor:pointer; border:1px solid transparent;">
            <div style="font-size:30px;">💊</div>
            <div style="font-weight:600; color:#1a3a5c; margin-top:5px;">View All Prescriptions</div>
        </div>
    </a>
</div>

<!-- Recent Prescriptions -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="margin:0; color:#1a3a5c;">📋 Recent Prescriptions</h3>
        <a href="prescriptions.php" style="color:#6f42c1; text-decoration:none; font-size:13px;">View All →</a>
    </div>
    <?php if ($recent_prescriptions && $recent_prescriptions->num_rows > 0): ?>
        <?php while ($row = $recent_prescriptions->fetch_assoc()): 
            $patient_name = $row['patient_first'] . ' ' . $row['patient_last'];
            $doctor_name = $row['doctor_first'] . ' ' . $row['doctor_last'];
            $status_class = strtolower($row['status']);
        ?>
            <div style="padding:10px 0; border-bottom:1px solid #f0f4f8;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <strong>💊 <?php echo htmlspecialchars($row['medication_name']); ?></strong>
                        <div style="color:#6c7a8a; font-size:13px;">
                            👤 <?php echo htmlspecialchars($patient_name); ?>
                            <span style="margin-left:10px;">#<?php echo htmlspecialchars($row['patient_number']); ?></span>
                        </div>
                        <div style="color:#6c7a8a; font-size:12px;">
                            👨‍⚕️ Dr. <?php echo htmlspecialchars($doctor_name); ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <?php echo $row['status']; ?>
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
            No prescriptions found.
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

// Set compatibility session variables
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = $_SESSION['email'] ?? 'admin@edoc.com';
}
if (!isset($_SESSION['usertype'])) {
    $_SESSION['usertype'] = 'a';
}

$page_title = 'Reports & Analytics';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get date range
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// ============================================
// STATISTICS
// ============================================
$total_patients = $database->query("SELECT COUNT(*) as count FROM patients")->fetch_assoc()['count'];
$total_doctors = $database->query("SELECT COUNT(*) as count FROM doctors")->fetch_assoc()['count'];
$total_appointments = $database->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'];
$total_lab_results = $database->query("SELECT COUNT(*) as count FROM laboratory_results")->fetch_assoc()['count'];
$total_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions")->fetch_assoc()['count'];

// ============================================
// APPOINTMENT STATISTICS
// ============================================
$appointments_by_status = $database->query("SELECT status, COUNT(*) as count FROM appointments GROUP BY status");

// Monthly appointments (last 6 months)
$monthly_data = $database->query("
    SELECT DATE_FORMAT(appointment_date, '%Y-%m') as month, COUNT(*) as count
    FROM appointments
    WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
    ORDER BY month ASC
");

// Today's appointments
$today_appointments = $database->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = CURDATE()")->fetch_assoc()['count'];
$upcoming_appointments = $database->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['count'];
$new_patients_this_month = $database->query("SELECT COUNT(*) as count FROM patients WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetch_assoc()['count'];
$logins_this_month = $database->query("SELECT COUNT(*) as count FROM audit_logs WHERE action = 'Login' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetch_assoc()['count'];

// ============================================
// PATIENT STATISTICS
// ============================================
$patients_by_gender = $database->query("SELECT gender, COUNT(*) as count FROM patients GROUP BY gender");
$total_gender = $database->query("SELECT COUNT(*) as total FROM patients")->fetch_assoc()['total'];
if ($total_gender == 0) $total_gender = 1;

// ============================================
// DIAGNOSIS STATISTICS
// ============================================
$diagnoses = $database->query("
    SELECT diagnosis, COUNT(*) as count 
    FROM medical_records 
    WHERE diagnosis IS NOT NULL AND diagnosis != ''
    GROUP BY diagnosis 
    ORDER BY count DESC 
    LIMIT 5
");

// ============================================
// LAB STATISTICS
// ============================================
$lab_by_status = $database->query("SELECT status, COUNT(*) as count FROM laboratory_results GROUP BY status");

// ============================================
// TOP DOCTORS
// ============================================
$top_doctors = $database->query("
    SELECT u.first_name, u.last_name, COUNT(a.id) as appointment_count
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    LEFT JOIN appointments a ON a.doctor_id = d.id
    GROUP BY d.id
    ORDER BY appointment_count DESC
    LIMIT 5
");

// ============================================
// REFERRAL STATISTICS (if referrals table exists)
// ============================================
$has_referrals = false;
$total_referrals = 0;
$pending_referrals = 0;
$completed_referrals = 0;

$check_table = $database->query("SHOW TABLES LIKE 'referrals'");
if ($check_table && $check_table->num_rows > 0) {
    $has_referrals = true;
    $total_referrals = $database->query("SELECT COUNT(*) as count FROM referrals")->fetch_assoc()['count'];
    $pending_referrals = $database->query("SELECT COUNT(*) as count FROM referrals WHERE status = 'Pending'")->fetch_assoc()['count'];
    $completed_referrals = $database->query("SELECT COUNT(*) as count FROM referrals WHERE status = 'Completed'")->fetch_assoc()['count'];
}

// ============================================
// WARD STATISTICS (if patients have ward field)
// ============================================
$has_wards = false;
$wards = null;

// Check if ward column exists
$check_ward = $database->query("SHOW COLUMNS FROM patients LIKE 'ward'");
if ($check_ward && $check_ward->num_rows > 0) {
    $has_wards = true;
    $wards = $database->query("
        SELECT ward, COUNT(*) as count 
        FROM patients 
        WHERE ward IS NOT NULL AND ward != ''
        GROUP BY ward 
        ORDER BY count DESC
    ");
}
?>

<div class="page-header">
    <h1>📊 Reports & Analytics</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
        <a href="export-report.php?type=appointments&format=csv" class="btn btn-success" style="padding:8px 16px; background:#28a745; color:white; text-decoration:none; border-radius:5px; font-size:13px;">📥 Export CSV</a>
    </div>
</div>

<!-- Date Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <label style="font-weight:600; color:#333;">From:</label>
        <input type="date" name="date_from" value="<?php echo $date_from; ?>" style="padding:10px; border:1px solid #ddd; border-radius:5px; font-size:14px;">
        <label style="font-weight:600; color:#333;">To:</label>
        <input type="date" name="date_to" value="<?php echo $date_to; ?>" style="padding:10px; border:1px solid #ddd; border-radius:5px; font-size:14px;">
        <button type="submit" style="padding:10px 25px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer; font-weight:600;">📊 Update</button>
        <a href="reports.php" style="padding:10px 25px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Reset</a>
    </form>
</div>

<!-- ============================================ -->
<!-- SECTION 1: MAIN STATISTICS CARDS -->
<!-- ============================================ -->
<div style="display:grid; grid-template-columns: repeat(5, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #4a90d9; transition:transform 0.3s;">
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo number_format($total_patients); ?></div>
        <div style="color:#6c7a8a; font-size:13px; margin-top:3px;">👤 Total Patients</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #28a745; transition:transform 0.3s;">
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo number_format($total_doctors); ?></div>
        <div style="color:#6c7a8a; font-size:13px; margin-top:3px;">👨‍⚕️ Total Doctors</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #ffc107; transition:transform 0.3s;">
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo number_format($total_appointments); ?></div>
        <div style="color:#6c7a8a; font-size:13px; margin-top:3px;">📅 Appointments</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #dc3545; transition:transform 0.3s;">
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo number_format($total_lab_results); ?></div>
        <div style="color:#6c7a8a; font-size:13px; margin-top:3px;">🔬 Lab Results</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-top:4px solid #6f42c1; transition:transform 0.3s;">
        <div style="font-size:28px; font-weight:700; color:#1a3a5c;"><?php echo number_format($total_prescriptions); ?></div>
        <div style="color:#6c7a8a; font-size:13px; margin-top:3px;">💊 Prescriptions</div>
    </div>
</div>

<!-- ============================================ -->
<!-- SECTION 2: QUICK STATS -->
<!-- ============================================ -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:22px; font-weight:700; color:#4a90d9;"><?php echo $today_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Today's Appointments</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:22px; font-weight:700; color:#28a745;"><?php echo $upcoming_appointments; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">📅 Next 7 Days</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6f42c1;">
        <div style="font-size:22px; font-weight:700; color:#6f42c1;"><?php echo $new_patients_this_month; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">👤 New Patients This Month</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:22px; font-weight:700; color:#ffc107;"><?php echo $logins_this_month; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">🔑 Logins This Month</div>
    </div>
</div>

<!-- ============================================ -->
<!-- SECTION 3: CHARTS GRID -->
<!-- ============================================ -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
    
    <!-- Monthly Appointments Chart -->
    <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08);">
        <h3 style="margin:0 0 15px 0; color:#1a3a5c; font-size:16px;">📈 Monthly Appointments</h3>
        <?php 
        $months = [];
        $counts = [];
        $max = 0;
        if ($monthly_data && $monthly_data->num_rows > 0) {
            while ($row = $monthly_data->fetch_assoc()) {
                $months[] = $row['month'];
                $counts[] = $row['count'];
                if ($row['count'] > $max) $max = $row['count'];
            }
        }
        if ($max == 0) $max = 1;
        ?>
        <div style="display:flex; align-items:flex-end; gap:8px; height:150px; padding:10px 0; border-bottom:1px solid #e9ecef;">
            <?php foreach ($months as $index => $month): 
                $height = ($counts[$index] / $max) * 130;
                $display_month = date('M', strtotime($month . '-01'));
            ?>
                <div style="flex:1; text-align:center;">
                    <div style="height:<?php echo max(5, $height); ?>px; background:linear-gradient(180deg, #4a90d9, #357abd); border-radius:4px 4px 0 0; width:100%; max-width:40px; margin:0 auto; transition:height 0.5s;"></div>
                    <div style="font-size:10px; color:#6c7a8a; margin-top:5px;"><?php echo $display_month; ?></div>
                    <div style="font-size:10px; font-weight:600; color:#1a3a5c;"><?php echo $counts[$index]; ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Patients by Gender -->
    <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08);">
        <h3 style="margin:0 0 15px 0; color:#1a3a5c; font-size:16px;">👤 Patients by Gender</h3>
        <div style="display:flex; justify-content:center; gap:30px; padding:10px 0;">
            <?php 
            $gender_colors = ['Male' => '#4a90d9', 'Female' => '#ff6b9d', 'Other' => '#ffc107'];
            if ($patients_by_gender && $patients_by_gender->num_rows > 0):
                while ($row = $patients_by_gender->fetch_assoc()): 
                    $gender = $row['gender'] ?? 'Other';
                    $percent = round(($row['count'] / $total_gender) * 100, 1);
                    $color = $gender_colors[$gender] ?? '#6c7a8a';
            ?>
                <div style="text-align:center;">
                    <div style="width:70px; height:70px; border-radius:50%; background:<?php echo $color; ?>; margin:0 auto; display:flex; align-items:center; justify-content:center; color:white; font-size:18px; font-weight:700;"><?php echo $percent; ?>%</div>
                    <div style="font-size:13px; color:#6c7a8a; margin-top:5px;"><?php echo $gender; ?></div>
                    <div style="font-size:12px; font-weight:600; color:#1a3a5c;"><?php echo $row['count']; ?></div>
                </div>
            <?php 
                endwhile;
            else:
            ?>
                <div style="color:#6c7a8a; padding:20px;">No gender data available</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================ -->
<!-- SECTION 4: STATUS BREAKDOWNS -->
<!-- ============================================ -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
    
    <!-- Appointments by Status -->
    <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08);">
        <h3 style="margin:0 0 15px 0; color:#1a3a5c; font-size:16px;">📊 Appointments by Status</h3>
        <div style="text-align:center;">
            <?php if ($appointments_by_status && $appointments_by_status->num_rows > 0): ?>
                <?php 
                $status_colors = [
                    'Scheduled' => '#cce5ff',
                    'Confirmed' => '#d4edda',
                    'Completed' => '#c3e6cb',
                    'Cancelled' => '#f8d7da',
                    'No Show' => '#fff3cd'
                ];
                $status_text_colors = [
                    'Scheduled' => '#004085',
                    'Confirmed' => '#155724',
                    'Completed' => '#0b5e1e',
                    'Cancelled' => '#721c24',
                    'No Show' => '#856404'
                ];
                while ($row = $appointments_by_status->fetch_assoc()): 
                    $bg = $status_colors[$row['status']] ?? '#e2e3e5';
                    $text = $status_text_colors[$row['status']] ?? '#383d41';
                ?>
                    <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f4f8;">
                        <span style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:13px; font-weight:600; background:<?php echo $bg; ?>; color:<?php echo $text; ?>;"><?php echo $row['status']; ?></span>
                        <span><strong><?php echo $row['count']; ?></strong></span>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="padding:20px; color:#6c7a8a;">No data available</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Lab Results by Status -->
    <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08);">
        <h3 style="margin:0 0 15px 0; color:#1a3a5c; font-size:16px;">🔬 Lab Results by Status</h3>
        <div style="text-align:center;">
            <?php if ($lab_by_status && $lab_by_status->num_rows > 0): ?>
                <?php 
                $lab_colors = [
                    'Pending' => '#fff3cd',
                    'Processing' => '#cce5ff',
                    'Completed' => '#d4edda',
                    'Verified' => '#c3e6cb'
                ];
                $lab_text_colors = [
                    'Pending' => '#856404',
                    'Processing' => '#004085',
                    'Completed' => '#155724',
                    'Verified' => '#0b5e1e'
                ];
                while ($row = $lab_by_status->fetch_assoc()): 
                    $bg = $lab_colors[$row['status']] ?? '#e2e3e5';
                    $text = $lab_text_colors[$row['status']] ?? '#383d41';
                ?>
                    <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f4f8;">
                        <span style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:13px; font-weight:600; background:<?php echo $bg; ?>; color:<?php echo $text; ?>;"><?php echo $row['status']; ?></span>
                        <span><strong><?php echo $row['count']; ?></strong></span>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="padding:20px; color:#6c7a8a;">No data available</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================ -->
<!-- SECTION 5: TOP DOCTORS -->
<!-- ============================================ -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0 0 15px 0; color:#1a3a5c; font-size:20px; border-bottom:2px solid #f0f4f8; padding-bottom:10px;">🏆 Top 5 Doctors</h2>
    <table width="100%" style="border-collapse:collapse;">
        <thead>
            <tr>
                <th style="padding:10px; text-align:left; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">#</th>
                <th style="padding:10px; text-align:left; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">Doctor Name</th>
                <th style="padding:10px; text-align:right; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">Appointments</th>
                <th style="padding:10px; text-align:right; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">% of Total</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $i = 1;
            if ($top_doctors && $top_doctors->num_rows > 0):
                $total_apps = $total_appointments > 0 ? $total_appointments : 1;
                while ($row = $top_doctors->fetch_assoc()):
                    $percent = round(($row['appointment_count'] / $total_apps) * 100, 1);
            ?>
                <tr>
                    <td style="padding:10px; border-bottom:1px solid #eee; font-weight:600;"><?php echo $i++; ?></td>
                    <td style="padding:10px; border-bottom:1px solid #eee;">👨‍⚕️ <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                    <td style="padding:10px; border-bottom:1px solid #eee; text-align:right;"><?php echo $row['appointment_count']; ?></td>
                    <td style="padding:10px; border-bottom:1px solid #eee; text-align:right;"><?php echo $percent; ?>%</td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr><td colspan="4" style="padding:20px; text-align:center; color:#6c7a8a;">No data available</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ============================================ -->
<!-- SECTION 6: COMMON DIAGNOSES -->
<!-- ============================================ -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0 0 15px 0; color:#1a3a5c; font-size:20px; border-bottom:2px solid #f0f4f8; padding-bottom:10px;">🩺 Common Diagnoses</h2>
    <table width="100%" style="border-collapse:collapse;">
        <thead>
            <tr>
                <th style="padding:10px; text-align:left; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">#</th>
                <th style="padding:10px; text-align:left; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">Diagnosis</th>
                <th style="padding:10px; text-align:right; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">Count</th>
                <th style="padding:10px; text-align:right; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">%</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $i = 1;
            $total_diagnoses = 0;
            if ($diagnoses && $diagnoses->num_rows > 0) {
                // Get total diagnoses count
                $total_diag = $database->query("SELECT COUNT(*) as count FROM medical_records WHERE diagnosis IS NOT NULL AND diagnosis != ''");
                $total_diagnoses = $total_diag ? $total_diag->fetch_assoc()['count'] : 0;
                if ($total_diagnoses == 0) $total_diagnoses = 1;
                
                while ($row = $diagnoses->fetch_assoc()):
                    $percent = round(($row['count'] / $total_diagnoses) * 100, 1);
            ?>
                <tr>
                    <td style="padding:10px; border-bottom:1px solid #eee;"><?php echo $i++; ?></td>
                    <td style="padding:10px; border-bottom:1px solid #eee;">🩺 <?php echo htmlspecialchars($row['diagnosis']); ?></td>
                    <td style="padding:10px; border-bottom:1px solid #eee; text-align:right;"><?php echo $row['count']; ?></td>
                    <td style="padding:10px; border-bottom:1px solid #eee; text-align:right;"><?php echo $percent; ?>%</td>
                </tr>
            <?php 
                endwhile;
            } else {
            ?>
                <tr><td colspan="4" style="padding:20px; text-align:center; color:#6c7a8a;">No diagnosis data available</td></tr>
            <?php } ?>
        </tbody>
    </table>
</div>

<!-- ============================================ -->
<!-- SECTION 7: REFERRALS (if available) -->
<!-- ============================================ -->
<?php if ($has_referrals): ?>
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0 0 15px 0; color:#1a3a5c; font-size:20px; border-bottom:2px solid #f0f4f8; padding-bottom:10px;">📋 Referrals Overview</h2>
    <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px;">
        <div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:8px;">
            <div style="font-size:24px; font-weight:700; color:#4a90d9;"><?php echo number_format($total_referrals); ?></div>
            <div style="font-size:13px; color:#6c7a8a;">Total Referrals</div>
        </div>
        <div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:8px;">
            <div style="font-size:24px; font-weight:700; color:#ffc107;"><?php echo number_format($pending_referrals); ?></div>
            <div style="font-size:13px; color:#6c7a8a;">Pending</div>
        </div>
        <div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:8px;">
            <div style="font-size:24px; font-weight:700; color:#28a745;"><?php echo number_format($completed_referrals); ?></div>
            <div style="font-size:13px; color:#6c7a8a;">Completed</div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ============================================ -->
<!-- SECTION 8: WARD STATISTICS (if available) -->
<!-- ============================================ -->
<?php if ($has_wards && $wards && $wards->num_rows > 0): ?>
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); margin-bottom:20px;">
    <h2 style="margin:0 0 15px 0; color:#1a3a5c; font-size:20px; border-bottom:2px solid #f0f4f8; padding-bottom:10px;">🏥 Ward Distribution</h2>
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap:10px;">
        <?php while ($row = $wards->fetch_assoc()): ?>
            <div style="text-align:center; padding:15px; background:#f8f9fa; border-radius:8px; border-left:4px solid #4a90d9;">
                <div style="font-size:20px; font-weight:700; color:#1a3a5c;"><?php echo $row['count']; ?></div>
                <div style="font-size:13px; color:#6c7a8a;"><?php echo htmlspecialchars($row['ward']); ?></div>
            </div>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; ?>

<!-- ============================================ -->
<!-- SECTION 9: EXPORT ACTIONS -->
<!-- ============================================ -->
<div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center;">
    <h2 style="margin:0 0 15px 0; color:#1a3a5c; font-size:20px; border-bottom:2px solid #f0f4f8; padding-bottom:10px;">📤 Export Reports</h2>
    <p style="color:#6c7a8a; margin-bottom:15px;">Export data in CSV format for further analysis</p>
    <div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:center;">
        <a href="export-report.php?type=appointments&format=csv" class="btn" style="padding:10px 25px; background:#28a745; color:white; text-decoration:none; border-radius:5px; display:inline-block;">📊 Appointments</a>
        <a href="export-report.php?type=patients&format=csv" class="btn" style="padding:10px 25px; background:#17a2b8; color:white; text-decoration:none; border-radius:5px; display:inline-block;">👤 Patients</a>
        <a href="export-report.php?type=doctors&format=csv" class="btn" style="padding:10px 25px; background:#6f42c1; color:white; text-decoration:none; border-radius:5px; display:inline-block;">👨‍⚕️ Doctors</a>
        <a href="export-report.php?type=lab&format=csv" class="btn" style="padding:10px 25px; background:#dc3545; color:white; text-decoration:none; border-radius:5px; display:inline-block;">🔬 Lab Results</a>
    </div>
</div>

<!-- ============================================ -->
<!-- SECTION 10: FOOTER METADATA -->
<!-- ============================================ -->
<div style="text-align:center; padding:20px; color:#6c7a8a; font-size:12px; border-top:1px solid #e9ecef; margin-top:20px;">
    <p>Report generated on: <?php echo date('F d, Y h:i A'); ?></p>
    <p>Data range: <?php echo date('M d, Y', strtotime($date_from)); ?> to <?php echo date('M d, Y', strtotime($date_to)); ?></p>
</div>

<?php include('includes/footer.php'); ?>
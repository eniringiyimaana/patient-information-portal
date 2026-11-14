<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'My Patients';

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// Get patients - FIX: Use DISTINCT with proper grouping
$patients = $database->query("
    SELECT DISTINCT p.id, p.patient_number, u.first_name, u.last_name, u.email, u.phone,
           p.date_of_birth, p.gender,
           (SELECT COUNT(*) FROM appointments a 
            JOIN schedules s ON a.schedule_id = s.scheduleid 
            WHERE a.patient_id = p.id AND s.doctor_id = $doctor_id) as visit_count,
           (SELECT MAX(a.created_at) FROM appointments a 
            JOIN schedules s ON a.schedule_id = s.scheduleid 
            WHERE a.patient_id = p.id AND s.doctor_id = $doctor_id) as last_visit
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON a.patient_id = p.id
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id
    GROUP BY p.id
    ORDER BY last_visit DESC
");

// Check if query failed
if (!$patients) {
    $error = "Database error: " . $database->error;
    $patients = null;
}

$count = ($patients) ? $patients->num_rows : 0;
?>

<div class="page-header">
    <h1>👤 My Patients</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<?php if (isset($error)): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Patients</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php 
            $active_count = 0;
            $active_result = $database->query("
                SELECT COUNT(DISTINCT a.patient_id) as count 
                FROM appointments a 
                JOIN schedules s ON a.schedule_id = s.scheduleid 
                WHERE s.doctor_id = $doctor_id 
                AND a.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ");
            if ($active_result) {
                $active_count = $active_result->fetch_assoc()['count'];
            }
            echo $active_count;
            ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Active (30 days)</div>
    </div>
</div>

<!-- Patients Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">Patient #</th>
                <th class="table-headin">Name</th>
                <th class="table-headin">Email</th>
                <th class="table-headin">Phone</th>
                <th class="table-headin">Visits</th>
                <th class="table-headin">Last Visit</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($patients && $patients->num_rows > 0): ?>
                <?php while ($row = $patients->fetch_assoc()): 
                    $full_name = $row['first_name'] . ' ' . $row['last_name'];
                    $last_visit = $row['last_visit'] ?? null;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['patient_number']); ?></td>
                        <td><?php echo substr($full_name, 0, 30); ?></td>
                        <td><?php echo substr($row['email'], 0, 25); ?></td>
                        <td><?php echo $row['phone'] ?? 'N/A'; ?></td>
                        <td style="text-align:center;"><?php echo $row['visit_count'] ?? 0; ?></td>
                        <td style="font-size:12px;"><?php echo $last_visit ? date('M d, Y', strtotime($last_visit)) : 'Never'; ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">
                                <a href="patient-records.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-info" style="padding:5px 12px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">👁️ View</button>
                                </a>
                                <a href="add-record.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-primary" style="padding:5px 12px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">📋 Add Record</button>
                                </a>
                                <a href="add-prescription.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-success" style="padding:5px 12px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">💊 Prescribe</button>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:#6c7a8a;">No patients found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include('includes/footer.php'); ?>
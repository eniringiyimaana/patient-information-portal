<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

// ============================================
// PROCESS ACTIONS BEFORE ANY OUTPUT
// ============================================
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = intval($_GET['delete']);
    // Check if patient has appointments before deleting
    $check = $database->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $id");
    if ($check && $check->fetch_assoc()['count'] == 0) {
        // Get user_id first
        $user = $database->query("SELECT user_id FROM patients WHERE id = $id");
        if ($user && $user->num_rows > 0) {
            $user_id = $user->fetch_assoc()['user_id'];
            $database->query("DELETE FROM patients WHERE id = $id");
            $database->query("DELETE FROM users WHERE id = $user_id");
        }
    }
    header("location: patients.php");
    exit;
}

$page_title = 'Patients';

// Include header
include('includes/header.php');

// Get patients
$patients = $database->query("
    SELECT p.*, u.first_name, u.last_name, u.email, u.phone
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
");

$total = $patients ? $patients->num_rows : 0;
$verified = $database->query("SELECT COUNT(*) as count FROM patients WHERE date_of_birth IS NOT NULL AND address IS NOT NULL AND address != ''")->fetch_assoc()['count'];
$pending = $total - $verified;
?>

<div class="page-header">
    <h1>👤 Patient Management</h1>
    <div class="header-actions">
        <a href="register-patient.php" class="btn btn-success">➕ Register Patient</a>
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Patients</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $verified; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Verified</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $pending; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Pending Verification</div>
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
                <th class="table-headin">Status</th>
                <th class="table-headin">Registered</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($patients && $patients->num_rows > 0): ?>
                <?php while ($row = $patients->fetch_assoc()): 
                    $full_name = $row['first_name'] . ' ' . $row['last_name'];
                    $is_verified = ($row['date_of_birth'] && $row['address']);
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['patient_number']); ?></td>
                        <td><?php echo substr($full_name, 0, 30); ?></td>
                        <td><?php echo substr($row['email'], 0, 25); ?></td>
                        <td><?php echo $row['phone'] ?? 'N/A'; ?></td>
                        <td>
                            <span class="status-badge <?php echo $is_verified ? 'status-verified' : 'status-pending'; ?>">
                                <?php echo $is_verified ? '✅ Verified' : '⏳ Pending'; ?>
                            </span>
                        </td>
                        <td style="font-size:12px;"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">
                                <a href="verify-patient.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-primary" style="padding:5px 12px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">✅ Verify</button>
                                </a>
                                <a href="upload-reports.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-success" style="padding:5px 12px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">📤 Upload</button>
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
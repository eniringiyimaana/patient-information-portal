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

$page_title = 'Prescriptions';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get statistics
$total_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions")->fetch_assoc()['count'];
$active_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Active'")->fetch_assoc()['count'];
$completed_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Completed'")->fetch_assoc()['count'];
$expired_prescriptions = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Expired'")->fetch_assoc()['count'];

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(u_p.first_name LIKE '%$search%' OR u_p.last_name LIKE '%$search%' OR p.medication_name LIKE '%$search%' OR p.prescription_number LIKE '%$search%')";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = $database->real_escape_string($_GET['status']);
    $where[] = "p.status = '$status'";
}
if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $date_from = $database->real_escape_string($_GET['date_from']);
    $where[] = "p.prescription_date >= '$date_from'";
}
if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
    $date_to = $database->real_escape_string($_GET['date_to']);
    $where[] = "p.prescription_date <= '$date_to'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT p.*, 
               u_p.first_name as patient_first, u_p.last_name as patient_last,
               u_d.first_name as doctor_first, u_d.last_name as doctor_last,
               d.doctor_number
        FROM prescriptions p
        JOIN patients pat ON p.patient_id = pat.id
        JOIN users u_p ON pat.user_id = u_p.id
        JOIN doctors doc ON p.doctor_id = doc.id
        JOIN users u_d ON doc.user_id = u_d.id
        $where_clause
        ORDER BY p.created_at DESC";
$result = $database->query($sql);
?>

<div class="page-header">
    <h1>💊 Prescription Management</h1>
    <div class="header-actions">
        <a href="add-prescription.php" class="btn btn-success">➕ Add Prescription</a>
    </div>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $active_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Active</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #17a2b8;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Completed</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $expired_prescriptions; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Expired</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search patient or medication..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="flex:1; min-width:150px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <select name="status" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Status</option>
            <option value="Active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
            <option value="Completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
            <option value="Cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
            <option value="Expired" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Expired') ? 'selected' : ''; ?>>Expired</option>
        </select>
        <input type="date" name="date_from" placeholder="From" value="<?php echo isset($_GET['date_from']) ? htmlspecialchars($_GET['date_from']) : ''; ?>" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
        <input type="date" name="date_to" placeholder="To" value="<?php echo isset($_GET['date_to']) ? htmlspecialchars($_GET['date_to']) : ''; ?>" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
        <button type="submit" class="btn" style="padding:10px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="prescriptions.php" class="btn" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Prescriptions List -->
<div class="abc scroll">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): 
            $patient_name = $row['patient_first'] . ' ' . $row['patient_last'];
            $doctor_name = $row['doctor_first'] . ' ' . $row['doctor_last'];
            $status_class = strtolower($row['status']);
        ?>
            <div style="background:white; padding:15px 20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); margin-bottom:12px; border-left:4px solid <?php echo $status_class == 'active' ? '#28a745' : ($status_class == 'completed' ? '#4a90d9' : ($status_class == 'cancelled' ? '#dc3545' : '#6c7a8a')); ?>; transition:all 0.3s ease;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-size:18px; font-weight:600; color:#1a3a5c;">💊 <?php echo htmlspecialchars($row['medication_name']); ?></div>
                        <div style="font-size:14px; color:#555; margin:5px 0;">
                            <strong><?php echo htmlspecialchars($patient_name); ?></strong>
                            <span style="color:#6c7a8a;">•</span>
                            Dr. <?php echo htmlspecialchars($doctor_name); ?>
                            <span style="color:#6c7a8a;">•</span>
                            <?php echo htmlspecialchars($row['dosage']); ?>
                            <span style="color:#6c7a8a;">•</span>
                            <?php echo htmlspecialchars($row['frequency']); ?>
                        </div>
                        <div style="font-size:13px; color:#6c7a8a;">
                            <span>📅 <?php echo $row['prescription_date']; ?></span>
                            <span style="margin-left:15px;">📋 #<?php echo $row['prescription_number'] ?? 'N/A'; ?></span>
                            <span style="margin-left:15px;">
                                <span style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:12px; font-weight:600; background:<?php echo $status_class == 'active' ? '#d4edda' : ($status_class == 'completed' ? '#cce5ff' : ($status_class == 'cancelled' ? '#f8d7da' : '#e2e3e5')); ?>; color:<?php echo $status_class == 'active' ? '#155724' : ($status_class == 'completed' ? '#004085' : ($status_class == 'cancelled' ? '#721c24' : '#383d41')); ?>;">
                                    <?php echo $row['status']; ?>
                                </span>
                            </span>
                            <?php if ($row['quantity']): ?>
                                <span style="margin-left:15px;">📦 Qty: <?php echo $row['quantity']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                        <a href="view-prescription.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                            <button class="btn btn-info" style="padding:5px 15px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer;">👁️ View</button>
                        </a>
                        <a href="edit-prescription.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                            <button class="btn btn-primary" style="padding:5px 15px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">✏️ Edit</button>
                        </a>
                        <a href="delete-prescription.php?id=<?php echo $row['id']; ?>" class="non-style-link" onclick="return confirm('Delete this prescription?')">
                            <button class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️</button>
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0;">
            <p style="color:#6c7a8a;">No prescriptions found</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
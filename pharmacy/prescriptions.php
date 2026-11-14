<?php
session_start();

// Check if logged in as pharmacist
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pharmacist') {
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
    $database->query("UPDATE prescriptions SET status = '$status' WHERE id = $id");
    header("location: prescriptions.php");
    exit;
}

$page_title = 'Prescriptions';

// Include header
include('includes/header.php');

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(u_p.first_name LIKE '%$search%' OR u_p.last_name LIKE '%$search%' OR p.medication_name LIKE '%$search%' OR p.prescription_number LIKE '%$search%')";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status_filter = $database->real_escape_string($_GET['status']);
    $where[] = "p.status = '$status_filter'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT p.*, 
               u_p.first_name as patient_first, u_p.last_name as patient_last,
               u_d.first_name as doctor_first, u_d.last_name as doctor_last,
               pat.patient_number
        FROM prescriptions p
        JOIN patients pat ON p.patient_id = pat.id
        JOIN users u_p ON pat.user_id = u_p.id
        JOIN doctors d ON p.doctor_id = d.id
        JOIN users u_d ON d.user_id = u_d.id
        $where_clause
        ORDER BY p.created_at DESC";

$prescriptions = $database->query($sql);
$total = $prescriptions ? $prescriptions->num_rows : 0;
$active = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Active'")->fetch_assoc()['count'];
$completed = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Completed'")->fetch_assoc()['count'];
$cancelled = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Cancelled'")->fetch_assoc()['count'];
$expired = $database->query("SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Expired'")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>💊 Prescriptions</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $active; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✅ Active</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✔️ Completed</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #dc3545;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $cancelled; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">❌ Cancelled</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6c7a8a;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $expired; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">⏳ Expired</div>
    </div>
</div>

<!-- Search & Filter -->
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
        <button type="submit" style="padding:10px 20px; background:#6f42c1; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="prescriptions.php" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Prescriptions List -->
<div class="abc scroll">
    <?php if ($prescriptions && $prescriptions->num_rows > 0): ?>
        <?php while ($row = $prescriptions->fetch_assoc()): 
            $patient_name = $row['patient_first'] . ' ' . $row['patient_last'];
            $doctor_name = $row['doctor_first'] . ' ' . $row['doctor_last'];
            $status_class = strtolower($row['status']);
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $status_class == 'active' ? '#28a745' : ($status_class == 'completed' ? '#4a90d9' : ($status_class == 'cancelled' ? '#dc3545' : '#6c7a8a')); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            💊 <?php echo htmlspecialchars($row['medication_name']); ?>
                            <?php if ($row['dosage']): ?>
                                <span style="font-weight:400; font-size:13px; color:#6c7a8a; margin-left:5px;">
                                    <?php echo htmlspecialchars($row['dosage']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            👤 <?php echo htmlspecialchars($patient_name); ?>
                            <span style="color:#6c7a8a; font-size:12px; margin-left:5px;">#<?php echo htmlspecialchars($row['patient_number']); ?></span>
                        </div>
                        <div style="font-size:13px; color:#6c7a8a;">
                            👨‍⚕️ Dr. <?php echo htmlspecialchars($doctor_name); ?>
                        </div>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;">
                            <?php if ($row['frequency']): ?>
                                <span>🔄 <?php echo htmlspecialchars($row['frequency']); ?></span>
                            <?php endif; ?>
                            <?php if ($row['duration']): ?>
                                <span style="margin-left:10px;">⏱️ <?php echo htmlspecialchars($row['duration']); ?></span>
                            <?php endif; ?>
                            <?php if ($row['quantity']): ?>
                                <span style="margin-left:10px;">📦 Qty: <?php echo $row['quantity']; ?></span>
                            <?php endif; ?>
                            <span style="margin-left:10px;">📅 <?php echo $row['prescription_date']; ?></span>
                        </div>
                        <?php if ($row['instructions']): ?>
                            <div style="font-size:12px; color:#6c7a8a; margin-top:3px;">
                                📝 <?php echo htmlspecialchars(substr($row['instructions'], 0, 60)); ?>
                                <?php if (strlen($row['instructions']) > 60): ?>...<?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;">
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                        <div style="margin-top:8px; display:flex; gap:5px; flex-wrap:wrap; justify-content:flex-end;">
                            <?php if ($row['status'] == 'Active'): ?>
                                <a href="?action=update&id=<?php echo $row['id']; ?>&status=Completed" class="non-style-link" onclick="return confirm('Mark as completed?')">
                                    <button class="btn btn-success" style="padding:4px 12px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:11px;">✅ Complete</button>
                                </a>
                            <?php endif; ?>
                            <?php if ($row['status'] != 'Cancelled' && $row['status'] != 'Completed'): ?>
                                <a href="?action=update&id=<?php echo $row['id']; ?>&status=Cancelled" class="non-style-link" onclick="return confirm('Cancel this prescription?')">
                                    <button class="btn btn-danger" style="padding:4px 12px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer; font-size:11px;">❌ Cancel</button>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No prescriptions found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
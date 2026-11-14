<?php
session_start();

// Check if logged in as lab technician
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lab_technician') {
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
    $database->query("UPDATE laboratory_results SET status = '$status' WHERE id = $id");
    header("location: results.php");
    exit;
}

$page_title = 'Results';

// Include header
include('includes/header.php');

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR l.test_name LIKE '%$search%' OR p.patient_number LIKE '%$search%')";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status_filter = $database->real_escape_string($_GET['status']);
    $where[] = "l.status = '$status_filter'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT l.*, u.first_name, u.last_name, p.patient_number
        FROM laboratory_results l
        JOIN patients p ON l.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        $where_clause
        ORDER BY l.created_at DESC";

$results = $database->query($sql);
$total = $results ? $results->num_rows : 0;
$pending = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Pending'")->fetch_assoc()['count'];
$processing = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Processing'")->fetch_assoc()['count'];
$completed = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Completed'")->fetch_assoc()['count'];
$verified = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Verified'")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>🔬 Lab Results</h1>
    <div class="header-actions">
        <a href="upload-results.php" class="btn btn-success">➕ Upload Results</a>
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $pending; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">⏳ Pending</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #17a2b8;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $processing; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">⚙️ Processing</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">✅ Completed</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6f42c1;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $verified; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">🔬 Verified</div>
    </div>
</div>

<!-- Search & Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search patient or test..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="flex:1; min-width:150px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <select name="status" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Status</option>
            <option value="Pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
            <option value="Processing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Processing') ? 'selected' : ''; ?>>Processing</option>
            <option value="Completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
            <option value="Verified" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Verified') ? 'selected' : ''; ?>>Verified</option>
        </select>
        <button type="submit" style="padding:10px 20px; background:#6f42c1; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="results.php" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Results Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">Patient</th>
                <th class="table-headin">Patient #</th>
                <th class="table-headin">Test Name</th>
                <th class="table-headin">Category</th>
                <th class="table-headin">Status</th>
                <th class="table-headin">Date</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($results && $results->num_rows > 0): ?>
                <?php while ($row = $results->fetch_assoc()): 
                    $full_name = $row['first_name'] . ' ' . $row['last_name'];
                    $status_class = strtolower($row['status']);
                ?>
                    <tr>
                        <td><?php echo substr($full_name, 0, 30); ?></td>
                        <td><?php echo htmlspecialchars($row['patient_number']); ?></td>
                        <td><?php echo substr($row['test_name'], 0, 30); ?></td>
                        <td><?php echo $row['test_category'] ?? '-'; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $status_class; ?>">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                        <td style="font-size:12px;"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">
                                <a href="view-result.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-primary" style="padding:5px 12px; background:#6f42c1; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">👁️ View</button>
                                </a>
                                <a href="edit-result.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-secondary" style="padding:5px 12px; background:#6c7a8a; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">✏️ Edit</button>
                                </a>
                                <?php if ($row['status'] != 'Verified'): ?>
                                    <a href="?action=update&id=<?php echo $row['id']; ?>&status=Verified" class="non-style-link" onclick="return confirm('Verify this result?')">
                                        <button class="btn btn-success" style="padding:5px 12px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">✅ Verify</button>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:#6c7a8a;">No results found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include('includes/footer.php'); ?>
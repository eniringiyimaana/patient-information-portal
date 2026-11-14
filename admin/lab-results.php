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

$page_title = 'Lab Results';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get statistics
$total_results = $database->query("SELECT COUNT(*) as count FROM laboratory_results")->fetch_assoc()['count'];
$pending_results = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Pending'")->fetch_assoc()['count'];
$verified_results = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Verified'")->fetch_assoc()['count'];
$completed_results = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Completed'")->fetch_assoc()['count'];

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR l.test_name LIKE '%$search%')";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = $database->real_escape_string($_GET['status']);
    $where[] = "l.status = '$status'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT l.*, u.first_name, u.last_name, u.email 
        FROM laboratory_results l
        JOIN patients p ON l.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        $where_clause
        ORDER BY l.created_at DESC";
$result = $database->query($sql);
?>

<div class="page-header">
    <h1>🔬 Laboratory Results</h1>
    <div class="header-actions">
        <a href="upload-lab-result.php" class="btn btn-success">➕ Upload New Result</a>
    </div>
</div>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_results; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Results</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $pending_results; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Pending</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $verified_results; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Verified</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #17a2b8;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $completed_results; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Completed</div>
    </div>
</div>

<!-- Filter -->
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
        <button type="submit" class="btn" style="padding:10px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="lab-results.php" class="btn" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">Patient</th>
                <th class="table-headin">Test Name</th>
                <th class="table-headin">Category</th>
                <th class="table-headin">Status</th>
                <th class="table-headin">Result Date</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $full_name = $row['first_name'] . ' ' . $row['last_name'];
                    $status_class = strtolower($row['status']);
                ?>
                    <tr>
                        <td style="font-weight:600;"><?php echo substr($full_name, 0, 30); ?></td>
                        <td><?php echo substr($row['test_name'], 0, 30); ?></td>
                        <td><?php echo $row['test_category'] ?? '-'; ?></td>
                        <td><span style="display:inline-block; padding:2px 12px; border-radius:12px; font-weight:600; font-size:12px; background:<?php echo $status_class == 'verified' ? '#d4edda' : ($status_class == 'pending' ? '#fff3cd' : ($status_class == 'completed' ? '#cce5ff' : '#e2e3e5')); ?>; color:<?php echo $status_class == 'verified' ? '#155724' : ($status_class == 'pending' ? '#856404' : ($status_class == 'completed' ? '#004085' : '#383d41')); ?>;"><?php echo $row['status']; ?></span></td>
                        <td><?php echo $row['result_date'] ?? 'Pending'; ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">
                                <a href="lab-result-details.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-info" style="padding:5px 12px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer;">👁️ View</button>
                                </a>
                                <a href="edit-lab-result.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-primary" style="padding:5px 12px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">✏️ Edit</button>
                                </a>
                                <a href="delete-lab-result.php?id=<?php echo $row['id']; ?>" class="non-style-link" onclick="return confirm('Delete this result?')">
                                    <button class="btn btn-danger" style="padding:5px 12px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️</button>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:40px; color:#6c7a8a;">No lab results found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include('includes/footer.php'); ?>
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

$page_title = 'Health Resources';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = intval($_GET['delete']);
    $database->query("DELETE FROM health_resources WHERE id = $id");
    header("location: health-resources.php?deleted=1");
    exit;
}

// Get statistics
$total_resources = $database->query("SELECT COUNT(*) as count FROM health_resources")->fetch_assoc()['count'];
$published = $database->query("SELECT COUNT(*) as count FROM health_resources WHERE status = 'Published'")->fetch_assoc()['count'];
$draft = $database->query("SELECT COUNT(*) as count FROM health_resources WHERE status = 'Draft'")->fetch_assoc()['count'];

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(title LIKE '%$search%' OR content LIKE '%$search%' OR category LIKE '%$search%')";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = $database->real_escape_string($_GET['status']);
    $where[] = "status = '$status'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT * FROM health_resources $where_clause ORDER BY created_at DESC";
$result = $database->query($sql);

$deleted = isset($_GET['deleted']) ? true : false;
?>

<div class="page-header">
    <h1>📚 Health Education Resources</h1>
    <div class="header-actions">
        <a href="add-resource.php" class="btn btn-success">➕ Add New Resource</a>
    </div>
</div>

<?php if ($deleted): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Resource deleted successfully!
    </div>
<?php endif; ?>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_resources; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Resources</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $published; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Published</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $draft; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Draft</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search resources..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="flex:1; min-width:150px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <select name="status" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Status</option>
            <option value="Published" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Published') ? 'selected' : ''; ?>>Published</option>
            <option value="Draft" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Draft') ? 'selected' : ''; ?>>Draft</option>
            <option value="Archived" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Archived') ? 'selected' : ''; ?>>Archived</option>
        </select>
        <button type="submit" class="btn" style="padding:10px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="health-resources.php" class="btn" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Resources List -->
<div class="abc scroll">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div style="background:white; padding:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); margin-bottom:15px; border-left:4px solid <?php echo $row['status'] == 'Published' ? '#28a745' : ($row['status'] == 'Draft' ? '#ffc107' : '#6c7a8a'); ?>;">
                <div style="font-size:18px; font-weight:600; color:#1a3a5c; margin:0 0 5px 0;"><?php echo htmlspecialchars($row['title']); ?></div>
                <div style="font-size:13px; color:#6c7a8a; margin-bottom:10px;">
                    <span>📂 <?php echo htmlspecialchars($row['category'] ?? 'Uncategorized'); ?></span>
                    <span style="margin-left:15px;">👁️ <?php echo $row['views']; ?> views</span>
                    <span style="margin-left:15px;">📅 <?php echo date('M d, Y', strtotime($row['created_at'])); ?></span>
                    <span style="margin-left:15px;">
                        <span style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:12px; font-weight:600; background:<?php echo $row['status'] == 'Published' ? '#d4edda' : ($row['status'] == 'Draft' ? '#fff3cd' : '#e2e3e5'); ?>; color:<?php echo $row['status'] == 'Published' ? '#155724' : ($row['status'] == 'Draft' ? '#856404' : '#383d41'); ?>;">
                            <?php echo $row['status']; ?>
                        </span>
                    </span>
                </div>
                <div style="color:#555; font-size:14px; line-height:1.6;">
                    <?php echo substr(htmlspecialchars($row['content']), 0, 200); ?>
                    <?php if (strlen($row['content']) > 200): ?>...<?php endif; ?>
                </div>
                <div style="margin-top:10px;">
                    <a href="edit-resource.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                        <button class="btn btn-primary" style="padding:5px 15px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">✏️ Edit</button>
                    </a>
                    <a href="health-resources.php?delete=1&id=<?php echo $row['id']; ?>" class="non-style-link" onclick="return confirm('Delete this resource?')">
                        <button class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️ Delete</button>
                    </a>
                    <a href="view-resource.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                        <button class="btn btn-info" style="padding:5px 15px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer;">👁️ View</button>
                    </a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0;">
            <p style="color:#6c7a8a;">No health resources found. Click "Add New Resource" to get started.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
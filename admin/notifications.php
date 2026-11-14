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

$page_title = 'Notifications';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get statistics
$total_notifications = $database->query("SELECT COUNT(*) as count FROM notifications")->fetch_assoc()['count'];
$unread_notifications = $database->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0")->fetch_assoc()['count'];
$read_notifications = $database->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 1")->fetch_assoc()['count'];

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(n.title LIKE '%$search%' OR n.message LIKE '%$search%' OR u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR u.email LIKE '%$search%')";
}
if (isset($_GET['type']) && !empty($_GET['type'])) {
    $type = $database->real_escape_string($_GET['type']);
    $where[] = "n.type = '$type'";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    if ($_GET['status'] == 'read') {
        $where[] = "n.is_read = 1";
    } else {
        $where[] = "n.is_read = 0";
    }
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT n.*, u.first_name, u.last_name, u.email 
        FROM notifications n
        JOIN users u ON n.user_id = u.id
        $where_clause
        ORDER BY n.created_at DESC";
$result = $database->query($sql);

$deleted = isset($_GET['deleted']) ? true : false;
$sent = isset($_GET['sent']) ? true : false;
?>

<div class="page-header">
    <h1>🔔 Notifications Management</h1>
    <div class="header-actions">
        <a href="send-notification.php" class="btn btn-success">➕ Send Notification</a>
    </div>
</div>

<?php if ($deleted): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Notification deleted successfully!
    </div>
<?php endif; ?>
<?php if ($sent): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Notification sent successfully!
    </div>
<?php endif; ?>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_notifications; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $unread_notifications; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Unread</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $read_notifications; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Read</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search notifications..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="flex:1; min-width:150px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <select name="type" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Types</option>
            <option value="Appointment" <?php echo (isset($_GET['type']) && $_GET['type'] == 'Appointment') ? 'selected' : ''; ?>>Appointment</option>
            <option value="Lab Result" <?php echo (isset($_GET['type']) && $_GET['type'] == 'Lab Result') ? 'selected' : ''; ?>>Lab Result</option>
            <option value="Prescription" <?php echo (isset($_GET['type']) && $_GET['type'] == 'Prescription') ? 'selected' : ''; ?>>Prescription</option>
            <option value="System" <?php echo (isset($_GET['type']) && $_GET['type'] == 'System') ? 'selected' : ''; ?>>System</option>
            <option value="General" <?php echo (isset($_GET['type']) && $_GET['type'] == 'General') ? 'selected' : ''; ?>>General</option>
        </select>
        <select name="status" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Status</option>
            <option value="read" <?php echo (isset($_GET['status']) && $_GET['status'] == 'read') ? 'selected' : ''; ?>>Read</option>
            <option value="unread" <?php echo (isset($_GET['status']) && $_GET['status'] == 'unread') ? 'selected' : ''; ?>>Unread</option>
        </select>
        <button type="submit" class="btn" style="padding:10px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="notifications.php" class="btn" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Notifications List -->
<div class="abc scroll">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): 
            $user_name = $row['first_name'] . ' ' . $row['last_name'];
            $is_unread = $row['is_read'] == 0;
            $type_class = strtolower(str_replace(' ', '', $row['type']));
            $type_colors = [
                'appointment' => 'background:#cce5ff; color:#004085;',
                'labresult' => 'background:#d4edda; color:#155724;',
                'prescription' => 'background:#fff3cd; color:#856404;',
                'system' => 'background:#d1ecf1; color:#0c5460;',
                'general' => 'background:#e2e3e5; color:#383d41;'
            ];
        ?>
            <div style="background:<?php echo $is_unread ? '#f8f9ff' : '#fafafa'; ?>; padding:15px 20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); margin-bottom:12px; border-left:4px solid <?php echo $is_unread ? '#4a90d9' : '#6c7a8a'; ?>; <?php echo $is_unread ? '' : 'opacity:0.7;'; ?> transition:all 0.3s ease;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-size:16px; font-weight:600; color:#1a3a5c;">
                            <?php if ($is_unread): ?>
                                <span style="display:inline-block; width:8px; height:8px; background:#4a90d9; border-radius:50%; margin-right:8px;"></span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['title']); ?>
                        </div>
                        <div style="font-size:14px; color:#555; margin:5px 0;"><?php echo htmlspecialchars($row['message']); ?></div>
                        <div style="font-size:13px; color:#6c7a8a;">
                            <span>👤 <?php echo htmlspecialchars($user_name); ?></span>
                            <span style="margin-left:15px;">📅 <?php echo $row['created_at']; ?></span>
                            <span style="margin-left:15px;">
                                <span style="display:inline-block; padding:1px 10px; border-radius:10px; font-size:11px; font-weight:600; <?php echo $type_colors[$type_class] ?? 'background:#e2e3e5; color:#383d41;'; ?>">
                                    <?php echo $row['type']; ?>
                                </span>
                            </span>
                            <span style="margin-left:15px;"><?php echo $row['is_read'] ? '✅ Read' : '📩 Unread'; ?></span>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                        <?php if (!$row['is_read']): ?>
                            <a href="notification-action.php?action=mark-read&id=<?php echo $row['id']; ?>" class="non-style-link">
                                <button class="btn btn-success" style="padding:5px 15px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer;">✅ Mark Read</button>
                            </a>
                        <?php endif; ?>
                        <a href="notification-action.php?action=delete&id=<?php echo $row['id']; ?>" class="non-style-link" onclick="return confirm('Delete this notification?')">
                            <button class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️</button>
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0;">
            <p style="color:#6c7a8a;">No notifications found</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
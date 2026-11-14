<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Notifications';

// Include header
include('includes/header.php');

// Get notifications
$notifications = $database->query("
    SELECT * FROM notifications 
    WHERE user_id = " . $_SESSION['user_id'] . "
    ORDER BY created_at DESC
");

$total = $notifications ? $notifications->num_rows : 0;
$unread = $database->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = " . $_SESSION['user_id'] . " AND is_read = 0")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>🔔 Notifications</h1>
    <div class="header-actions">
        <?php if ($unread > 0): ?>
            <a href="notification-action.php?action=mark-all-read" class="btn btn-primary" style="background:#4a90d9; color:white; text-decoration:none; padding:8px 20px; border-radius:5px;">✅ Mark All Read</a>
        <?php endif; ?>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(2, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $unread; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Unread</div>
    </div>
</div>

<!-- Notifications List -->
<div class="abc scroll">
    <?php if ($notifications && $notifications->num_rows > 0): ?>
        <?php while ($row = $notifications->fetch_assoc()): 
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
            <div style="background:<?php echo $is_unread ? '#f8f9ff' : '#fafafa'; ?>; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $is_unread ? '#4a90d9' : '#6c7a8a'; ?>; <?php echo $is_unread ? '' : 'opacity:0.7;'; ?>">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            <?php if ($is_unread): ?>
                                <span style="display:inline-block; width:8px; height:8px; background:#4a90d9; border-radius:50%; margin-right:8px;"></span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['title']); ?>
                        </div>
                        <div style="font-size:14px; color:#555; margin:5px 0;"><?php echo htmlspecialchars($row['message']); ?></div>
                        <div style="font-size:13px; color:#6c7a8a;">
                            <span>📅 <?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></span>
                            <span style="margin-left:15px;">
                                <span style="display:inline-block; padding:1px 10px; border-radius:10px; font-size:11px; font-weight:600; <?php echo $type_colors[$type_class] ?? 'background:#e2e3e5; color:#383d41;'; ?>">
                                    <?php echo $row['type']; ?>
                                </span>
                            </span>
                            <?php if ($row['link']): ?>
                                <span style="margin-left:15px;">
                                    <a href="<?php echo htmlspecialchars($row['link']); ?>" style="color:#4a90d9; text-decoration:none;">🔗 View</a>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                        <?php if (!$row['is_read']): ?>
                            <a href="notification-action.php?action=mark-read&id=<?php echo $row['id']; ?>" class="non-style-link">
                                <button class="btn btn-success" style="padding:5px 15px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">✅ Mark Read</button>
                            </a>
                        <?php endif; ?>
                        <a href="notification-action.php?action=delete&id=<?php echo $row['id']; ?>" class="non-style-link" onclick="return confirm('Delete this notification?')">
                            <button class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">🗑️</button>
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No notifications found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
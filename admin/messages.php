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

$page_title = 'Messages';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get statistics
$total_messages = $database->query("SELECT COUNT(*) as count FROM messages")->fetch_assoc()['count'];
$unread_messages = $database->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0")->fetch_assoc()['count'];
$read_messages = $database->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 1")->fetch_assoc()['count'];

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(m.subject LIKE '%$search%' OR m.content LIKE '%$search%' OR 
                s_u.first_name LIKE '%$search%' OR s_u.last_name LIKE '%$search%' OR 
                r_u.first_name LIKE '%$search%' OR r_u.last_name LIKE '%$search%' OR
                s_u.email LIKE '%$search%' OR r_u.email LIKE '%$search%')";
}
if (isset($_GET['status']) && !empty($_GET['status'])) {
    if ($_GET['status'] == 'read') {
        $where[] = "m.is_read = 1";
    } else {
        $where[] = "m.is_read = 0";
    }
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT m.*, 
               s_u.first_name as sender_first, s_u.last_name as sender_last, s_u.email as sender_email,
               r_u.first_name as receiver_first, r_u.last_name as receiver_last, r_u.email as receiver_email,
               s_r.role_name as sender_role, r_r.role_name as receiver_role
        FROM messages m
        JOIN users s_u ON m.sender_id = s_u.id
        JOIN users r_u ON m.receiver_id = r_u.id
        JOIN roles s_r ON s_u.role_id = s_r.id
        JOIN roles r_r ON r_u.role_id = r_r.id
        $where_clause
        ORDER BY m.created_at DESC";
$result = $database->query($sql);

$deleted = isset($_GET['deleted']) ? true : false;
$sent = isset($_GET['sent']) ? true : false;
?>

<div class="page-header">
    <h1>💬 Messages</h1>
    <div class="header-actions">
        <a href="send-message.php" class="btn btn-success">✏️ Compose</a>
    </div>
</div>

<?php if ($deleted): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Message deleted successfully!
    </div>
<?php endif; ?>
<?php if ($sent): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Message sent successfully!
    </div>
<?php endif; ?>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_messages; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Messages</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $unread_messages; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Unread</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $read_messages; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Read</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search messages..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="flex:1; min-width:150px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <select name="status" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Status</option>
            <option value="read" <?php echo (isset($_GET['status']) && $_GET['status'] == 'read') ? 'selected' : ''; ?>>Read</option>
            <option value="unread" <?php echo (isset($_GET['status']) && $_GET['status'] == 'unread') ? 'selected' : ''; ?>>Unread</option>
        </select>
        <button type="submit" class="btn" style="padding:10px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="messages.php" class="btn" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Messages List -->
<div class="abc scroll">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): 
            $sender = $row['sender_first'] . ' ' . $row['sender_last'];
            $receiver = $row['receiver_first'] . ' ' . $row['receiver_last'];
            $is_unread = $row['is_read'] == 0;
            $is_urgent = $row['is_urgent'] == 1;
        ?>
            <div style="background:<?php echo $is_unread ? '#f8f9ff' : '#fafafa'; ?>; padding:15px 20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); margin-bottom:12px; border-left:4px solid <?php echo $is_urgent ? '#dc3545' : ($is_unread ? '#4a90d9' : '#6c7a8a'); ?>; <?php echo $is_unread ? '' : 'opacity:0.8;'; ?> transition:all 0.3s ease;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-size:16px; font-weight:600; color:#1a3a5c;">
                            <?php if ($is_unread): ?>
                                <span style="display:inline-block; width:8px; height:8px; background:#4a90d9; border-radius:50%; margin-right:8px;"></span>
                            <?php endif; ?>
                            <?php if ($is_urgent): ?>
                                <span style="color:#dc3545;">🔴</span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['subject']); ?>
                        </div>
                        <div style="font-size:14px; color:#555; margin:5px 0; max-height:60px; overflow:hidden;"><?php echo htmlspecialchars($row['content']); ?></div>
                        <div style="font-size:13px; color:#6c7a8a;">
                            <span>📤 From: <strong><?php echo htmlspecialchars($sender); ?></strong></span>
                            <span style="margin-left:15px;">📥 To: <?php echo htmlspecialchars($receiver); ?></span>
                            <span style="margin-left:15px;">📅 <?php echo $row['created_at']; ?></span>
                            <span style="margin-left:15px;"><?php echo $row['is_read'] ? '✅ Read' : '📩 Unread'; ?></span>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                        <a href="view-message.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                            <button class="btn btn-info" style="padding:5px 15px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer;">👁️ View</button>
                        </a>
                        <a href="message-action.php?action=delete&id=<?php echo $row['id']; ?>" class="non-style-link" onclick="return confirm('Delete this message?')">
                            <button class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️</button>
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0;">
            <p style="color:#6c7a8a;">No messages found</p>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
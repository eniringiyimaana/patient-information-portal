<?php
session_start();

// Check if logged in as patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Messages';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Get all messages (sent and received)
$messages = $database->query("
    SELECT m.*, 
           u_s.first_name as sender_first, u_s.last_name as sender_last, u_s.email as sender_email,
           u_r.first_name as receiver_first, u_r.last_name as receiver_last, u_r.email as receiver_email,
           s_r.role_name as sender_role, r_r.role_name as receiver_role
    FROM messages m
    JOIN users u_s ON m.sender_id = u_s.id
    JOIN users u_r ON m.receiver_id = u_r.id
    JOIN roles s_r ON u_s.role_id = s_r.id
    JOIN roles r_r ON u_r.role_id = r_r.id
    WHERE m.sender_id = " . $_SESSION['user_id'] . " OR m.receiver_id = " . $_SESSION['user_id'] . "
    ORDER BY m.created_at DESC
");

$total = $messages ? $messages->num_rows : 0;
$unread = $database->query("SELECT COUNT(*) as count FROM messages WHERE receiver_id = " . $_SESSION['user_id'] . " AND is_read = 0")->fetch_assoc()['count'];
$sent_count = $database->query("SELECT COUNT(*) as count FROM messages WHERE sender_id = " . $_SESSION['user_id'])->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>💬 Messages</h1>
    <div class="header-actions">
        <a href="send-message.php" class="btn btn-success">✏️ Compose</a>
        <?php if ($unread > 0): ?>
            <a href="message-action.php?action=mark-all-read" class="btn btn-primary" style="background:#4a90d9; color:white; text-decoration:none; padding:8px 20px; border-radius:5px;">✅ Mark All Read</a>
        <?php endif; ?>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Messages</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $unread; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Unread</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $sent_count; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Sent</div>
    </div>
</div>

<!-- Messages List -->
<div class="abc scroll">
    <?php if ($messages && $messages->num_rows > 0): ?>
        <?php while ($row = $messages->fetch_assoc()): 
            $is_sender = ($row['sender_id'] == $_SESSION['user_id']);
            $other_name = $is_sender ? $row['receiver_first'] . ' ' . $row['receiver_last'] : $row['sender_first'] . ' ' . $row['sender_last'];
            $other_role = $is_sender ? $row['receiver_role'] : $row['sender_role'];
            $is_unread = (!$is_sender && $row['is_read'] == 0);
            $is_urgent = $row['is_urgent'] == 1;
        ?>
            <div style="background:<?php echo $is_unread ? '#f8f9ff' : 'white'; ?>; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $is_urgent ? '#dc3545' : ($is_unread ? '#4a90d9' : '#6c7a8a'); ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            <?php if ($is_unread): ?>
                                <span style="display:inline-block; width:8px; height:8px; background:#4a90d9; border-radius:50%; margin-right:8px;"></span>
                            <?php endif; ?>
                            <?php if ($is_urgent): ?>
                                <span style="color:#dc3545;">🔴</span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['subject']); ?>
                        </div>
                        <div style="font-size:14px; color:#555; margin-top:3px;">
                            <strong><?php echo htmlspecialchars($other_name); ?></strong>
                            <span style="color:#6c7a8a; font-size:12px; margin-left:5px;">(<?php echo ucfirst(str_replace('_', ' ', $other_role)); ?>)</span>
                        </div>
                        <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                            <?php echo htmlspecialchars(substr($row['content'], 0, 150)); ?>
                            <?php if (strlen($row['content']) > 150): ?>...<?php endif; ?>
                        </div>
                        <div style="font-size:12px; color:#6c7a8a; margin-top:5px;">
                            <?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?>
                            <?php if ($is_sender): ?>
                                <span style="margin-left:10px;">📤 Sent</span>
                            <?php else: ?>
                                <span style="margin-left:10px;">📥 Received</span>
                            <?php endif; ?>
                            <?php if (!$is_sender && $row['is_read']): ?>
                                <span style="margin-left:10px; color:#28a745;">✅ Read</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                        <a href="view-message.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                            <button class="btn btn-primary" style="padding:5px 15px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">👁️ View</button>
                        </a>
                        <?php if (!$is_sender && !$row['is_read']): ?>
                            <a href="message-action.php?action=mark-read&id=<?php echo $row['id']; ?>" class="non-style-link">
                                <button class="btn btn-success" style="padding:5px 15px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">✅ Mark Read</button>
                            </a>
                        <?php endif; ?>
                        <a href="send-message.php?reply=<?php echo $row['id']; ?>" class="non-style-link">
                            <button class="btn btn-secondary" style="padding:5px 15px; background:#6c7a8a; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">↩️ Reply</button>
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No messages found.</p>
            <a href="send-message.php" style="color:#4a90d9;">Compose your first message</a>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
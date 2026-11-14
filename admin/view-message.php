<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: messages.php");
    exit;
}

// Get message details
$message = $database->query("
    SELECT m.*, 
           u_s.first_name as sender_first, u_s.last_name as sender_last,
           u_s.email as sender_email,
           u_r.first_name as receiver_first, u_r.last_name as receiver_last,
           u_r.email as receiver_email,
           s_r.role_name as sender_role, r_r.role_name as receiver_role
    FROM messages m
    JOIN users u_s ON m.sender_id = u_s.id
    JOIN users u_r ON m.receiver_id = u_r.id
    JOIN roles s_r ON u_s.role_id = s_r.id
    JOIN roles r_r ON u_r.role_id = r_r.id
    WHERE m.id = $id
");

if (!$message || $message->num_rows == 0) {
    header("location: messages.php");
    exit;
}

$msg = $message->fetch_assoc();

// Check if this message belongs to admin or check permissions
// Admin can view all messages
if ($msg['sender_id'] != $_SESSION['user_id'] && $msg['receiver_id'] != $_SESSION['user_id']) {
    // Admin can view any message, so we allow it
    // But we'll note that it's not their message
    $is_admin_viewing = true;
}

// Mark as read if receiver is this admin
if ($msg['receiver_id'] == $_SESSION['user_id'] && $msg['is_read'] == 0) {
    $database->query("UPDATE messages SET is_read = 1, read_at = NOW() WHERE id = $id");
}

$page_title = 'View Message';

// Include header
include('includes/header.php');

$is_sender = ($msg['sender_id'] == $_SESSION['user_id']);
$other_name = $is_sender ? $msg['receiver_first'] . ' ' . $msg['receiver_last'] : $msg['sender_first'] . ' ' . $msg['sender_last'];
$other_role = $is_sender ? $msg['receiver_role'] : $msg['sender_role'];
$other_email = $is_sender ? $msg['receiver_email'] : $msg['sender_email'];
$is_urgent = $msg['is_urgent'] == 1;
$sender_name = $msg['sender_first'] . ' ' . $msg['sender_last'];
$receiver_name = $msg['receiver_first'] . ' ' . $msg['receiver_last'];
$sender_role_name = ucfirst(str_replace('_', ' ', $msg['sender_role']));
$receiver_role_name = ucfirst(str_replace('_', ' ', $msg['receiver_role']));
?>

<div class="page-header">
    <h1>💬 View Message</h1>
    <div class="header-actions">
        <a href="messages.php" class="btn btn-secondary">← Back to Messages</a>
        <a href="send-message.php?reply=<?php echo $msg['id']; ?>" class="btn btn-primary">↩️ Reply</a>
        <?php if ($is_sender): ?>
            <a href="message-action.php?action=delete&id=<?php echo $msg['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this message?')">🗑️ Delete</a>
        <?php endif; ?>
    </div>
</div>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:800px; margin:0 auto;">
    <!-- Header -->
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; margin-bottom:20px; border-bottom:2px solid #f0f4f8; padding-bottom:15px;">
        <div>
            <div style="font-size:20px; font-weight:700; color:#1a3a5c;">
                <?php echo htmlspecialchars($msg['subject']); ?>
                <?php if ($is_urgent): ?>
                    <span style="font-size:14px; background:#dc3545; color:white; padding:2px 12px; border-radius:12px; margin-left:10px;">🔴 Urgent</span>
                <?php endif; ?>
            </div>
            <div style="color:#6c7a8a; font-size:14px; margin-top:5px;">
                <?php if ($is_sender): ?>
                    📤 To: <strong><?php echo htmlspecialchars($receiver_name); ?></strong>
                    <span style="font-size:12px; margin-left:5px;">(<?php echo $receiver_role_name; ?>)</span>
                <?php else: ?>
                    📥 From: <strong><?php echo htmlspecialchars($sender_name); ?></strong>
                    <span style="font-size:12px; margin-left:5px;">(<?php echo $sender_role_name; ?>)</span>
                    <span style="margin-left:15px; font-size:12px;">📧 <?php echo htmlspecialchars($msg['sender_email']); ?></span>
                <?php endif; ?>
                <?php if (!$is_sender && $msg['receiver_id'] != $_SESSION['user_id']): ?>
                    <span style="margin-left:15px; font-size:12px; color:#6f42c1;">📥 To: <?php echo htmlspecialchars($receiver_name); ?> (<?php echo $receiver_role_name; ?>)</span>
                <?php endif; ?>
            </div>
        </div>
        <div style="text-align:right; font-size:13px; color:#6c7a8a;">
            <div><?php echo date('l, M d, Y', strtotime($msg['created_at'])); ?></div>
            <div><?php echo date('h:i A', strtotime($msg['created_at'])); ?></div>
            <?php if ($msg['is_read']): ?>
                <div style="color:#28a745; margin-top:5px;">✅ Read at <?php echo date('h:i A', strtotime($msg['read_at'] ?? $msg['created_at'])); ?></div>
            <?php else: ?>
                <div style="color:#ffc107; margin-top:5px;">📩 Unread</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Message Content -->
    <div style="font-size:16px; line-height:1.8; color:#333; padding:10px 0; min-height:150px;">
        <?php echo nl2br(htmlspecialchars($msg['content'])); ?>
    </div>

    <!-- Actions -->
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:30px; padding-top:20px; border-top:2px solid #f0f4f8;">
        <a href="send-message.php?reply=<?php echo $msg['id']; ?>" class="btn btn-primary" style="padding:10px 25px; background:#4a90d9; color:white; text-decoration:none; border-radius:5px;">↩️ Reply</a>
        <?php if (!$is_sender && !$msg['is_read']): ?>
            <a href="message-action.php?action=mark-read&id=<?php echo $msg['id']; ?>" class="btn btn-success" style="padding:10px 25px; background:#28a745; color:white; text-decoration:none; border-radius:5px;">✅ Mark as Read</a>
        <?php endif; ?>
        <?php if ($is_sender): ?>
            <a href="message-action.php?action=delete&id=<?php echo $msg['id']; ?>" class="btn btn-danger" style="padding:10px 25px; background:#dc3545; color:white; text-decoration:none; border-radius:5px;" onclick="return confirm('Delete this message?')">🗑️ Delete</a>
        <?php endif; ?>
    </div>
</div>

<?php include('includes/footer.php'); ?>
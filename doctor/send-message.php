<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Compose Message';

// Include header
include('includes/header.php');

$success = '';
$error = '';

// Get patients for dropdown
$doctor_id = $_SESSION['doctor_id'];
$patients = $database->query("
    SELECT DISTINCT p.id, u.first_name, u.last_name, u.email
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON a.patient_id = p.id
    JOIN schedules s ON a.schedule_id = s.scheduleid
    WHERE s.doctor_id = $doctor_id
    ORDER BY u.first_name ASC
");

// Get reply data if set
$reply_to = isset($_GET['reply']) ? intval($_GET['reply']) : 0;
$reply_subject = '';
$reply_content = '';
if ($reply_to > 0) {
    $reply_msg = $database->query("SELECT * FROM messages WHERE id = $reply_to AND receiver_id = " . $_SESSION['user_id']);
    if ($reply_msg && $reply_msg->num_rows > 0) {
        $msg = $reply_msg->fetch_assoc();
        $reply_subject = 'Re: ' . $msg['subject'];
        $reply_content = "\n\n--- Original Message ---\n" . $msg['content'] . "\n--- End ---\n";
    }
}

// Handle form submission
if ($_POST && isset($_POST['send'])) {
    $receiver_id = intval($_POST['patient_id']);
    $subject = $database->real_escape_string($_POST['subject']);
    $content = $database->real_escape_string($_POST['content']);
    $is_urgent = isset($_POST['is_urgent']) ? 1 : 0;
    
    if ($receiver_id > 0) {
        $sender_id = $_SESSION['user_id'];
        
        $stmt = $database->prepare("
            INSERT INTO messages (sender_id, receiver_id, subject, content, is_urgent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissi", $sender_id, $receiver_id, $subject, $content, $is_urgent);
        
        if ($stmt->execute()) {
            $success = "✅ Message sent successfully!";
        } else {
            $error = "❌ Failed to send message: " . $database->error;
        }
    } else {
        $error = "❌ Please select a patient to message.";
    }
}
?>

<div class="page-header">
    <h1>✏️ Compose Message</h1>
    <div class="header-actions">
        <a href="messages.php" class="btn btn-secondary">← Back</a>
    </div>
</div>

<?php if ($success): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:700px; margin:0 auto;">
    <form action="" method="POST">
        <div style="margin-bottom:20px;">
            <label for="patient_id" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👤 Patient *</label>
            <select name="patient_id" id="patient_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <option value="">Select a patient</option>
                <?php while ($p = $patients->fetch_assoc()): ?>
                    <option value="<?php echo $p['id']; ?>">
                        <?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name'] . ' (' . $p['email'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="subject" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📌 Subject *</label>
            <input type="text" name="subject" id="subject" placeholder="Message subject" value="<?php echo htmlspecialchars($reply_subject); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="content" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Message *</label>
            <textarea name="content" id="content" placeholder="Write your message..." required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:150px; resize:vertical;"><?php echo htmlspecialchars($reply_content); ?></textarea>
        </div>
        
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:20px;">
            <input type="checkbox" name="is_urgent" id="is_urgent" value="1" style="width:20px; height:20px; cursor:pointer;">
            <label for="is_urgent" style="font-weight:600; color:#333; cursor:pointer;">🔴 Mark as Urgent</label>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="send" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">📨 Send Message</button>
            <a href="messages.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
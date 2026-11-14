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

$page_title = 'View Resource';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: health-resources.php");
    exit;
}

// Get resource
$result = $database->query("SELECT * FROM health_resources WHERE id = $id");
if (!$result || $result->num_rows == 0) {
    header("location: health-resources.php");
    exit;
}
$row = $result->fetch_assoc();
?>

<div class="page-header">
    <h1>📖 <?php echo htmlspecialchars($row['title']); ?></h1>
    <div class="header-actions">
        <a href="health-resources.php" class="btn btn-secondary">← Back to Resources</a>
        <a href="edit-resource.php?id=<?php echo $row['id']; ?>" class="btn btn-primary">✏️ Edit</a>
    </div>
</div>

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:800px; margin:0 auto;">
    <div style="display:flex; gap:15px; flex-wrap:wrap; margin-bottom:20px;">
        <span style="display:inline-block; padding:4px 15px; background:#e8f0fe; border-radius:20px; font-size:13px; color:#4a90d9;">
            📂 <?php echo htmlspecialchars($row['category'] ?? 'General'); ?>
        </span>
        <?php if ($row['author']): ?>
            <span style="display:inline-block; padding:4px 15px; background:#f8f9fa; border-radius:20px; font-size:13px; color:#6c7a8a;">
                ✍️ <?php echo htmlspecialchars($row['author']); ?>
            </span>
        <?php endif; ?>
        <span style="display:inline-block; padding:4px 15px; background:#f8f9fa; border-radius:20px; font-size:13px; color:#6c7a8a;">
            📅 <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
        </span>
        <span style="display:inline-block; padding:4px 15px; background:#f8f9fa; border-radius:20px; font-size:13px; color:#6c7a8a;">
            👁️ <?php echo $row['views']; ?> views
        </span>
        <span style="display:inline-block; padding:4px 15px; background:<?php echo $row['status'] == 'Published' ? '#d4edda' : ($row['status'] == 'Draft' ? '#fff3cd' : '#e2e3e5'); ?>; border-radius:20px; font-size:13px; color:<?php echo $row['status'] == 'Published' ? '#155724' : ($row['status'] == 'Draft' ? '#856404' : '#383d41'); ?>;">
            <?php echo $row['status']; ?>
        </span>
    </div>
    
    <div style="font-size:16px; line-height:1.8; color:#333; min-height:150px;">
        <?php echo nl2br(htmlspecialchars($row['content'])); ?>
    </div>
    
    <?php if ($row['file_path']): ?>
        <div style="margin-top:30px; padding:20px; background:#f8f9fa; border-radius:8px;">
            <p style="margin:0;"><strong>📎 Attachment:</strong></p>
            <a href="../<?php echo $row['file_path']; ?>" target="_blank" style="color:#4a90d9; text-decoration:underline;">Download File</a>
        </div>
    <?php endif; ?>
</div>

<?php include('includes/footer.php'); ?>
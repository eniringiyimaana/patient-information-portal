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

$page_title = 'Edit Resource';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: health-resources.php");
    exit;
}

// Get resource data
$sql = "SELECT * FROM health_resources WHERE id = $id";
$result = $database->query($sql);
if (!$result || $result->num_rows == 0) {
    header("location: health-resources.php");
    exit;
}
$resource = $result->fetch_assoc();

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['submit'])) {
    $title = $database->real_escape_string($_POST['title']);
    $category = $database->real_escape_string($_POST['category']);
    $content = $database->real_escape_string($_POST['content']);
    $author = $database->real_escape_string($_POST['author']);
    $status = $database->real_escape_string($_POST['status']);
    
    // Handle file upload
    $file_path = $resource['file_path'];
    if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] == 0) {
        $upload_dir = '../uploads/resources/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES['resource_file']['name']);
        $file_path = 'uploads/resources/' . $file_name;
        move_uploaded_file($_FILES['resource_file']['tmp_name'], '../' . $file_path);
    }
    
    $sql = "UPDATE health_resources 
            SET title = '$title', category = '$category', content = '$content', 
                author = '$author', status = '$status', file_path = '$file_path'
            WHERE id = $id";
    
    if ($database->query($sql)) {
        $success = "✅ Resource updated successfully!";
        // Refresh data
        $result = $database->query("SELECT * FROM health_resources WHERE id = $id");
        $resource = $result->fetch_assoc();
        
        // Log the action
        $log_stmt = $database->prepare("
            INSERT INTO audit_logs (user_id, action, table_name, record_id) 
            VALUES (?, 'Update', 'health_resources', ?)
        ");
        $log_stmt->bind_param("ii", $_SESSION['user_id'], $id);
        $log_stmt->execute();
    } else {
        $error = "❌ Error: " . $database->error;
    }
}
?>

<div class="page-header">
    <h1>✏️ Edit Resource</h1>
    <div class="header-actions">
        <a href="health-resources.php" class="btn btn-secondary">← Back to Resources</a>
        <a href="view-resource.php?id=<?php echo $id; ?>" target="_blank" class="btn btn-info" style="background:#17a2b8; color:white; text-decoration:none; padding:8px 20px; border-radius:5px;">👁️ View</a>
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

<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:30px; max-width:800px; margin:0 auto;">
    <form action="" method="POST" enctype="multipart/form-data">
        <!-- Title -->
        <div style="margin-bottom:20px;">
            <label for="title" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📌 Title *</label>
            <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($resource['title']); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <!-- Category -->
            <div>
                <label for="category" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📂 Category</label>
                <select name="category" id="category" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Category</option>
                    <option value="General Health" <?php echo $resource['category'] == 'General Health' ? 'selected' : ''; ?>>General Health</option>
                    <option value="Disease Awareness" <?php echo $resource['category'] == 'Disease Awareness' ? 'selected' : ''; ?>>Disease Awareness</option>
                    <option value="Preventive Care" <?php echo $resource['category'] == 'Preventive Care' ? 'selected' : ''; ?>>Preventive Care</option>
                    <option value="Treatment Guidelines" <?php echo $resource['category'] == 'Treatment Guidelines' ? 'selected' : ''; ?>>Treatment Guidelines</option>
                    <option value="Nutrition" <?php echo $resource['category'] == 'Nutrition' ? 'selected' : ''; ?>>Nutrition</option>
                    <option value="Mental Health" <?php echo $resource['category'] == 'Mental Health' ? 'selected' : ''; ?>>Mental Health</option>
                    <option value="Maternal Health" <?php echo $resource['category'] == 'Maternal Health' ? 'selected' : ''; ?>>Maternal Health</option>
                    <option value="Child Health" <?php echo $resource['category'] == 'Child Health' ? 'selected' : ''; ?>>Child Health</option>
                    <option value="COVID-19" <?php echo $resource['category'] == 'COVID-19' ? 'selected' : ''; ?>>COVID-19</option>
                    <option value="Other" <?php echo $resource['category'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            
            <!-- Status -->
            <div>
                <label for="status" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Status</label>
                <select name="status" id="status" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Draft" <?php echo $resource['status'] == 'Draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="Published" <?php echo $resource['status'] == 'Published' ? 'selected' : ''; ?>>Published</option>
                    <option value="Archived" <?php echo $resource['status'] == 'Archived' ? 'selected' : ''; ?>>Archived</option>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <!-- Author -->
            <div>
                <label for="author" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">✍️ Author</label>
                <input type="text" name="author" id="author" value="<?php echo htmlspecialchars($resource['author'] ?? ''); ?>" placeholder="Author name (optional)" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <!-- File Upload -->
            <div>
                <label for="resource_file" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📎 Upload New File (Optional)</label>
                <input type="file" name="resource_file" id="resource_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <?php if ($resource['file_path']): ?>
                    <div style="margin-top:5px; padding:8px 12px; background:#f8f9fa; border-radius:5px; font-size:13px; color:#6c7a8a;">
                        📄 Current file: <a href="../<?php echo $resource['file_path']; ?>" target="_blank" style="color:#4a90d9;">View File</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Content -->
        <div style="margin-bottom:20px;">
            <label for="content" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Content *</label>
            <textarea name="content" id="content" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:200px; resize:vertical;"><?php echo htmlspecialchars($resource['content']); ?></textarea>
        </div>
        
        <!-- Info -->
        <div style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:8px; font-size:13px; color:#6c7a8a;">
            <p style="margin:0;"><strong>Resource ID:</strong> #<?php echo $resource['id']; ?></p>
            <p style="margin:0;"><strong>Created:</strong> <?php echo $resource['created_at']; ?></p>
            <p style="margin:0;"><strong>Last Updated:</strong> <?php echo $resource['updated_at']; ?></p>
            <p style="margin:0;"><strong>Views:</strong> <?php echo $resource['views']; ?></p>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Update Resource</button>
            <a href="health-resources.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
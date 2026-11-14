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

$page_title = 'Add Resource';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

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
    $file_path = '';
    if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] == 0) {
        $upload_dir = '../uploads/resources/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES['resource_file']['name']);
        $file_path = 'uploads/resources/' . $file_name;
        move_uploaded_file($_FILES['resource_file']['tmp_name'], '../' . $file_path);
    }
    
    $sql = "INSERT INTO health_resources (title, category, content, author, file_path, status) 
            VALUES ('$title', '$category', '$content', '$author', '$file_path', '$status')";
    
    if ($database->query($sql)) {
        $success = "✅ Resource added successfully!";
    } else {
        $error = "❌ Error: " . $database->error;
    }
}
?>

<div class="page-header">
    <h1>📚 Add New Health Resource</h1>
    <div class="header-actions">
        <a href="health-resources.php" class="btn btn-secondary" style="padding:8px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">← Back to Resources</a>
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
        <div style="margin-bottom:20px;">
            <label for="title" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📌 Title *</label>
            <input type="text" name="title" id="title" placeholder="Enter resource title" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label for="category" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📂 Category</label>
                <select name="category" id="category" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Category</option>
                    <option value="General Health">General Health</option>
                    <option value="Disease Awareness">Disease Awareness</option>
                    <option value="Preventive Care">Preventive Care</option>
                    <option value="Treatment Guidelines">Treatment Guidelines</option>
                    <option value="Nutrition">Nutrition</option>
                    <option value="Mental Health">Mental Health</option>
                    <option value="Maternal Health">Maternal Health</option>
                    <option value="Child Health">Child Health</option>
                    <option value="COVID-19">COVID-19</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div>
                <label for="status" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Status</label>
                <select name="status" id="status" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Draft">Draft</option>
                    <option value="Published">Published</option>
                    <option value="Archived">Archived</option>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label for="author" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">✍️ Author</label>
                <input type="text" name="author" id="author" placeholder="Author name (optional)" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label for="resource_file" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📎 Upload File (Optional)</label>
                <input type="file" name="resource_file" id="resource_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label for="content" style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Content *</label>
            <textarea name="content" id="content" placeholder="Write the full content of the resource..." required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:200px; resize:vertical;"></textarea>
        </div>
        
        <div style="display:flex; gap:15px; margin-top:20px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Save Resource</button>
            <a href="health-resources.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
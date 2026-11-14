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

$page_title = 'Edit Lab Result';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: lab-results.php");
    exit;
}

// Get result data
$sql = "SELECT l.*, u.first_name, u.last_name, p.patient_number
        FROM laboratory_results l
        JOIN patients p ON l.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE l.id = $id";
$result = $database->query($sql);

if (!$result || $result->num_rows == 0) {
    header("location: lab-results.php");
    exit;
}
$row = $result->fetch_assoc();

$success = '';
$error = '';

// Handle form submission
if ($_POST && isset($_POST['submit'])) {
    $patient_id = intval($_POST['patient_id']);
    $test_name = $database->real_escape_string($_POST['test_name']);
    $test_category = $database->real_escape_string($_POST['test_category']);
    $sample_type = $database->real_escape_string($_POST['sample_type']);
    $collection_date = $database->real_escape_string($_POST['collection_date']);
    $result_date = $database->real_escape_string($_POST['result_date']);
    $result_value = $database->real_escape_string($_POST['result_value']);
    $reference_range = $database->real_escape_string($_POST['reference_range']);
    $interpretation = $database->real_escape_string($_POST['interpretation']);
    $status = $database->real_escape_string($_POST['status']);
    
    // Handle file upload
    $file_path = $row['file_path'];
    if (isset($_FILES['result_file']) && $_FILES['result_file']['error'] == 0) {
        $upload_dir = '../uploads/lab_results/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES['result_file']['name']);
        $file_path = 'uploads/lab_results/' . $file_name;
        move_uploaded_file($_FILES['result_file']['tmp_name'], '../' . $file_path);
    }
    
    $sql = "UPDATE laboratory_results SET 
                patient_id = $patient_id,
                test_name = '$test_name',
                test_category = '$test_category',
                sample_type = '$sample_type',
                collection_date = '$collection_date',
                result_date = '$result_date',
                result_value = '$result_value',
                reference_range = '$reference_range',
                interpretation = '$interpretation',
                status = '$status',
                file_path = '$file_path'
            WHERE id = $id";
    
    if ($database->query($sql)) {
        $success = "✅ Lab result updated successfully!";
        // Refresh data
        $sql = "SELECT l.*, u.first_name, u.last_name, p.patient_number
                FROM laboratory_results l
                JOIN patients p ON l.patient_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE l.id = $id";
        $result = $database->query($sql);
        $row = $result->fetch_assoc();
        
        // Log the action
        $log_stmt = $database->prepare("
            INSERT INTO audit_logs (user_id, action, table_name, record_id) 
            VALUES (?, 'Update', 'laboratory_results', ?)
        ");
        $log_stmt->bind_param("ii", $_SESSION['user_id'], $id);
        $log_stmt->execute();
    } else {
        $error = "❌ Error: " . $database->error;
    }
}

// Get patients for dropdown
$patients = $database->query("
    SELECT p.id, u.first_name, u.last_name, p.patient_number
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name ASC
");
?>

<div class="page-header">
    <h1>✏️ Edit Lab Result</h1>
    <div class="header-actions">
        <a href="lab-results.php" class="btn btn-secondary">← Back to Results</a>
        <a href="lab-result-details.php?id=<?php echo $id; ?>" class="btn btn-info" style="background:#17a2b8; color:white; text-decoration:none; padding:8px 20px; border-radius:5px;">👁️ View</a>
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
    <div style="margin-bottom:20px; padding:15px; background:#f8f9fa; border-radius:8px;">
        <p style="margin:0;"><strong>Result ID:</strong> #<?php echo $row['id']; ?></p>
        <p style="margin:0;"><strong>Patient:</strong> <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></p>
        <p style="margin:0;"><strong>Patient #:</strong> <?php echo htmlspecialchars($row['patient_number']); ?></p>
        <p style="margin:0;"><strong>Created:</strong> <?php echo $row['created_at']; ?></p>
    </div>

    <form action="" method="POST" enctype="multipart/form-data">
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👤 Patient *</label>
            <select name="patient_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <?php while ($p = $patients->fetch_assoc()): ?>
                    <option value="<?php echo $p['id']; ?>" <?php echo $p['id'] == $row['patient_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name'] . ' (#' . $p['patient_number'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">🧪 Test Name *</label>
                <input type="text" name="test_name" value="<?php echo htmlspecialchars($row['test_name']); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📂 Category</label>
                <select name="test_category" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Category</option>
                    <option value="Hematology" <?php echo $row['test_category'] == 'Hematology' ? 'selected' : ''; ?>>Hematology</option>
                    <option value="Biochemistry" <?php echo $row['test_category'] == 'Biochemistry' ? 'selected' : ''; ?>>Biochemistry</option>
                    <option value="Microbiology" <?php echo $row['test_category'] == 'Microbiology' ? 'selected' : ''; ?>>Microbiology</option>
                    <option value="Immunology" <?php echo $row['test_category'] == 'Immunology' ? 'selected' : ''; ?>>Immunology</option>
                    <option value="Pathology" <?php echo $row['test_category'] == 'Pathology' ? 'selected' : ''; ?>>Pathology</option>
                    <option value="Radiology" <?php echo $row['test_category'] == 'Radiology' ? 'selected' : ''; ?>>Radiology</option>
                    <option value="Other" <?php echo $row['test_category'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">💉 Sample Type</label>
                <select name="sample_type" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Sample Type</option>
                    <option value="Blood" <?php echo $row['sample_type'] == 'Blood' ? 'selected' : ''; ?>>Blood</option>
                    <option value="Urine" <?php echo $row['sample_type'] == 'Urine' ? 'selected' : ''; ?>>Urine</option>
                    <option value="Stool" <?php echo $row['sample_type'] == 'Stool' ? 'selected' : ''; ?>>Stool</option>
                    <option value="Saliva" <?php echo $row['sample_type'] == 'Saliva' ? 'selected' : ''; ?>>Saliva</option>
                    <option value="Tissue" <?php echo $row['sample_type'] == 'Tissue' ? 'selected' : ''; ?>>Tissue</option>
                    <option value="CSF" <?php echo $row['sample_type'] == 'CSF' ? 'selected' : ''; ?>>CSF</option>
                    <option value="Other" <?php echo $row['sample_type'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Status *</label>
                <select name="status" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Pending" <?php echo $row['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Processing" <?php echo $row['status'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="Completed" <?php echo $row['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="Verified" <?php echo $row['status'] == 'Verified' ? 'selected' : ''; ?>>Verified</option>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📅 Collection Date</label>
                <input type="date" name="collection_date" value="<?php echo htmlspecialchars($row['collection_date'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📅 Result Date</label>
                <input type="date" name="result_date" value="<?php echo htmlspecialchars($row['result_date'] ?? ''); ?>" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Result Value</label>
                <input type="text" name="result_value" value="<?php echo htmlspecialchars($row['result_value'] ?? ''); ?>" placeholder="e.g., 5.6" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📏 Reference Range</label>
                <input type="text" name="reference_range" value="<?php echo htmlspecialchars($row['reference_range'] ?? ''); ?>" placeholder="e.g., 4.5 - 11.0" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Interpretation / Notes</label>
            <textarea name="interpretation" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"><?php echo htmlspecialchars($row['interpretation'] ?? ''); ?></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📎 Upload New File</label>
            <input type="file" name="result_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            <?php if ($row['file_path']): ?>
                <div style="margin-top:5px; padding:8px 12px; background:#f8f9fa; border-radius:5px; font-size:13px; color:#6c7a8a;">
                    📄 Current file: <a href="../<?php echo $row['file_path']; ?>" target="_blank" style="color:#4a90d9;">View File</a>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="submit" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Update Result</button>
            <a href="lab-results.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
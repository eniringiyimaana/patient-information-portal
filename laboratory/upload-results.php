<?php
session_start();

// Check if logged in as lab technician
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lab_technician') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Upload Results';

// Include header
include('includes/header.php');

$success = '';
$error = '';

// Get patients for dropdown
$patients = $database->query("
    SELECT p.id, u.first_name, u.last_name, p.patient_number
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name ASC
");

// Handle form submission
if ($_POST && isset($_POST['upload'])) {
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
    $file_path = '';
    if (isset($_FILES['result_file']) && $_FILES['result_file']['error'] == 0) {
        $upload_dir = '../uploads/lab_results/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES['result_file']['name']);
        $file_path = 'uploads/lab_results/' . $file_name;
        move_uploaded_file($_FILES['result_file']['tmp_name'], '../' . $file_path);
    }
    
    $sql = "INSERT INTO laboratory_results (
        patient_id, test_name, test_category, sample_type, 
        collection_date, result_date, result_value, reference_range, 
        interpretation, status, file_path
    ) VALUES (
        $patient_id, '$test_name', '$test_category', '$sample_type',
        '$collection_date', '$result_date', '$result_value', '$reference_range',
        '$interpretation', '$status', '$file_path'
    )";
    
    if ($database->query($sql)) {
        $success = "✅ Lab result uploaded successfully!";
    } else {
        $error = "❌ Error: " . $database->error;
    }
}
?>

<div class="page-header">
    <h1>📤 Upload Lab Results</h1>
    <div class="header-actions">
        <a href="results.php" class="btn btn-secondary">← Back to Results</a>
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
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">👤 Patient *</label>
            <select name="patient_id" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                <option value="">Select Patient</option>
                <?php while ($p = $patients->fetch_assoc()): ?>
                    <option value="<?php echo $p['id']; ?>">
                        <?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name'] . ' (#' . $p['patient_number'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">🧪 Test Name *</label>
                <input type="text" name="test_name" placeholder="e.g., Complete Blood Count" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📂 Category</label>
                <select name="test_category" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Category</option>
                    <option value="Hematology">Hematology</option>
                    <option value="Biochemistry">Biochemistry</option>
                    <option value="Microbiology">Microbiology</option>
                    <option value="Immunology">Immunology</option>
                    <option value="Pathology">Pathology</option>
                    <option value="Radiology">Radiology</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">💉 Sample Type</label>
                <select name="sample_type" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Sample Type</option>
                    <option value="Blood">Blood</option>
                    <option value="Urine">Urine</option>
                    <option value="Stool">Stool</option>
                    <option value="Saliva">Saliva</option>
                    <option value="Tissue">Tissue</option>
                    <option value="CSF">CSF</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Status *</label>
                <select name="status" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="Pending">Pending</option>
                    <option value="Processing">Processing</option>
                    <option value="Completed">Completed</option>
                    <option value="Verified">Verified</option>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📅 Collection Date</label>
                <input type="date" name="collection_date" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📅 Result Date</label>
                <input type="date" name="result_date" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📊 Result Value</label>
                <input type="text" name="result_value" placeholder="e.g., 5.6" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📏 Reference Range</label>
                <input type="text" name="reference_range" placeholder="e.g., 4.5 - 11.0" style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📝 Interpretation / Notes</label>
            <textarea name="interpretation" placeholder="Interpretation of results..." style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box; min-height:80px; resize:vertical;"></textarea>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">📎 Upload Result File</label>
            <input type="file" name="result_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            <p style="font-size:12px; color:#6c7a8a; margin-top:5px;">Allowed formats: PDF, JPG, PNG, DOC, DOCX</p>
        </div>
        
        <div style="display:flex; gap:15px;">
            <button type="submit" name="upload" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Upload Result</button>
            <a href="results.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Cancel</a>
        </div>
    </form>
</div>

<?php include('includes/footer.php'); ?>
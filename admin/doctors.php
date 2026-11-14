<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

// ============================================
// PROCESS ACTIONS BEFORE ANY OUTPUT
// ============================================

// Handle Specialty Delete
if (isset($_GET['action']) && $_GET['action'] == 'delete_specialty' && isset($_GET['id'])) {
    $spec_id = intval($_GET['id']);
    // Check if any doctor uses this specialty
    $check = $database->query("SELECT COUNT(*) as count FROM doctors WHERE specialization = $spec_id");
    if ($check && $check->fetch_assoc()['count'] == 0) {
        $database->query("DELETE FROM specialties WHERE id = $spec_id");
        header("location: doctors.php?specialty_deleted=1");
    } else {
        header("location: doctors.php?specialty_error=1");
    }
    exit;
}

// Handle Specialty Edit
if ($_POST && isset($_POST['edit_specialty'])) {
    $spec_id = intval($_POST['spec_id']);
    $spec_name = $database->real_escape_string($_POST['spec_name']);
    
    if (!empty($spec_name)) {
        $database->query("UPDATE specialties SET sname = '$spec_name' WHERE id = $spec_id");
        header("location: doctors.php?specialty_updated=1");
    } else {
        header("location: doctors.php?specialty_error=2");
    }
    exit;
}

// Handle Specialty Add
if ($_POST && isset($_POST['add_specialty'])) {
    $spec_name = $database->real_escape_string($_POST['new_specialty']);
    
    if (!empty($spec_name)) {
        // Check if already exists
        $check = $database->query("SELECT id FROM specialties WHERE sname = '$spec_name'");
        if ($check && $check->num_rows == 0) {
            // Get max id and add 1
            $max_id = $database->query("SELECT MAX(id) as max_id FROM specialties")->fetch_assoc()['max_id'];
            $new_id = $max_id + 1;
            $database->query("INSERT INTO specialties (id, sname) VALUES ($new_id, '$spec_name')");
            header("location: doctors.php?specialty_added=1");
        } else {
            header("location: doctors.php?specialty_error=3");
        }
    } else {
        header("location: doctors.php?specialty_error=2");
    }
    exit;
}

// Set compatibility session variables
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = $_SESSION['email'] ?? 'admin@edoc.com';
}
if (!isset($_SESSION['usertype'])) {
    $_SESSION['usertype'] = 'a';
}

$page_title = 'Doctors';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Handle search
if ($_POST && isset($_POST["search"])) {
    $keyword = $database->real_escape_string($_POST["search"]);
    $sqlmain = "SELECT d.*, u.email, u.first_name, u.last_name 
                FROM doctors d 
                JOIN users u ON d.user_id = u.id 
                WHERE u.email LIKE '%$keyword%' 
                OR u.first_name LIKE '%$keyword%' 
                OR u.last_name LIKE '%$keyword%' 
                OR CONCAT(u.first_name, ' ', u.last_name) LIKE '%$keyword%'";
} else {
    $sqlmain = "SELECT d.*, u.email, u.first_name, u.last_name 
                FROM doctors d 
                JOIN users u ON d.user_id = u.id 
                ORDER BY d.id DESC";
}

$result = $database->query($sqlmain);
$count_query = $database->query("SELECT COUNT(*) as total FROM doctors");
$total_doctors = $count_query ? $count_query->fetch_assoc()['total'] : 0;

// Get specialties for dropdown
$specialties = $database->query("SELECT * FROM specialties ORDER BY sname ASC");

// Show specialty messages
$specialty_added = isset($_GET['specialty_added']) ? true : false;
$specialty_updated = isset($_GET['specialty_updated']) ? true : false;
$specialty_deleted = isset($_GET['specialty_deleted']) ? true : false;
$specialty_error = isset($_GET['specialty_error']) ? intval($_GET['specialty_error']) : 0;
?>

<div class="page-header">
    <h1>👨‍⚕️ Doctor Management</h1>
    <div class="header-actions">
        <button onclick="openAddForm()" class="btn btn-success" style="padding:10px 25px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer;">➕ Add Doctor</button>
        <button onclick="openSpecialtyForm()" class="btn btn-primary" style="padding:10px 25px; background:#6f42c1; color:white; border:none; border-radius:5px; cursor:pointer;">📂 Manage Specialties</button>
    </div>
</div>

<!-- Specialty Messages -->
<?php if ($specialty_added): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Specialty added successfully!
    </div>
<?php endif; ?>

<?php if ($specialty_updated): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Specialty updated successfully!
    </div>
<?php endif; ?>

<?php if ($specialty_deleted): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Specialty deleted successfully!
    </div>
<?php endif; ?>

<?php if ($specialty_error == 1): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        ❌ Cannot delete: This specialty is being used by a doctor!
    </div>
<?php elseif ($specialty_error == 2): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        ❌ Specialty name cannot be empty!
    </div>
<?php elseif ($specialty_error == 3): ?>
    <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
        ❌ This specialty already exists!
    </div>
<?php endif; ?>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_doctors; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Doctors</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php 
            $active_count = $database->query("SELECT COUNT(*) as count FROM doctors d JOIN users u ON d.user_id = u.id WHERE u.is_active = 1");
            echo $active_count ? $active_count->fetch_assoc()['count'] : 0; 
            ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Active</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php 
            $spec_count = $database->query("SELECT COUNT(*) as count FROM specialties");
            echo $spec_count ? $spec_count->fetch_assoc()['count'] : 0; 
            ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Specialties</div>
    </div>
</div>

<!-- Search -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="post" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="search" name="search" placeholder="Search Doctor name or Email..." style="flex:1; min-width:200px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <button type="submit" class="btn" style="padding:10px 25px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Search</button>
        <a href="doctors.php" class="btn" style="padding:10px 25px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">Doctor Name</th>
                <th class="table-headin">Email</th>
                <th class="table-headin">Specialty</th>
                <th class="table-headin">Phone</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $full_name = $row['first_name'] . ' ' . $row['last_name'];
                    $spe = $row['specialization'] ?? 0;
                    $spcil_res = $database->query("SELECT sname FROM specialties WHERE id = '$spe'");
                    $spcil_name = ($spcil_res && $spcil_res->num_rows > 0) ? $spcil_res->fetch_assoc()["sname"] : 'Not specified';
                ?>
                    <tr>
                        <td><?php echo substr($full_name, 0, 30); ?></td>
                        <td><?php echo substr($row['email'], 0, 30); ?></td>
                        <td><?php echo substr($spcil_name, 0, 30); ?></td>
                        <td><?php echo $row['phone'] ?? 'N/A'; ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">
                                <a href="?action=edit&id=<?php echo $row['id']; ?>&error=0" class="non-style-link">
                                    <button class="btn btn-primary" style="padding:5px 12px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">✏️ Edit</button>
                                </a>
                                <a href="?action=view&id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-info" style="padding:5px 12px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer;">👁️ View</button>
                                </a>
                                <a href="?action=drop&id=<?php echo $row['id']; ?>&name=<?php echo urlencode($full_name); ?>" class="non-style-link" onclick="return confirm('Delete this doctor?')">
                                    <button class="btn btn-danger" style="padding:5px 12px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️</button>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" style="text-align:center; padding:40px; color:#6c7a8a;">No doctors found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ============================================ -->
<!-- ADD DOCTOR POPUP FORM -->
<!-- ============================================ -->
<div id="addDoctorPopup" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; overflow-y:auto; padding:50px 20px;">
    <div style="max-width:600px; margin:0 auto; background:white; border-radius:12px; padding:30px; position:relative; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
        <button onclick="closeAddForm()" style="position:absolute; top:15px; right:20px; background:transparent; border:none; font-size:28px; cursor:pointer; color:#999;">&times;</button>
        <h2 style="margin:0 0 20px 0; color:#1a3a5c;">Add New Doctor</h2>
        
        <form action="add-new.php" method="POST">
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Full Name *</label>
                <input type="text" name="name" class="input-text" placeholder="Doctor Name" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Email *</label>
                <input type="email" name="email" class="input-text" placeholder="Email Address" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">License Number *</label>
                <input type="text" name="nic" class="input-text" placeholder="License Number" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Telephone *</label>
                <input type="tel" name="Tele" class="input-text" placeholder="Telephone Number" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Specialty *</label>
                <select name="spec" class="box" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Select Specialty</option>
                    <?php 
                    $specs = $database->query("SELECT * FROM specialties ORDER BY sname ASC");
                    while ($s = $specs->fetch_assoc()): ?>
                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['sname']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Password *</label>
                <input type="password" name="password" class="input-text" placeholder="Define a Password" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:20px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Confirm Password *</label>
                <input type="password" name="cpassword" class="input-text" placeholder="Confirm Password" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="display:flex; gap:15px;">
                <button type="submit" class="btn btn-success" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Add Doctor</button>
                <button type="reset" class="btn btn-secondary" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Reset</button>
                <button type="button" onclick="closeAddForm()" class="btn btn-danger" style="padding:12px 30px; background:#dc3545; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================ -->
<!-- SPECIALTY MANAGEMENT POPUP FORM -->
<!-- ============================================ -->
<div id="specialtyPopup" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; overflow-y:auto; padding:50px 20px;">
    <div style="max-width:700px; margin:0 auto; background:white; border-radius:12px; padding:30px; position:relative; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
        <button onclick="closeSpecialtyForm()" style="position:absolute; top:15px; right:20px; background:transparent; border:none; font-size:28px; cursor:pointer; color:#999;">&times;</button>
        <h2 style="margin:0 0 20px 0; color:#1a3a5c;">📂 Manage Specialties</h2>
        
        <!-- Add New Specialty -->
        <div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
            <h4 style="margin:0 0 10px 0; color:#1a3a5c;">Add New Specialty</h4>
            <form action="" method="POST" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <input type="text" name="new_specialty" placeholder="Enter specialty name..." required style="flex:1; min-width:200px; padding:10px; border:1px solid #ddd; border-radius:5px;">
                <button type="submit" name="add_specialty" style="padding:10px 25px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer;">➕ Add</button>
            </form>
        </div>
        
        <!-- Specialty List -->
        <div style="max-height:400px; overflow-y:auto;">
            <table width="100%" style="border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="padding:10px; text-align:left; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">ID</th>
                        <th style="padding:10px; text-align:left; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">Specialty Name</th>
                        <th style="padding:10px; text-align:center; font-weight:600; color:#1a3a5c; border-bottom:2px solid #ddd;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $all_specs = $database->query("SELECT * FROM specialties ORDER BY id ASC");
                    if ($all_specs && $all_specs->num_rows > 0):
                        while ($spec = $all_specs->fetch_assoc()):
                            // Check if specialty is in use
                            $in_use = $database->query("SELECT COUNT(*) as count FROM doctors WHERE specialization = " . $spec['id']);
                            $is_in_use = $in_use && $in_use->fetch_assoc()['count'] > 0;
                    ?>
                        <tr>
                            <td style="padding:10px; border-bottom:1px solid #eee;"><?php echo $spec['id']; ?></td>
                            <td style="padding:10px; border-bottom:1px solid #eee;">
                                <form action="" method="POST" style="display:flex; gap:10px; align-items:center;">
                                    <input type="hidden" name="spec_id" value="<?php echo $spec['id']; ?>">
                                    <input type="text" name="spec_name" value="<?php echo htmlspecialchars($spec['sname']); ?>" style="flex:1; padding:8px; border:1px solid #ddd; border-radius:5px; min-width:150px;">
                                    <button type="submit" name="edit_specialty" style="padding:6px 15px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">💾 Update</button>
                                </form>
                            </td>
                            <td style="padding:10px; border-bottom:1px solid #eee; text-align:center;">
                                <?php if (!$is_in_use): ?>
                                    <a href="?action=delete_specialty&id=<?php echo $spec['id']; ?>" class="non-style-link" onclick="return confirm('Delete this specialty?')">
                                        <button class="btn btn-danger" style="padding:4px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️ Delete</button>
                                    </a>
                                <?php else: ?>
                                    <span style="font-size:12px; color:#6c7a8a;">🔒 In use</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <tr><td colspan="3" style="padding:20px; text-align:center; color:#6c7a8a;">No specialties found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top:15px; text-align:center; font-size:12px; color:#6c7a8a;">
            <p>🔒 = Specialty is currently being used by a doctor and cannot be deleted</p>
        </div>
        
        <div style="margin-top:15px; text-align:center;">
            <button type="button" onclick="closeSpecialtyForm()" class="btn btn-secondary" style="padding:10px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Close</button>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
function openAddForm() {
    document.getElementById('addDoctorPopup').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeAddForm() {
    document.getElementById('addDoctorPopup').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function openSpecialtyForm() {
    document.getElementById('specialtyPopup').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeSpecialtyForm() {
    document.getElementById('specialtyPopup').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close popups when clicking outside
document.getElementById('addDoctorPopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddForm();
    }
});

document.getElementById('specialtyPopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeSpecialtyForm();
    }
});
</script>

<?php 
// Handle actions (view, drop)
if ($_GET) {
    $id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
    $action = isset($_GET["action"]) ? $_GET["action"] : '';
    
    if ($action == 'drop') {
        $nameget = isset($_GET["name"]) ? $_GET["name"] : '';
        echo '
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>Are you sure?</h2>
                    <a class="close" href="doctors.php">&times;</a>
                    <div class="content">You want to delete <br>(' . htmlspecialchars($nameget) . ')</div>
                    <div style="display:flex; justify-content:center; gap:15px; margin-top:20px;">
                        <a href="delete-doctor.php?id=' . $id . '" class="non-style-link">
                            <button class="btn btn-danger" style="padding:10px 25px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">Yes</button>
                        </a>
                        <a href="doctors.php" class="non-style-link">
                            <button class="btn btn-secondary" style="padding:10px 25px; background:#6c7a8a; color:white; border:none; border-radius:5px; cursor:pointer;">No</button>
                        </a>
                    </div>
                </center>
            </div>
        </div>';
    } elseif ($action == 'view') {
        $stmt = $database->prepare("SELECT d.*, u.email, u.first_name, u.last_name, u.phone FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $full_name = $row['first_name'] . ' ' . $row['last_name'];
            $spe = $row['specialization'] ?? 0;
            $spcil_res = $database->query("SELECT sname FROM specialties WHERE id = '$spe'");
            $spcil_name = ($spcil_res && $spcil_res->num_rows > 0) ? $spcil_res->fetch_assoc()["sname"] : 'Not specified';
            echo '
            <div id="popup1" class="overlay">
                <div class="popup">
                    <center>
                        <a class="close" href="doctors.php">&times;</a>
                        <div style="padding:20px;">
                            <h2>Doctor Details</h2>
                            <table width="100%">
                                <tr><td><strong>Name:</strong></td><td>' . htmlspecialchars($full_name) . '</td></tr>
                                <tr><td><strong>Email:</strong></td><td>' . htmlspecialchars($row['email']) . '</td></tr>
                                <tr><td><strong>License:</strong></td><td>' . htmlspecialchars($row['license_number'] ?? 'N/A') . '</td></tr>
                                <tr><td><strong>Phone:</strong></td><td>' . htmlspecialchars($row['phone'] ?? 'N/A') . '</td></tr>
                                <tr><td><strong>Specialty:</strong></td><td>' . htmlspecialchars($spcil_name) . '</td></tr>
                            </table>
                            <br>
                            <a href="doctors.php"><button class="btn btn-primary" style="padding:10px 30px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">OK</button></a>
                        </div>
                    </center>
                </div>
            </div>';
        }
    }
}

include('includes/footer.php'); 
?>
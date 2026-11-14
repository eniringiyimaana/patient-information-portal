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

$page_title = 'Patients';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Handle search
if ($_POST && isset($_POST["search"])) {
    $keyword = $database->real_escape_string($_POST["search"]);
    $sqlmain = "SELECT p.*, u.email, u.first_name, u.last_name, u.phone 
                FROM patients p 
                JOIN users u ON p.user_id = u.id 
                WHERE u.email LIKE '%$keyword%' 
                OR u.first_name LIKE '%$keyword%' 
                OR u.last_name LIKE '%$keyword%' 
                OR CONCAT(u.first_name, ' ', u.last_name) LIKE '%$keyword%'
                OR p.patient_number LIKE '%$keyword%'";
} else {
    $sqlmain = "SELECT p.*, u.email, u.first_name, u.last_name, u.phone 
                FROM patients p 
                JOIN users u ON p.user_id = u.id 
                ORDER BY p.id DESC";
}

$result = $database->query($sqlmain);
$count_query = $database->query("SELECT COUNT(*) as total FROM patients");
$total_patients = $count_query ? $count_query->fetch_assoc()['total'] : 0;
?>

<div class="page-header">
    <h1>👤 Patient Management</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_patients; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Patients</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM patients WHERE gender = 'Male'")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Male</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM patients WHERE gender = 'Female'")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Female</div>
    </div>
</div>

<!-- Search -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="post" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="search" name="search" placeholder="Search Patient name or Email..." style="flex:1; min-width:200px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <button type="submit" class="btn" style="padding:10px 25px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Search</button>
        <a href="patient.php" class="btn" style="padding:10px 25px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">Patient #</th>
                <th class="table-headin">Name</th>
                <th class="table-headin">Email</th>
                <th class="table-headin">Phone</th>
                <th class="table-headin">DOB</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $full_name = $row['first_name'] . ' ' . $row['last_name'];
                ?>
                    <tr>
                        <td><?php echo $row['patient_number']; ?></td>
                        <td><?php echo substr($full_name, 0, 35); ?></td>
                        <td><?php echo substr($row['email'], 0, 25); ?></td>
                        <td><?php echo $row['phone'] ?? 'N/A'; ?></td>
                        <td><?php echo $row['date_of_birth'] ?? 'N/A'; ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center;">
                                <a href="?action=view&id=<?php echo $row['id']; ?>" class="non-style-link">
                                    <button class="btn btn-info" style="padding:5px 12px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer;">👁️ View</button>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:40px; color:#6c7a8a;">No patients found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php 
// Handle view action
if ($_GET && isset($_GET['action']) && $_GET['action'] == 'view') {
    $id = intval($_GET['id']);
    $sqlmain = "SELECT p.*, u.email, u.first_name, u.last_name, u.phone 
                FROM patients p 
                JOIN users u ON p.user_id = u.id 
                WHERE p.id = $id";
    $result = $database->query($sqlmain);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $full_name = $row['first_name'] . ' ' . $row['last_name'];
        $address = ($row['address'] ?? '') . ($row['city'] ? ', ' . $row['city'] : '') . ($row['district'] ? ', ' . $row['district'] : '');
        echo '
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <a class="close" href="patient.php">&times;</a>
                    <div style="padding:20px;">
                        <h2>Patient Details</h2>
                        <table width="100%">
                            <tr><td><strong>Name:</strong></td><td>' . htmlspecialchars($full_name) . '</td></tr>
                            <tr><td><strong>Patient #:</strong></td><td>' . htmlspecialchars($row['patient_number']) . '</td></tr>
                            <tr><td><strong>Email:</strong></td><td>' . htmlspecialchars($row['email']) . '</td></tr>
                            <tr><td><strong>Phone:</strong></td><td>' . htmlspecialchars($row['phone'] ?? 'N/A') . '</td></tr>
                            <tr><td><strong>Gender:</strong></td><td>' . htmlspecialchars($row['gender'] ?? 'N/A') . '</td></tr>
                            <tr><td><strong>DOB:</strong></td><td>' . htmlspecialchars($row['date_of_birth'] ?? 'N/A') . '</td></tr>
                            <tr><td><strong>Address:</strong></td><td>' . htmlspecialchars($address) . '</td></tr>
                        </table>
                        <br>
                        <a href="patient.php"><button class="btn btn-primary" style="padding:10px 30px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">OK</button></a>
                    </div>
                </center>
            </div>
        </div>';
    }
}

include('includes/footer.php'); 
?>
<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'Search Records';
$search_term = '';
$results = null;
$count = 0;

// Include header
include('includes/header.php');

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = $database->real_escape_string($_GET['search']);
    
    $results = $database->query("
        SELECT p.*, u.first_name, u.last_name, u.email, u.phone
        FROM patients p
        JOIN users u ON p.user_id = u.id
        WHERE u.first_name LIKE '%$search_term%' 
        OR u.last_name LIKE '%$search_term%' 
        OR CONCAT(u.first_name, ' ', u.last_name) LIKE '%$search_term%'
        OR u.email LIKE '%$search_term%'
        OR p.patient_number LIKE '%$search_term%'
        OR p.address LIKE '%$search_term%'
        ORDER BY p.created_at DESC
    ");
    
    if ($results) {
        $count = $results->num_rows;
    }
}
?>

<div class="page-header">
    <h1>🔍 Search Records</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo date('Y-m-d'); ?></span>
    </div>
</div>

<!-- Search Form -->
<div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search by name, email, patient number..." value="<?php echo htmlspecialchars($search_term); ?>" style="flex:1; min-width:250px; padding:12px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px;">
        <button type="submit" style="padding:12px 30px; background:#4a90d9; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">🔍 Search</button>
        <?php if ($search_term): ?>
            <a href="search.php" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block;">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Results -->
<?php if ($search_term): ?>
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:20px;">
        <h3 style="margin:0 0 15px 0; color:#1a3a5c;">Results (<?php echo $count; ?> found)</h3>
        
        <?php if ($results && $results->num_rows > 0): ?>
            <div class="abc scroll" style="max-height:500px;">
                <table width="100%" class="sub-table" border="0">
                    <thead>
                        <tr>
                            <th class="table-headin">Patient #</th>
                            <th class="table-headin">Name</th>
                            <th class="table-headin">Email</th>
                            <th class="table-headin">Phone</th>
                            <th class="table-headin">Registered</th>
                            <th class="table-headin">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $results->fetch_assoc()): 
                            $full_name = $row['first_name'] . ' ' . $row['last_name'];
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['patient_number']); ?></td>
                                <td><?php echo htmlspecialchars($full_name); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><?php echo $row['phone'] ?? 'N/A'; ?></td>
                                <td style="font-size:12px;"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap;">
                                        <a href="verify-patient.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                            <button class="btn btn-primary" style="padding:5px 12px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">✅ Verify</button>
                                        </a>
                                        <a href="upload-reports.php?id=<?php echo $row['id']; ?>" class="non-style-link">
                                            <button class="btn btn-success" style="padding:5px 12px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">📤 Upload</button>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align:center; padding:40px; color:#6c7a8a;">
                <p style="font-size:18px;">No results found for "<?php echo htmlspecialchars($search_term); ?>"</p>
            </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:40px; text-align:center;">
        <div style="font-size:50px; margin-bottom:15px;">🔍</div>
        <h3 style="color:#6c7a8a;">Enter a search term above to find patient records</h3>
        <p style="color:#6c7a8a;">Search by name, email, or patient number</p>
    </div>
<?php endif; ?>

<?php include('includes/footer.php'); ?>
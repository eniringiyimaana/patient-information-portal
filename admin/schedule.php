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

$page_title = 'Schedule';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Handle filter
if ($_POST && isset($_POST["filter"])) {
    $where = array();
    if (!empty($_POST["sheduledate"])) {
        $sheduledate = $database->real_escape_string($_POST["sheduledate"]);
        $where[] = "s.scheduledate = '$sheduledate'";
    }
    if (!empty($_POST["docid"])) {
        $docid = intval($_POST["docid"]);
        $where[] = "d.id = $docid";
    }
    $where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    $sqlmain = "SELECT s.*, u.first_name, u.last_name 
                FROM schedules s 
                JOIN doctors d ON s.doctor_id = d.id 
                JOIN users u ON d.user_id = u.id 
                $where_clause
                ORDER BY s.scheduledate DESC";
} else {
    $sqlmain = "SELECT s.*, u.first_name, u.last_name 
                FROM schedules s 
                JOIN doctors d ON s.doctor_id = d.id 
                JOIN users u ON d.user_id = u.id 
                ORDER BY s.scheduledate DESC";
}

$result = $database->query($sqlmain);
$count_query = $database->query("SELECT COUNT(*) as total FROM schedules");
$total_schedules = $count_query ? $count_query->fetch_assoc()['total'] : 0;

// Get doctors for filter dropdown
$doctors = $database->query("
    SELECT d.id, u.first_name, u.last_name 
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    ORDER BY u.first_name ASC
");
?>

<div class="page-header">
    <h1>📅 Schedule Manager</h1>
    <div class="header-actions">
        <button onclick="openAddSessionForm()" class="btn btn-success" style="padding:10px 25px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer;">➕ Add Session</button>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_schedules; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Sessions</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM schedules WHERE scheduledate >= CURDATE()")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Upcoming</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;">
            <?php echo $database->query("SELECT COUNT(*) as count FROM schedules WHERE scheduledate < CURDATE()")->fetch_assoc()['count']; ?>
        </div>
        <div style="font-size:13px; color:#6c7a8a;">Past</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="post" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <label style="font-weight:600;">Date:</label>
        <input type="date" name="sheduledate" class="input-text" style="padding:8px 12px; border:1px solid #ddd; border-radius:5px;">
        <label style="font-weight:600;">Doctor:</label>
        <select name="docid" class="box" style="padding:8px 12px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Doctors</option>
            <?php while ($d = $doctors->fetch_assoc()): ?>
                <option value="<?php echo $d['id']; ?>"><?php echo $d['first_name'] . ' ' . $d['last_name']; ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" name="filter" class="btn" style="padding:8px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="schedule.php" class="btn" style="padding:8px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin">Title</th>
                <th class="table-headin">Doctor</th>
                <th class="table-headin">Date & Time</th>
                <th class="table-headin">Capacity</th>
                <th class="table-headin">Booked</th>
                <th class="table-headin">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $full_name = $row['first_name'] . ' ' . $row['last_name'];
                    $booked = $database->query("SELECT COUNT(*) as count FROM appointments WHERE schedule_id = " . $row['scheduleid'])->fetch_assoc()['count'];
                ?>
                    <tr>
                        <td><?php echo substr($row['title'], 0, 30); ?></td>
                        <td><?php echo substr($full_name, 0, 20); ?></td>
                        <td style="text-align:center;"><?php echo substr($row['scheduledate'], 0, 10) . ' ' . substr($row['scheduletime'], 0, 5); ?></td>
                        <td style="text-align:center;"><?php echo $row['capacity'] ?? 0; ?></td>
                        <td style="text-align:center;"><?php echo $booked; ?></td>
                        <td>
                            <div style="display:flex; gap:5px; justify-content:center;">
                                <a href="?action=view&id=<?php echo $row['scheduleid']; ?>" class="non-style-link">
                                    <button class="btn btn-info" style="padding:5px 12px; background:#17a2b8; color:white; border:none; border-radius:5px; cursor:pointer;">👁️ View</button>
                                </a>
                                <a href="?action=drop&id=<?php echo $row['scheduleid']; ?>&name=<?php echo urlencode($row['title']); ?>" class="non-style-link" onclick="return confirm('Delete this session?')">
                                    <button class="btn btn-danger" style="padding:5px 12px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">🗑️</button>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:40px; color:#6c7a8a;">No sessions found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ============================================ -->
<!-- ADD SESSION POPUP FORM -->
<!-- ============================================ -->
<div id="addSessionPopup" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; overflow-y:auto; padding:50px 20px;">
    <div style="max-width:500px; margin:0 auto; background:white; border-radius:12px; padding:30px; position:relative; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
        <button onclick="closeAddSessionForm()" style="position:absolute; top:15px; right:20px; background:transparent; border:none; font-size:28px; cursor:pointer; color:#999;">&times;</button>
        <h2 style="margin:0 0 20px 0; color:#1a3a5c;">Add New Session</h2>
        
        <form action="add-session.php" method="POST">
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Session Title *</label>
                <input type="text" name="title" class="input-text" placeholder="Name of this Session" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Select Doctor *</label>
                <select name="docid" class="box" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
                    <option value="">Choose Doctor</option>
                    <?php 
                    $doc_list = $database->query("SELECT d.id, u.first_name, u.last_name FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.first_name ASC");
                    while ($d = $doc_list->fetch_assoc()): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Capacity *</label>
                <input type="number" name="nop" class="input-text" placeholder="Number of Patients" min="1" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Session Date *</label>
                <input type="date" name="date" class="input-text" min="<?php echo date('Y-m-d'); ?>" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="margin-bottom:20px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Session Time *</label>
                <input type="time" name="time" class="input-text" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
            </div>
            
            <div style="display:flex; gap:15px;">
                <button type="submit" name="shedulesubmit" class="btn btn-success" style="padding:12px 30px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Place Session</button>
                <button type="reset" class="btn btn-secondary" style="padding:12px 30px; background:#6c7a8a; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Reset</button>
                <button type="button" onclick="closeAddSessionForm()" class="btn btn-danger" style="padding:12px 30px; background:#dc3545; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- JavaScript -->
<script>
function openAddSessionForm() {
    document.getElementById('addSessionPopup').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeAddSessionForm() {
    document.getElementById('addSessionPopup').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close popup when clicking outside
document.getElementById('addSessionPopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddSessionForm();
    }
});
</script>

<?php 
// Handle actions
if ($_GET) {
    $id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
    $action = isset($_GET["action"]) ? $_GET["action"] : '';
    
    if ($action == 'view') {
        $sqlmain = "SELECT s.*, u.first_name, u.last_name 
                    FROM schedules s 
                    JOIN doctors d ON s.doctor_id = d.id 
                    JOIN users u ON d.user_id = u.id 
                    WHERE s.scheduleid = $id";
        $result = $database->query($sqlmain);
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $docname = $row['first_name'] . ' ' . $row['last_name'];
            $booked = $database->query("SELECT COUNT(*) as count FROM appointments WHERE schedule_id = $id")->fetch_assoc()['count'];
            
            echo '
            <div id="popup1" class="overlay">
                <div class="popup" style="width:70%;">
                    <center>
                        <a class="close" href="schedule.php">&times;</a>
                        <div style="padding:20px;">
                            <h2>Session Details</h2>
                            <table width="100%">
                                <tr><td><strong>Title:</strong></td><td>' . htmlspecialchars($row['title']) . '</td></tr>
                                <tr><td><strong>Doctor:</strong></td><td>' . htmlspecialchars($docname) . '</td></tr>
                                <tr><td><strong>Date:</strong></td><td>' . htmlspecialchars($row['scheduledate']) . '</td></tr>
                                <tr><td><strong>Time:</strong></td><td>' . htmlspecialchars($row['scheduletime']) . '</td></tr>
                                <tr><td><strong>Capacity:</strong></td><td>' . ($row['capacity'] ?? 0) . '</td></tr>
                                <tr><td><strong>Booked:</strong></td><td>' . $booked . '</td></tr>
                            </table>
                            <br>
                            <a href="schedule.php"><button class="btn btn-primary" style="padding:10px 30px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">OK</button></a>
                        </div>
                    </center>
                </div>
            </div>';
        }
    } elseif ($action == 'drop') {
        $nameget = isset($_GET["name"]) ? $_GET["name"] : '';
        echo '
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>Are you sure?</h2>
                    <a class="close" href="schedule.php">&times;</a>
                    <div class="content">Delete session: <b>' . htmlspecialchars($nameget) . '</b></div>
                    <div style="display:flex; justify-content:center; gap:15px; margin-top:20px;">
                        <a href="delete-session.php?id=' . $id . '" class="non-style-link">
                            <button class="btn btn-danger" style="padding:10px 25px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer;">Yes</button>
                        </a>
                        <a href="schedule.php" class="non-style-link">
                            <button class="btn btn-secondary" style="padding:10px 25px; background:#6c7a8a; color:white; border:none; border-radius:5px; cursor:pointer;">No</button>
                        </a>
                    </div>
                </center>
            </div>
        </div>';
    } elseif ($action == 'session-added') {
        $titleget = isset($_GET["title"]) ? $_GET["title"] : '';
        echo '
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>✅ Session Added!</h2>
                    <a class="close" href="schedule.php">&times;</a>
                    <div class="content">' . htmlspecialchars($titleget) . ' was scheduled successfully.</div>
                    <div style="display:flex; justify-content:center; margin-top:20px;">
                        <a href="schedule.php" class="non-style-link">
                            <button class="btn btn-primary" style="padding:10px 30px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">OK</button>
                        </a>
                    </div>
                </center>
            </div>
        </div>';
    }
}

include('includes/footer.php'); 
?>
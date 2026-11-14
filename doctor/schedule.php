<?php
session_start();

// Check if logged in as doctor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header('Location: ../login.php');
    exit;
}

// Import database
include("../connection.php");

$page_title = 'My Schedule';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

$doctor_id = $_SESSION['doctor_id'];

// Handle delete schedule
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = intval($_GET['delete']);
    $database->query("DELETE FROM schedules WHERE scheduleid = $id AND doctor_id = $doctor_id");
    header("location: schedule.php");
    exit;
}

// Get schedules
$schedules = $database->query("
    SELECT s.*, 
           (SELECT COUNT(*) FROM appointments WHERE schedule_id = s.scheduleid) as booked
    FROM schedules s
    WHERE s.doctor_id = $doctor_id
    ORDER BY s.scheduledate DESC, s.scheduletime DESC
");

$total = $schedules ? $schedules->num_rows : 0;
$upcoming = $database->query("SELECT COUNT(*) as count FROM schedules WHERE doctor_id = $doctor_id AND scheduledate >= CURDATE()")->fetch_assoc()['count'];
$past = $database->query("SELECT COUNT(*) as count FROM schedules WHERE doctor_id = $doctor_id AND scheduledate < CURDATE()")->fetch_assoc()['count'];
?>

<div class="page-header">
    <h1>📋 My Schedule</h1>
    <div class="header-actions">
        <button onclick="openAddScheduleForm()" class="btn btn-success">➕ Add Session</button>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Sessions</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $upcoming; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Upcoming</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #6c7a8a;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $past; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Past</div>
    </div>
</div>

<!-- Schedules List -->
<div class="abc scroll">
    <?php if ($schedules && $schedules->num_rows > 0): ?>
        <?php while ($s = $schedules->fetch_assoc()): 
            $is_upcoming = $s['scheduledate'] >= $today;
            $available = $s['capacity'] - $s['booked'];
        ?>
            <div style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05); padding:15px 20px; margin-bottom:12px; border-left:4px solid <?php echo $is_upcoming ? ($available > 0 ? '#28a745' : '#ffc107') : '#6c7a8a'; ?>;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:600; font-size:16px; color:#1a3a5c;">
                            <?php echo htmlspecialchars($s['title']); ?>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            📅 <?php echo date('M d, Y', strtotime($s['scheduledate'])); ?>
                            at <?php echo substr($s['scheduletime'], 0, 5); ?>
                        </div>
                        <div style="font-size:13px; color:#6c7a8a; margin-top:5px;">
                            📊 <?php echo $s['booked']; ?> / <?php echo $s['capacity']; ?> booked
                            <?php if ($available > 0): ?>
                                <span style="color:#28a745;">(<?php echo $available; ?> slots available)</span>
                            <?php else: ?>
                                <span style="color:#dc3545;">(Fully booked)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                        <?php if ($is_upcoming): ?>
                            <a href="?delete=<?php echo $s['scheduleid']; ?>" class="non-style-link" onclick="return confirm('Delete this session?')">
                                <button class="btn btn-danger" style="padding:5px 15px; background:#dc3545; color:white; border:none; border-radius:5px; cursor:pointer; font-size:12px;">🗑️ Delete</button>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align:center; padding:50px 0; color:#6c7a8a;">
            <p>No schedule found.</p>
            <button onclick="openAddScheduleForm()" style="padding:10px 25px; background:#28a745; color:white; border:none; border-radius:5px; cursor:pointer;">Add your first session</button>
        </div>
    <?php endif; ?>
</div>

<!-- ============================================ -->
<!-- ADD SCHEDULE POPUP FORM -->
<!-- ============================================ -->
<div id="addSchedulePopup" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; overflow-y:auto; padding:50px 20px;">
    <div style="max-width:500px; margin:0 auto; background:white; border-radius:12px; padding:30px; position:relative; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
        <button onclick="closeAddScheduleForm()" style="position:absolute; top:15px; right:20px; background:transparent; border:none; font-size:28px; cursor:pointer; color:#999;">&times;</button>
        <h2 style="margin:0 0 20px 0; color:#1a3a5c;">Add New Session</h2>
        
        <form action="../admin/add-session.php" method="POST">
            <input type="hidden" name="docid" value="<?php echo $doctor_id; ?>">
            
            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; color:#333; margin-bottom:5px; font-size:14px;">Session Title *</label>
                <input type="text" name="title" class="input-text" placeholder="Name of this Session" required style="width:100%; padding:10px 15px; border:1px solid #ddd; border-radius:8px; font-size:14px; box-sizing:border-box;">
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
                <button type="button" onclick="closeAddScheduleForm()" class="btn btn-danger" style="padding:12px 30px; background:#dc3545; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddScheduleForm() {
    document.getElementById('addSchedulePopup').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeAddScheduleForm() {
    document.getElementById('addSchedulePopup').style.display = 'none';
    document.body.style.overflow = 'auto';
}

document.getElementById('addSchedulePopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddScheduleForm();
    }
});
</script>

<?php include('includes/footer.php'); ?>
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

$page_title = 'Audit Logs';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Handle clear logs
if (isset($_GET['clear']) && $_GET['clear'] == 1) {
    $database->query("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    header("location: audit-logs.php?cleared=1");
    exit;
}

// Get statistics
$total_logs = $database->query("SELECT COUNT(*) as count FROM audit_logs")->fetch_assoc()['count'];
$today_logs = $database->query("SELECT COUNT(*) as count FROM audit_logs WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];
$login_logs = $database->query("SELECT COUNT(*) as count FROM audit_logs WHERE action = 'Login'")->fetch_assoc()['count'];

// Build query with filters
$where = array();
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(a.action LIKE '%$search%' OR a.table_name LIKE '%$search%' OR u.email LIKE '%$search%' OR u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR a.ip_address LIKE '%$search%')";
}
if (isset($_GET['action']) && !empty($_GET['action'])) {
    $action = $database->real_escape_string($_GET['action']);
    $where[] = "a.action = '$action'";
}
if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $date_from = $database->real_escape_string($_GET['date_from']);
    $where[] = "DATE(a.created_at) >= '$date_from'";
}
if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
    $date_to = $database->real_escape_string($_GET['date_to']);
    $where[] = "DATE(a.created_at) <= '$date_to'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get logs with user info
$sql = "SELECT a.*, u.first_name, u.last_name, u.email 
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.id
        $where_clause
        ORDER BY a.created_at DESC
        LIMIT 500";
$result = $database->query($sql);

// Get distinct actions for filter
$actions = $database->query("SELECT DISTINCT action FROM audit_logs ORDER BY action");

$cleared = isset($_GET['cleared']) ? true : false;
?>

<div class="page-header">
    <h1>📋 Audit Logs</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<?php if ($cleared): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Old logs cleared successfully!
    </div>
<?php endif; ?>

<!-- Statistics -->
<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:15px; margin-bottom:20px;">
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #4a90d9;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $total_logs; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Total Activities</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #28a745;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $today_logs; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Today</div>
    </div>
    <div style="background:white; padding:15px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); text-align:center; border-left:4px solid #ffc107;">
        <div style="font-size:24px; font-weight:700; color:#1a3a5c;"><?php echo $login_logs; ?></div>
        <div style="font-size:13px; color:#6c7a8a;">Login Events</div>
    </div>
</div>

<!-- Filter -->
<div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:20px;">
    <form action="" method="get" style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="search" placeholder="Search user, action, IP..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="flex:1; min-width:150px; padding:10px; border:1px solid #ddd; border-radius:5px;">
        <select name="action" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
            <option value="">All Actions</option>
            <?php if ($actions): ?>
                <?php while ($act = $actions->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($act['action']); ?>" <?php echo (isset($_GET['action']) && $_GET['action'] == $act['action']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($act['action']); ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>
        <input type="date" name="date_from" placeholder="From" value="<?php echo isset($_GET['date_from']) ? htmlspecialchars($_GET['date_from']) : ''; ?>" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
        <input type="date" name="date_to" placeholder="To" value="<?php echo isset($_GET['date_to']) ? htmlspecialchars($_GET['date_to']) : ''; ?>" style="padding:10px; border:1px solid #ddd; border-radius:5px;">
        <button type="submit" class="btn" style="padding:10px 20px; background:#4a90d9; color:white; border:none; border-radius:5px; cursor:pointer;">🔍 Filter</button>
        <a href="audit-logs.php" class="btn" style="padding:10px 20px; background:#6c7a8a; color:white; text-decoration:none; border-radius:5px;">Clear</a>
    </form>
</div>

<!-- Logs Table -->
<div class="abc scroll">
    <table width="100%" class="sub-table scrolldown" border="0">
        <thead>
            <tr>
                <th class="table-headin" style="width:160px;">Date & Time</th>
                <th class="table-headin">User</th>
                <th class="table-headin">Action</th>
                <th class="table-headin">Table</th>
                <th class="table-headin">IP Address</th>
                <th class="table-headin">Details</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $user_name = $row['first_name'] ? $row['first_name'] . ' ' . $row['last_name'] : ($row['email'] ?? 'System');
                    $action_class = strtolower($row['action']);
                    $badge_colors = [
                        'login' => 'background:#d4edda; color:#155724;',
                        'logout' => 'background:#e2e3e5; color:#383d41;',
                        'insert' => 'background:#cce5ff; color:#004085;',
                        'update' => 'background:#fff3cd; color:#856404;',
                        'delete' => 'background:#f8d7da; color:#721c24;',
                        'system' => 'background:#d1ecf1; color:#0c5460;'
                    ];
                    $badge_style = $badge_colors[$action_class] ?? 'background:#f8f9fa; color:#495057;';
                ?>
                    <tr>
                        <td style="font-size:12px;"><?php echo date('Y-m-d H:i:s', strtotime($row['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($user_name); ?></td>
                        <td>
                            <span style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:12px; font-weight:600; <?php echo $badge_style; ?>">
                                <?php echo htmlspecialchars($row['action']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($row['table_name'] ?? '-'); ?></td>
                        <td style="font-size:12px;"><?php echo htmlspecialchars($row['ip_address'] ?? '-'); ?></td>
                        <td style="font-size:12px; color:#6c7a8a; max-width:200px; word-wrap:break-word;">
                            <?php 
                            if ($row['details']) {
                                $details = json_decode($row['details'], true);
                                if ($details && is_array($details)) {
                                    $display = array();
                                    foreach ($details as $key => $value) {
                                        $display[] = $key . ': ' . $value;
                                    }
                                    echo htmlspecialchars(implode(', ', array_slice($display, 0, 3)));
                                    if (count($display) > 3) echo ' ...';
                                } else {
                                    echo htmlspecialchars(substr($row['details'], 0, 50));
                                }
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:40px; color:#6c7a8a;">No audit logs found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($result && $result->num_rows > 0): ?>
    <div style="text-align:center; padding:10px 0;">
        <p style="font-size:13px; color:#6c7a8a;">Showing <?php echo $result->num_rows; ?> records (last 500)</p>
    </div>
<?php endif; ?>

<div style="margin-top:20px; text-align:center;">
    <a href="audit-logs.php?clear=1" class="btn btn-danger" style="padding:10px 25px; background:#dc3545; color:white; text-decoration:none; border-radius:5px; display:inline-block;" onclick="return confirm('Delete all audit logs older than 30 days?')">
        🗑️ Clear Old Logs (30+ days)
    </a>
</div>

<?php include('includes/footer.php'); ?>
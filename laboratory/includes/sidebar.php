<?php
// laboratory/includes/sidebar.php - Reusable Lab Technician Sidebar

// Get notification counts
$unread_notifications = 0;
$unread_messages = 0;
$pending_tests = 0;
$total_tests = 0;

if (isset($database) && isset($_SESSION['user_id'])) {
    // Unread notifications
    $notif_result = $database->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = " . $_SESSION['user_id'] . " AND is_read = 0");
    if ($notif_result) {
        $unread_notifications = $notif_result->fetch_assoc()['count'];
    }
    
    // Unread messages
    $msg_result = $database->query("SELECT COUNT(*) as count FROM messages WHERE receiver_id = " . $_SESSION['user_id'] . " AND is_read = 0");
    if ($msg_result) {
        $unread_messages = $msg_result->fetch_assoc()['count'];
    }
    
    // Pending tests
    $pending_result = $database->query("SELECT COUNT(*) as count FROM laboratory_results WHERE status = 'Pending'");
    if ($pending_result) {
        $pending_tests = $pending_result->fetch_assoc()['count'];
    }
    
    // Total tests
    $total_result = $database->query("SELECT COUNT(*) as count FROM laboratory_results");
    if ($total_result) {
        $total_tests = $total_result->fetch_assoc()['count'];
    }
}

// Get current page
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
.sidebar-menu {
    width: 100%;
    border-collapse: collapse;
}
.sidebar-menu .profile-container {
    width: 100%;
    padding: 15px 10px;
    text-align: center;
}
.sidebar-menu .profile-container img {
    border-radius: 50%;
    width: 70px;
    height: 70px;
    object-fit: cover;
}
.sidebar-menu .profile-title {
    font-size: 16px;
    font-weight: 600;
    color: #1a3a5c;
    margin: 5px 0 0 0;
}
.sidebar-menu .profile-subtitle {
    font-size: 12px;
    color: #6c7a8a;
    margin: 0;
}
.sidebar-menu .menu-row td {
    padding: 8px 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
}
.sidebar-menu .menu-row td:hover {
    background: #f0f4f8;
}
.sidebar-menu .menu-row td.active {
    background: #6f42c1;
}
.sidebar-menu .menu-row td.active a {
    color: white !important;
}
.sidebar-menu .menu-row td.active .menu-text {
    color: white !important;
}
.sidebar-menu .menu-row td.active:hover {
    background: #5a32a3;
}
.sidebar-menu .menu-row a {
    display: block;
    text-decoration: none;
    color: #333;
    font-size: 14px;
    padding: 4px 0;
}
.sidebar-menu .menu-text {
    color: #333;
    font-weight: 500;
    margin: 0;
}
.sidebar-menu .badge {
    background: #dc3545;
    color: white;
    border-radius: 50%;
    padding: 1px 8px;
    font-size: 11px;
    font-weight: 600;
    margin-left: 5px;
}
.sidebar-menu .badge-orange {
    background: #fd7e14;
    color: white;
    border-radius: 50%;
    padding: 1px 8px;
    font-size: 11px;
    font-weight: 600;
    margin-left: 5px;
}
.sidebar-menu .logout-btn {
    width: 100%;
    padding: 8px;
    background: #dc3545;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
}
.sidebar-menu .logout-btn:hover {
    background: #c82333;
}
.sidebar-divider {
    border: none;
    border-top: 1px solid #e9ecef;
    margin: 8px 15px;
}
.menu-icon {
    margin-right: 10px;
    font-size: 16px;
}
</style>

<table class="menu-container sidebar-menu" border="0">
    <tr>
        <td style="padding:10px;" colspan="2">
            <table border="0" class="profile-container">
                <tr>
                    <td>
                        <img src="../img/user.png" alt="Profile">
                    </td>
                </tr>
                <tr>
                    <td>
                        <p class="profile-title"><?php echo substr($_SESSION['first_name'] ?? 'Lab', 0, 15) . ' ' . substr($_SESSION['last_name'] ?? 'Tech', 0, 10); ?></p>
                        <p class="profile-subtitle"><?php echo substr($_SESSION['email'] ?? 'lab@email.com', 0, 22); ?></p>
                    </td>
                </tr>
                <tr>
                    <td>
                        <a href="../logout.php"><input type="button" value="🚪 Log out" class="logout-btn"></a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    
    <tr><td colspan="2"><hr class="sidebar-divider"></td></tr>
    
    <!-- Dashboard -->
    <tr class="menu-row">
        <td class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
            <a href="index.php">
                <span class="menu-icon">📊</span>
                <span class="menu-text">Dashboard</span>
            </a>
        </td>
    </tr>
    
    <!-- Results -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['results.php', 'upload-results.php', 'view-result.php', 'edit-result.php']) ? 'active' : ''; ?>">
            <a href="results.php">
                <span class="menu-icon">🔬</span>
                <span class="menu-text">Results</span>
                <?php if ($pending_tests > 0): ?>
                    <span class="badge-orange"><?php echo $pending_tests; ?></span>
                <?php endif; ?>
            </a>
        </td>
    </tr>
    
    <!-- Upload Results -->
    <tr class="menu-row">
        <td class="<?php echo ($current_page == 'upload-results.php') ? 'active' : ''; ?>">
            <a href="upload-results.php">
                <span class="menu-icon">📤</span>
                <span class="menu-text">Upload Results</span>
            </a>
        </td>
    </tr>
    
    <tr><td colspan="2"><hr class="sidebar-divider"></td></tr>
    
    <!-- Messages -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['messages.php', 'send-message.php', 'view-message.php']) ? 'active' : ''; ?>">
            <a href="messages.php">
                <span class="menu-icon">💬</span>
                <span class="menu-text">Messages</span>
                <?php if ($unread_messages > 0): ?>
                    <span class="badge"><?php echo $unread_messages; ?></span>
                <?php endif; ?>
            </a>
        </td>
    </tr>
    
    <!-- Notifications -->
    <tr class="menu-row">
        <td class="<?php echo ($current_page == 'notifications.php') ? 'active' : ''; ?>">
            <a href="notifications.php">
                <span class="menu-icon">🔔</span>
                <span class="menu-text">Notifications</span>
                <?php if ($unread_notifications > 0): ?>
                    <span class="badge"><?php echo $unread_notifications; ?></span>
                <?php endif; ?>
            </a>
        </td>
    </tr>
    
    <tr><td colspan="2"><hr class="sidebar-divider"></td></tr>
    
    <!-- Settings -->
    <tr class="menu-row">
        <td class="<?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
            <a href="settings.php">
                <span class="menu-icon">⚙️</span>
                <span class="menu-text">Settings</span>
            </a>
        </td>
    </tr>
</table>
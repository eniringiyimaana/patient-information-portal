<?php
// admin/includes/sidebar.php - Reusable Admin Sidebar

// Get notification counts for badges
$unread_notifications = 0;
$unread_messages = 0;

if (isset($database)) {
    $notif_result = $database->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
    if ($notif_result) {
        $unread_notifications = $notif_result->fetch_assoc()['count'];
    }
    
    $msg_result = $database->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0");
    if ($msg_result) {
        $unread_messages = $msg_result->fetch_assoc()['count'];
    }
}

// Get current page to highlight active menu item
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
/* Sidebar Styles */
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
    background: #4a90d9;
}
.sidebar-menu .menu-row td.active a {
    color: white !important;
}
.sidebar-menu .menu-row td.active .menu-text {
    color: white !important;
}
.sidebar-menu .menu-row td.active:hover {
    background: #357abd;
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
                        <p class="profile-title"><?php echo substr($_SESSION['username'] ?? 'Administrator', 0, 15); ?></p>
                        <p class="profile-subtitle"><?php echo substr($_SESSION['email'] ?? 'admin@edoc.com', 0, 22); ?></p>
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
        <td class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="index.php">
                <span class="menu-icon">📊</span>
                <span class="menu-text">Dashboard</span>
            </a>
        </td>
    </tr>
    
    <!-- Doctors -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['doctors.php', 'add-new.php', 'edit-doc.php', 'delete-doctor.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="doctors.php">
                <span class="menu-icon">👨‍⚕️</span>
                <span class="menu-text">Doctors</span>
            </a>
        </td>
    </tr>
    
    <!-- Schedule -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['schedule.php', 'add-session.php', 'delete-session.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="schedule.php">
                <span class="menu-icon">📅</span>
                <span class="menu-text">Schedule</span>
            </a>
        </td>
    </tr>
    
    <!-- Appointments -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['appointment.php', 'delete-appointment.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="appointment.php">
                <span class="menu-icon">📋</span>
                <span class="menu-text">Appointments</span>
            </a>
        </td>
    </tr>
    
    <!-- Patients -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['patient.php', 'view-patient.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="patient.php">
                <span class="menu-icon">👤</span>
                <span class="menu-text">Patients</span>
            </a>
        </td>
    </tr>
    
    <tr><td colspan="2"><hr class="sidebar-divider"></td></tr>
    
    <!-- Lab Results -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['lab-results.php', 'upload-lab-result.php', 'lab-result-details.php', 'edit-lab-result.php', 'delete-lab-result.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="lab-results.php">
                <span class="menu-icon">🔬</span>
                <span class="menu-text">Lab Results</span>
            </a>
        </td>
    </tr>
    
    <!-- Prescriptions -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['prescriptions.php', 'add-prescription.php', 'view-prescription.php', 'edit-prescription.php', 'delete-prescription.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="prescriptions.php">
                <span class="menu-icon">💊</span>
                <span class="menu-text">Prescriptions</span>
            </a>
        </td>
    </tr>
    
    <!-- Health Resources -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['health-resources.php', 'add-resource.php', 'edit-resource.php', 'delete-resource.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="health-resources.php">
                <span class="menu-icon">📚</span>
                <span class="menu-text">Resources</span>
            </a>
        </td>
    </tr>
    
    <tr><td colspan="2"><hr class="sidebar-divider"></td></tr>
    
    <!-- Users -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['users.php', 'edit-user.php', 'delete-user.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="users.php">
                <span class="menu-icon">👥</span>
                <span class="menu-text">Users</span>
            </a>
        </td>
    </tr>
    
    <!-- Messages -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['messages.php', 'send-message.php', 'view-message.php', 'message-action.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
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
        <td class="<?php echo in_array($current_page, ['notifications.php', 'send-notification.php', 'notification-action.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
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
    
    <!-- Audit Logs -->
    <tr class="menu-row">
        <td class="<?php echo ($current_page == 'audit-logs.php') ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="audit-logs.php">
                <span class="menu-icon">📋</span>
                <span class="menu-text">Audit Logs</span>
            </a>
        </td>
    </tr>
    
    <!-- Reports -->
    <tr class="menu-row">
        <td class="<?php echo in_array($current_page, ['reports.php', 'export-report.php']) ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="reports.php">
                <span class="menu-icon">📊</span>
                <span class="menu-text">Reports</span>
            </a>
        </td>
    </tr>
    
    <!-- Settings -->
    <tr class="menu-row">
        <td class="<?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>" style="padding:8px 15px;">
            <a href="settings.php">
                <span class="menu-icon">⚙️</span>
                <span class="menu-text">Settings</span>
            </a>
        </td>
    </tr>
</table>
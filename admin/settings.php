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

$page_title = 'System Settings';
$today = date('Y-m-d');

// Include header
include('includes/header.php');

// Create settings table if it doesn't exist
$database->query("
    CREATE TABLE IF NOT EXISTS system_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        setting_group VARCHAR(50),
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )
");

// Insert default settings if empty
$check = $database->query("SELECT COUNT(*) as count FROM system_settings");
if ($check && $check->fetch_assoc()['count'] == 0) {
    $default_settings = [
        ['site_name', 'Kiruddu Patient Information Portal', 'general', 'Name of the system'],
        ['site_tagline', 'Enhancing Healthcare Access', 'general', 'Tagline for the system'],
        ['hospital_name', 'Kiruddu National Referral Hospital', 'general', 'Name of the hospital'],
        ['hospital_address', 'Kiruddu, Buziga Hill, Makindye Division, Kampala, Uganda', 'general', 'Hospital address'],
        ['hospital_phone', '+256 772 123456', 'general', 'Hospital contact phone'],
        ['hospital_email', 'info@kiruddu.hosp.go.ug', 'general', 'Hospital contact email'],
        ['timezone', 'Africa/Kampala', 'general', 'System timezone'],
        ['date_format', 'Y-m-d', 'general', 'Date format'],
        ['appointment_reminder_days', '1', 'appointment', 'Days before appointment to send reminder'],
        ['max_appointments_per_day', '50', 'appointment', 'Maximum appointments per day'],
        ['allow_online_booking', '1', 'appointment', 'Enable online appointment booking'],
        ['require_approval', '0', 'appointment', 'Require admin approval for appointments'],
        ['maintenance_mode', '0', 'system', 'Put system in maintenance mode'],
        ['allow_registration', '1', 'system', 'Allow new user registration'],
        ['session_timeout', '3600', 'system', 'Session timeout in seconds'],
        ['max_login_attempts', '5', 'security', 'Maximum failed login attempts'],
        ['enable_audit_logs', '1', 'security', 'Enable audit logging'],
        ['enable_notifications', '1', 'system', 'Enable system notifications']
    ];
    
    foreach ($default_settings as $setting) {
        $stmt = $database->prepare("INSERT INTO system_settings (setting_key, setting_value, setting_group, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $setting[0], $setting[1], $setting[2], $setting[3]);
        $stmt->execute();
    }
}

// Handle form submission
$success = false;
if ($_POST && isset($_POST['save_settings'])) {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $setting_key = substr($key, 8);
            $setting_value = $database->real_escape_string($value);
            $database->query("UPDATE system_settings SET setting_value = '$setting_value' WHERE setting_key = '$setting_key'");
        }
    }
    $success = true;
}

// Get all settings grouped
$settings = [];
$result = $database->query("SELECT * FROM system_settings ORDER BY setting_group, setting_key");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_group']][] = $row;
}
?>

<div class="page-header">
    <h1>⚙️ System Settings</h1>
    <div class="header-actions">
        <span style="color:#6c7a8a; font-size:14px;">📅 <?php echo $today; ?></span>
    </div>
</div>

<?php if ($success): ?>
    <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
        ✅ Settings saved successfully!
    </div>
<?php endif; ?>

<form action="" method="POST">
    <?php foreach ($settings as $group => $group_settings): ?>
        <div style="background:white; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.08); padding:25px; margin-bottom:25px;">
            <h2 style="margin:0 0 5px 0; color:#1a3a5c; font-size:18px; border-bottom:2px solid #f0f4f8; padding-bottom:10px;">
                <?php 
                $icons = ['general' => '🏥', 'appointment' => '📅', 'system' => '⚙️', 'security' => '🔒'];
                echo $icons[$group] ?? '📋';
                ?>
                <?php echo ucfirst($group); ?>
            </h2>
            <div style="color:#6c7a8a; font-size:13px; margin-bottom:15px;">
                <?php 
                $descriptions = [
                    'general' => 'General system information and branding',
                    'appointment' => 'Appointment scheduling settings',
                    'system' => 'System behavior and features',
                    'security' => 'Security and access control settings'
                ];
                echo $descriptions[$group] ?? 'Settings for this category';
                ?>
            </div>
            
            <?php foreach ($group_settings as $setting): ?>
                <div style="display:flex; align-items:center; padding:12px 0; border-bottom:1px solid #f0f4f8; gap:20px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:180px;">
                        <label for="setting_<?php echo $setting['setting_key']; ?>" style="font-weight:600; color:#333; font-size:14px; display:block;">
                            <?php echo ucwords(str_replace('_', ' ', $setting['setting_key'])); ?>
                        </label>
                        <span style="font-size:12px; color:#6c7a8a; font-weight:400;"><?php echo htmlspecialchars($setting['description'] ?? ''); ?></span>
                    </div>
                    <div style="flex:2; min-width:200px;">
                        <?php 
                        $key = $setting['setting_key'];
                        $value = $setting['setting_value'];
                        
                        if (in_array($key, ['allow_online_booking', 'require_approval', 'maintenance_mode', 'allow_registration', 'enable_audit_logs', 'enable_notifications'])): 
                        ?>
                            <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                                <input type="checkbox" name="setting_<?php echo $key; ?>" value="1" <?php echo $value == '1' ? 'checked' : ''; ?> style="width:20px; height:20px; cursor:pointer;">
                                <span style="font-size:14px; color:#555;"><?php echo $value == '1' ? 'Enabled' : 'Disabled'; ?></span>
                            </label>
                        <?php elseif ($key == 'timezone'): ?>
                            <select name="setting_<?php echo $key; ?>" style="width:100%; padding:8px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                                <option value="Africa/Kampala" <?php echo $value == 'Africa/Kampala' ? 'selected' : ''; ?>>Africa/Kampala</option>
                                <option value="Africa/Nairobi" <?php echo $value == 'Africa/Nairobi' ? 'selected' : ''; ?>>Africa/Nairobi</option>
                                <option value="Africa/Dar_es_Salaam" <?php echo $value == 'Africa/Dar_es_Salaam' ? 'selected' : ''; ?>>Africa/Dar_es_Salaam</option>
                                <option value="UTC" <?php echo $value == 'UTC' ? 'selected' : ''; ?>>UTC</option>
                            </select>
                        <?php elseif ($key == 'date_format'): ?>
                            <select name="setting_<?php echo $key; ?>" style="width:100%; padding:8px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                                <option value="Y-m-d" <?php echo $value == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                                <option value="d-m-Y" <?php echo $value == 'd-m-Y' ? 'selected' : ''; ?>>DD-MM-YYYY</option>
                                <option value="m-d-Y" <?php echo $value == 'm-d-Y' ? 'selected' : ''; ?>>MM-DD-YYYY</option>
                                <option value="d/m/Y" <?php echo $value == 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/YYYY</option>
                            </select>
                        <?php else: ?>
                            <input type="text" name="setting_<?php echo $key; ?>" value="<?php echo htmlspecialchars($value); ?>" style="width:100%; padding:8px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    
    <div style="display:flex; gap:15px; flex-wrap:wrap; margin-top:20px;">
        <button type="submit" name="save_settings" style="padding:12px 40px; background:#28a745; color:white; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">💾 Save Settings</button>
        <button type="reset" style="padding:12px 30px; background:#ffc107; color:#333; border:none; border-radius:8px; font-size:16px; font-weight:600; cursor:pointer;">🔄 Reset Form</button>
    </div>
</form>

<?php include('includes/footer.php'); ?>
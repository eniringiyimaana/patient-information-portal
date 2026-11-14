<?php
// includes/functions.php - Common functions

function logActivity($database, $user_id, $action, $table_name = null, $record_id = null, $details = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Convert details to JSON if array
    if (is_array($details)) {
        $details = json_encode($details);
    }
    
    // FIX: The type string must match the number of parameters
    // There are 7 placeholders: user_id, action, table_name, record_id, ip_address, user_agent, details
    // So we need 7 characters in the type string: i, s, s, i, s, s, s
    $stmt = $database->prepare("
        INSERT INTO audit_logs (user_id, action, table_name, record_id, ip_address, user_agent, details) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ississs", $user_id, $action, $table_name, $record_id, $ip, $user_agent, $details);
    return $stmt->execute();
}

function logLogin($database, $user_id) {
    return logActivity($database, $user_id, 'Login', null, null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
}

function logLogout($database, $user_id) {
    return logActivity($database, $user_id, 'Logout', null, null, ['ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
}

function logInsert($database, $user_id, $table_name, $record_id, $details = null) {
    return logActivity($database, $user_id, 'Insert', $table_name, $record_id, $details);
}

function logUpdate($database, $user_id, $table_name, $record_id, $details = null) {
    return logActivity($database, $user_id, 'Update', $table_name, $record_id, $details);
}

function logDelete($database, $user_id, $table_name, $record_id, $details = null) {
    return logActivity($database, $user_id, 'Delete', $table_name, $record_id, $details);
}
?>
<?php
function logActivity($database, $user_id, $action, $table_name = null, $record_id = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $database->prepare("
        INSERT INTO audit_logs (user_id, action, table_name, record_id, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ississ", $user_id, $action, $table_name, $record_id, $ip, $user_agent);
    return $stmt->execute();
}

function getAuditLogs($database, $limit = 100, $user_id = null) {
    $sql = "SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT $limit";
    return $database->query($sql);
}
?>
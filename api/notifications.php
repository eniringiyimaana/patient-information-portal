<?php
// API endpoint for notifications
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

include('../connection.php');

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

switch($action) {
    case 'get':
        $stmt = $database->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = FALSE ORDER BY created_at DESC LIMIT 20");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $notifications = [];
        while($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $notifications]);
        break;
        
    case 'mark-read':
        $id = $_POST['id'] ?? 0;
        $stmt = $database->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        echo json_encode(['success' => true]);
        break;
        
    case 'mark-all-read':
        $stmt = $database->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        echo json_encode(['success' => true]);
        break;
}
?>
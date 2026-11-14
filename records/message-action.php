<?php
session_start();

// Check if logged in as records officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'records_officer') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($action == 'mark-read' && $id > 0) {
    $database->query("UPDATE messages SET is_read = 1, read_at = NOW() WHERE id = $id AND receiver_id = " . $_SESSION['user_id']);
} elseif ($action == 'delete' && $id > 0) {
    $database->query("DELETE FROM messages WHERE id = $id AND (sender_id = " . $_SESSION['user_id'] . " OR receiver_id = " . $_SESSION['user_id'] . ")");
} elseif ($action == 'mark-all-read') {
    $database->query("UPDATE messages SET is_read = 1, read_at = NOW() WHERE receiver_id = " . $_SESSION['user_id']);
}

header("location: messages.php");
exit;
?>
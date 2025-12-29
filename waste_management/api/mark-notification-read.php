<?php
// FILE: api/mark-notification-read.php
// PURPOSE: Mark a notification as read
// WHAT THIS DOES: Updates is_read flag in database

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_login();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

$user_id = $_SESSION['user_id'];
$notification_id = intval($_POST['notification_id'] ?? 0);

if ($notification_id <= 0) {
    send_json_response(false, 'Invalid notification ID');
}

// Update notification (ensure it belongs to current user)
$query = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $notification_id, $user_id);

if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($conn) > 0) {
    send_json_response(true, 'Notification marked as read');
} else {
    send_json_response(false, 'Notification not found or already read');
}
?>
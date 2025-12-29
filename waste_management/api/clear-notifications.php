<?php
// FILE: api/clear-notifications.php
// PURPOSE: Clear all read notifications
// WHAT THIS DOES: Deletes all read notifications for the user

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

// Delete all read notifications
$query = "DELETE FROM notifications WHERE user_id = ? AND is_read = 1";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);

if (mysqli_stmt_execute($stmt)) {
    $deleted_count = mysqli_affected_rows($conn);
    send_json_response(true, "$deleted_count notification(s) cleared");
} else {
    send_json_response(false, 'Failed to clear notifications');
}
?>
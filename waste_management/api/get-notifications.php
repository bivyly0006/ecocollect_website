<?php
// FILE: api/get-notifications.php
// PURPOSE: Get user's notifications via AJAX
// WHAT THIS DOES: Returns notifications list and unread count

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_login();

$user_id = $_SESSION['user_id'];

// Get unread count
$count_query = "SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0";
$count_stmt = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($count_stmt, "i", $user_id);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt));

// Get recent notifications
$notif_query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
$notif_stmt = mysqli_prepare($conn, $notif_query);
mysqli_stmt_bind_param($notif_stmt, "i", $user_id);
mysqli_stmt_execute($notif_stmt);
$result = mysqli_stmt_get_result($notif_stmt);

$notifications = [];
while ($notif = mysqli_fetch_assoc($result)) {
    $notifications[] = [
        'id' => $notif['id'],
        'title' => $notif['title'],
        'message' => $notif['message'],
        'type' => $notif['type'],
        'link' => $notif['link'],
        'is_read' => (bool)$notif['is_read'],
        'created_at' => $notif['created_at'],
        'time_ago' => time_ago($notif['created_at'])
    ];
}

send_json_response(true, 'Notifications loaded', [
    'unread_count' => $count_result['unread_count'],
    'notifications' => $notifications
]);
?>
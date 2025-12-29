<?php
// FILE: api/toggle-user-status.php
// PURPOSE: Activate or deactivate user accounts
// WHAT THIS DOES: Admin can enable/disable user access

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

$user_id = intval($_POST['user_id'] ?? 0);
$is_active = intval($_POST['is_active'] ?? 0);

// Validation
if ($user_id <= 0) {
    send_json_response(false, 'Invalid user ID');
}

// Cannot deactivate admin accounts
$check_query = "SELECT role FROM users WHERE id = ?";
$check_stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($check_stmt, "i", $user_id);
mysqli_stmt_execute($check_stmt);
$result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($result) === 0) {
    send_json_response(false, 'User not found');
}

$user = mysqli_fetch_assoc($result);

if ($user['role'] === 'admin') {
    send_json_response(false, 'Cannot modify admin accounts');
}

// Update user status
$update_query = "UPDATE users SET is_active = ? WHERE id = ?";
$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "ii", $is_active, $user_id);

if (mysqli_stmt_execute($update_stmt)) {
    $action = $is_active ? 'activated' : 'deactivated';
    send_json_response(true, "User $action successfully");
} else {
    send_json_response(false, 'Failed to update user status');
}
?>
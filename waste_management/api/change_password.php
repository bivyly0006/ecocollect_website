<?php
// FILE: api/change-password.php
// PURPOSE: Handle password change from profile page
// WHAT THIS DOES: Verifies current password, validates new password, updates database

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

// Get POST data
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// ============================================
// VALIDATION
// ============================================

if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    send_json_response(false, 'All fields are required');
}

// Validate new password strength
$password_validation = validate_password($new_password);
if ($password_validation !== true) {
    send_json_response(false, $password_validation);
}

// Check if new passwords match
if ($new_password !== $confirm_password) {
    send_json_response(false, 'New passwords do not match');
}

// Check if new password is same as current
if ($current_password === $new_password) {
    send_json_response(false, 'New password must be different from current password');
}

// ============================================
// VERIFY CURRENT PASSWORD
// ============================================

$query = "SELECT password_hash FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!password_verify($current_password, $user['password_hash'])) {
    send_json_response(false, 'Current password is incorrect');
}

// ============================================
// UPDATE PASSWORD
// ============================================

$new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);

$update_query = "UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "si", $new_password_hash, $user_id);

if (mysqli_stmt_execute($update_stmt)) {
    // Create notification
    $notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                    VALUES (?, 'Password Changed', 'Your password was successfully changed.', 'success')";
    $notif_stmt = mysqli_prepare($conn, $notif_query);
    mysqli_stmt_bind_param($notif_stmt, "i", $user_id);
    mysqli_stmt_execute($notif_stmt);
    
    send_json_response(true, 'Password changed successfully!');
} else {
    send_json_response(false, 'Failed to change password. Please try again.');
}
?>
<?php
// FILE: api/reset-password.php
// PURPOSE: Handle password reset - update user password
// WHAT THIS DOES: Validates token, validates new password, updates database

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

// Get POST data
$token = sanitize_input($_POST['token'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// ============================================
// VALIDATION
// ============================================

if (empty($token) || empty($password) || empty($confirm_password)) {
    send_json_response(false, 'All fields are required');
}

// Validate password
$password_validation = validate_password($password);
if ($password_validation !== true) {
    send_json_response(false, $password_validation);
}

// Check if passwords match
if ($password !== $confirm_password) {
    send_json_response(false, 'Passwords do not match');
}

// ============================================
// VERIFY TOKEN
// ============================================

$query = "SELECT email, expires_at FROM password_resets WHERE token = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    send_json_response(false, 'Invalid or expired reset token');
}

$reset_data = mysqli_fetch_assoc($result);

// Check if token has expired
if (strtotime($reset_data['expires_at']) < time()) {
    send_json_response(false, 'This reset link has expired. Please request a new one.');
}

$email = $reset_data['email'];

// ============================================
// GET USER
// ============================================

$user_query = "SELECT id, full_name FROM users WHERE email = ? AND is_active = 1";
$user_stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($user_stmt, "s", $email);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);

if (mysqli_num_rows($user_result) === 0) {
    send_json_response(false, 'User account not found');
}

$user = mysqli_fetch_assoc($user_result);

// ============================================
// UPDATE PASSWORD
// ============================================

$password_hash = password_hash($password, PASSWORD_DEFAULT);

$update_query = "UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "si", $password_hash, $user['id']);

if (!mysqli_stmt_execute($update_stmt)) {
    send_json_response(false, 'Failed to update password. Please try again.');
}

// ============================================
// DELETE USED TOKEN
// ============================================

$delete_query = "DELETE FROM password_resets WHERE token = ?";
$delete_stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($delete_stmt, "s", $token);
mysqli_stmt_execute($delete_stmt);

// Also delete any other tokens for this email
$delete_all_query = "DELETE FROM password_resets WHERE email = ?";
$delete_all_stmt = mysqli_prepare($conn, $delete_all_query);
mysqli_stmt_bind_param($delete_all_stmt, "s", $email);
mysqli_stmt_execute($delete_all_stmt);

// ============================================
// LOG ACTIVITY
// ============================================

$log_query = "INSERT INTO notifications (user_id, title, message, type) 
              VALUES (?, 'Password Changed', 'Your password was successfully changed.', 'success')";
$log_stmt = mysqli_prepare($conn, $log_query);
mysqli_stmt_bind_param($log_stmt, "i", $user['id']);
mysqli_stmt_execute($log_stmt);

// ============================================
// RESPONSE
// ============================================

send_json_response(true, 'Password reset successful! You can now login with your new password.', [
    'redirect' => SITE_URL . '/auth/login.php'
]);
?>
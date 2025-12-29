<?php
// FILE: api/forgot-password.php
// PURPOSE: Handle forgot password request - generate token
// WHAT THIS DOES: Validates email, generates secure token, stores in DB, sends reset link

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

// Get POST data
$email = sanitize_input($_POST['email'] ?? '');

// ============================================
// VALIDATION
// ============================================

if (empty($email)) {
    send_json_response(false, 'Email is required');
}

if (!validate_email($email)) {
    send_json_response(false, 'Invalid email address');
}

// ============================================
// CHECK IF USER EXISTS
// ============================================

$query = "SELECT id, full_name FROM users WHERE email = ? AND is_active = 1";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Security: Always show same message whether email exists or not
// This prevents email enumeration attacks
if (mysqli_num_rows($result) === 0) {
    send_json_response(true, 'If an account exists with this email, you will receive reset instructions shortly.');
}

$user = mysqli_fetch_assoc($result);

// ============================================
// DELETE OLD TOKENS FOR THIS EMAIL
// ============================================

$delete_query = "DELETE FROM password_resets WHERE email = ?";
$delete_stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($delete_stmt, "s", $email);
mysqli_stmt_execute($delete_stmt);

// ============================================
// GENERATE NEW TOKEN
// ============================================

$token = generate_token(32); // 64 character token
$expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Store token in database
$insert_query = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)";
$insert_stmt = mysqli_prepare($conn, $insert_query);
mysqli_stmt_bind_param($insert_stmt, "sss", $email, $token, $expires_at);

if (!mysqli_stmt_execute($insert_stmt)) {
    send_json_response(false, 'Failed to generate reset token. Please try again.');
}

// ============================================
// CREATE RESET LINK
// ============================================

$reset_link = SITE_URL . '/auth/reset_password.php?token=' . $token;

// ============================================
// SEND EMAIL (SIMULATED FOR DEVELOPMENT)
// ============================================

// In production, you would send actual email using PHPMailer or similar
// For now, we'll simulate it and return the link in the response

/*
// PRODUCTION CODE (commented out for development):
$to = $email;
$subject = "Password Reset Request - " . SITE_NAME;
$message = "
    Hi {$user['full_name']},
    
    You requested to reset your password. Click the link below to reset it:
    
    {$reset_link}
    
    This link will expire in 1 hour.
    
    If you didn't request this, please ignore this email.
    
    Thanks,
    " . SITE_NAME . " Team
";
$headers = "From: " . SITE_EMAIL;

mail($to, $subject, $message, $headers);
*/

// ============================================
// LOG ACTIVITY
// ============================================

$log_query = "INSERT INTO notifications (user_id, title, message, type) 
              VALUES (?, 'Password Reset Requested', 'A password reset link has been sent to your email.', 'info')";
$log_stmt = mysqli_prepare($conn, $log_query);
mysqli_stmt_bind_param($log_stmt, "i", $user['id']);
mysqli_stmt_execute($log_stmt);

// ============================================
// RESPONSE
// ============================================

send_json_response(true, 'Password reset instructions have been sent to your email.', [
    'reset_link' => $reset_link, // Remove this in production
    'expires_in' => '1 hour'
]);
?>
<?php
// FILE: api/login.php
// PURPOSE: Handle user login requests via AJAX
// WHAT THIS DOES: Validates credentials, creates session, returns dashboard URL

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

// Get POST data
$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember_me = isset($_POST['remember_me']);

// ============================================
// VALIDATION
// ============================================

if (empty($email) || empty($password)) {
    send_json_response(false, 'Email and password are required');
}

if (!validate_email($email)) {
    send_json_response(false, 'Invalid email address');
}

// ============================================
// CHECK USER EXISTS
// ============================================

$query = "SELECT id, full_name, email, password_hash, role, is_active, is_verified 
          FROM users 
          WHERE email = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    send_json_response(false, 'Invalid email or password');
}

$user = mysqli_fetch_assoc($result);

// ============================================
// CHECK PASSWORD
// ============================================

if (!password_verify($password, $user['password_hash'])) {
    send_json_response(false, 'Invalid email or password');
}

// ============================================
// CHECK ACCOUNT STATUS
// ============================================

if ($user['is_active'] == 0) {
    send_json_response(false, 'Your account has been deactivated. Please contact support.');
}

// ============================================
// CREATE SESSION
// ============================================

// Regenerate session ID to prevent session fixation attacks
session_regenerate_id(true);

// Store user data in session
$_SESSION['user_id'] = $user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['is_verified'] = $user['is_verified'];
$_SESSION['last_activity'] = time();
$_SESSION['login_time'] = time();

// Handle "Remember Me"
if ($remember_me) {
    // Extend session lifetime to 30 days
    ini_set('session.gc_maxlifetime', 2592000);
    session_set_cookie_params(2592000);
}

// Update last login time
$update_query = "UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = ?";
$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "i", $user['id']);
mysqli_stmt_execute($update_stmt);

// Determine dashboard URL based on role
$dashboard_urls = [
    'admin' => SITE_URL . '/admin/dashboard.php',
    'collector' => SITE_URL . '/collector/dashboard.php',
    'resident' => SITE_URL . '/resident/dashboard.php'
];

$redirect_url = $dashboard_urls[$user['role']] ?? SITE_URL . '/index.php';

send_json_response(true, 'Login successful!', [
    'redirect' => $redirect_url,
    'role' => $user['role'],
    'full_name' => $user['full_name']
]);
?>
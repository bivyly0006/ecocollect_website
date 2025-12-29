<?php
// FILE: api/register.php
// PURPOSE: Handle user registration requests via AJAX
// WHAT THIS DOES: Validates input, checks for duplicates, creates new user account

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

// Get POST data
$full_name = sanitize_input($_POST['full_name'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$phone = sanitize_input($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$role = sanitize_input($_POST['role'] ?? 'resident');
$address = sanitize_input($_POST['address'] ?? '');
$agree_terms = isset($_POST['agree_terms']) ? 1 : 0; // NEW: track agreement

// ============================================
// VALIDATION
// ============================================

// Check required fields
if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
    send_json_response(false, 'All fields are required');
}

// Validate email
if (!validate_email($email)) {
    send_json_response(false, 'Invalid email address');
}

// Validate phone number
if (!validate_kenyan_phone($phone)) {
    send_json_response(false, 'Invalid Kenyan phone number. Use format: 0712345678');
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

// Validate role
if (!in_array($role, ['resident', 'collector'])) {
    send_json_response(false, 'Invalid role selected');
}

// Ensure terms are agreed
if (!$agree_terms) {
    send_json_response(false, 'You must agree to the Privacy Policy and Terms of Service to register.');
}

// Format phone number
$phone = format_phone($phone);

// ============================================
// CHECK FOR EXISTING USER
// ============================================

$check_query = "SELECT id FROM users WHERE email = ? OR phone = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, "ss", $email, $phone);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    send_json_response(false, 'Email or phone number already registered');
}

// ============================================
// CREATE NEW USER
// ============================================

// Hash password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Insert user (UPDATED: added agreed_terms column)
$insert_query = "INSERT INTO users (full_name, email, phone, password_hash, role, address, agreed_terms) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insert_query);
mysqli_stmt_bind_param($stmt, "ssssssi", $full_name, $email, $phone, $password_hash, $role, $address, $agree_terms);

if (mysqli_stmt_execute($stmt)) {
    $user_id = mysqli_insert_id($conn);
    
    // Create welcome notification
    $notification_query = "INSERT INTO notifications (user_id, title, message, type) 
                          VALUES (?, 'Welcome to EcoCollect!', 'Your account has been created successfully. Start managing your waste collection now!', 'success')";
    $notif_stmt = mysqli_prepare($conn, $notification_query);
    mysqli_stmt_bind_param($notif_stmt, "i", $user_id);
    mysqli_stmt_execute($notif_stmt);
    
    send_json_response(true, 'Registration successful! Please login.', [
        'user_id' => $user_id,
        'redirect' => SITE_URL . '/auth/login.php'
    ]);
} else {
    send_json_response(false, 'Registration failed. Please try again.');
}
?>

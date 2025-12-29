<?php
// FILE: api/update-profile.php
// PURPOSE: Handle profile information updates
// WHAT THIS DOES: Updates user details like name, phone, address, profile picture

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
$full_name = sanitize_input($_POST['full_name'] ?? '');
$phone = sanitize_input($_POST['phone'] ?? '');
$address = sanitize_input($_POST['address'] ?? '');
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;

// ============================================
// VALIDATION
// ============================================

if (empty($full_name)) {
    send_json_response(false, 'Full name is required');
}

if (empty($phone)) {
    send_json_response(false, 'Phone number is required');
}

// Validate phone number
if (!validate_kenyan_phone($phone)) {
    send_json_response(false, 'Invalid Kenyan phone number. Use format: 0712345678');
}

// Format phone number
$phone = format_phone($phone);

// ============================================
// CHECK IF PHONE IS TAKEN BY ANOTHER USER
// ============================================

$check_query = "SELECT id FROM users WHERE phone = ? AND id != ?";
$check_stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($check_stmt, "si", $phone, $user_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {
    send_json_response(false, 'This phone number is already registered to another account');
}

// ============================================
// HANDLE PROFILE PICTURE UPLOAD
// ============================================

$profile_picture = null;

if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload_result = handle_file_upload($_FILES['profile_picture'], 'profile-pics/');
    
    if ($upload_result['success']) {
        $profile_picture = $upload_result['filename'];
        
        // Delete old profile picture if exists
        $old_pic_query = "SELECT profile_picture FROM users WHERE id = ?";
        $old_pic_stmt = mysqli_prepare($conn, $old_pic_query);
        mysqli_stmt_bind_param($old_pic_stmt, "i", $user_id);
        mysqli_stmt_execute($old_pic_stmt);
        $old_pic_result = mysqli_stmt_get_result($old_pic_stmt);
        $old_pic_data = mysqli_fetch_assoc($old_pic_result);
        
        if (!empty($old_pic_data['profile_picture'])) {
            $old_file = UPLOAD_PATH . 'profile-pics/' . $old_pic_data['profile_picture'];
            if (file_exists($old_file)) {
                unlink($old_file);
            }
        }
    } else {
        send_json_response(false, $upload_result['message']);
    }
}

// ============================================
// UPDATE USER PROFILE
// ============================================

if ($profile_picture) {
    // Update with new profile picture
    $update_query = "UPDATE users 
                     SET full_name = ?, phone = ?, address = ?, latitude = ?, longitude = ?, profile_picture = ?, updated_at = CURRENT_TIMESTAMP 
                     WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($update_stmt, "sssddsi", $full_name, $phone, $address, $latitude, $longitude, $profile_picture, $user_id);
} else {
    // Update without profile picture
    $update_query = "UPDATE users 
                     SET full_name = ?, phone = ?, address = ?, latitude = ?, longitude = ?, updated_at = CURRENT_TIMESTAMP 
                     WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($update_stmt, "sssddi", $full_name, $phone, $address, $latitude, $longitude, $user_id);
}

if (mysqli_stmt_execute($update_stmt)) {
    // Update session data
    $_SESSION['full_name'] = $full_name;
    
    // Get updated user data
    $user_query = "SELECT * FROM users WHERE id = ?";
    $user_stmt = mysqli_prepare($conn, $user_query);
    mysqli_stmt_bind_param($user_stmt, "i", $user_id);
    mysqli_stmt_execute($user_stmt);
    $user_result = mysqli_stmt_get_result($user_stmt);
    $user_data = mysqli_fetch_assoc($user_result);
    
    send_json_response(true, 'Profile updated successfully!', [
        'user' => [
            'full_name' => $user_data['full_name'],
            'email' => $user_data['email'],
            'phone' => $user_data['phone'],
            'address' => $user_data['address'],
            'profile_picture' => $user_data['profile_picture']
        ]
    ]);
} else {
    send_json_response(false, 'Failed to update profile. Please try again.');
}
?>
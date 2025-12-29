<?php
// FILE: api/create-request.php
// PURPOSE: Handle creation of new waste pickup requests
// WHAT THIS DOES: Validates input, uploads image, calculates price, stores in database

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

$user_id = $_SESSION['user_id'];

// Get POST data
$waste_type = sanitize_input($_POST['waste_type'] ?? '');
$quantity = sanitize_input($_POST['quantity'] ?? '');
$pickup_address = sanitize_input($_POST['pickup_address'] ?? '');
$pickup_date = sanitize_input($_POST['pickup_date'] ?? '');
$pickup_time = sanitize_input($_POST['pickup_time'] ?? '');
$special_instructions = sanitize_input($_POST['special_instructions'] ?? '');
$latitude = floatval($_POST['latitude'] ?? DEFAULT_LAT);
$longitude = floatval($_POST['longitude'] ?? DEFAULT_LNG);

// ============================================
// VALIDATION
// ============================================

if (empty($waste_type) || empty($quantity) || empty($pickup_address) || empty($pickup_date) || empty($pickup_time)) {
    send_json_response(false, 'All required fields must be filled');
}

// Validate waste type
$valid_types = ['organic', 'recyclable', 'hazardous', 'mixed'];
if (!in_array($waste_type, $valid_types)) {
    send_json_response(false, 'Invalid waste type');
}

// Validate pickup date (must be at least tomorrow)
$pickup_datetime = strtotime($pickup_date);
$tomorrow = strtotime('+1 day', strtotime(date('Y-m-d')));

if ($pickup_datetime < $tomorrow) {
    send_json_response(false, 'Pickup date must be at least 24 hours from now');
}

// ============================================
// HANDLE IMAGE UPLOAD (OPTIONAL)
// ============================================

$image_path = null;

if (isset($_FILES['waste_image']) && $_FILES['waste_image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload_result = handle_file_upload($_FILES['waste_image'], 'waste-images/');
    
    if ($upload_result['success']) {
        $image_path = $upload_result['filename'];
    } else {
        send_json_response(false, $upload_result['message']);
    }
}

// ============================================
// CALCULATE BASE PRICE
// ============================================

// Base price (distance will be calculated when collector is assigned)
$amount = BASE_PICKUP_PRICE;

// ============================================
// CREATE REQUEST
// ============================================

$insert_query = "INSERT INTO collection_requests 
                 (resident_id, waste_type, quantity, pickup_address, latitude, longitude, 
                  pickup_date, pickup_time, special_instructions, amount, image_path, status) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

$stmt = mysqli_prepare($conn, $insert_query);
mysqli_stmt_bind_param($stmt, "isssddssdss", 
    $user_id, 
    $waste_type, 
    $quantity, 
    $pickup_address, 
    $latitude, 
    $longitude, 
    $pickup_date, 
    $pickup_time, 
    $special_instructions, 
    $amount, 
    $image_path
);

if (mysqli_stmt_execute($stmt)) {
    $request_id = mysqli_insert_id($conn);
    
    // Create notification for resident
    $notif_query = "INSERT INTO notifications (user_id, title, message, type, link) 
                    VALUES (?, 'Request Created', 'Your waste pickup request has been created successfully. We will assign a collector soon.', 'success', '/resident/my_requests.php')";
    $notif_stmt = mysqli_prepare($conn, $notif_query);
    mysqli_stmt_bind_param($notif_stmt, "i", $user_id);
    mysqli_stmt_execute($notif_stmt);
    
    // TODO: In Phase 9, we'll notify admins about new requests
    
    send_json_response(true, 'Pickup request created successfully!', [
        'request_id' => $request_id,
        'redirect' => SITE_URL . '/resident/my_requests.php'
    ]);
} else {
    send_json_response(false, 'Failed to create request. Please try again.');
}
?>
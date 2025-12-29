<?php
// FILE: api/assign-collector.php
// PURPOSE: Assign collector to a request (auto or manual)
// WHAT THIS DOES: Creates assignment, updates request status, calculates distance/price, sends notifications

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

$request_id = intval($_POST['request_id'] ?? 0);
$auto_assign = isset($_POST['auto_assign']);
$collector_id = intval($_POST['collector_id'] ?? 0);

// ============================================
// VALIDATION
// ============================================

if ($request_id <= 0) {
    send_json_response(false, 'Invalid request ID');
}

// Get request details
$request_query = "SELECT * FROM collection_requests WHERE id = ?";
$request_stmt = mysqli_prepare($conn, $request_query);
mysqli_stmt_bind_param($request_stmt, "i", $request_id);
mysqli_stmt_execute($request_stmt);
$request_result = mysqli_stmt_get_result($request_stmt);

if (mysqli_num_rows($request_result) === 0) {
    send_json_response(false, 'Request not found');
}

$request = mysqli_fetch_assoc($request_result);

// Check if already assigned
$check_assignment = "SELECT id FROM assignments WHERE request_id = ? AND status IN ('assigned', 'accepted', 'in_progress')";
$check_stmt = mysqli_prepare($conn, $check_assignment);
mysqli_stmt_bind_param($check_stmt, "i", $request_id);
mysqli_stmt_execute($check_stmt);

if (mysqli_num_rows(mysqli_stmt_get_result($check_stmt)) > 0) {
    // Cancel old assignment before reassigning
    $cancel_query = "UPDATE assignments SET status = 'rejected', rejection_reason = 'Reassigned by admin' WHERE request_id = ? AND status IN ('assigned', 'accepted')";
    $cancel_stmt = mysqli_prepare($conn, $cancel_query);
    mysqli_stmt_bind_param($cancel_stmt, "i", $request_id);
    mysqli_stmt_execute($cancel_stmt);
}

// ============================================
// GET COLLECTOR (AUTO OR MANUAL)
// ============================================

if ($auto_assign) {
    // Find nearest collector
    $nearest = find_nearest_collector($conn, $request['latitude'], $request['longitude']);
    
    if (!$nearest) {
        send_json_response(false, 'No collectors available nearby');
    }
    
    $collector_id = $nearest['id'];
    $distance_km = $nearest['distance'];
} else {
    // Manual assignment - validate collector exists
    if ($collector_id <= 0) {
        send_json_response(false, 'Invalid collector ID');
    }
    
    $collector_query = "SELECT id, full_name, latitude, longitude FROM users WHERE id = ? AND role = 'collector' AND is_active = 1";
    $collector_stmt = mysqli_prepare($conn, $collector_query);
    mysqli_stmt_bind_param($collector_stmt, "i", $collector_id);
    mysqli_stmt_execute($collector_stmt);
    $collector_result = mysqli_stmt_get_result($collector_stmt);
    
    if (mysqli_num_rows($collector_result) === 0) {
        send_json_response(false, 'Collector not found or inactive');
    }
    
    $collector = mysqli_fetch_assoc($collector_result);
    
    // Calculate distance
    if (!empty($collector['latitude']) && !empty($collector['longitude'])) {
        $distance_km = calculate_distance(
            $request['latitude'],
            $request['longitude'],
            $collector['latitude'],
            $collector['longitude']
        );
    } else {
        $distance_km = 0;
    }
}

// ============================================
// CALCULATE FINAL PRICE
// ============================================

$final_amount = calculate_pickup_price($distance_km);

// Update request with distance and price
$update_request_query = "UPDATE collection_requests 
                        SET distance_km = ?, amount = ?, status = 'assigned', updated_at = CURRENT_TIMESTAMP 
                        WHERE id = ?";
$update_request_stmt = mysqli_prepare($conn, $update_request_query);
mysqli_stmt_bind_param($update_request_stmt, "ddi", $distance_km, $final_amount, $request_id);
mysqli_stmt_execute($update_request_stmt);

// ============================================
// CREATE ASSIGNMENT
// ============================================

$assignment_query = "INSERT INTO assignments (request_id, collector_id, status, assigned_at) 
                     VALUES (?, ?, 'assigned', CURRENT_TIMESTAMP)";
$assignment_stmt = mysqli_prepare($conn, $assignment_query);
mysqli_stmt_bind_param($assignment_stmt, "ii", $request_id, $collector_id);

if (!mysqli_stmt_execute($assignment_stmt)) {
    send_json_response(false, 'Failed to create assignment');
}

// ============================================
// SEND NOTIFICATIONS
// ============================================

// Notify resident
$resident_notif = "INSERT INTO notifications (user_id, title, message, type, link) 
                  VALUES (?, 'Collector Assigned', 'A collector has been assigned to your request #$request_id', 'success', '/resident/my-requests.php')";
$resident_stmt = mysqli_prepare($conn, $resident_notif);
mysqli_stmt_bind_param($resident_stmt, "i", $request['resident_id']);
mysqli_stmt_execute($resident_stmt);

// Notify collector
$collector_notif = "INSERT INTO notifications (user_id, title, message, type, link) 
                   VALUES (?, 'New Pickup Assigned', 'You have been assigned pickup request #$request_id. Distance: {$distance_km}km, Amount: KES " . number_format($final_amount, 2) . "', 'info', '/collector/assigned-pickups.php')";
$collector_stmt = mysqli_prepare($conn, $collector_notif);
mysqli_stmt_bind_param($collector_stmt, "i", $collector_id);
mysqli_stmt_execute($collector_stmt);

// ============================================
// RESPONSE
// ============================================

send_json_response(true, 'Collector assigned successfully!', [
    'collector_id' => $collector_id,
    'distance_km' => $distance_km,
    'final_amount' => $final_amount
]);
?>
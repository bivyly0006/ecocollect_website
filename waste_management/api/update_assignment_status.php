<?php
// FILE: api/update-assignment-status.php
// PURPOSE: Handle assignment status updates by collectors
// WHAT THIS DOES: Updates assignment and request status, creates earnings, sends notifications

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['collector']);

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

$collector_id = $_SESSION['user_id'];
$assignment_id = intval($_POST['assignment_id'] ?? 0);
$new_status = sanitize_input($_POST['status'] ?? '');

// ============================================
// VALIDATION
// ============================================

if ($assignment_id <= 0) {
    send_json_response(false, 'Invalid assignment ID');
}

$valid_statuses = ['accepted', 'in_progress', 'completed', 'rejected'];
if (!in_array($new_status, $valid_statuses)) {
    send_json_response(false, 'Invalid status');
}

// ============================================
// GET ASSIGNMENT DETAILS
// ============================================

$query = "SELECT a.*, cr.resident_id, cr.amount, cr.status as request_status
          FROM assignments a
          JOIN collection_requests cr ON a.request_id = cr.id
          WHERE a.id = ? AND a.collector_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $assignment_id, $collector_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    send_json_response(false, 'Assignment not found');
}

$assignment = mysqli_fetch_assoc($result);

// Check if request is cancelled
if ($assignment['request_status'] === 'cancelled') {
    send_json_response(false, 'This request has been cancelled');
}

// ============================================
// VALIDATE STATUS TRANSITION
// ============================================

$current_status = $assignment['status'];
$valid_transitions = [
    'assigned' => ['accepted', 'rejected'],
    'accepted' => ['in_progress', 'rejected'],
    'in_progress' => ['completed']
];

if (!isset($valid_transitions[$current_status]) || !in_array($new_status, $valid_transitions[$current_status])) {
    send_json_response(false, 'Invalid status transition');
}

// ============================================
// UPDATE ASSIGNMENT STATUS
// ============================================

$timestamp_field = null;
$request_status_update = null;

switch ($new_status) {
    case 'accepted':
        $timestamp_field = 'accepted_at';
        $request_status_update = 'assigned';
        break;
    case 'in_progress':
        $timestamp_field = 'started_at';
        $request_status_update = 'en_route';
        break;
    case 'completed':
        $timestamp_field = 'completed_at';
        $request_status_update = 'completed';
        break;
}

// Update assignment
if ($timestamp_field) {
    $update_query = "UPDATE assignments SET status = ?, $timestamp_field = CURRENT_TIMESTAMP WHERE id = ?";
} else {
    $update_query = "UPDATE assignments SET status = ? WHERE id = ?";
}

$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "si", $new_status, $assignment_id);

if (!mysqli_stmt_execute($update_stmt)) {
    send_json_response(false, 'Failed to update status');
}

// ============================================
// UPDATE REQUEST STATUS
// ============================================

if ($request_status_update) {
    $request_update_query = "UPDATE collection_requests SET status = ? WHERE id = ?";
    $request_update_stmt = mysqli_prepare($conn, $request_update_query);
    mysqli_stmt_bind_param($request_update_stmt, "si", $request_status_update, $assignment['request_id']);
    mysqli_stmt_execute($request_update_stmt);
}

// ============================================
// CREATE EARNINGS RECORD (IF COMPLETED)
// ============================================

if ($new_status === 'completed') {
    // Calculate collector's earnings (80% of amount, 20% platform fee)
    $collector_earnings = $assignment['amount'] * 0.8;
    
    $earnings_query = "INSERT INTO earnings (collector_id, request_id, amount, status) 
                      VALUES (?, ?, ?, 'pending')";
    $earnings_stmt = mysqli_prepare($conn, $earnings_query);
    mysqli_stmt_bind_param($earnings_stmt, "iid", $collector_id, $assignment['request_id'], $collector_earnings);
    mysqli_stmt_execute($earnings_stmt);
}

// ============================================
// CREATE NOTIFICATIONS
// ============================================

// Notification for collector
$collector_messages = [
    'accepted' => 'You accepted pickup request #' . $assignment['request_id'],
    'in_progress' => 'Journey started for request #' . $assignment['request_id'],
    'completed' => 'Pickup completed! Earnings: KES ' . number_format($collector_earnings ?? 0, 2)
];

if (isset($collector_messages[$new_status])) {
    $notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                    VALUES (?, 'Status Updated', ?, 'success')";
    $notif_stmt = mysqli_prepare($conn, $notif_query);
    mysqli_stmt_bind_param($notif_stmt, "is", $collector_id, $collector_messages[$new_status]);
    mysqli_stmt_execute($notif_stmt);
}

// Notification for resident
$resident_messages = [
    'accepted' => 'Your pickup request has been accepted by the collector',
    'in_progress' => 'Collector is on the way to your location',
    'completed' => 'Your waste has been collected successfully. Thank you!'
];

if (isset($resident_messages[$new_status])) {
    $resident_notif_query = "INSERT INTO notifications (user_id, title, message, type, link) 
                            VALUES (?, 'Request Update', ?, 'info', '/resident/my_requests.php')";
    $resident_notif_stmt = mysqli_prepare($conn, $resident_notif_query);
    mysqli_stmt_bind_param($resident_notif_stmt, "is", $assignment['resident_id'], $resident_messages[$new_status]);
    mysqli_stmt_execute($resident_notif_stmt);
}

// ============================================
// RESPONSE
// ============================================

$response_messages = [
    'accepted' => 'Pickup accepted successfully!',
    'in_progress' => 'Status updated. Safe travels!',
    'completed' => 'Pickup completed! Earnings added to your account.',
    'rejected' => 'Assignment rejected'
];

send_json_response(true, $response_messages[$new_status] ?? 'Status updated successfully');
?>
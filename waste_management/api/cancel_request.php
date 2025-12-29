<?php
// FILE: api/cancel-request.php
// PURPOSE: Handle request cancellation by residents
// WHAT THIS DOES: Validates request ownership, checks if cancellable, updates status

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
$request_id = intval($_POST['request_id'] ?? 0);

// ============================================
// VALIDATION
// ============================================

if ($request_id <= 0) {
    send_json_response(false, 'Invalid request ID');
}

// ============================================
// CHECK REQUEST OWNERSHIP AND STATUS
// ============================================

$query = "SELECT id, status, resident_id FROM collection_requests WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $request_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    send_json_response(false, 'Request not found');
}

$request = mysqli_fetch_assoc($result);

// Check if user owns this request
if ($request['resident_id'] != $user_id) {
    send_json_response(false, 'You do not have permission to cancel this request');
}

// Check if request can be cancelled
// Can only cancel if status is 'pending' or 'assigned'
// Once collector starts (en_route), cannot cancel
$cancellable_statuses = ['pending', 'assigned'];

if (!in_array($request['status'], $cancellable_statuses)) {
    send_json_response(false, 'This request cannot be cancelled at this stage');
}

// ============================================
// CANCEL REQUEST
// ============================================

$update_query = "UPDATE collection_requests SET status = 'cancelled', updated_at = CURRENT_TIMESTAMP WHERE id = ?";
$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "i", $request_id);

if (mysqli_stmt_execute($update_stmt)) {
    
    // Create notification for resident
    $notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                    VALUES (?, 'Request Cancelled', 'Your pickup request #$request_id has been cancelled.', 'info')";
    $notif_stmt = mysqli_prepare($conn, $notif_query);
    mysqli_stmt_bind_param($notif_stmt, "i", $user_id);
    mysqli_stmt_execute($notif_stmt);
    
    // If there's an assigned collector, notify them
    if ($request['status'] === 'assigned') {
        $collector_query = "SELECT collector_id FROM assignments WHERE request_id = ? AND status IN ('assigned', 'accepted')";
        $collector_stmt = mysqli_prepare($conn, $collector_query);
        mysqli_stmt_bind_param($collector_stmt, "i", $request_id);
        mysqli_stmt_execute($collector_stmt);
        $collector_result = mysqli_stmt_get_result($collector_stmt);
        
        if (mysqli_num_rows($collector_result) > 0) {
            $collector = mysqli_fetch_assoc($collector_result);
            
            // Notify collector
            $collector_notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                                     VALUES (?, 'Request Cancelled', 'Pickup request #$request_id has been cancelled by the resident.', 'warning')";
            $collector_notif_stmt = mysqli_prepare($conn, $collector_notif_query);
            mysqli_stmt_bind_param($collector_notif_stmt, "i", $collector['collector_id']);
            mysqli_stmt_execute($collector_notif_stmt);
            
            // Update assignment status
            $update_assignment_query = "UPDATE assignments SET status = 'rejected', rejection_reason = 'Cancelled by resident' WHERE request_id = ?";
            $update_assignment_stmt = mysqli_prepare($conn, $update_assignment_query);
            mysqli_stmt_bind_param($update_assignment_stmt, "i", $request_id);
            mysqli_stmt_execute($update_assignment_stmt);
        }
    }
    
    send_json_response(true, 'Request cancelled successfully');
} else {
    send_json_response(false, 'Failed to cancel request. Please try again.');
}
?>
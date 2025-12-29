<?php
// FILE: api/submit-review.php
// PURPOSE: Handle review submission for completed pickups
// WHAT THIS DOES: Creates review, prevents duplicates, updates collector rating

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

$resident_id = $_SESSION['user_id'];
$request_id = intval($_POST['request_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = sanitize_input($_POST['comment'] ?? '');

// ============================================
// VALIDATION
// ============================================

if ($request_id <= 0) {
    send_json_response(false, 'Invalid request ID');
}

if ($rating < 1 || $rating > 5) {
    send_json_response(false, 'Rating must be between 1 and 5 stars');
}

// ============================================
// CHECK REQUEST EXISTS AND IS COMPLETED
// ============================================

$request_query = "SELECT cr.*, a.collector_id 
                  FROM collection_requests cr
                  LEFT JOIN assignments a ON cr.id = a.request_id AND a.status = 'completed'
                  WHERE cr.id = ? AND cr.resident_id = ?";
$request_stmt = mysqli_prepare($conn, $request_query);
mysqli_stmt_bind_param($request_stmt, "ii", $request_id, $resident_id);
mysqli_stmt_execute($request_stmt);
$request_result = mysqli_stmt_get_result($request_stmt);

if (mysqli_num_rows($request_result) === 0) {
    send_json_response(false, 'Request not found or you do not have permission');
}

$request = mysqli_fetch_assoc($request_result);

// Check if request is completed
if ($request['status'] !== 'completed') {
    send_json_response(false, 'You can only review completed pickups');
}

// Check if collector was assigned
if (empty($request['collector_id'])) {
    send_json_response(false, 'No collector was assigned to this request');
}

$collector_id = $request['collector_id'];

// ============================================
// CHECK FOR DUPLICATE REVIEW
// ============================================

$duplicate_query = "SELECT id FROM reviews WHERE request_id = ? AND resident_id = ?";
$duplicate_stmt = mysqli_prepare($conn, $duplicate_query);
mysqli_stmt_bind_param($duplicate_stmt, "ii", $request_id, $resident_id);
mysqli_stmt_execute($duplicate_stmt);

if (mysqli_num_rows(mysqli_stmt_get_result($duplicate_stmt)) > 0) {
    send_json_response(false, 'You have already reviewed this pickup');
}

// ============================================
// INSERT REVIEW
// ============================================

$insert_query = "INSERT INTO reviews (request_id, resident_id, collector_id, rating, comment, is_approved) 
                 VALUES (?, ?, ?, ?, ?, 1)";
$insert_stmt = mysqli_prepare($conn, $insert_query);
mysqli_stmt_bind_param($insert_stmt, "iiiis", $request_id, $resident_id, $collector_id, $rating, $comment);

if (!mysqli_stmt_execute($insert_stmt)) {
    send_json_response(false, 'Failed to submit review. Please try again.');
}

// ============================================
// UPDATE COLLECTOR'S AVERAGE RATING
// ============================================

// Get all approved reviews for this collector
$rating_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
                 FROM reviews 
                 WHERE collector_id = ? AND is_approved = 1";
$rating_stmt = mysqli_prepare($conn, $rating_query);
mysqli_stmt_bind_param($rating_stmt, "i", $collector_id);
mysqli_stmt_execute($rating_stmt);
$rating_result = mysqli_stmt_get_result($rating_stmt);
$rating_data = mysqli_fetch_assoc($rating_result);

$avg_rating = round($rating_data['avg_rating'], 1);
$total_reviews = $rating_data['total_reviews'];

// Update collector's profile
$update_collector_query = "UPDATE users 
                          SET rating = ?, total_reviews = ? 
                          WHERE id = ?";
$update_collector_stmt = mysqli_prepare($conn, $update_collector_query);
mysqli_stmt_bind_param($update_collector_stmt, "dii", $avg_rating, $total_reviews, $collector_id);
mysqli_stmt_execute($update_collector_stmt);

// ============================================
// CREATE NOTIFICATION FOR COLLECTOR
// ============================================

$stars = str_repeat('⭐', $rating);
$notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                VALUES (?, 'New Review Received', 'You received a $stars rating for request #$request_id', 'success')";
$notif_stmt = mysqli_prepare($conn, $notif_query);
mysqli_stmt_bind_param($notif_stmt, "i", $collector_id);
mysqli_stmt_execute($notif_stmt);

// ============================================
// RESPONSE
// ============================================

send_json_response(true, 'Thank you for your feedback!', [
    'new_collector_rating' => $avg_rating,
    'collector_total_reviews' => $total_reviews
]);
?>
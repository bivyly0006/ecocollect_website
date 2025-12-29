<?php
// FILE: api/get-request-details.php
// PURPOSE: Get detailed information about a specific request
// WHAT THIS DOES: Returns full request details including collector info and status history

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_login();

// Only accept GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(false, 'Invalid request method');
}

$user_id = $_SESSION['user_id'];
$request_id = intval($_GET['request_id'] ?? 0);

if ($request_id <= 0) {
    send_json_response(false, 'Invalid request ID');
}

// ============================================
// GET REQUEST DETAILS
// ============================================

$query = "SELECT cr.*, 
          u.full_name as collector_name, 
          u.phone as collector_phone,
          u.email as collector_email,
          u.rating as collector_rating,
          a.status as assignment_status,
          a.assigned_at,
          a.accepted_at,
          a.started_at,
          a.completed_at
          FROM collection_requests cr
          LEFT JOIN assignments a ON cr.id = a.request_id
          LEFT JOIN users u ON a.collector_id = u.id
          WHERE cr.id = ?";

// Residents can only see their own requests
if ($_SESSION['role'] === 'resident') {
    $query .= " AND cr.resident_id = ?";
}

$stmt = mysqli_prepare($conn, $query);

if ($_SESSION['role'] === 'resident') {
    mysqli_stmt_bind_param($stmt, "ii", $request_id, $user_id);
} else {
    mysqli_stmt_bind_param($stmt, "i", $request_id);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    send_json_response(false, 'Request not found');
}

$request = mysqli_fetch_assoc($result);

// ============================================
// BUILD STATUS TIMELINE
// ============================================

$timeline = [];

// Created
$timeline[] = [
    'status' => 'created',
    'label' => 'Request Created',
    'timestamp' => $request['created_at'],
    'completed' => true
];

// Assigned
if ($request['status'] !== 'pending' && $request['status'] !== 'cancelled') {
    $timeline[] = [
        'status' => 'assigned',
        'label' => 'Collector Assigned',
        'timestamp' => $request['assigned_at'] ?? null,
        'completed' => true
    ];
}

// En Route
if (in_array($request['status'], ['en_route', 'collected', 'completed'])) {
    $timeline[] = [
        'status' => 'en_route',
        'label' => 'Collector En Route',
        'timestamp' => $request['started_at'] ?? null,
        'completed' => true
    ];
}

// Collected
if (in_array($request['status'], ['collected', 'completed'])) {
    $timeline[] = [
        'status' => 'collected',
        'label' => 'Waste Collected',
        'timestamp' => null,
        'completed' => true
    ];
}

// Completed
if ($request['status'] === 'completed') {
    $timeline[] = [
        'status' => 'completed',
        'label' => 'Request Completed',
        'timestamp' => $request['completed_at'] ?? null,
        'completed' => true
    ];
}

// Cancelled
if ($request['status'] === 'cancelled') {
    $timeline[] = [
        'status' => 'cancelled',
        'label' => 'Request Cancelled',
        'timestamp' => $request['updated_at'],
        'completed' => true
    ];
}

// ============================================
// FORMAT RESPONSE
// ============================================

$response_data = [
    'id' => $request['id'],
    'waste_type' => $request['waste_type'],
    'quantity' => $request['quantity'],
    'pickup_address' => $request['pickup_address'],
    'pickup_date' => $request['pickup_date'],
    'pickup_time' => $request['pickup_time'],
    'special_instructions' => $request['special_instructions'],
    'amount' => $request['amount'],
    'distance_km' => $request['distance_km'],
    'status' => $request['status'],
    'image_path' => $request['image_path'],
    'created_at' => $request['created_at'],
    'updated_at' => $request['updated_at'],
    'timeline' => $timeline
];

// Add collector info if assigned
if (!empty($request['collector_name'])) {
    $response_data['collector'] = [
        'name' => $request['collector_name'],
        'phone' => $request['collector_phone'],
        'email' => $request['collector_email'],
        'rating' => $request['collector_rating']
    ];
}

send_json_response(true, 'Request details retrieved', $response_data);
?>
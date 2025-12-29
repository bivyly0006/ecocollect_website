<?php
// FILE: api/get-nearby-collectors.php
// PURPOSE: Get list of collectors near a specific location
// WHAT THIS DOES: Returns collectors sorted by distance with pricing

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin', 'resident']); // Both admin and resident can use this

// Only accept GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(false, 'Invalid request method');
}

$latitude = floatval($_GET['latitude'] ?? 0);
$longitude = floatval($_GET['longitude'] ?? 0);
$radius = floatval($_GET['radius'] ?? 50); // Default 50km radius

// ============================================
// VALIDATION
// ============================================

if ($latitude == 0 || $longitude == 0) {
    send_json_response(false, 'Invalid coordinates');
}

if ($radius <= 0 || $radius > 100) {
    $radius = 50; // Default to 50km
}

// ============================================
// GET COLLECTORS WITHIN RADIUS
// ============================================

$collectors = get_collectors_within_radius($conn, $latitude, $longitude, $radius);

if (empty($collectors)) {
    send_json_response(false, 'No collectors found within ' . $radius . 'km radius', [
        'searched_radius' => $radius,
        'location' => ['lat' => $latitude, 'lng' => $longitude]
    ]);
}

// ============================================
// FORMAT RESPONSE
// ============================================

$response_data = [
    'total_collectors' => count($collectors),
    'search_radius' => $radius,
    'search_location' => [
        'latitude' => $latitude,
        'longitude' => $longitude
    ],
    'collectors' => array_map(function($collector) {
        return [
            'id' => $collector['id'],
            'name' => $collector['full_name'],
            'phone' => $collector['phone'],
            'email' => $collector['email'],
            'distance_km' => $collector['distance'],
            'estimated_price' => $collector['estimated_price'],
            'rating' => floatval($collector['rating']),
            'total_reviews' => intval($collector['total_reviews']),
            'location' => [
                'latitude' => floatval($collector['latitude']),
                'longitude' => floatval($collector['longitude'])
            ]
        ];
    }, $collectors)
];

send_json_response(true, count($collectors) . ' collectors found', $response_data);
?>
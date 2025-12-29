<?php
// FILE: includes/functions.php
// PURPOSE: Reusable functions used across the entire application
// WHAT THIS DOES: Centralizes common operations like validation, sanitization, session management

// ============================================
// SECURITY FUNCTIONS
// ============================================

/**
 * Sanitize user input to prevent XSS attacks
 * Removes HTML tags and special characters
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate Kenyan phone number
 * Accepts: 0712345678, +254712345678, 254712345678
 */
function validate_kenyan_phone($phone) {
    // Remove spaces and dashes
    $phone = preg_replace('/[\s\-]/', '', $phone);
    
    // Check patterns
    $patterns = [
        '/^0[17]\d{8}$/',           // 0712345678
        '/^\+2547\d{8}$/',          // +254712345678
        '/^2547\d{8}$/'             // 254712345678
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $phone)) {
            return true;
        }
    }
    return false;
}

/**
 * Format phone to standard format (254712345678)
 */
function format_phone($phone) {
    $phone = preg_replace('/[\s\-]/', '', $phone);
    
    if (preg_match('/^0[17]\d{8}$/', $phone)) {
        return '254' . substr($phone, 1);
    } elseif (preg_match('/^\+2547\d{8}$/', $phone)) {
        return substr($phone, 1);
    }
    return $phone;
}

/**
 * Validate password strength
 * Must be at least 8 characters, contain uppercase, lowercase, number, special char
 */
function validate_password($password) {
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters long";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return "Password must contain at least one uppercase letter";
    }
    if (!preg_match('/[a-z]/', $password)) {
        return "Password must contain at least one lowercase letter";
    }
    if (!preg_match('/[0-9]/', $password)) {
        return "Password must contain at least one number";
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return "Password must contain at least one special character";
    }
    return true;
}

// ============================================
// SESSION MANAGEMENT
// ============================================

/**
 * Start secure session
 */
function start_secure_session() {
    if (session_status() == PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 when using HTTPS
        session_start();
    }
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if session has expired
 */
function check_session_timeout() {
    if (isset($_SESSION['last_activity'])) {
        $inactive = time() - $_SESSION['last_activity'];
        if ($inactive > SESSION_TIMEOUT) {
            session_destroy();
            return false;
        }
    }
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Require login - redirect to login page if not logged in
 */
function require_login() {
    start_secure_session();
    if (!is_logged_in() || !check_session_timeout()) {
        header('Location: ' . SITE_URL . '/auth/login.php');
        exit();
    }
}

/**
 * Require specific role
 */
function require_role($allowed_roles) {
    require_login();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        header('Location: ' . SITE_URL . '/index.php');
        exit();
    }
}

/**
 * Get current user data
 */
function get_app_user($conn) {
    if (!is_logged_in()) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $query = "SELECT * FROM users WHERE id = ? AND is_active = 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_fetch_assoc($result);
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

/**
 * Generate random token for password reset
 */
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Format date for display
 */
function format_date($date) {
    return date('d M Y', strtotime($date));
}

/**
 * Format datetime for display
 */
function format_datetime($datetime) {
    return date('d M Y h:i A', strtotime($datetime));
}

/**
 * Time ago function (e.g., "2 hours ago")
 */
function time_ago($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) return "Just now";
    if ($diff < 3600) return floor($diff / 60) . " minutes ago";
    if ($diff < 86400) return floor($diff / 3600) . " hours ago";
    if ($diff < 604800) return floor($diff / 86400) . " days ago";
    
    return format_date($timestamp);
}

/**
 * Calculate distance between two coordinates (Haversine formula)
 * Returns distance in kilometers
 */
function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // km
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earth_radius * $c;
    
    return round($distance, 2);
}

/**
 * Calculate pickup price based on distance
 */
function calculate_pickup_price($distance_km) {
    return BASE_PICKUP_PRICE + ($distance_km * PRICE_PER_KM);
}

/**
 * Find nearest collector to a given location
 * Returns collector ID and distance
 */
function find_nearest_collector($conn, $latitude, $longitude) {
    // Get all active collectors with their locations
    $query = "SELECT id, full_name, latitude, longitude 
              FROM users 
              WHERE role = 'collector' 
              AND is_active = 1 
              AND latitude IS NOT NULL 
              AND longitude IS NOT NULL";
    
    $result = mysqli_query($conn, $query);
    
    $nearest_collector = null;
    $shortest_distance = PHP_FLOAT_MAX;
    
    while ($collector = mysqli_fetch_assoc($result)) {
        $distance = calculate_distance(
            $latitude, 
            $longitude, 
            $collector['latitude'], 
            $collector['longitude']
        );
        
        if ($distance < $shortest_distance) {
            $shortest_distance = $distance;
            $nearest_collector = [
                'id' => $collector['id'],
                'name' => $collector['full_name'],
                'distance' => $distance
            ];
        }
    }
    
    return $nearest_collector;
}

/**
 * Get all collectors within a certain radius (in km)
 */
function get_collectors_within_radius($conn, $latitude, $longitude, $radius_km = 50) {
    $query = "SELECT id, full_name, phone, email, latitude, longitude, rating, total_reviews
              FROM users 
              WHERE role = 'collector' 
              AND is_active = 1 
              AND latitude IS NOT NULL 
              AND longitude IS NOT NULL";
    
    $result = mysqli_query($conn, $query);
    
    $collectors_in_range = [];
    
    while ($collector = mysqli_fetch_assoc($result)) {
        $distance = calculate_distance(
            $latitude, 
            $longitude, 
            $collector['latitude'], 
            $collector['longitude']
        );
        
        if ($distance <= $radius_km) {
            $collector['distance'] = $distance;
            $collector['estimated_price'] = calculate_pickup_price($distance);
            $collectors_in_range[] = $collector;
        }
    }
    
    // Sort by distance (nearest first)
    usort($collectors_in_range, function($a, $b) {
        return $a['distance'] <=> $b['distance'];
    });
    
    return $collectors_in_range;
}

/**
 * Send JSON response
 */
function send_json_response($success, $message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

/**
 * Redirect with message
 */
function redirect_with_message($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header('Location: ' . $url);
    exit();
}

/**
 * Display flash message
 */
function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        echo '<div class="alert alert-' . $type . '">' . htmlspecialchars($message) . '</div>';
    }
}

/**
 * File upload handler
 */
function handle_file_upload($file, $upload_dir = 'uploads/profile-pics/') {
    // Check if file was uploaded
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload error'];
    }
    
    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large (max 5MB)'];
    }
    
    // Validate file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $destination = UPLOAD_PATH . $upload_dir . $filename;
    
    // Create directory if it doesn't exist
    if (!is_dir(dirname($destination))) {
        mkdir(dirname($destination), 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Failed to save file'];
}
?>
<?php
// FILE: config/config.php
// PURPOSE: Store all site-wide settings and constants
// WHAT THIS DOES: Centralizes configuration so you only update settings in one place

// Detect if running on ngrok or localhost
$is_ngrok = isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'ngrok') !== false;

if ($is_ngrok) {
    // Use ngrok URL (update this each time ngrok restarts)
    define('SITE_URL', 'https://uneffete-juliane-ripply.ngrok-free.dev/waste_management');
} else {
    // Use localhost
    define('SITE_URL', 'http://localhost/waste_management');
}
// Site Information
define('SITE_NAME', 'EcoCollect');

define('SITE_EMAIL', 'info@ecocollect.co.ke');

// File Upload Settings
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);

// Session Settings
define('SESSION_TIMEOUT', 1800); // 30 minutes in seconds

// Pagination
define('RECORDS_PER_PAGE', 10);

// Pricing (in KES - Kenyan Shillings)
define('BASE_PICKUP_PRICE', 30);  // Base price for waste pickup
define('PRICE_PER_KM', 10);        // Additional charge per kilometer

// Map Settings (we'll add Google Maps API key later)
define('GOOGLE_MAPS_API_KEY', 'YOUR_API_KEY_HERE');
define('DEFAULT_LAT', -1.286389);  // Nairobi coordinates
define('DEFAULT_LNG', 36.817223);

// Status Constants (for collection requests)
define('STATUS_PENDING', 'pending');
define('STATUS_ASSIGNED', 'assigned');
define('STATUS_EN_ROUTE', 'en_route');
define('STATUS_COLLECTED', 'collected');
define('STATUS_COMPLETED', 'completed');
define('STATUS_CANCELLED', 'cancelled');

// User Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_COLLECTOR', 'collector');
define('ROLE_RESIDENT', 'resident');

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Legal / Policies
define('PRIVACY_POLICY_URL', SITE_URL . '/privacy.php');
define('TERMS_OF_SERVICE_URL', SITE_URL . '/terms.php');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// ENVIRONMENT-SPECIFIC ERROR HANDLING
// ============================================
// Determine if we are in localhost or production
// If 'localhost' is in the URL, we are testing. Otherwise, we are live.
if ($_SERVER['SERVER_NAME'] == 'localhost' || $_SERVER['SERVER_NAME'] == '127.0.0.1') {
    // DEVELOPMENT MODE
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    // PRODUCTION MODE (Free Hosting)
    ini_set('display_errors', 0); // Hide errors from user
    ini_set('log_errors', 1);     // Log them instead
    error_reporting(E_ALL);       // Capture everything
}
?>

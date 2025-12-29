<?php
// FILE: config/mpesa.php
// PURPOSE: M-Pesa Daraja API configuration
// WHAT THIS DOES: Stores M-Pesa credentials and URLs for payment processing

// ============================================
// ENVIRONMENT SETTINGS
// ============================================

// Set to 'sandbox' for testing, 'production' for live
define('MPESA_ENV', 'sandbox');

// ============================================
// SANDBOX CREDENTIALS (for testing)
// ============================================

define('MPESA_CONSUMER_KEY_SANDBOX', 'SBdG2m1Te8kwCYgBDMslIM4N9ye0jo7i77HpBIWLLXGuDUoi');
define('MPESA_CONSUMER_SECRET_SANDBOX', 'NGxkcF5NUfh0mTNDhVWGQn4Plhvaa2isMiPJLhThL1sfTn2TIYosIRRltXkPQdhU');
define('MPESA_PASSKEY_SANDBOX', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
define('MPESA_SHORTCODE_SANDBOX', '174379');

// ============================================
// PRODUCTION CREDENTIALS (for live)
// ============================================

define('MPESA_CONSUMER_KEY_PRODUCTION', 'YOUR_PRODUCTION_CONSUMER_KEY');
define('MPESA_CONSUMER_SECRET_PRODUCTION', 'YOUR_PRODUCTION_CONSUMER_SECRET');
define('MPESA_PASSKEY_PRODUCTION', 'YOUR_PRODUCTION_PASSKEY');
define('MPESA_SHORTCODE_PRODUCTION', 'YOUR_PRODUCTION_SHORTCODE');

// ============================================
// API URLS
// ============================================

// Sandbox URLs
define('MPESA_AUTH_URL_SANDBOX', 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials');
define('MPESA_STK_PUSH_URL_SANDBOX', 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
define('MPESA_QUERY_URL_SANDBOX', 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query');

// Production URLs
define('MPESA_AUTH_URL_PRODUCTION', 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials');
define('MPESA_STK_PUSH_URL_PRODUCTION', 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
define('MPESA_QUERY_URL_PRODUCTION', 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query');

// ============================================
// CALLBACK URLS
// ============================================

// This URL will receive payment notifications from Safaricom
define('MPESA_CALLBACK_URL', SITE_URL . '/api/mpesa_callback.php');

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Get active consumer key based on environment
 */
function get_mpesa_consumer_key() {
    return MPESA_ENV === 'sandbox' 
        ? MPESA_CONSUMER_KEY_SANDBOX 
        : MPESA_CONSUMER_KEY_PRODUCTION;
}

/**
 * Get active consumer secret based on environment
 */
function get_mpesa_consumer_secret() {
    return MPESA_ENV === 'sandbox' 
        ? MPESA_CONSUMER_SECRET_SANDBOX 
        : MPESA_CONSUMER_SECRET_PRODUCTION;
}

/**
 * Get active passkey based on environment
 */
function get_mpesa_passkey() {
    return MPESA_ENV === 'sandbox' 
        ? MPESA_PASSKEY_SANDBOX 
        : MPESA_PASSKEY_PRODUCTION;
}

/**
 * Get active shortcode based on environment
 */
function get_mpesa_shortcode() {
    return MPESA_ENV === 'sandbox' 
        ? MPESA_SHORTCODE_SANDBOX 
        : MPESA_SHORTCODE_PRODUCTION;
}

/**
 * Get auth URL based on environment
 */
function get_mpesa_auth_url() {
    return MPESA_ENV === 'sandbox' 
        ? MPESA_AUTH_URL_SANDBOX 
        : MPESA_AUTH_URL_PRODUCTION;
}

/**
 * Get STK Push URL based on environment
 */
function get_mpesa_stk_push_url() {
    return MPESA_ENV === 'sandbox' 
        ? MPESA_STK_PUSH_URL_SANDBOX 
        : MPESA_STK_PUSH_URL_PRODUCTION;
}

/**
 * Get Query URL based on environment
 */
function get_mpesa_query_url() {
    return MPESA_ENV === 'sandbox' 
        ? MPESA_QUERY_URL_SANDBOX 
        : MPESA_QUERY_URL_PRODUCTION;
}

/**
 * Generate M-Pesa access token
 */
function get_mpesa_access_token() {
    $url = get_mpesa_auth_url();
    $consumer_key = get_mpesa_consumer_key();
    $consumer_secret = get_mpesa_consumer_secret();
    
    $credentials = base64_encode($consumer_key . ':' . $consumer_secret);
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
    curl_setopt($curl, CURLOPT_HEADER, false);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    
    $curl_response = curl_exec($curl);
    $response = json_decode($curl_response);
    
    if (isset($response->access_token)) {
        return $response->access_token;
    }
    
    return false;
}

/**
 * Generate M-Pesa password
 */
function generate_mpesa_password() {
    $shortcode = get_mpesa_shortcode();
    $passkey = get_mpesa_passkey();
    $timestamp = date('YmdHis');
    
    return base64_encode($shortcode . $passkey . $timestamp);
}

/**
 * Get current timestamp in M-Pesa format
 */
function get_mpesa_timestamp() {
    return date('YmdHis');
}

/**
 * Format phone number for M-Pesa (254XXXXXXXXX)
 */
function format_phone_for_mpesa($phone) {
    // Remove any spaces or dashes
    $phone = preg_replace('/[\s\-]/', '', $phone);
    
    // If starts with 0, replace with 254
    if (substr($phone, 0, 1) === '0') {
        return '254' . substr($phone, 1);
    }
    
    // If starts with +254, remove +
    if (substr($phone, 0, 4) === '+254') {
        return substr($phone, 1);
    }
    
    // If already correct format
    if (substr($phone, 0, 3) === '254') {
        return $phone;
    }
    
    return $phone;
}

// ============================================
// INSTRUCTIONS FOR SETUP
// ============================================

/*
TO SET UP M-PESA INTEGRATION:

1. SANDBOX (TESTING):
   - Go to: https://developer.safaricom.co.ke/
   - Create account and login
   - Create a new app
   - Copy Consumer Key and Consumer Secret
   - Update MPESA_CONSUMER_KEY_SANDBOX and MPESA_CONSUMER_SECRET_SANDBOX above
   - Test with sandbox shortcode: 174379

2. PRODUCTION (LIVE):
   - Apply for Go-Live on Daraja portal
   - Get production credentials
   - Update production constants above
   - Change MPESA_ENV to 'production'

3. TEST PHONE NUMBERS (SANDBOX):
   - Use: 254708374149 or 254700000000
   - These numbers work in sandbox mode

4. CALLBACK URL:
   - Make sure your server is publicly accessible
   - Safaricom will send payment confirmations to MPESA_CALLBACK_URL
   - For local testing, use ngrok: https://ngrok.com/
*/
?>
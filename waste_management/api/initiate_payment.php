<?php
// FILE: api/initiate-payment.php
// PURPOSE: Initiate M-Pesa STK Push for payment
// WHAT THIS DOES: Sends payment request to user's phone

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../config/mpesa.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(false, 'Invalid request method');
}

$user_id = $_SESSION['user_id'];
$request_id = intval($_POST['request_id'] ?? 0);
$phone_number = sanitize_input($_POST['phone_number'] ?? '');

// ============================================
// VALIDATION
// ============================================

if ($request_id <= 0) {
    send_json_response(false, 'Invalid request ID');
}

if (empty($phone_number)) {
    send_json_response(false, 'Phone number is required');
}

// Validate phone number
if (!validate_kenyan_phone($phone_number)) {
    send_json_response(false, 'Invalid Kenyan phone number');
}

// Format phone for M-Pesa
$phone_number = format_phone_for_mpesa($phone_number);

// ============================================
// GET REQUEST DETAILS
// ============================================

$query = "SELECT * FROM collection_requests WHERE id = ? AND resident_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $request_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    send_json_response(false, 'Request not found');
}

$request = mysqli_fetch_assoc($result);

// Check if already paid
$payment_check_query = "SELECT * FROM payments WHERE request_id = ? AND status = 'success'";
$payment_check_stmt = mysqli_prepare($conn, $payment_check_query);
mysqli_stmt_bind_param($payment_check_stmt, "i", $request_id);
mysqli_stmt_execute($payment_check_stmt);

if (mysqli_num_rows(mysqli_stmt_get_result($payment_check_stmt)) > 0) {
    send_json_response(false, 'This request has already been paid for');
}

// ============================================
// GET M-PESA ACCESS TOKEN
// ============================================

$access_token = get_mpesa_access_token();

if (!$access_token) {
    send_json_response(false, 'Failed to connect to M-Pesa. Please try again.');
}

// ============================================
// PREPARE STK PUSH
// ============================================

$shortcode = get_mpesa_shortcode();
$timestamp = get_mpesa_timestamp();
$password = generate_mpesa_password();
$amount = round($request['amount']); // M-Pesa only accepts whole numbers

// Account reference (will appear on user's phone)
$account_reference = 'EcoCollect-' . $request_id;
$transaction_desc = 'Waste Pickup Payment';

// Callback URL
$callback_url = MPESA_CALLBACK_URL;

// ============================================
// INITIATE STK PUSH
// ============================================

$stk_push_url = get_mpesa_stk_push_url();

$curl_post_data = [
    'BusinessShortCode' => $shortcode,
    'Password' => $password,
    'Timestamp' => $timestamp,
    'TransactionType' => 'CustomerPayBillOnline',
    'Amount' => $amount,
    'PartyA' => $phone_number,
    'PartyB' => $shortcode,
    'PhoneNumber' => $phone_number,
    'CallBackURL' => $callback_url,
    'AccountReference' => $account_reference,
    'TransactionDesc' => $transaction_desc
];

$curl = curl_init();
curl_setopt($curl, CURLOPT_URL, $stk_push_url);
curl_setopt($curl, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $access_token,
    'Content-Type: application/json'
]);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_POST, true);
curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($curl_post_data));
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

$curl_response = curl_exec($curl);
$response = json_decode($curl_response);

// ============================================
// HANDLE RESPONSE
// ============================================

if (isset($response->ResponseCode) && $response->ResponseCode == "0") {
    // STK Push sent successfully
    
    $checkout_request_id = $response->CheckoutRequestID;
    $merchant_request_id = $response->MerchantRequestID;
    
    // Save payment record as pending
    $insert_payment_query = "INSERT INTO payments 
                            (request_id, resident_id, amount, phone_number, transaction_id, status, payment_method) 
                            VALUES (?, ?, ?, ?, ?, 'pending', 'mpesa')";
    $insert_stmt = mysqli_prepare($conn, $insert_payment_query);
    mysqli_stmt_bind_param($insert_stmt, "iidss", 
        $request_id, 
        $user_id, 
        $amount, 
        $phone_number, 
        $checkout_request_id
    );
    mysqli_stmt_execute($insert_stmt);
    
    send_json_response(true, 'Payment request sent to your phone. Please enter your M-Pesa PIN.', [
        'checkout_request_id' => $checkout_request_id,
        'merchant_request_id' => $merchant_request_id
    ]);
    
} else {
    // STK Push failed
    $error_message = isset($response->errorMessage) 
        ? $response->errorMessage 
        : 'Failed to initiate payment. Please try again.';
    
    send_json_response(false, $error_message);
}
?>
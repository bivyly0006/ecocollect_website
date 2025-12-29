<?php
// FILE: api/mpesa-callback.php
// PURPOSE: Handle M-Pesa payment confirmations
// WHAT THIS DOES: Receives payment status from Safaricom, updates database, notifies users

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

// ============================================
// LOG CALLBACK FOR DEBUGGING
// ============================================

// Get callback data
$callback_json = file_get_contents('php://input');
$callback_data = json_decode($callback_json, true);

// Log to file for debugging (create logs folder first)
$log_file = '../logs/mpesa_callbacks.log';
$log_dir = dirname($log_file);

if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
}

file_put_contents(
    $log_file, 
    date('Y-m-d H:i:s') . " - " . $callback_json . "\n\n", 
    FILE_APPEND
);

// ============================================
// PARSE CALLBACK DATA
// ============================================

if (!isset($callback_data['Body']['stkCallback'])) {
    // Invalid callback format
    http_response_code(400);
    exit('Invalid callback format');
}

$stk_callback = $callback_data['Body']['stkCallback'];
$result_code = $stk_callback['ResultCode'];
$result_desc = $stk_callback['ResultDesc'];
$checkout_request_id = $stk_callback['CheckoutRequestID'];

// ============================================
// FIND PAYMENT RECORD
// ============================================

$query = "SELECT p.*, cr.resident_id 
          FROM payments p
          JOIN collection_requests cr ON p.request_id = cr.id
          WHERE p.transaction_id = ? 
          AND p.status = 'pending'";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $checkout_request_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    // Payment record not found
    http_response_code(404);
    exit('Payment record not found');
}

$payment = mysqli_fetch_assoc($result);

// ============================================
// PROCESS CALLBACK
// ============================================

if ($result_code == 0) {
    // ✅ PAYMENT SUCCESSFUL
    
    // Extract payment details from callback
    $callback_metadata = $stk_callback['CallbackMetadata']['Item'];
    
    $mpesa_receipt_number = null;
    $amount = null;
    $phone_number = null;
    $transaction_date = null;
    
    foreach ($callback_metadata as $item) {
        switch ($item['Name']) {
            case 'MpesaReceiptNumber':
                $mpesa_receipt_number = $item['Value'];
                break;
            case 'Amount':
                $amount = $item['Value'];
                break;
            case 'PhoneNumber':
                $phone_number = $item['Value'];
                break;
            case 'TransactionDate':
                $transaction_date = $item['Value'];
                break;
        }
    }
    
    // Update payment record
    $update_payment_query = "UPDATE payments 
                            SET status = 'success', 
                                mpesa_receipt_number = ?, 
                                paid_at = CURRENT_TIMESTAMP 
                            WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_payment_query);
    mysqli_stmt_bind_param($update_stmt, "si", $mpesa_receipt_number, $payment['id']);
    mysqli_stmt_execute($update_stmt);
    
    // Create notification for resident
    $notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                    VALUES (?, 'Payment Successful', 'Your payment of KES " . number_format($amount, 2) . " has been received. Receipt: $mpesa_receipt_number', 'success')";
    $notif_stmt = mysqli_prepare($conn, $notif_query);
    mysqli_stmt_bind_param($notif_stmt, "i", $payment['resident_id']);
    mysqli_stmt_execute($notif_stmt);
    
    // Get assigned collector
    $collector_query = "SELECT collector_id FROM assignments WHERE request_id = ? AND status IN ('assigned', 'accepted', 'in_progress')";
    $collector_stmt = mysqli_prepare($conn, $collector_query);
    mysqli_stmt_bind_param($collector_stmt, "i", $payment['request_id']);
    mysqli_stmt_execute($collector_stmt);
    $collector_result = mysqli_stmt_get_result($collector_stmt);
    
    if (mysqli_num_rows($collector_result) > 0) {
        $collector = mysqli_fetch_assoc($collector_result);
        
        // Notify collector
        $collector_notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                                  VALUES (?, 'Payment Received', 'Payment confirmed for request #" . $payment['request_id'] . ". You can proceed with pickup.', 'success')";
        $collector_notif_stmt = mysqli_prepare($conn, $collector_notif_query);
        mysqli_stmt_bind_param($collector_notif_stmt, "i", $collector['collector_id']);
        mysqli_stmt_execute($collector_notif_stmt);
    }
    
    // Send success response to Safaricom
    http_response_code(200);
    echo json_encode([
        'ResultCode' => 0,
        'ResultDesc' => 'Accepted'
    ]);
    
} else {
    // ❌ PAYMENT FAILED OR CANCELLED
    
    // Update payment record
    $update_payment_query = "UPDATE payments 
                            SET status = 'failed' 
                            WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_payment_query);
    mysqli_stmt_bind_param($update_stmt, "i", $payment['id']);
    mysqli_stmt_execute($update_stmt);
    
    // Create notification for resident
    $notif_query = "INSERT INTO notifications (user_id, title, message, type) 
                    VALUES (?, 'Payment Failed', 'Payment was not completed. Reason: $result_desc', 'error')";
    $notif_stmt = mysqli_prepare($conn, $notif_query);
    mysqli_stmt_bind_param($notif_stmt, "i", $payment['resident_id']);
    mysqli_stmt_execute($notif_stmt);
    
    // Send response to Safaricom
    http_response_code(200);
    echo json_encode([
        'ResultCode' => $result_code,
        'ResultDesc' => $result_desc
    ]);
}

// Log successful processing
file_put_contents(
    $log_file, 
    date('Y-m-d H:i:s') . " - Callback processed successfully\n\n", 
    FILE_APPEND
);
?>
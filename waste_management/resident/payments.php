<?php
// FILE: resident/payments.php
// PURPOSE: View and make payments for requests
// WHAT THIS DOES: Shows payment history and allows residents to pay for pickups

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

$user = get_app_user($conn);
$user_id = $_SESSION['user_id'];

// Get unpaid requests
$unpaid_query = "SELECT cr.*, 
                 (SELECT status FROM payments WHERE request_id = cr.id AND status = 'success' LIMIT 1) as paid_status
                 FROM collection_requests cr
                 WHERE cr.resident_id = ?
                 AND cr.status IN ('assigned', 'en_route', 'collected', 'completed')
                 AND NOT EXISTS (
                     SELECT 1 FROM payments 
                     WHERE request_id = cr.id 
                     AND status = 'success'
                 )
                 ORDER BY cr.pickup_date DESC";
$unpaid_stmt = mysqli_prepare($conn, $unpaid_query);
mysqli_stmt_bind_param($unpaid_stmt, "i", $user_id);
mysqli_stmt_execute($unpaid_stmt);
$unpaid_requests = mysqli_stmt_get_result($unpaid_stmt);

// Get payment history
$history_query = "SELECT p.*, cr.waste_type, cr.quantity, cr.pickup_date
                  FROM payments p
                  JOIN collection_requests cr ON p.request_id = cr.id
                  WHERE p.resident_id = ?
                  ORDER BY p.created_at DESC";
$history_stmt = mysqli_prepare($conn, $history_query);
mysqli_stmt_bind_param($history_stmt, "i", $user_id);
mysqli_stmt_execute($history_stmt);
$payment_history = mysqli_stmt_get_result($history_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <style>
        body { background: #f8f9fa; }
        
        .navbar {
            background: #4a7c59;
            color: #ffffff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .navbar h1 { font-size: 24px; }
        
        .navbar-links a {
            color: #ffffff;
            text-decoration: none;
            margin-left: 20px;
        }
        
        .logout-btn {
            background: #e74c3c;
            padding: 8px 16px;
            border-radius: 5px;
            font-weight: 600;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .page-title {
            font-size: 32px;
            color: #000000;
            margin-bottom: 30px;
        }
        
        .section {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #000000;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .payment-card {
            border: 2px solid #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }
        
        .payment-card:hover {
            border-color: #4a7c59;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .payment-info h3 {
            font-size: 18px;
            color: #000000;
            margin-bottom: 10px;
        }
        
        .payment-details {
            font-size: 14px;
            color: #666;
            line-height: 1.6;
        }
        
        .payment-amount {
            font-size: 28px;
            font-weight: 700;
            color: #4a7c59;
            margin-bottom: 15px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #4a7c59;
            color: #ffffff;
        }
        
        .btn-primary:hover {
            background: #2d4a35;
        }
        
        .payment-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .payment-table th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #000000;
            font-weight: 600;
            font-size: 14px;
        }
        
        .payment-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f8f9fa;
            font-size: 14px;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-success {
            background: #e8f5e9;
            color: #2d4a35;
        }
        
        .status-pending {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .status-failed {
            background: #fee;
            color: #e74c3c;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2d4a35;
            border: 1px solid #4a7c59;
        }
        
        .alert-error {
            background: #fee;
            color: #e74c3c;
            border: 1px solid #e74c3c;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: #ffffff;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            padding: 30px;
        }
        
        .modal-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #000000;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #000000;
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .info-box {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #4a7c59;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🌱 <?php echo SITE_NAME; ?></h1>
        <div class="navbar-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="create_request.php">New Request</a>
            <a href="my_requests.php">My Requests</a>
            <a href="payments.php">Payments</a>
            <a href="profile.php">Profile</a>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <h1 class="page-title">💳 Payments</h1>
        
        <!-- Unpaid Requests -->
        <div class="section">
            <h2 class="section-title">Pending Payments</h2>
            <div id="alert-container"></div>
            
            <?php if (mysqli_num_rows($unpaid_requests) > 0): ?>
                <?php while ($request = mysqli_fetch_assoc($unpaid_requests)): ?>
                    <div class="payment-card">
                        <div class="payment-info">
                            <h3>Request #<?php echo $request['id']; ?></h3>
                            <div class="payment-details">
                                <strong>Waste Type:</strong> <?php echo ucfirst($request['waste_type']); ?><br>
                                <strong>Pickup Date:</strong> <?php echo format_date($request['pickup_date']); ?><br>
                                <strong>Status:</strong> <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div class="payment-amount">KES <?php echo number_format($request['amount'], 2); ?></div>
                            <button class="btn btn-primary" onclick="initiatePayment(<?php echo $request['id']; ?>, <?php echo $request['amount']; ?>)">
                                Pay with M-Pesa
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">✅</div>
                    <div style="font-size: 18px; color: #666;">No pending payments</div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Payment History -->
        <div class="section">
            <h2 class="section-title">Payment History</h2>
            
            <?php if (mysqli_num_rows($payment_history) > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="payment-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Request ID</th>
                                <th>Amount</th>
                                <th>Receipt No.</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($payment = mysqli_fetch_assoc($payment_history)): ?>
                                <tr>
                                    <td><?php echo format_date($payment['created_at']); ?></td>
                                    <td><strong>#<?php echo $payment['request_id']; ?></strong></td>
                                    <td><strong>KES <?php echo number_format($payment['amount'], 2); ?></strong></td>
                                    <td><?php echo htmlspecialchars($payment['mpesa_receipt_number'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $payment['status']; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">💳</div>
                    <div style="font-size: 18px; color: #666;">No payment history</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">M-Pesa Payment</h2>
            
            <div class="info-box">
                💡 Enter your M-Pesa registered phone number. You'll receive a prompt on your phone to enter your PIN.
            </div>
            
            <form id="paymentForm">
                <input type="hidden" id="payment_request_id">
                
                <div class="form-group">
                    <label>Amount to Pay</label>
                    <div style="font-size: 24px; font-weight: 700; color: #4a7c59;">
                        KES <span id="payment_amount">0.00</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone_number">M-Pesa Phone Number *</label>
                    <input type="tel" id="phone_number" placeholder="0712345678" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="button" class="btn" style="flex: 1; background: #e0e0e0; color: #000;" onclick="closePaymentModal()">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;" id="payBtn">
                        Pay Now
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let currentRequestId = null;
        let currentAmount = 0;
        
        function initiatePayment(requestId, amount) {
            currentRequestId = requestId;
            currentAmount = amount;
            
            document.getElementById('payment_request_id').value = requestId;
            document.getElementById('payment_amount').textContent = parseFloat(amount).toFixed(2);
            document.getElementById('paymentModal').classList.add('active');
        }
        
        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('active');
        }
        
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const payBtn = document.getElementById('payBtn');
            const alertContainer = document.getElementById('alert-container');
            const phoneNumber = document.getElementById('phone_number').value;
            
            payBtn.disabled = true;
            payBtn.textContent = 'Processing...';
            
            const formData = new FormData();
            formData.append('request_id', currentRequestId);
            formData.append('phone_number', phoneNumber);
            
            fetch('<?php echo SITE_URL; ?>/api/initiate_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closePaymentModal();
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    alertContainer.scrollIntoView({ behavior: 'smooth' });
                    
                    // Reload after 5 seconds
                    setTimeout(() => location.reload(), 5000);
                } else {
                    alert('Error: ' + data.message);
                }
                
                payBtn.disabled = false;
                payBtn.textContent = 'Pay Now';
            })
            .catch(error => {
                alert('Network error. Please try again.');
                payBtn.disabled = false;
                payBtn.textContent = 'Pay Now';
            });
        });
        
        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('paymentModal');
            if (event.target === modal) {
                closePaymentModal();
            }
        }
    </script>
</body>
</html>
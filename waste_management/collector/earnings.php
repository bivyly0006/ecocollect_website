<?php
// FILE: collector/earnings.php
// PURPOSE: Track collector earnings and payment history
// WHAT THIS DOES: Shows total, pending, and paid earnings with detailed breakdown

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['collector']);

$user_id = $_SESSION['user_id'];

// Get earnings summary
$summary_query = "SELECT 
                  COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending,
                  COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as paid,
                  COALESCE(SUM(amount), 0) as total,
                  COUNT(*) as total_transactions
                  FROM earnings 
                  WHERE collector_id = ?";
$summary_stmt = mysqli_prepare($conn, $summary_query);
mysqli_stmt_bind_param($summary_stmt, "i", $user_id);
mysqli_stmt_execute($summary_stmt);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($summary_stmt));

// Get earnings history
$history_query = "SELECT e.*, cr.waste_type, cr.quantity, cr.pickup_date
                  FROM earnings e
                  JOIN collection_requests cr ON e.request_id = cr.id
                  WHERE e.collector_id = ?
                  ORDER BY e.created_at DESC";
$history_stmt = mysqli_prepare($conn, $history_query);
mysqli_stmt_bind_param($history_stmt, "i", $user_id);
mysqli_stmt_execute($history_stmt);
$earnings_history = mysqli_stmt_get_result($history_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings - <?php echo SITE_NAME; ?></title>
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
        
        .earnings-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: linear-gradient(135deg, #4a7c59 0%, #2d4a35 100%);
            color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .summary-card.pending {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
        }
        
        .summary-card.paid {
            background: linear-gradient(135deg, #4a7c59 0%, #2d4a35 100%);
        }
        
        .summary-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .summary-amount {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .summary-subtext {
            font-size: 12px;
            opacity: 0.8;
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
        
        .earnings-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .earnings-table th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #000000;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
        }
        
        .earnings-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f8f9fa;
            font-size: 14px;
        }
        
        .earnings-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-pending {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .status-paid {
            background: #e8f5e9;
            color: #2d4a35;
        }
        
        .amount-value {
            font-weight: 700;
            color: #4a7c59;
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
        
        .info-box {
            background: #e8f5e9;
            padding: 15px 20px;
            border-radius: 8px;
            border-left: 4px solid #4a7c59;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .earnings-table {
                font-size: 12px;
            }
            
            .earnings-table th,
            .earnings-table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🚛 <?php echo SITE_NAME; ?></h1>
        <div class="navbar-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="assigned_pickups.php">My Pickups</a>
            <a href="earnings.php">Earnings</a>
            <a href="reviews.php">Reviews</a>
            <a href="profile.php">Profile</a>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <h1 class="page-title">💰 My Earnings</h1>
        
        <div class="earnings-summary">
            <div class="summary-card">
                <div class="summary-label">Total Earnings</div>
                <div class="summary-amount">KES <?php echo number_format($summary['total'], 2); ?></div>
                <div class="summary-subtext"><?php echo $summary['total_transactions']; ?> transactions</div>
            </div>
            
            <div class="summary-card pending">
                <div class="summary-label">Pending Payment</div>
                <div class="summary-amount">KES <?php echo number_format($summary['pending'], 2); ?></div>
                <div class="summary-subtext">To be processed</div>
            </div>
            
            <div class="summary-card paid">
                <div class="summary-label">Paid Out</div>
                <div class="summary-amount">KES <?php echo number_format($summary['paid'], 2); ?></div>
                <div class="summary-subtext">Received</div>
            </div>
        </div>
        
        <div class="section">
            <div class="info-box">
                💡 <strong>Note:</strong> Earnings are calculated as 80% of the pickup amount. Platform fee (20%) covers operational costs, insurance, and support.
            </div>
            
            <h2 class="section-title">Earnings History</h2>
            
            <?php if (mysqli_num_rows($earnings_history) > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="earnings-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Request ID</th>
                                <th>Waste Type</th>
                                <th>Pickup Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($earning = mysqli_fetch_assoc($earnings_history)): ?>
                                <tr>
                                    <td><?php echo format_date($earning['created_at']); ?></td>
                                    <td><strong>#<?php echo $earning['request_id']; ?></strong></td>
                                    <td><?php echo ucfirst($earning['waste_type']); ?></td>
                                    <td><?php echo format_date($earning['pickup_date']); ?></td>
                                    <td class="amount-value">KES <?php echo number_format($earning['amount'], 2); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $earning['status']; ?>">
                                            <?php echo ucfirst($earning['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">💰</div>
                    <div style="font-size: 18px; color: #666; margin-bottom: 10px;">No earnings yet</div>
                    <div style="font-size: 14px; color: #999;">Complete pickups to start earning!</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
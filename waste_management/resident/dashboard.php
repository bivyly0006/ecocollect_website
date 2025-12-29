<?php
// FILE: resident/dashboard.php
// PURPOSE: Resident dashboard - overview and quick actions
// WHAT THIS DOES: Shows stats, recent requests, and quick create request button

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

$user = get_app_user($conn);
$user_id = $_SESSION['user_id'];

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_requests,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM collection_requests 
                WHERE resident_id = ?";
$stats_stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stats_stmt, "i", $user_id);
mysqli_stmt_execute($stats_stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stats_stmt));

// Get recent requests
$requests_query = "SELECT * FROM collection_requests 
                   WHERE resident_id = ? 
                   ORDER BY created_at DESC 
                   LIMIT 5";
$requests_stmt = mysqli_prepare($conn, $requests_query);
mysqli_stmt_bind_param($requests_stmt, "i", $user_id);
mysqli_stmt_execute($requests_stmt);
$recent_requests = mysqli_stmt_get_result($requests_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <style>
        body {
            background: #f8f9fa;
        }
        
        .navbar {
            background: #4a7c59;
            color: #ffffff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .navbar-links a {
            color: #ffffff;
            text-decoration: none;
            margin-left: 20px;
            transition: opacity 0.3s;
        }
        
        .navbar-links a:hover {
            opacity: 0.8;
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
        
        .welcome-section {
            background: linear-gradient(135deg, #4a7c59 0%, #2d4a35 100%);
            color: #ffffff;
            padding: 40px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .welcome-text h2 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .welcome-text p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .welcome-action .btn {
            background: #ffffff;
            color: #4a7c59;
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .welcome-action .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            font-size: 36px;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #4a7c59;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .section {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #000000;
        }
        
        .section-link {
            color: #4a7c59;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        
        .section-link:hover {
            text-decoration: underline;
        }
        
        .request-item {
            padding: 20px;
            border: 2px solid #f8f9fa;
            border-radius: 8px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .request-item:hover {
            border-color: #4a7c59;
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .request-id {
            font-weight: 600;
            color: #000000;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-pending { background: #ffc107; color: #000000; }
        .badge-assigned { background: #2196f3; color: #ffffff; }
        .badge-en_route { background: #9c27b0; color: #ffffff; }
        .badge-collected { background: #ff9800; color: #ffffff; }
        .badge-completed { background: #4a7c59; color: #ffffff; }
        .badge-cancelled { background: #e74c3c; color: #ffffff; }
        
        .request-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            font-size: 14px;
            color: #666;
        }
        
        .request-detail strong {
            color: #000000;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-state-text {
            font-size: 18px;
            color: #666;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .welcome-section {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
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
            <?php include '../includes/notification-header.php'; ?>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-text">
                <h2>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h2>
                <p>Manage your waste collection requests and keep your environment clean.</p>
            </div>
            <div class="welcome-action">
                <a href="create_request.php" class="btn">➕ New Pickup Request</a>
            </div>
        </div>
        
        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-number"><?php echo $stats['total_requests']; ?></div>
                <div class="stat-label">Total Requests</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🚛</div>
                <div class="stat-number"><?php echo $stats['assigned']; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo $stats['completed']; ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
        
        <!-- Recent Requests -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">Recent Requests</h2>
                <a href="my_requests.php" class="section-link">View All →</a>
            </div>
            
            <?php if (mysqli_num_rows($recent_requests) > 0): ?>
                <?php while ($request = mysqli_fetch_assoc($recent_requests)): ?>
                    <div class="request-item">
                        <div class="request-header">
                            <span class="request-id">Request #<?php echo $request['id']; ?></span>
                            <span class="badge badge-<?php echo $request['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </span>
                        </div>
                        <div class="request-details">
                            <div class="request-detail">
                                <strong>Waste Type:</strong> <?php echo ucfirst($request['waste_type']); ?>
                            </div>
                            <div class="request-detail">
                                <strong>Quantity:</strong> <?php echo htmlspecialchars($request['quantity']); ?>
                            </div>
                            <div class="request-detail">
                                <strong>Pickup Date:</strong> <?php echo format_date($request['pickup_date']); ?>
                            </div>
                            <div class="request-detail">
                                <strong>Amount:</strong> KES <?php echo number_format($request['amount'], 2); ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <div class="empty-state-text">No requests yet</div>
                    <a href="create-request.php" class="btn btn-primary">Create Your First Request</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
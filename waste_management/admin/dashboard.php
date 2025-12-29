<?php
// FILE: admin/dashboard.php
// PURPOSE: Admin dashboard with system overview
// WHAT THIS DOES: Shows stats, charts, recent activity

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

$user = get_app_user($conn);

// Get system statistics
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM users WHERE role = 'resident') as total_residents,
                (SELECT COUNT(*) FROM users WHERE role = 'collector') as total_collectors,
                (SELECT COUNT(*) FROM collection_requests) as total_requests,
                (SELECT COUNT(*) FROM collection_requests WHERE status = 'pending') as pending_requests,
                (SELECT COUNT(*) FROM collection_requests WHERE status = 'completed') as completed_requests,
                (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'success') as total_revenue,
                (SELECT COALESCE(SUM(amount), 0) FROM earnings WHERE status = 'pending') as pending_payouts";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get recent requests
$recent_query = "SELECT cr.*, u.full_name as resident_name 
                 FROM collection_requests cr
                 JOIN users u ON cr.resident_id = u.id
                 ORDER BY cr.created_at DESC
                 LIMIT 5";
$recent_requests = mysqli_query($conn, $recent_query);

// Get top collectors
$top_collectors_query = "SELECT u.full_name, u.rating, u.total_reviews,
                         COUNT(a.id) as completed_pickups
                         FROM users u
                         LEFT JOIN assignments a ON u.id = a.collector_id AND a.status = 'completed'
                         WHERE u.role = 'collector' AND u.is_active = 1
                         GROUP BY u.id
                         ORDER BY completed_pickups DESC
                         LIMIT 5";
$top_collectors = mysqli_query($conn, $top_collectors_query);

// Get requests by status for chart
$status_query = "SELECT status, COUNT(*) as count 
                 FROM collection_requests 
                 GROUP BY status";
$status_result = mysqli_query($conn, $status_query);
$status_data = [];
while ($row = mysqli_fetch_assoc($status_result)) {
    $status_data[$row['status']] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f8f9fa; }
        
        .navbar {
            background: #2d4a35;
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
            transition: opacity 0.3s;
        }
        
        .navbar-links a:hover { opacity: 0.8; }
        
        .logout-btn {
            background: #e74c3c;
            padding: 8px 16px;
            border-radius: 5px;
            font-weight: 600;
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .welcome-section {
            background: linear-gradient(135deg, #2d4a35 0%, #1a2d20 100%);
            color: #ffffff;
            padding: 40px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        
        .welcome-text h2 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .welcome-text p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
            color: #2d4a35;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .section {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #000000;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .request-item {
            padding: 15px;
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
            font-weight: 700;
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
        .badge-completed { background: #4a7c59; color: #ffffff; }
        
        .collector-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border: 2px solid #f8f9fa;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .collector-name {
            font-weight: 600;
            color: #000000;
        }
        
        .collector-stats {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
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
        
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🛡️ Admin Panel - <?php echo SITE_NAME; ?></h1>
        <div class="navbar-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="manage-users.php">Users</a>
            <a href="manage-requests.php">Requests</a>
            <a href="analytics.php">Analytics</a>
            <a href="contact-messages.php"> Contact Messages</a>

            <?php include '../includes/notification-header.php'; ?>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-text">
                <h2>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h2>
                <p>Here's what's happening in your waste management system today.</p>
            </div>
        </div>
        
        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $stats['total_residents']; ?></div>
                <div class="stat-label">Total Residents</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🚛</div>
                <div class="stat-number"><?php echo $stats['total_collectors']; ?></div>
                <div class="stat-label">Active Collectors</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-number"><?php echo $stats['total_requests']; ?></div>
                <div class="stat-label">Total Requests</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $stats['pending_requests']; ?></div>
                <div class="stat-label">Pending Requests</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo $stats['completed_requests']; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number">KES <?php echo number_format($stats['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>
        
        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Requests -->
            <div class="section">
                <div class="section-title">Recent Requests</div>
                
                <?php while ($request = mysqli_fetch_assoc($recent_requests)): ?>
                    <div class="request-item">
                        <div class="request-header">
                            <span class="request-id">Request #<?php echo $request['id']; ?></span>
                            <span class="badge badge-<?php echo $request['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </span>
                        </div>
                        <div style="font-size: 14px; color: #666;">
                            <strong>Resident:</strong> <?php echo htmlspecialchars($request['resident_name']); ?><br>
                            <strong>Waste Type:</strong> <?php echo ucfirst($request['waste_type']); ?> | 
                            <strong>Date:</strong> <?php echo format_date($request['pickup_date']); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <a href="manage-requests.php" class="btn btn-primary" style="width: 100%; text-align: center; margin-top: 15px;">
                    View All Requests
                </a>
            </div>
            
            <!-- Top Collectors & Chart -->
            <div>
                <div class="section" style="margin-bottom: 30px;">
                    <div class="section-title">Top Collectors</div>
                    
                    <?php while ($collector = mysqli_fetch_assoc($top_collectors)): ?>
                        <div class="collector-item">
                            <div>
                                <div class="collector-name">👤 <?php echo htmlspecialchars($collector['full_name']); ?></div>
                                <div class="collector-stats">
                                    ⭐ <?php echo number_format($collector['rating'], 1); ?> 
                                    (<?php echo $collector['total_reviews']; ?> reviews) | 
                                    <?php echo $collector['completed_pickups']; ?> pickups
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="section">
                    <div class="section-title">Requests by Status</div>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Status Chart
        const ctx = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Assigned', 'En Route', 'Collected', 'Completed', 'Cancelled'],
                datasets: [{
                    data: [
                        <?php echo $status_data['pending'] ?? 0; ?>,
                        <?php echo $status_data['assigned'] ?? 0; ?>,
                        <?php echo $status_data['en_route'] ?? 0; ?>,
                        <?php echo $status_data['collected'] ?? 0; ?>,
                        <?php echo $status_data['completed'] ?? 0; ?>,
                        <?php echo $status_data['cancelled'] ?? 0; ?>
                    ],
                    backgroundColor: [
                        '#ffc107',
                        '#2196f3',
                        '#9c27b0',
                        '#ff9800',
                        '#4a7c59',
                        '#e74c3c'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>
<?php
// FILE: admin/analytics.php
// PURPOSE: Analytics dashboard with charts and reports
// WHAT THIS DOES: Shows trends, metrics, and insights

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

// Get date range (default: last 30 days)
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// ============================================
// OVERVIEW STATISTICS
// ============================================

$overview_query = "SELECT 
    COUNT(DISTINCT cr.id) as total_requests,
    COUNT(DISTINCT CASE WHEN cr.status = 'completed' THEN cr.id END) as completed_requests,
    COUNT(DISTINCT cr.resident_id) as active_residents,
    COUNT(DISTINCT a.collector_id) as active_collectors,
    COALESCE(SUM(CASE WHEN p.status = 'success' THEN p.amount ELSE 0 END), 0) as total_revenue,
    COALESCE(AVG(CASE WHEN cr.status = 'completed' THEN cr.amount END), 0) as avg_order_value
    FROM collection_requests cr
    LEFT JOIN payments p ON cr.id = p.request_id
    LEFT JOIN assignments a ON cr.id = a.request_id AND a.status = 'completed'
    WHERE cr.created_at BETWEEN ? AND ?";

$overview_stmt = mysqli_prepare($conn, $overview_query);
mysqli_stmt_bind_param($overview_stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($overview_stmt);
$overview = mysqli_fetch_assoc(mysqli_stmt_get_result($overview_stmt));

// ============================================
// REQUESTS BY DATE (Last 7 days)
// ============================================

$dates_query = "SELECT DATE(created_at) as date, COUNT(*) as count
                FROM collection_requests
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC";
$dates_result = mysqli_query($conn, $dates_query);
$dates_data = [];
while ($row = mysqli_fetch_assoc($dates_result)) {
    $dates_data[] = $row;
}

// ============================================
// REQUESTS BY WASTE TYPE
// ============================================

$waste_query = "SELECT waste_type, COUNT(*) as count
                FROM collection_requests
                WHERE created_at BETWEEN ? AND ?
                GROUP BY waste_type";
$waste_stmt = mysqli_prepare($conn, $waste_query);
mysqli_stmt_bind_param($waste_stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($waste_stmt);
$waste_result = mysqli_stmt_get_result($waste_stmt);
$waste_data = [];
while ($row = mysqli_fetch_assoc($waste_result)) {
    $waste_data[$row['waste_type']] = $row['count'];
}

// ============================================
// REVENUE BY DAY (Last 7 days)
// ============================================

$revenue_query = "SELECT DATE(p.created_at) as date, SUM(p.amount) as revenue
                  FROM payments p
                  WHERE p.status = 'success' 
                  AND p.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  GROUP BY DATE(p.created_at)
                  ORDER BY date ASC";
$revenue_result = mysqli_query($conn, $revenue_query);
$revenue_data = [];
while ($row = mysqli_fetch_assoc($revenue_result)) {
    $revenue_data[] = $row;
}

// ============================================
// TOP COLLECTORS
// ============================================

$top_collectors_query = "SELECT u.full_name, u.rating, 
                         COUNT(a.id) as total_pickups,
                         SUM(cr.amount) as total_earnings
                         FROM users u
                         LEFT JOIN assignments a ON u.id = a.collector_id AND a.status = 'completed'
                         LEFT JOIN collection_requests cr ON a.request_id = cr.id
                         WHERE u.role = 'collector'
                         AND cr.created_at BETWEEN ? AND ?
                         GROUP BY u.id
                         ORDER BY total_pickups DESC
                         LIMIT 5";
$top_collectors_stmt = mysqli_prepare($conn, $top_collectors_query);
mysqli_stmt_bind_param($top_collectors_stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($top_collectors_stmt);
$top_collectors = mysqli_stmt_get_result($top_collectors_stmt);

// ============================================
// COMPLETION RATE
// ============================================

$completion_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM collection_requests
    WHERE created_at BETWEEN ? AND ?";
$completion_stmt = mysqli_prepare($conn, $completion_query);
mysqli_stmt_bind_param($completion_stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($completion_stmt);
$completion = mysqli_fetch_assoc(mysqli_stmt_get_result($completion_stmt));

$completion_rate = $completion['total'] > 0 ? ($completion['completed'] / $completion['total']) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - <?php echo SITE_NAME; ?></title>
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
        }
        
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
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 32px;
            color: #000000;
        }
        
        .date-filter {
            background: #ffffff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .date-filter input {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            background: #4a7c59;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: #2d4a35;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .stat-change {
            font-size: 12px;
            color: #4a7c59;
            margin-top: 5px;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .chart-card {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chart-title {
            font-size: 18px;
            font-weight: 600;
            color: #000000;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }
        
        .table-card {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .table td {
            padding: 12px;
            border-bottom: 1px solid #f8f9fa;
            font-size: 14px;
        }
        
        @media (max-width: 1024px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🛡️ Admin Panel</h1>
        <div class="navbar-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="manage-users.php">Users</a>
            <a href="manage-requests.php">Requests</a>
            <a href="analytics.php">Analytics</a>
            <?php include '../includes/notification-header.php'; ?>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">📊 Analytics & Reports</h1>
            
            <form method="GET" class="date-filter">
                <label style="font-size: 14px; font-weight: 600;">From:</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                <label style="font-size: 14px; font-weight: 600;">To:</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                <button type="submit" class="btn">Apply</button>
            </form>
        </div>
        
        <!-- Overview Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-number"><?php echo number_format($overview['total_requests']); ?></div>
                <div class="stat-label">Total Requests</div>
                <div class="stat-change">
                    <?php echo number_format($completion_rate, 1); ?>% completion rate
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo number_format($overview['completed_requests']); ?></div>
                <div class="stat-label">Completed</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo number_format($overview['active_residents']); ?></div>
                <div class="stat-label">Active Residents</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🚛</div>
                <div class="stat-number"><?php echo number_format($overview['active_collectors']); ?></div>
                <div class="stat-label">Active Collectors</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number">KES <?php echo number_format($overview['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-number">KES <?php echo number_format($overview['avg_order_value'], 2); ?></div>
                <div class="stat-label">Avg Order Value</div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="charts-grid">
            <!-- Requests Trend -->
            <div class="chart-card">
                <div class="chart-title">Requests Trend (Last 7 Days)</div>
                <div class="chart-container">
                    <canvas id="requestsChart"></canvas>
                </div>
            </div>
            
            <!-- Waste Types -->
            <div class="chart-card">
                <div class="chart-title">Requests by Waste Type</div>
                <div class="chart-container">
                    <canvas id="wasteTypeChart"></canvas>
                </div>
            </div>
            
            <!-- Revenue Trend -->
            <div class="chart-card">
                <div class="chart-title">Revenue Trend (Last 7 Days)</div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
            
            <!-- Completion Status -->
            <div class="chart-card">
                <div class="chart-title">Request Status Distribution</div>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Top Collectors Table -->
        <div class="table-card">
            <div class="chart-title">Top Performing Collectors</div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Collector Name</th>
                        <th>Rating</th>
                        <th>Total Pickups</th>
                        <th>Total Earnings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($collector = mysqli_fetch_assoc($top_collectors)): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($collector['full_name']); ?></strong></td>
                            <td><?php echo number_format($collector['rating'], 1); ?> ⭐</td>
                            <td><?php echo number_format($collector['total_pickups'] ?? 0); ?></td>
                            <td><strong>KES <?php echo number_format($collector['total_earnings'] ?? 0, 2); ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Requests Trend Chart
        const requestsCtx = document.getElementById('requestsChart').getContext('2d');
        new Chart(requestsCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return "'" . date('M d', strtotime($d['date'])) . "'"; }, $dates_data)); ?>],
                datasets: [{
                    label: 'Requests',
                    data: [<?php echo implode(',', array_column($dates_data, 'count')); ?>],
                    borderColor: '#4a7c59',
                    backgroundColor: 'rgba(74, 124, 89, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
        
        // Waste Type Chart
        const wasteCtx = document.getElementById('wasteTypeChart').getContext('2d');
        new Chart(wasteCtx, {
            type: 'doughnut',
            data: {
                labels: ['Organic', 'Recyclable', 'Hazardous', 'Mixed'],
                datasets: [{
                    data: [
                        <?php echo $waste_data['organic'] ?? 0; ?>,
                        <?php echo $waste_data['recyclable'] ?? 0; ?>,
                        <?php echo $waste_data['hazardous'] ?? 0; ?>,
                        <?php echo $waste_data['mixed'] ?? 0; ?>
                    ],
                    backgroundColor: ['#4a7c59', '#2196f3', '#e74c3c', '#ff9800']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return "'" . date('M d', strtotime($d['date'])) . "'"; }, $revenue_data)); ?>],
                datasets: [{
                    label: 'Revenue (KES)',
                    data: [<?php echo implode(',', array_column($revenue_data, 'revenue')); ?>],
                    backgroundColor: '#4a7c59'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
        
        // Status Distribution Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: ['Completed', 'Cancelled', 'In Progress'],
                datasets: [{
                    data: [
                        <?php echo $completion['completed']; ?>,
                        <?php echo $completion['cancelled']; ?>,
                        <?php echo $completion['total'] - $completion['completed'] - $completion['cancelled']; ?>
                    ],
                    backgroundColor: ['#4a7c59', '#e74c3c', '#ffc107']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>
<?php
// FILE: admin/manage-requests.php
// PURPOSE: Manage all collection requests and assign collectors
// WHAT THIS DOES: View, filter, assign collectors to requests

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

// Get filter parameters
$status_filter = sanitize_input($_GET['status'] ?? 'all');
$search = sanitize_input($_GET['search'] ?? '');

// Build query
$query = "SELECT cr.*, 
          u.full_name as resident_name, u.phone as resident_phone,
          c.full_name as collector_name,
          a.status as assignment_status
          FROM collection_requests cr
          JOIN users u ON cr.resident_id = u.id
          LEFT JOIN assignments a ON cr.id = a.request_id
          LEFT JOIN users c ON a.collector_id = c.id
          WHERE 1=1";

if ($status_filter !== 'all') {
    $query .= " AND cr.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

if (!empty($search)) {
    $search_term = mysqli_real_escape_string($conn, $search);
    $query .= " AND (cr.id = '$search_term' OR u.full_name LIKE '%$search_term%' OR cr.pickup_address LIKE '%$search_term%')";
}

$query .= " ORDER BY cr.created_at DESC";

$requests = mysqli_query($conn, $query);

// Get counts
$counts_query = "SELECT 
                 COUNT(*) as total,
                 SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                 SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                 SUM(CASE WHEN status IN ('en_route', 'collected') THEN 1 ELSE 0 END) as in_progress,
                 SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                 FROM collection_requests";
$counts = mysqli_fetch_assoc(mysqli_query($conn, $counts_query));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Requests - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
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
        
        .filter-section {
            background: #ffffff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        
        .filter-tab {
            padding: 10px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 20px;
            background: #ffffff;
            color: #000000;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .filter-tab.active {
            background: #2d4a35;
            color: #ffffff;
            border-color: #2d4a35;
        }
        
        .search-box {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            width: 100%;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #4a7c59;
            color: #ffffff;
        }
        
        .requests-container {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .request-card {
            border: 2px solid #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .request-card:hover {
            border-color: #4a7c59;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .request-id {
            font-size: 18px;
            font-weight: 700;
            color: #000000;
        }
        
        .badge {
            padding: 6px 14px;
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
        
        .request-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .detail-label {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .detail-value {
            color: #000000;
            font-weight: 600;
        }
        
        .collector-info {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #4a7c59;
        }
        
        .request-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-assign {
            background: #4a7c59;
            color: #ffffff;
        }
        
        .btn-auto {
            background: #2196f3;
            color: #ffffff;
        }
        
        .btn-reassign {
            background: #ff9800;
            color: #ffffff;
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
            max-width: 600px;
            width: 90%;
            padding: 30px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #000000;
        }
        
        .collector-item {
            padding: 15px;
            border: 2px solid #f8f9fa;
            border-radius: 8px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .collector-item:hover {
            border-color: #4a7c59;
            background: #f8f9fa;
        }
        
        .collector-name {
            font-weight: 600;
            color: #000000;
            margin-bottom: 5px;
        }
        
        .collector-stats {
            font-size: 13px;
            color: #666;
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
            <h1 class="page-title">📋 Manage Requests</h1>
        </div>
        
        <div class="filter-section">
            <div class="filter-tabs">
                <a href="?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                    All (<?php echo $counts['total']; ?>)
                </a>
                <a href="?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                    Pending (<?php echo $counts['pending']; ?>)
                </a>
                <a href="?status=assigned" class="filter-tab <?php echo $status_filter === 'assigned' ? 'active' : ''; ?>">
                    Assigned (<?php echo $counts['assigned']; ?>)
                </a>
                <a href="?status=en_route" class="filter-tab <?php echo $status_filter === 'en_route' ? 'active' : ''; ?>">
                    In Progress (<?php echo $counts['in_progress']; ?>)
                </a>
                <a href="?status=completed" class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                    Completed (<?php echo $counts['completed']; ?>)
                </a>
            </div>
            
            <form method="GET" action="">
                <div style="display: grid; grid-template-columns: 1fr 150px 100px; gap: 15px;">
                    <input type="text" name="search" placeholder="Search by request ID, resident name, or address..." 
                           value="<?php echo htmlspecialchars($search); ?>" class="search-box">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                    <a href="manage-requests.php" class="btn" style="background: #e0e0e0; color: #000; text-align: center;">Clear</a>
                </div>
            </form>
        </div>
        
        <div class="requests-container">
            <div id="alert-container"></div>
            
            <?php if (mysqli_num_rows($requests) > 0): ?>
                <?php while ($request = mysqli_fetch_assoc($requests)): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <span class="request-id">Request #<?php echo $request['id']; ?></span>
                            <span class="badge badge-<?php echo $request['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </span>
                        </div>
                        
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                            <strong>👤 Resident:</strong> <?php echo htmlspecialchars($request['resident_name']); ?> | 
                            <strong>📞</strong> <?php echo htmlspecialchars($request['resident_phone']); ?>
                        </div>
                        
                        <?php if (!empty($request['collector_name'])): ?>
                            <div class="collector-info">
                                <strong>🚛 Assigned Collector:</strong> <?php echo htmlspecialchars($request['collector_name']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="request-grid">
                            <div>
                                <div class="detail-label">Waste Type</div>
                                <div class="detail-value"><?php echo ucfirst($request['waste_type']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Quantity</div>
                                <div class="detail-value"><?php echo htmlspecialchars($request['quantity']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Pickup Date</div>
                                <div class="detail-value"><?php echo format_date($request['pickup_date']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Amount</div>
                                <div class="detail-value">KES <?php echo number_format($request['amount'], 2); ?></div>
                            </div>
                        </div>
                        
                        <div style="margin: 15px 0; font-size: 14px;">
                            <strong>📍 Address:</strong> <?php echo htmlspecialchars($request['pickup_address']); ?>
                        </div>
                        
                        <div class="request-actions">
                            <?php if ($request['status'] === 'pending'): ?>
                                <button class="action-btn btn-auto" 
                                        onclick="assignNearestCollector(<?php echo $request['id']; ?>, <?php echo $request['latitude']; ?>, <?php echo $request['longitude']; ?>)">
                                    🎯 Auto-Assign Nearest
                                </button>
                                <button class="action-btn btn-assign" 
                                        onclick="openAssignModal(<?php echo $request['id']; ?>, <?php echo $request['latitude']; ?>, <?php echo $request['longitude']; ?>)">
                                    👤 Manual Assign
                                </button>
                            <?php elseif ($request['status'] === 'assigned' && !empty($request['collector_name'])): ?>
                                <button class="action-btn btn-reassign" 
                                        onclick="openAssignModal(<?php echo $request['id']; ?>, <?php echo $request['latitude']; ?>, <?php echo $request['longitude']; ?>)">
                                    🔄 Reassign Collector
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 60px 20px; color: #999;">
                    <div style="font-size: 64px; margin-bottom: 20px; opacity: 0.5;">📦</div>
                    <div style="font-size: 18px;">No requests found</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Assign Collector Modal -->
    <div id="assignModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">Assign Collector</h2>
            <input type="hidden" id="current_request_id">
            
            <div id="collectorsLoading" style="text-align: center; padding: 40px; color: #666;">
                Loading nearby collectors...
            </div>
            
            <div id="collectorsList"></div>
            
            <button class="btn" style="width: 100%; background: #e0e0e0; color: #000; margin-top: 15px;" 
                    onclick="closeAssignModal()">
                Cancel
            </button>
        </div>
    </div>
    
    <script>
        let currentRequestId = null;
        
        function assignNearestCollector(requestId, lat, lng) {
            if (!confirm('Auto-assign the nearest available collector?')) return;
            
            const alertContainer = document.getElementById('alert-container');
            alertContainer.innerHTML = '<div class="alert alert-success">Finding nearest collector...</div>';
            
            const formData = new FormData();
            formData.append('request_id', requestId);
            formData.append('auto_assign', 1);
            
            fetch('<?php echo SITE_URL; ?>/api/assign-collector.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    setTimeout(() => location.reload(), 1500);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                }
                alertContainer.scrollIntoView({ behavior: 'smooth' });
            });
        }
        
        function openAssignModal(requestId, lat, lng) {
            currentRequestId = requestId;
            document.getElementById('current_request_id').value = requestId;
            document.getElementById('assignModal').classList.add('active');
            
            // Load nearby collectors
            fetch(`<?php echo SITE_URL; ?>/api/get-nearby-collectors.php?latitude=${lat}&longitude=${lng}&radius=50`)
            .then(response => response.json())
            .then(data => {
                const loading = document.getElementById('collectorsLoading');
                const list = document.getElementById('collectorsList');
                
                loading.style.display = 'none';
                
                if (data.success && data.data.collectors.length > 0) {
                    list.innerHTML = data.data.collectors.map(collector => `
                        <div class="collector-item" onclick="assignCollector(${collector.id})">
                            <div class="collector-name">👤 ${collector.name}</div>
                            <div class="collector-stats">
                                📍 ${collector.distance_km} km away | 
                                ⭐ ${collector.rating} (${collector.total_reviews} reviews) | 
                                💰 Est. KES ${collector.estimated_price.toFixed(2)}
                            </div>
                        </div>
                    `).join('');
                } else {
                    list.innerHTML = '<p style="text-align: center; padding: 40px; color: #999;">No collectors found nearby</p>';
                }
            });
        }
        
        function closeAssignModal() {
            document.getElementById('assignModal').classList.remove('active');
            document.getElementById('collectorsList').innerHTML = '';
            document.getElementById('collectorsLoading').style.display = 'block';
        }
        
        function assignCollector(collectorId) {
            if (!confirm('Assign this collector to the request?')) return;
            
            const formData = new FormData();
            formData.append('request_id', currentRequestId);
            formData.append('collector_id', collectorId);
            
            fetch('<?php echo SITE_URL; ?>/api/assign-collector.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeAssignModal();
                    const alertContainer = document.getElementById('alert-container');
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    setTimeout(() => location.reload(), 1500);
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>
<?php
// FILE: collector/dashboard.php
// PURPOSE: Collector dashboard with stats and active pickups
// WHAT THIS DOES: Shows earnings, active assignments, and quick actions

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['collector']);

$user = get_app_user($conn);
$user_id = $_SESSION['user_id'];

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_assignments,
                SUM(CASE WHEN a.status IN ('assigned', 'accepted') THEN 1 ELSE 0 END) as pending_assignments,
                SUM(CASE WHEN a.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed_assignments
                FROM assignments a
                WHERE a.collector_id = ?";
$stats_stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stats_stmt, "i", $user_id);
mysqli_stmt_execute($stats_stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stats_stmt));

// Get earnings
$earnings_query = "SELECT 
                   COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending_earnings,
                   COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as paid_earnings,
                   COALESCE(SUM(amount), 0) as total_earnings
                   FROM earnings 
                   WHERE collector_id = ?";
$earnings_stmt = mysqli_prepare($conn, $earnings_query);
mysqli_stmt_bind_param($earnings_stmt, "i", $user_id);
mysqli_stmt_execute($earnings_stmt);
$earnings = mysqli_fetch_assoc(mysqli_stmt_get_result($earnings_stmt));

// Get active assignments (assigned, accepted, in_progress)
$active_query = "SELECT cr.*, a.*, 
                 u.full_name as resident_name, u.phone as resident_phone
                 FROM assignments a
                 JOIN collection_requests cr ON a.request_id = cr.id
                 JOIN users u ON cr.resident_id = u.id
                 WHERE a.collector_id = ? 
                 AND a.status IN ('assigned', 'accepted', 'in_progress')
                 AND cr.status != 'cancelled'
                 ORDER BY cr.pickup_date ASC, cr.pickup_time ASC
                 LIMIT 5";
$active_stmt = mysqli_prepare($conn, $active_query);
mysqli_stmt_bind_param($active_stmt, "i", $user_id);
mysqli_stmt_execute($active_stmt);
$active_assignments = mysqli_stmt_get_result($active_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Collector Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
        
        .assignment-card {
            border: 2px solid #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .assignment-card:hover {
            border-color: #4a7c59;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .assignment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .assignment-id {
            font-size: 16px;
            font-weight: 700;
            color: #000000;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-assigned { background: #2196f3; color: #ffffff; }
        .badge-accepted { background: #00bcd4; color: #ffffff; }
        .badge-in_progress { background: #9c27b0; color: #ffffff; }
        
        .resident-info {
            background: #e8f5e9;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .resident-info strong {
            color: #2d4a35;
        }
        
        .assignment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .detail-label {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .detail-value {
            color: #000000;
            font-weight: 600;
        }
        
        .assignment-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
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
        
        .btn-warning {
            background: #ff9800;
            color: #ffffff;
        }
        
        .btn-success {
            background: #4a7c59;
            color: #ffffff;
        }
        
        .btn-info {
            background: #2196f3;
            color: #ffffff;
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
        
        .empty-text {
            font-size: 18px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .assignment-details {
                grid-template-columns: 1fr;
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
            <?php include '../includes/notification-header.php'; ?>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <!-- Map Modal -->
    <div id="mapModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
        <div class="modal-content" style="background: #ffffff; border-radius: 12px; padding: 30px; max-width: 90%; max-height: 90vh; position: relative;">
            <button onclick="closeMapModal()" style="position: absolute; top: 15px; right: 15px; z-index: 1000; background: #e74c3c; color: white; border: none; width: 40px; height: 40px; border-radius: 50%; font-size: 24px; cursor: pointer; font-weight: bold;">&times;</button>
            <h2 style="font-size: 24px; font-weight: 700; color: #000000; margin-bottom: 20px;">Navigate to Pickup Location</h2>
            <div id="map" style="width: 100%; height: 500px; border-radius: 8px;"></div>
            <div style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                <strong>📍 Address:</strong> <span id="mapAddress"></span>
            </div>
            <div style="margin-top: 15px; display: flex; gap: 10px;">
                <button class="btn btn-primary" onclick="getDirections()" style="flex: 1;">
                    🧭 Get Directions
                </button>
                <button class="btn" style="flex: 1; background: #e0e0e0; color: #000;" onclick="closeMapModal()">
                    Close
                </button>
            </div>
        </div>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map = null;
        let marker = null;
        let currentLat = null;
        let currentLng = null;
        
        function openMap(lat, lng, address) {
            currentLat = lat;
            currentLng = lng;
            
            document.getElementById('mapAddress').textContent = address;
            const modal = document.getElementById('mapModal');
            modal.style.display = 'flex';
            
            // Initialize map if not already done
            if (!map) {
                map = L.map('map').setView([lat, lng], 15);
                
                // Add OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);
                
                // Add marker
                marker = L.marker([lat, lng]).addTo(map);
                marker.bindPopup('<strong>Pickup Location</strong><br>' + address).openPopup();
            } else {
                // Update existing map
                map.setView([lat, lng], 15);
                marker.setLatLng([lat, lng]);
                marker.bindPopup('<strong>Pickup Location</strong><br>' + address).openPopup();
            }
            
            // Force map to resize properly
            setTimeout(() => {
                map.invalidateSize();
            }, 100);
        }
        
        function closeMapModal() {
            document.getElementById('mapModal').style.display = 'none';
        }
        
        function getDirections() {
            // Open in OpenStreetMap directions
            const url = `https://www.openstreetmap.org/directions?from=&to=${currentLat},${currentLng}#map=15/${currentLat}/${currentLng}`;
            window.open(url, '_blank');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('mapModal');
            if (event.target === modal) {
                closeMapModal();
            }
        }
    </script>
    
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-text">
                <h2>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h2>
                <p>Manage your pickup assignments and track your earnings.</p>
            </div>
        </div>
        
        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-number"><?php echo $stats['total_assignments']; ?></div>
                <div class="stat-label">Total Assignments</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $stats['pending_assignments']; ?></div>
                <div class="stat-label">Pending Pickups</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🚛</div>
                <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number">KES <?php echo number_format($earnings['pending_earnings'], 2); ?></div>
                <div class="stat-label">Pending Earnings</div>
            </div>
        </div>
        
        <!-- Active Assignments -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">Active Pickups</h2>
                <a href="assigned-pickups.php" class="section-link">View All →</a>
            </div>
            
            <?php if (mysqli_num_rows($active_assignments) > 0): ?>
                <?php while ($assignment = mysqli_fetch_assoc($active_assignments)): ?>
                    <div class="assignment-card">
                        <div class="assignment-header">
                            <span class="assignment-id">Request #<?php echo $assignment['request_id']; ?></span>
                            <span class="badge badge-<?php echo $assignment['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $assignment['status'])); ?>
                            </span>
                        </div>
                        
                        <div class="resident-info">
                            👤 <strong>Resident:</strong> <?php echo htmlspecialchars($assignment['resident_name']); ?> 
                            | 📞 <?php echo htmlspecialchars($assignment['resident_phone']); ?>
                        </div>
                        
                        <div class="assignment-details">
                            <div>
                                <div class="detail-label">Waste Type</div>
                                <div class="detail-value"><?php echo ucfirst($assignment['waste_type']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Quantity</div>
                                <div class="detail-value"><?php echo htmlspecialchars($assignment['quantity']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Pickup Date</div>
                                <div class="detail-value"><?php echo format_date($assignment['pickup_date']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Amount</div>
                                <div class="detail-value">KES <?php echo number_format($assignment['amount'], 2); ?></div>
                            </div>
                        </div>
                        
                        <div style="margin: 10px 0; font-size: 14px;">
                            <strong>Address:</strong> <?php echo htmlspecialchars($assignment['pickup_address']); ?>
                        </div>
                        
                        <div class="assignment-actions">
                            <?php if ($assignment['status'] === 'assigned'): ?>
                                <button class="btn btn-success" onclick="updateStatus(<?php echo $assignment['id']; ?>, 'accepted')">
                                    ✓ Accept
                                </button>
                            <?php elseif ($assignment['status'] === 'accepted'): ?>
                                <button class="btn btn-warning" onclick="updateStatus(<?php echo $assignment['id']; ?>, 'in_progress')">
                                    🚛 Start Journey
                                </button>
                            <?php elseif ($assignment['status'] === 'in_progress'): ?>
                                <button class="btn btn-primary" onclick="completePickup(<?php echo $assignment['id']; ?>)">
                                    ✓ Mark Collected
                                </button>
                            <?php endif; ?>
                            
                            <button class="btn btn-info" onclick="openMap(<?php echo $assignment['latitude']; ?>, <?php echo $assignment['longitude']; ?>, '<?php echo addslashes($assignment['pickup_address']); ?>')">
                                🗺️ Navigate
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📦</div>
                    <div class="empty-text">No active pickups at the moment</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function updateStatus(assignmentId, status) {
            if (!confirm('Are you sure you want to update the status?')) return;
            
            const formData = new FormData();
            formData.append('assignment_id', assignmentId);
            formData.append('status', status);
            
            fetch('<?php echo SITE_URL; ?>/api/update_assignment_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Network error. Please try again.');
            });
        }
        
        function completePickup(assignmentId) {
            if (!confirm('Confirm that you have collected the waste?')) return;
            updateStatus(assignmentId, 'completed');
        }
    </script>
</body>
</html>
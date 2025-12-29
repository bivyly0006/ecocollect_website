<?php
// FILE: collector/assigned-pickups.php
// PURPOSE: View all assigned pickups with filtering
// WHAT THIS DOES: Lists all assignments for the collector

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['collector']);

$user_id = $_SESSION['user_id'];

// Get filter
$status_filter = sanitize_input($_GET['status'] ?? 'all');

// Build query
$query = "SELECT cr.*, a.*, 
          u.full_name as resident_name, u.phone as resident_phone
          FROM assignments a
          JOIN collection_requests cr ON a.request_id = cr.id
          JOIN users u ON cr.resident_id = u.id
          WHERE a.collector_id = ?";

if ($status_filter !== 'all') {
    $query .= " AND a.status = ?";
}

$query .= " ORDER BY cr.pickup_date ASC, cr.pickup_time ASC";

$stmt = mysqli_prepare($conn, $query);

if ($status_filter !== 'all') {
    mysqli_stmt_bind_param($stmt, "is", $user_id, $status_filter);
} else {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
}

mysqli_stmt_execute($stmt);
$assignments = mysqli_stmt_get_result($stmt);

// Get counts
$counts_query = "SELECT 
                 COUNT(*) as total,
                 SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                 SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted,
                 SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                 SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                 FROM assignments 
                 WHERE collector_id = ?";
$counts_stmt = mysqli_prepare($conn, $counts_query);
mysqli_stmt_bind_param($counts_stmt, "i", $user_id);
mysqli_stmt_execute($counts_stmt);
$counts = mysqli_fetch_assoc(mysqli_stmt_get_result($counts_stmt));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Pickups - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
        
        .filter-tabs {
            background: #ffffff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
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
        
        .filter-tab:hover { border-color: #4a7c59; }
        
        .filter-tab.active {
            background: #4a7c59;
            color: #ffffff;
            border-color: #4a7c59;
        }
        
        .filter-tab .count {
            background: rgba(0,0,0,0.1);
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 8px;
            font-size: 12px;
        }
        
        .pickups-container {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .pickup-card {
            border: 2px solid #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .pickup-card:hover {
            border-color: #4a7c59;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .pickup-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }
        
        .pickup-id {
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
        
        .badge-assigned { background: #2196f3; color: #ffffff; }
        .badge-accepted { background: #00bcd4; color: #ffffff; }
        .badge-in_progress { background: #9c27b0; color: #ffffff; }
        .badge-completed { background: #4a7c59; color: #ffffff; }
        
        .resident-info {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #4a7c59;
        }
        
        .pickup-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 15px;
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
        
        .pickup-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #f8f9fa;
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
        
        .btn-success { background: #4a7c59; color: #ffffff; }
        .btn-warning { background: #ff9800; color: #ffffff; }
        .btn-primary { background: #4a7c59; color: #ffffff; }
        .btn-info { background: #2196f3; color: #ffffff; }
        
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
        <div class="page-header">
            <h1 class="page-title">🚛 My Pickups</h1>
        </div>
        
        <div class="filter-tabs">
            <a href="?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                All <span class="count"><?php echo $counts['total']; ?></span>
            </a>
            <a href="?status=assigned" class="filter-tab <?php echo $status_filter === 'assigned' ? 'active' : ''; ?>">
                Assigned <span class="count"><?php echo $counts['assigned']; ?></span>
            </a>
            <a href="?status=accepted" class="filter-tab <?php echo $status_filter === 'accepted' ? 'active' : ''; ?>">
                Accepted <span class="count"><?php echo $counts['accepted']; ?></span>
            </a>
            <a href="?status=in_progress" class="filter-tab <?php echo $status_filter === 'in_progress' ? 'active' : ''; ?>">
                In Progress <span class="count"><?php echo $counts['in_progress']; ?></span>
            </a>
            <a href="?status=completed" class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                Completed <span class="count"><?php echo $counts['completed']; ?></span>
            </a>
        </div>
        
        <div class="pickups-container">
            <div id="alert-container"></div>
            
            <?php if (mysqli_num_rows($assignments) > 0): ?>
                <?php while ($pickup = mysqli_fetch_assoc($assignments)): ?>
                    <div class="pickup-card">
                        <div class="pickup-header">
                            <span class="pickup-id">Request #<?php echo $pickup['request_id']; ?></span>
                            <span class="badge badge-<?php echo $pickup['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $pickup['status'])); ?>
                            </span>
                        </div>
                        
                        <div class="resident-info">
                            👤 <strong>Resident:</strong> <?php echo htmlspecialchars($pickup['resident_name']); ?> 
                            | 📞 <a href="tel:<?php echo htmlspecialchars($pickup['resident_phone']); ?>" style="color: #2d4a35; font-weight: 600;">
                                <?php echo htmlspecialchars($pickup['resident_phone']); ?>
                            </a>
                        </div>
                        
                        <div class="pickup-grid">
                            <div>
                                <div class="detail-label">Waste Type</div>
                                <div class="detail-value"><?php echo ucfirst($pickup['waste_type']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Quantity</div>
                                <div class="detail-value"><?php echo htmlspecialchars($pickup['quantity']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Pickup Date</div>
                                <div class="detail-value"><?php echo format_date($pickup['pickup_date']); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Pickup Time</div>
                                <div class="detail-value"><?php echo date('h:i A', strtotime($pickup['pickup_time'])); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Amount</div>
                                <div class="detail-value">KES <?php echo number_format($pickup['amount'], 2); ?></div>
                            </div>
                            <div>
                                <div class="detail-label">Your Earnings</div>
                                <div class="detail-value" style="color: #4a7c59;">KES <?php echo number_format($pickup['amount'] * 0.8, 2); ?></div>
                            </div>
                        </div>
                        
                        <div style="margin: 10px 0; font-size: 14px;">
                            <strong>📍 Address:</strong> <?php echo htmlspecialchars($pickup['pickup_address']); ?>
                        </div>
                        
                        <?php if (!empty($pickup['special_instructions'])): ?>
                            <div style="margin: 10px 0; padding: 10px; background: #fff8e1; border-radius: 5px; font-size: 14px;">
                                <strong>📝 Instructions:</strong> <?php echo htmlspecialchars($pickup['special_instructions']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="pickup-actions">
                            <?php if ($pickup['status'] === 'assigned'): ?>
                                <button class="btn btn-success" onclick="updateStatus(<?php echo $pickup['id']; ?>, 'accepted')">
                                    ✓ Accept Pickup
                                </button>
                            <?php elseif ($pickup['status'] === 'accepted'): ?>
                                <button class="btn btn-warning" onclick="updateStatus(<?php echo $pickup['id']; ?>, 'in_progress')">
                                    🚛 Start Journey
                                </button>
                            <?php elseif ($pickup['status'] === 'in_progress'): ?>
                                <button class="btn btn-primary" onclick="completePickup(<?php echo $pickup['id']; ?>)">
                                    ✓ Mark as Collected
                                </button>
                            <?php endif; ?>
                            
                            <a href="https://www.google.com/maps?q=<?php echo $pickup['latitude']; ?>,<?php echo $pickup['longitude']; ?>" 
                               target="_blank" class="btn btn-info">
                                🗺️ Navigate
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📦</div>
                    <div style="font-size: 18px; color: #666;">No pickups found</div>
                </div>
            <?php endif; ?>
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
    
        // Existing update status functions
        function updateStatus(assignmentId, status) {
            const confirmMessages = {
                'accepted': 'Accept this pickup?',
                'in_progress': 'Start journey to pickup location?',
                'completed': 'Confirm waste collection completed?'
            };
            
            if (!confirm(confirmMessages[status] || 'Update status?')) return;
            
            const formData = new FormData();
            formData.append('assignment_id', assignmentId);
            formData.append('status', status);
            
            fetch('<?php echo SITE_URL; ?>/api/update-assignment-status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const alertContainer = document.getElementById('alert-container');
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    setTimeout(() => location.reload(), 1000);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Network error. Please try again.');
            });
        }
        
        function completePickup(assignmentId) {
            updateStatus(assignmentId, 'completed');
        }
    </script>
</body>
</html>
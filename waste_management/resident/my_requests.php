<?php
// FILE: resident/my-requests.php
// PURPOSE: View all pickup requests with filtering and details
// WHAT THIS DOES: Displays all requests, allows filtering by status, shows detailed view

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

$user_id = $_SESSION['user_id'];

// Get filter from URL
$status_filter = sanitize_input($_GET['status'] ?? 'all');

// Build query based on filter
$query = "SELECT cr.*, 
          u.full_name as collector_name, u.phone as collector_phone,
          a.status as assignment_status
          FROM collection_requests cr
          LEFT JOIN assignments a ON cr.id = a.request_id
          LEFT JOIN users u ON a.collector_id = u.id
          WHERE cr.resident_id = ?";

if ($status_filter !== 'all') {
    $query .= " AND cr.status = ?";
}

$query .= " ORDER BY cr.created_at DESC";

$stmt = mysqli_prepare($conn, $query);

if ($status_filter !== 'all') {
    mysqli_stmt_bind_param($stmt, "is", $user_id, $status_filter);
} else {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
}

mysqli_stmt_execute($stmt);
$requests = mysqli_stmt_get_result($stmt);

// Get counts for filter tabs
$counts_query = "SELECT 
                 COUNT(*) as total,
                 SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                 SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                 SUM(CASE WHEN status IN ('en_route', 'collected') THEN 1 ELSE 0 END) as in_progress,
                 SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                 SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                 FROM collection_requests 
                 WHERE resident_id = ?";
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
    <title>My Requests - <?php echo SITE_NAME; ?></title>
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
        
        .filter-tab:hover {
            border-color: #4a7c59;
        }
        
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
        
        .filter-tab.active .count {
            background: rgba(255,255,255,0.2);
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
            cursor: pointer;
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
            margin-bottom: 15px;
        }
        
        .request-detail {
            font-size: 14px;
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
        
        .request-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #f8f9fa;
        }
        
        .btn-small {
            padding: 8px 16px;
            font-size: 13px;
        }
        
        .btn-view {
            background: #4a7c59;
            color: #ffffff;
        }
        
        .btn-cancel {
            background: #e74c3c;
            color: #ffffff;
        }
        
        .btn-disabled {
            background: #e0e0e0;
            color: #999;
            cursor: not-allowed;
        }
        
        .collector-info {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #4a7c59;
        }
        
        .collector-info strong {
            color: #2d4a35;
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
            margin-bottom: 20px;
        }
        
        /* Modal Styles */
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
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            position: relative;
        }
        
        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 28px;
            font-weight: 700;
            color: #999;
            cursor: pointer;
            background: none;
            border: none;
        }
        
        .modal-close:hover {
            color: #000;
        }
        
        .modal-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #000000;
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
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .filter-tabs {
                flex-direction: column;
            }
            
            .request-grid {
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
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">📋 My Requests</h1>
            <a href="create-request.php" class="btn btn-primary">+ New Request</a>
        </div>
        
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                All <span class="count"><?php echo $counts['total']; ?></span>
            </a>
            <a href="?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                Pending <span class="count"><?php echo $counts['pending']; ?></span>
            </a>
            <a href="?status=assigned" class="filter-tab <?php echo $status_filter === 'assigned' ? 'active' : ''; ?>">
                Assigned <span class="count"><?php echo $counts['assigned']; ?></span>
            </a>
            <a href="?status=en_route" class="filter-tab <?php echo $status_filter === 'en_route' ? 'active' : ''; ?>">
                In Progress <span class="count"><?php echo $counts['in_progress']; ?></span>
            </a>
            <a href="?status=completed" class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                Completed <span class="count"><?php echo $counts['completed']; ?></span>
            </a>
            <a href="?status=cancelled" class="filter-tab <?php echo $status_filter === 'cancelled' ? 'active' : ''; ?>">
                Cancelled <span class="count"><?php echo $counts['cancelled']; ?></span>
            </a>
        </div>
        
        <!-- Requests List -->
        <div class="requests-container">
            <div id="alert-container"></div>
            
            <?php if (mysqli_num_rows($requests) > 0): ?>
                <?php while ($request = mysqli_fetch_assoc($requests)): ?>
                    <div class="request-card" onclick="viewRequest(<?php echo $request['id']; ?>)">
                        <div class="request-header">
                            <span class="request-id">Request #<?php echo $request['id']; ?></span>
                            <span class="badge badge-<?php echo $request['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </span>
                        </div>
                        
                        <?php if (!empty($request['collector_name'])): ?>
                            <div class="collector-info">
                                👤 <strong>Collector:</strong> <?php echo htmlspecialchars($request['collector_name']); ?> 
                                | 📞 <?php echo htmlspecialchars($request['collector_phone']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="request-grid">
                            <div class="request-detail">
                                <div class="detail-label">Waste Type</div>
                                <div class="detail-value"><?php echo ucfirst($request['waste_type']); ?></div>
                            </div>
                            
                            <div class="request-detail">
                                <div class="detail-label">Quantity</div>
                                <div class="detail-value"><?php echo htmlspecialchars($request['quantity']); ?></div>
                            </div>
                            
                            <div class="request-detail">
                                <div class="detail-label">Pickup Date</div>
                                <div class="detail-value"><?php echo format_date($request['pickup_date']); ?></div>
                            </div>
                            
                            <div class="request-detail">
                                <div class="detail-label">Pickup Time</div>
                                <div class="detail-value"><?php echo date('h:i A', strtotime($request['pickup_time'])); ?></div>
                            </div>
                            
                            <div class="request-detail">
                                <div class="detail-label">Amount</div>
                                <div class="detail-value">KES <?php echo number_format($request['amount'], 2); ?></div>
                            </div>
                            
                            <div class="request-detail">
                                <div class="detail-label">Created</div>
                                <div class="detail-value"><?php echo time_ago($request['created_at']); ?></div>
                            </div>
                        </div>
                        
                        <div class="request-actions" onclick="event.stopPropagation()">
                            <button class="btn btn-small btn-view" onclick="viewRequest(<?php echo $request['id']; ?>)">
                                View Details
                            </button>
                            
                            <?php if ($request['status'] === 'completed'): ?>
                                <?php
                                // Check if already reviewed
                                $review_check_query = "SELECT id FROM reviews WHERE request_id = ? AND resident_id = ?";
                                $review_check_stmt = mysqli_prepare($conn, $review_check_query);
                                mysqli_stmt_bind_param($review_check_stmt, "ii", $request['id'], $user_id);
                                mysqli_stmt_execute($review_check_stmt);
                                $already_reviewed = mysqli_num_rows(mysqli_stmt_get_result($review_check_stmt)) > 0;
                                ?>
                                
                                <?php if (!$already_reviewed): ?>
                                    <button class="btn btn-small" style="background: #ffc107; color: #000;" onclick="openReviewModal(<?php echo $request['id']; ?>, '<?php echo addslashes($request['collector_name'] ?? 'Collector'); ?>')">
                                        ⭐ Leave Review
                                    </button>
                                <?php else: ?>
                                    <span style="color: #4a7c59; font-size: 12px; font-weight: 600;">✓ Reviewed</span>
                                <?php endif; ?>
                            <?php elseif ($request['status'] === 'pending' || $request['status'] === 'assigned'): ?>
                                <button class="btn btn-small btn-cancel" onclick="confirmCancel(<?php echo $request['id']; ?>)">
                                    Cancel Request
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📦</div>
                    <div class="empty-text">
                        <?php if ($status_filter !== 'all'): ?>
                            No <?php echo $status_filter; ?> requests found
                        <?php else: ?>
                            You haven't created any requests yet
                        <?php endif; ?>
                    </div>
                    <a href="create-request.php" class="btn btn-primary">Create Your First Request</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Cancel Confirmation Modal -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeCancelModal()">&times;</button>
            <h2 class="modal-title">Cancel Request</h2>
            <p style="color: #666; margin-bottom: 20px;">Are you sure you want to cancel this request? This action cannot be undone.</p>
            <div style="display: flex; gap: 10px;">
                <button class="btn btn-secondary" onclick="closeCancelModal()" style="flex: 1;">No, Keep It</button>
                <button class="btn btn-cancel" onclick="cancelRequest()" style="flex: 1;">Yes, Cancel</button>
            </div>
        </div>
    </div>
    
    <!-- Review Modal -->
    <div id="reviewModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeReviewModal()">&times;</button>
            <h2 class="modal-title">Leave a Review</h2>
            <p style="color: #666; margin-bottom: 20px;">Rate your experience with <strong id="collectorName"></strong></p>
            
            <form id="reviewForm">
                <input type="hidden" id="review_request_id">
                
                <div style="margin-bottom: 25px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: #000;">Rating *</label>
                    <div id="starRating" style="font-size: 40px; cursor: pointer; user-select: none;">
                        <span class="star" data-rating="1">☆</span>
                        <span class="star" data-rating="2">☆</span>
                        <span class="star" data-rating="3">☆</span>
                        <span class="star" data-rating="4">☆</span>
                        <span class="star" data-rating="5">☆</span>
                    </div>
                    <input type="hidden" id="rating" name="rating" value="0">
                    <small style="color: #666;">Click to rate from 1 to 5 stars</small>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #000;">Comment (Optional)</label>
                    <textarea id="comment" name="comment" rows="4" style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-family: inherit;" placeholder="Share your experience..."></textarea>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="button" class="btn" style="flex: 1; background: #e0e0e0; color: #000;" onclick="closeReviewModal()">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;" id="submitReviewBtn">
                        Submit Review
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Request Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <button class="modal-close" onclick="closeDetailsModal()">&times;</button>
            <h2 class="modal-title">Request Details</h2>
            <div id="detailsContent">
                <div style="text-align: center; padding: 40px;">
                    <div style="font-size: 48px;">⏳</div>
                    <p>Loading...</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let requestIdToCancel = null;
        let detailsInterval = null;
        
        function viewRequest(id) {
            document.getElementById('detailsModal').classList.add('active');
            loadRequestDetails(id);
            
            // Auto-refresh every 10 seconds for live updates
            detailsInterval = setInterval(() => {
                loadRequestDetails(id);
            }, 10000);
        }
        
        function loadRequestDetails(id) {
            fetch('<?php echo SITE_URL; ?>/api/get_request_details.php?request_id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayRequestDetails(data.data);
                } else {
                    document.getElementById('detailsContent').innerHTML = 
                        '<div class="alert alert-error">' + data.message + '</div>';
                }
            })
            .catch(error => {
                document.getElementById('detailsContent').innerHTML = 
                    '<div class="alert alert-error">Failed to load details</div>';
            });
        }
        
        function displayRequestDetails(request) {
            const statusColors = {
                'pending': '#ffc107',
                'assigned': '#2196f3',
                'en_route': '#9c27b0',
                'collected': '#ff9800',
                'completed': '#4a7c59',
                'cancelled': '#e74c3c'
            };
            
            let html = '<div style="padding: 20px 0;">';
            
            // Status Badge
            html += '<div style="text-align: center; margin-bottom: 30px;">';
            html += '<span class="badge badge-' + request.status + '" style="font-size: 16px; padding: 8px 20px;">';
            html += request.status.replace('_', ' ').toUpperCase();
            html += '</span></div>';
            
            // Timeline
            html += '<div style="margin-bottom: 30px;">';
            html += '<h3 style="margin-bottom: 15px; color: #000;">Status Timeline</h3>';
            html += '<div style="position: relative; padding-left: 30px;">';
            
            request.timeline.forEach((item, index) => {
                const isLast = index === request.timeline.length - 1;
                html += '<div style="position: relative; margin-bottom: ' + (isLast ? '0' : '25px') + ';">';
                
                // Timeline dot
                html += '<div style="position: absolute; left: -30px; width: 12px; height: 12px; border-radius: 50%; ';
                html += 'background: ' + (item.completed ? statusColors[item.status] || '#4a7c59' : '#e0e0e0') + ';';
                html += 'border: 3px solid #fff; box-shadow: 0 0 0 2px ' + (item.completed ? statusColors[item.status] || '#4a7c59' : '#e0e0e0') + ';"></div>';
                
                // Timeline line
                if (!isLast) {
                    html += '<div style="position: absolute; left: -24px; top: 12px; width: 2px; height: 25px; background: #e0e0e0;"></div>';
                }
                
                html += '<div><strong style="color: ' + (item.completed ? '#000' : '#999') + ';">' + item.label + '</strong><br>';
                if (item.timestamp) {
                    html += '<small style="color: #666;">' + formatDateTime(item.timestamp) + '</small>';
                }
                html += '</div></div>';
            });
            
            html += '</div></div>';
            
            // Request Information
            html += '<div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">';
            html += '<h3 style="margin-bottom: 15px; color: #000;">Request Information</h3>';
            html += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">';
            html += '<div><strong>Request ID:</strong> #' + request.id + '</div>';
            html += '<div><strong>Waste Type:</strong> ' + request.waste_type.charAt(0).toUpperCase() + request.waste_type.slice(1) + '</div>';
            html += '<div><strong>Quantity:</strong> ' + request.quantity + '</div>';
            html += '<div><strong>Amount:</strong> KES ' + parseFloat(request.amount).toFixed(2) + '</div>';
            html += '<div><strong>Pickup Date:</strong> ' + formatDate(request.pickup_date) + '</div>';
            html += '<div><strong>Pickup Time:</strong> ' + formatTime(request.pickup_time) + '</div>';
            html += '</div>';
            html += '<div style="margin-top: 15px;"><strong>Address:</strong><br>' + request.pickup_address + '</div>';
            if (request.special_instructions) {
                html += '<div style="margin-top: 15px;"><strong>Special Instructions:</strong><br>' + request.special_instructions + '</div>';
            }
            html += '</div>';
            
            // Collector Information
            if (request.collector) {
                html += '<div style="background: #e8f5e9; padding: 20px; border-radius: 8px; border-left: 4px solid #4a7c59;">';
                html += '<h3 style="margin-bottom: 15px; color: #2d4a35;">Collector Information</h3>';
                html += '<div><strong>Name:</strong> ' + request.collector.name + '</div>';
                html += '<div><strong>Phone:</strong> ' + request.collector.phone + '</div>';
                html += '<div><strong>Rating:</strong> ' + request.collector.rating + ' ⭐</div>';
                html += '</div>';
            }
            
            html += '</div>';
            
            document.getElementById('detailsContent').innerHTML = html;
        }
        
        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.remove('active');
            if (detailsInterval) {
                clearInterval(detailsInterval);
                detailsInterval = null;
            }
        }
        
        function formatDateTime(datetime) {
            const date = new Date(datetime);
            return date.toLocaleString('en-US', { 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        function formatDate(date) {
            const d = new Date(date);
            return d.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric'
            });
        }
        
        function formatTime(time) {
            const [hours, minutes] = time.split(':');
            const hour = parseInt(hours);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            const displayHour = hour % 12 || 12;
            return displayHour + ':' + minutes + ' ' + ampm;
        }
        
        function confirmCancel(id) {
            requestIdToCancel = id;
            document.getElementById('cancelModal').classList.add('active');
        }
        
        function closeCancelModal() {
            document.getElementById('cancelModal').classList.remove('active');
            requestIdToCancel = null;
        }
        
        function cancelRequest() {
            if (!requestIdToCancel) return;
            
            const alertContainer = document.getElementById('alert-container');
            
            fetch('<?php echo SITE_URL; ?>/api/cancel-request.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'request_id=' + requestIdToCancel
            })
            .then(response => response.json())
            .then(data => {
                closeCancelModal();
                
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    
                    // Reload page after 1 second
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                }
                
                // Scroll to top to show alert
                window.scrollTo({ top: 0, behavior: 'smooth' });
            })
            .catch(error => {
                closeCancelModal();
                alertContainer.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('cancelModal');
            if (event.target === modal) {
                closeCancelModal();
            }
        }
        
    // =========================
    // REVIEW MODAL FUNCTIONS
    // =========================

    function openReviewModal(requestId, collectorName) {
        // Set request ID
        document.getElementById('review_request_id').value = requestId;

        // Set collector name
        document.getElementById('collectorName').textContent = collectorName;

        // Reset rating
        document.getElementById('rating').value = 0;
        document.querySelectorAll('#starRating .star').forEach(star => {
            star.textContent = '☆';
        });

        // Clear comment
        document.getElementById('comment').value = '';

        // Show modal
        document.getElementById('reviewModal').classList.add('active');
    }

    function closeReviewModal() {
        document.getElementById('reviewModal').classList.remove('active');
    }

    // =========================
    // STAR RATING LOGIC
    // =========================
    document.querySelectorAll('#starRating .star').forEach(star => {
        star.addEventListener('click', function () {
            const rating = this.dataset.rating;
            document.getElementById('rating').value = rating;

            document.querySelectorAll('#starRating .star').forEach(s => {
                s.textContent = s.dataset.rating <= rating ? '★' : '☆';
            });
        });
    });

    // =========================
    // SUBMIT REVIEW
    // =========================
    document.getElementById('reviewForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const requestId = document.getElementById('review_request_id').value;
        const rating = document.getElementById('rating').value;
        const comment = document.getElementById('comment').value;

        if (rating === '0') {
            alert('Please select a rating');
            return;
        }

        fetch('<?php echo SITE_URL; ?>/api/submit_review.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `request_id=${requestId}&rating=${rating}&comment=${encodeURIComponent(comment)}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                closeReviewModal();
                alert('Review submitted successfully!');
                location.reload();
            } else {
                alert(data.message || 'Failed to submit review');
            }
        })
        .catch(() => {
            alert('Network error. Try again.');
        });
    });


    </script>
</body>
</html>
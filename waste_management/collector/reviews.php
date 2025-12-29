<?php
// FILE: collector/reviews.php
// PURPOSE: View all reviews received by collector
// WHAT THIS DOES: Shows reviews with ratings and comments

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['collector']);

$user = get_app_user($conn);
$collector_id = $_SESSION['user_id'];

// Get reviews
$reviews_query = "SELECT r.*, u.full_name as resident_name, cr.waste_type, cr.pickup_date
                  FROM reviews r
                  JOIN users u ON r.resident_id = u.id
                  JOIN collection_requests cr ON r.request_id = cr.id
                  WHERE r.collector_id = ? AND r.is_approved = 1
                  ORDER BY r.created_at DESC";
$reviews_stmt = mysqli_prepare($conn, $reviews_query);
mysqli_stmt_bind_param($reviews_stmt, "i", $collector_id);
mysqli_stmt_execute($reviews_stmt);
$reviews = mysqli_stmt_get_result($reviews_stmt);

// Get rating breakdown
$breakdown_query = "SELECT 
                    SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                    SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                    SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                    SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                    SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star,
                    COUNT(*) as total
                    FROM reviews 
                    WHERE collector_id = ? AND is_approved = 1";
$breakdown_stmt = mysqli_prepare($conn, $breakdown_query);
mysqli_stmt_bind_param($breakdown_stmt, "i", $collector_id);
mysqli_stmt_execute($breakdown_stmt);
$breakdown = mysqli_fetch_assoc(mysqli_stmt_get_result($breakdown_stmt));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reviews - <?php echo SITE_NAME; ?></title>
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
        
        .rating-summary {
            background: linear-gradient(135deg, #4a7c59 0%, #2d4a35 100%);
            color: #ffffff;
            padding: 40px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 40px;
            align-items: center;
        }
        
        .overall-rating {
            text-align: center;
        }
        
        .rating-number {
            font-size: 64px;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 10px;
        }
        
        .rating-stars {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .rating-count {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .rating-breakdown {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .rating-bar {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .rating-label {
            font-size: 14px;
            width: 60px;
        }
        
        .bar-container {
            flex: 1;
            height: 10px;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
            overflow: hidden;
        }
        
        .bar-fill {
            height: 100%;
            background: #ffc107;
            border-radius: 5px;
            transition: width 0.3s;
        }
        
        .bar-count {
            font-size: 14px;
            width: 40px;
            text-align: right;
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
        
        .review-card {
            border: 2px solid #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .reviewer-name {
            font-weight: 600;
            color: #000000;
            font-size: 16px;
        }
        
        .review-stars {
            font-size: 18px;
            color: #ffc107;
        }
        
        .review-meta {
            font-size: 13px;
            color: #666;
            margin-bottom: 15px;
        }
        
        .review-comment {
            color: #000000;
            line-height: 1.6;
            font-size: 14px;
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
        
        @media (max-width: 768px) {
            .rating-summary {
                grid-template-columns: 1fr;
                gap: 20px;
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
        <h1 class="page-title">⭐ My Reviews</h1>
        
        <!-- Rating Summary -->
        <div class="rating-summary">
            <div class="overall-rating">
                <div class="rating-number"><?php echo number_format($user['rating'], 1); ?></div>
                <div class="rating-stars">
                    <?php 
                    $fullStars = floor($user['rating']);
                    $halfStar = ($user['rating'] - $fullStars) >= 0.5;
                    
                    for ($i = 0; $i < $fullStars; $i++) echo '★';
                    if ($halfStar) echo '⯨';
                    for ($i = 0; $i < (5 - $fullStars - ($halfStar ? 1 : 0)); $i++) echo '☆';
                    ?>
                </div>
                <div class="rating-count"><?php echo $user['total_reviews']; ?> reviews</div>
            </div>
            
            <div class="rating-breakdown">
                <?php
                $total = $breakdown['total'] ?: 1; // Prevent division by zero
                $stars = [
                    5 => $breakdown['five_star'],
                    4 => $breakdown['four_star'],
                    3 => $breakdown['three_star'],
                    2 => $breakdown['two_star'],
                    1 => $breakdown['one_star']
                ];
                
                foreach ($stars as $star => $count):
                    $percentage = ($count / $total) * 100;
                ?>
                    <div class="rating-bar">
                        <div class="rating-label"><?php echo $star; ?> ★</div>
                        <div class="bar-container">
                            <div class="bar-fill" style="width: <?php echo $percentage; ?>%;"></div>
                        </div>
                        <div class="bar-count"><?php echo $count; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Reviews List -->
        <div class="section">
            <h2 class="section-title">All Reviews</h2>
            
            <?php if (mysqli_num_rows($reviews) > 0): ?>
                <?php while ($review = mysqli_fetch_assoc($reviews)): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="reviewer-name">👤 <?php echo htmlspecialchars($review['resident_name']); ?></div>
                            <div class="review-stars">
                                <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?>
                            </div>
                        </div>
                        
                        <div class="review-meta">
                            📦 Request #<?php echo $review['request_id']; ?> | 
                            🗓️ <?php echo format_date($review['created_at']); ?>
                        </div>
                        
                        <?php if (!empty($review['comment'])): ?>
                            <div class="review-comment">
                                "<?php echo htmlspecialchars($review['comment']); ?>"
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">⭐</div>
                    <div style="font-size: 18px; color: #666; margin-bottom: 10px;">No reviews yet</div>
                    <div style="font-size: 14px; color: #999;">Complete pickups to receive reviews from residents</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
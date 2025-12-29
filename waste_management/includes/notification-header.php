<?php
// FILE: includes/notification-header.php
// PURPOSE: Reusable notification bell component
// WHAT THIS DOES: Shows notification bell with count, dropdown with notifications
// USAGE: Include this file in any dashboard page after navbar

// Assume session is already started and user is logged in
if (!isset($_SESSION['user_id'])) {
    return;
}

$user_id = $_SESSION['user_id'];

// Get unread notification count
$count_query = "SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0";
$count_stmt = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($count_stmt, "i", $user_id);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt));
$unread_count = $count_result['unread_count'];

// Get recent notifications (last 10)
$notif_query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
$notif_stmt = mysqli_prepare($conn, $notif_query);
mysqli_stmt_bind_param($notif_stmt, "i", $user_id);
mysqli_stmt_execute($notif_stmt);
$notifications = mysqli_stmt_get_result($notif_stmt);
?>

<style>
    .notification-wrapper {
        position: relative;
        display: inline-block;
    }
    
    .notification-bell {
        position: relative;
        background: rgba(255,255,255,0.1);
        color: #ffffff;
        border: none;
        padding: 10px 15px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 20px;
        transition: all 0.3s;
    }
    
    .notification-bell:hover {
        background: rgba(255,255,255,0.2);
    }
    
    .notification-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: #e74c3c;
        color: white;
        border-radius: 50%;
        width: 22px;
        height: 22px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        border: 2px solid #4a7c59;
    }
    
    .notification-dropdown {
        position: absolute;
        top: 110%;
        right: 0;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        width: 380px;
        max-height: 500px;
        overflow-y: auto;
        display: none;
        z-index: 1000;
    }
    
    .notification-dropdown.active {
        display: block;
        animation: slideDown 0.3s ease;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .notification-header {
        padding: 15px 20px;
        border-bottom: 2px solid #f8f9fa;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .notification-title {
        font-weight: 700;
        color: #000000;
        font-size: 16px;
    }
    
    .notification-clear {
        color: #4a7c59;
        font-size: 13px;
        cursor: pointer;
        font-weight: 600;
    }
    
    .notification-clear:hover {
        text-decoration: underline;
    }
    
    .notification-list {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .notification-item {
        padding: 15px 20px;
        border-bottom: 1px solid #f8f9fa;
        cursor: pointer;
        transition: background 0.2s;
    }
    
    .notification-item:hover {
        background: #f8f9fa;
    }
    
    .notification-item.unread {
        background: #e8f5e9;
    }
    
    .notification-item-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 5px;
    }
    
    .notification-item-title {
        font-weight: 600;
        color: #000000;
        font-size: 14px;
    }
    
    .notification-item-time {
        font-size: 11px;
        color: #999;
        white-space: nowrap;
    }
    
    .notification-item-message {
        font-size: 13px;
        color: #666;
        line-height: 1.4;
    }
    
    .notification-icon {
        display: inline-block;
        margin-right: 8px;
    }
    
    .notification-empty {
        padding: 60px 20px;
        text-align: center;
        color: #999;
    }
    
    .notification-empty-icon {
        font-size: 48px;
        margin-bottom: 10px;
        opacity: 0.5;
    }
    
    @media (max-width: 768px) {
        .notification-dropdown {
            width: 90vw;
            right: -20px;
        }
    }
</style>

<div class="notification-wrapper">
    <button class="notification-bell" onclick="toggleNotifications()" id="notificationBell">
        🔔
        <?php if ($unread_count > 0): ?>
            <span class="notification-badge" id="notificationBadge"><?php echo $unread_count > 9 ? '9+' : $unread_count; ?></span>
        <?php endif; ?>
    </button>
    
    <div class="notification-dropdown" id="notificationDropdown">
        <div class="notification-header">
            <div class="notification-title">Notifications</div>
            <div class="notification-clear" onclick="clearAllNotifications()">Clear All</div>
        </div>
        
        <div class="notification-list" id="notificationList">
            <?php if (mysqli_num_rows($notifications) > 0): ?>
                <?php while ($notif = mysqli_fetch_assoc($notifications)): ?>
                    <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" 
                         onclick="markAsRead(<?php echo $notif['id']; ?>, '<?php echo $notif['link'] ?? ''; ?>')">
                        <div class="notification-item-header">
                            <div class="notification-item-title">
                                <span class="notification-icon">
                                    <?php
                                    $icons = [
                                        'success' => '✅',
                                        'info' => 'ℹ️',
                                        'warning' => '⚠️',
                                        'error' => '❌'
                                    ];
                                    echo $icons[$notif['type']] ?? '📢';
                                    ?>
                                </span>
                                <?php echo htmlspecialchars($notif['title']); ?>
                            </div>
                            <div class="notification-item-time"><?php echo time_ago($notif['created_at']); ?></div>
                        </div>
                        <div class="notification-item-message">
                            <?php echo htmlspecialchars($notif['message']); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="notification-empty">
                    <div class="notification-empty-icon">🔔</div>
                    <div>No notifications yet</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Toggle notification dropdown
    function toggleNotifications() {
        const dropdown = document.getElementById('notificationDropdown');
        dropdown.classList.toggle('active');
        
        // Load fresh notifications when opened
        if (dropdown.classList.contains('active')) {
            loadNotifications();
        }
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const wrapper = document.querySelector('.notification-wrapper');
        const dropdown = document.getElementById('notificationDropdown');
        
        if (wrapper && !wrapper.contains(e.target)) {
            dropdown.classList.remove('active');
        }
    });
    
    // Mark notification as read
    function markAsRead(notificationId, link) {
        fetch('<?php echo SITE_URL; ?>/api/mark-notification-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'notification_id=' + notificationId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI
                loadNotifications();
                
                // Navigate to link if provided
                if (link && link !== '') {
                    window.location.href = '<?php echo SITE_URL; ?>' + link;
                }
            }
        });
    }
    
    // Clear all read notifications
    function clearAllNotifications() {
        if (!confirm('Clear all read notifications?')) return;
        
        fetch('<?php echo SITE_URL; ?>/api/clear-notifications.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNotifications();
            }
        });
    }
    
    // Load notifications via AJAX
    function loadNotifications() {
        fetch('<?php echo SITE_URL; ?>/api/get-notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update badge
                const badge = document.getElementById('notificationBadge');
                if (data.data.unread_count > 0) {
                    if (badge) {
                        badge.textContent = data.data.unread_count > 9 ? '9+' : data.data.unread_count;
                    } else {
                        const bell = document.getElementById('notificationBell');
                        bell.innerHTML = '🔔 <span class="notification-badge" id="notificationBadge">' + 
                                        (data.data.unread_count > 9 ? '9+' : data.data.unread_count) + '</span>';
                    }
                } else {
                    if (badge) {
                        badge.remove();
                    }
                }
                
                // Update notification list
                const list = document.getElementById('notificationList');
                if (data.data.notifications.length > 0) {
                    list.innerHTML = data.data.notifications.map(notif => {
                        const icons = {
                            'success': '✅',
                            'info': 'ℹ️',
                            'warning': '⚠️',
                            'error': '❌'
                        };
                        const icon = icons[notif.type] || '📢';
                        
                        return `
                            <div class="notification-item ${notif.is_read ? '' : 'unread'}" 
                                 onclick="markAsRead(${notif.id}, '${notif.link || ''}')">
                                <div class="notification-item-header">
                                    <div class="notification-item-title">
                                        <span class="notification-icon">${icon}</span>
                                        ${notif.title}
                                    </div>
                                    <div class="notification-item-time">${notif.time_ago}</div>
                                </div>
                                <div class="notification-item-message">${notif.message}</div>
                            </div>
                        `;
                    }).join('');
                } else {
                    list.innerHTML = `
                        <div class="notification-empty">
                            <div class="notification-empty-icon">🔔</div>
                            <div>No notifications yet</div>
                        </div>
                    `;
                }
            }
        });
    }
    
    // Auto-refresh notifications every 30 seconds
    setInterval(loadNotifications, 30000);
</script>
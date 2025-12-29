<?php
// FILE: admin/manage-users.php
// PURPOSE: Manage all users in the system
// WHAT THIS DOES: View, search, activate/deactivate, change roles

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

// Get filter parameters
$role_filter = sanitize_input($_GET['role'] ?? 'all');
$search = sanitize_input($_GET['search'] ?? '');

// Build query
$query = "SELECT * FROM users WHERE role != 'admin'";

if ($role_filter !== 'all') {
    $query .= " AND role = '" . mysqli_real_escape_string($conn, $role_filter) . "'";
}

if (!empty($search)) {
    $search_term = mysqli_real_escape_string($conn, $search);
    $query .= " AND (full_name LIKE '%$search_term%' OR email LIKE '%$search_term%' OR phone LIKE '%$search_term%')";
}

$query .= " ORDER BY created_at DESC";

$users = mysqli_query($conn, $query);

// Get counts
$counts_query = "SELECT 
                 COUNT(*) as total,
                 SUM(CASE WHEN role = 'resident' THEN 1 ELSE 0 END) as residents,
                 SUM(CASE WHEN role = 'collector' THEN 1 ELSE 0 END) as collectors,
                 SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
                 FROM users 
                 WHERE role != 'admin'";
$counts = mysqli_fetch_assoc(mysqli_query($conn, $counts_query));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?php echo SITE_NAME; ?></title>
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
        
        .filter-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 200px;
            gap: 15px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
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
        
        .users-table-container {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .users-table th {
            text-align: left;
            padding: 15px 12px;
            background: #f8f9fa;
            color: #000000;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .users-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f8f9fa;
            font-size: 14px;
        }
        
        .users-table tr:hover {
            background: #f8f9fa;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            vertical-align: middle;
        }
        
        .user-placeholder {
            display: inline-flex;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #4a7c59;
            color: white;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 10px;
            vertical-align: middle;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-resident { background: #2196f3; color: #ffffff; }
        .badge-collector { background: #ff9800; color: #ffffff; }
        .badge-active { background: #4a7c59; color: #ffffff; }
        .badge-inactive { background: #e74c3c; color: #ffffff; }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            margin-right: 5px;
            transition: all 0.3s;
        }
        
        .btn-activate {
            background: #4a7c59;
            color: white;
        }
        
        .btn-deactivate {
            background: #e74c3c;
            color: white;
        }
        
        .btn-view {
            background: #2196f3;
            color: white;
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
            <h1 class="page-title">👥 Manage Users</h1>
        </div>
        
        <div class="filter-section">
            <div class="filter-tabs" style="margin-bottom: 15px;">
                <a href="?role=all" class="filter-tab <?php echo $role_filter === 'all' ? 'active' : ''; ?>">
                    All Users (<?php echo $counts['total']; ?>)
                </a>
                <a href="?role=resident" class="filter-tab <?php echo $role_filter === 'resident' ? 'active' : ''; ?>">
                    Residents (<?php echo $counts['residents']; ?>)
                </a>
                <a href="?role=collector" class="filter-tab <?php echo $role_filter === 'collector' ? 'active' : ''; ?>">
                    Collectors (<?php echo $counts['collectors']; ?>)
                </a>
            </div>
            
            <form method="GET" action="">
                <div class="filter-grid">
                    <input type="text" name="search" placeholder="Search by name, email or phone..." 
                           value="<?php echo htmlspecialchars($search); ?>" class="search-box">
                    <input type="hidden" name="role" value="<?php echo htmlspecialchars($role_filter); ?>">
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                    <a href="manage-users.php" class="btn" style="background: #e0e0e0; color: #000; text-align: center;">Clear</a>
                </div>
            </form>
        </div>
        
        <div class="users-table-container">
            <div id="alert-container"></div>
            
            <table class="users-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Rating</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td>
                                <?php if (!empty($user['profile_picture'])): ?>
                                    <img src="<?php echo SITE_URL; ?>/uploads/profile-pics/<?php echo $user['profile_picture']; ?>" 
                                         class="user-avatar">
                                <?php else: ?>
                                    <span class="user-placeholder"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></span>
                                <?php endif; ?>
                                <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                📧 <?php echo htmlspecialchars($user['email']); ?><br>
                                📞 <?php echo htmlspecialchars($user['phone']); ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td><?php echo number_format($user['rating'], 1); ?> ⭐</td>
                            <td><?php echo format_date($user['created_at']); ?></td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <button class="action-btn btn-deactivate" 
                                            onclick="toggleUserStatus(<?php echo $user['id']; ?>, 0)">
                                        Deactivate
                                    </button>
                                <?php else: ?>
                                    <button class="action-btn btn-activate" 
                                            onclick="toggleUserStatus(<?php echo $user['id']; ?>, 1)">
                                        Activate
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        function toggleUserStatus(userId, newStatus) {
            const action = newStatus ? 'activate' : 'deactivate';
            if (!confirm(`Are you sure you want to ${action} this user?`)) return;
            
            const formData = new FormData();
            formData.append('user_id', userId);
            formData.append('is_active', newStatus);
            
            fetch('<?php echo SITE_URL; ?>/api/toggle-user-status.php', {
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
            });
        }
    </script>
</body>
</html>
<?php
// FILE: collector/profile.php
// PURPOSE: Collector profile management
// WHAT THIS DOES: Same as resident profile but for collectors

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['collector']);

$user = get_app_user($conn);

if (!$user) {
    header('Location: ' . SITE_URL . '/auth/login.php');
    exit();
}

// Get collector stats
$stats_query = "SELECT 
                COUNT(*) as total_pickups,
                AVG(CASE WHEN cr.status = 'completed' THEN 5 ELSE 0 END) as avg_rating
                FROM assignments a
                JOIN collection_requests cr ON a.request_id = cr.id
                WHERE a.collector_id = ? AND a.status = 'completed'";
$stats_stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stats_stmt, "i", $user['id']);
mysqli_stmt_execute($stats_stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stats_stmt));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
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
        
        .profile-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }
        
        .profile-sidebar {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            height: fit-content;
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #4a7c59;
            margin-bottom: 20px;
        }
        
        .profile-picture-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: #4a7c59;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: bold;
            margin: 0 auto 20px;
            border: 5px solid #2d4a35;
        }
        
        .user-name {
            font-size: 24px;
            font-weight: 600;
            color: #000000;
            margin-bottom: 5px;
        }
        
        .user-role {
            color: #4a7c59;
            font-size: 14px;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .user-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }
        
        .stat-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: 600;
            color: #4a7c59;
        }
        
        .stat-label {
            font-size: 12px;
            color: #000000;
            margin-top: 5px;
        }
        
        /* Rest is same as resident profile */
        .profile-content { background: #ffffff; border-radius: 12px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .tabs { display: flex; border-bottom: 2px solid #e0e0e0; margin-bottom: 30px; }
        .tab { padding: 12px 24px; cursor: pointer; border: none; background: none; font-size: 16px; font-weight: 600; color: #000000; transition: all 0.3s; border-bottom: 3px solid transparent; }
        .tab.active { color: #4a7c59; border-bottom-color: #4a7c59; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #000000; font-weight: 500; font-size: 14px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; transition: all 0.3s; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #4a7c59; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-primary { background: #4a7c59; color: #ffffff; }
        .btn-primary:hover { background: #2d4a35; transform: translateY(-2px); }
        .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }
        .alert { padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #e8f5e9; color: #2d4a35; border: 1px solid #4a7c59; }
        .alert-error { background: #fee; color: #e74c3c; border: 1px solid #e74c3c; }
        .file-upload { position: relative; display: inline-block; cursor: pointer; }
        .file-upload input[type="file"] { position: absolute; opacity: 0; width: 100%; height: 100%; cursor: pointer; }
        .file-upload-label { display: inline-block; padding: 10px 20px; background: #4a7c59; color: #ffffff; border-radius: 8px; font-size: 14px; font-weight: 600; transition: all 0.3s; }
        .file-upload:hover .file-upload-label { background: #2d4a35; }
        .info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; color: #000000; border-left: 4px solid #4a7c59; }
        
        @media (max-width: 768px) {
            .profile-grid { grid-template-columns: 1fr; }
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
        <div class="profile-grid">
            <div class="profile-sidebar">
                <?php if (!empty($user['profile_picture'])): ?>
                    <img src="<?php echo SITE_URL; ?>/uploads/profile-pics/<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                         alt="Profile Picture" class="profile-picture" id="profilePicturePreview">
                <?php else: ?>
                    <div class="profile-picture-placeholder" id="profilePicturePreview">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                
                <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                <div class="user-role"><?php echo htmlspecialchars($user['role']); ?></div>
                
                <div class="user-stats">
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $stats['total_pickups']; ?></div>
                        <div class="stat-label">Pickups</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo number_format($user['rating'], 1); ?> ⭐</div>
                        <div class="stat-label">Rating</div>
                    </div>
                </div>
            </div>
            
            <div class="profile-content">
                <div class="tabs">
                    <button class="tab active" onclick="switchTab('info')">Profile Information</button>
                    <button class="tab" onclick="switchTab('security')">Security</button>
                </div>
                
                <div id="info-tab" class="tab-content active">
                    <div id="profile-alert"></div>
                    <form id="profileForm" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Profile Picture</label>
                            <div class="file-upload">
                                <input type="file" name="profile_picture" accept="image/*" id="profilePictureInput">
                                <span class="file-upload-label">Choose Picture</span>
                            </div>
                            <small style="color: #666; display: block; margin-top: 5px;">Max 5MB (JPG, PNG)</small>
                        </div>
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <small style="color: #666;">Email cannot be changed</small>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Your Base Location (for nearest pickup assignments)</label>
                            <small style="display: block; margin-bottom: 10px;">
                                📍 Set your home/office location. This helps us assign pickups near you.
                            </small>
                            <div id="collectorMap" style="width: 100%; height: 300px; border-radius: 8px; border: 2px solid #e0e0e0; margin-bottom: 10px;"></div>
                            <button type="button" class="btn btn-info" onclick="setCurrentLocation()" style="margin-bottom: 10px;">
                                📍 Use My Current Location
                            </button>
                            <div style="padding: 10px; background: #f8f9fa; border-radius: 5px; font-size: 13px;">
                                <strong>Current Location:</strong><br>
                                Latitude: <span id="display_lat"><?php echo $user['latitude'] ?? 'Not set'; ?></span> | 
                                Longitude: <span id="display_lng"><?php echo $user['longitude'] ?? 'Not set'; ?></span>
                            </div>
                        </div>
                        
                        <input type="hidden" name="latitude" id="latitude" value="<?php echo $user['latitude'] ?? ''; ?>">
                        <input type="hidden" name="longitude" id="longitude" value="<?php echo $user['longitude'] ?? ''; ?>">
                        
                        <button type="submit" class="btn btn-primary" id="profileSubmitBtn">Update Profile</button>
                    </form>
                </div>
                
                <div id="security-tab" class="tab-content">
                    <div id="password-alert"></div>
                    <div class="info-box">🔒 Change your password regularly to keep your account secure.</div>
                    <form id="passwordForm">
                        <div class="form-group">
                            <label for="current_password">Current Password *</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password *</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <small style="color: #666;">Min 8 characters, uppercase, lowercase, number, special char</small>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-primary" id="passwordSubmitBtn">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let collectorMap = null;
        let collectorMarker = null;
        
        // Initialize map
        window.addEventListener('load', function() {
            const lat = <?php echo !empty($user['latitude']) ? $user['latitude'] : DEFAULT_LAT; ?>;
            const lng = <?php echo !empty($user['longitude']) ? $user['longitude'] : DEFAULT_LNG; ?>;
            
            collectorMap = L.map('collectorMap').setView([lat, lng], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(collectorMap);
            
            collectorMarker = L.marker([lat, lng], { draggable: true }).addTo(collectorMap);
            collectorMarker.bindPopup('Your Base Location - Drag to adjust').openPopup();
            
            collectorMarker.on('dragend', function(e) {
                const pos = collectorMarker.getLatLng();
                updateCollectorLocation(pos.lat, pos.lng);
            });
            
            collectorMap.on('click', function(e) {
                collectorMarker.setLatLng(e.latlng);
                updateCollectorLocation(e.latlng.lat, e.latlng.lng);
            });
        });
        
        function updateCollectorLocation(lat, lng) {
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            document.getElementById('display_lat').textContent = lat.toFixed(6);
            document.getElementById('display_lng').textContent = lng.toFixed(6);
        }
        
        function setCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        
                        collectorMap.setView([lat, lng], 16);
                        collectorMarker.setLatLng([lat, lng]);
                        updateCollectorLocation(lat, lng);
                        
                        alert('Location updated to your current position!');
                    },
                    function(error) {
                        alert('Error getting location: ' + error.message);
                    }
                );
            } else {
                alert('Geolocation is not supported by your browser');
            }
        }
    
        // Tab switching function...
        function switchTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            event.target.classList.add('active');
            document.getElementById(tab + '-tab').classList.add('active');
        }
        
        document.getElementById('profilePictureInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePicturePreview').innerHTML = '<img src="' + e.target.result + '" class="profile-picture">';
                };
                reader.readAsDataURL(file);
            }
        });
        
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = document.getElementById('profileSubmitBtn');
            const alertContainer = document.getElementById('profile-alert');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Updating...';
            
            fetch('<?php echo SITE_URL; ?>/api/update_profile.php', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    if (data.data && data.data.user) {
                        document.querySelector('.user-name').textContent = data.data.user.full_name;
                    }
                    setTimeout(() => { alertContainer.innerHTML = ''; }, 5000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                }
                submitBtn.disabled = false;
                submitBtn.textContent = 'Update Profile';
            });
        });
        
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = document.getElementById('passwordSubmitBtn');
            const alertContainer = document.getElementById('password-alert');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Changing...';
            
            fetch('<?php echo SITE_URL; ?>/api/change-password.php', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    this.reset();
                    setTimeout(() => { alertContainer.innerHTML = ''; }, 5000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                }
                submitBtn.disabled = false;
                submitBtn.textContent = 'Change Password';
            });
        });
    </script>
</body>
</html>
<?php
// FILE: resident/profile.php
// PURPOSE: User profile management page
// WHAT THIS DOES: Allows users to view and update their profile information

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

// Get current user data
$user = get_app_user($conn);

if (!$user) {
    header('Location: ' . SITE_URL . '/auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #000000;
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
        
        .navbar a {
            color: #ffffff;
            text-decoration: none;
            margin-left: 20px;
        }
        
        .navbar a:hover {
            text-decoration: underline;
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
        
        .profile-content {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 30px;
        }
        
        .tab {
            padding: 12px 24px;
            cursor: pointer;
            border: none;
            background: none;
            font-size: 16px;
            font-weight: 600;
            color: #000000;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }
        
        .tab.active {
            color: #4a7c59;
            border-bottom-color: #4a7c59;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #000000;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4a7c59;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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
        
        .btn-primary:hover {
            background: #2d4a35;
            transform: translateY(-2px);
        }
        
        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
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
        
        .file-upload {
            position: relative;
            display: inline-block;
            cursor: pointer;
        }
        
        .file-upload input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-upload-label {
            display: inline-block;
            padding: 10px 20px;
            background: #4a7c59;
            color: #ffffff;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .file-upload:hover .file-upload-label {
            background: #2d4a35;
        }
        
        .info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #000000;
            border-left: 4px solid #4a7c59;
        }

        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🌱 <?php echo SITE_NAME; ?></h1>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="profile.php">Profile</a>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="profile-grid">
            <!-- Sidebar -->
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
                        <div class="stat-number">0</div>
                        <div class="stat-label">Requests</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo number_format($user['rating'], 1); ?> ⭐</div>
                        <div class="stat-label">Rating</div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="profile-content">
                <div class="tabs">
                    <button class="tab active" onclick="switchTab('info')">Profile Information</button>
                    <button class="tab" onclick="switchTab('security')">Security</button>
                </div>
                
                <!-- Profile Information Tab -->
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
                        
                        <button type="submit" class="btn btn-primary" id="profileSubmitBtn">Update Profile</button>
                    </form>
                </div>
                
                <!-- Security Tab -->
                <div id="security-tab" class="tab-content">
                    <div id="password-alert"></div>
                    
                    <div class="info-box">
                        🔒 Change your password regularly to keep your account secure.
                    </div>
                    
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
    
    <script>
        // Tab switching
        function switchTab(tab) {
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab
            event.target.classList.add('active');
            document.getElementById(tab + '-tab').classList.add('active');
        }
        
        // Profile picture preview
        document.getElementById('profilePictureInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profilePicturePreview');
                    preview.innerHTML = '<img src="' + e.target.result + '" class="profile-picture">';
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Profile form submission
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('profileSubmitBtn');
            const alertContainer = document.getElementById('profile-alert');
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Updating...';
            
            const formData = new FormData(this);
            
            fetch('<?php echo SITE_URL; ?>/api/update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    
                    // Update sidebar name
                    if (data.data && data.data.user) {
                        document.querySelector('.user-name').textContent = data.data.user.full_name;
                    }
                    
                    setTimeout(() => {
                        alertContainer.innerHTML = '';
                    }, 5000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                }
                
                submitBtn.disabled = false;
                submitBtn.textContent = 'Update Profile';
            })
            .catch(error => {
                alertContainer.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Update Profile';
            });
        });
        
        // Password form submission
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('passwordSubmitBtn');
            const alertContainer = document.getElementById('password-alert');
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Changing...';
            
            const formData = new FormData(this);
            
            fetch('<?php echo SITE_URL; ?>/api/change_password.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    this.reset();
                    
                    setTimeout(() => {
                        alertContainer.innerHTML = '';
                    }, 5000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                }
                
                submitBtn.disabled = false;
                submitBtn.textContent = 'Change Password';
            })
            .catch(error => {
                alertContainer.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Change Password';
            });
        });
    </script>
</body>
</html>
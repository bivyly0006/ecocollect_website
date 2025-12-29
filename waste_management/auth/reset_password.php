<?php
// FILE: auth/reset-password.php
// PURPOSE: Reset password form - user enters new password
// WHAT THIS DOES: Validates token, allows user to set new password

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

start_secure_session();

// Redirect if already logged in
if (is_logged_in()) {
    $role = $_SESSION['role'];
    header('Location: ' . SITE_URL . '/' . $role . '/dashboard.php');
    exit();
}

// Get token from URL
$token = sanitize_input($_GET['token'] ?? '');

if (empty($token)) {
    header('Location: ' . SITE_URL . '/auth/login.php');
    exit();
}

// Verify token exists and hasn't expired
$query = "SELECT email, expires_at FROM password_resets WHERE token = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    $token_error = "Invalid or expired reset token.";
} else {
    $reset_data = mysqli_fetch_assoc($result);
    if (strtotime($reset_data['expires_at']) < time()) {
        $token_error = "This reset link has expired. Please request a new one.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #4a7c59 0%, #2d4a35 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .reset-container {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 450px;
            width: 100%;
            padding: 40px;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo h1 {
            color: #4a7c59;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .logo p {
            color: #000000;
            font-size: 14px;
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
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #4a7c59;
        }
        
        .btn-reset {
            width: 100%;
            padding: 14px;
            background: #4a7c59;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 15px;
        }
        
        .btn-reset:hover {
            background: #2d4a35;
            transform: translateY(-2px);
        }
        
        .btn-reset:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #fee;
            color: #e74c3c;
            border: 1px solid #e74c3c;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2d4a35;
            border: 1px solid #4a7c59;
        }
        
        .back-link {
            text-align: center;
            color: #000000;
            font-size: 14px;
        }
        
        .back-link a {
            color: #4a7c59;
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link a:hover {
            color: #2d4a35;
            text-decoration: underline;
        }
        
        .password-strength {
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s;
        }
        
        .strength-weak { background: #e74c3c; width: 33%; }
        .strength-medium { background: #ffc107; width: 66%; }
        .strength-strong { background: #4a7c59; width: 100%; }
        
        .password-requirements {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 12px;
            color: #000000;
        }
        
        .password-requirements ul {
            margin: 8px 0 0 20px;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="logo">
            <h1>🔑 Reset Password</h1>
            <p>Enter your new password below</p>
        </div>
        
        <?php if (isset($token_error)): ?>
            <div class="alert alert-error"><?php echo $token_error; ?></div>
            <div class="back-link">
                <a href="forgot-password.php">Request New Reset Link</a> | 
                <a href="login.php">Back to Login</a>
            </div>
        <?php else: ?>
            <div id="alert-container"></div>
            
            <form id="resetForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required autofocus>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="password-requirements">
                        <strong>Password must contain:</strong>
                        <ul>
                            <li>At least 8 characters</li>
                            <li>One uppercase letter (A-Z)</li>
                            <li>One lowercase letter (a-z)</li>
                            <li>One number (0-9)</li>
                            <li>One special character (!@#$%^&*)</li>
                        </ul>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn-reset" id="submitBtn">Reset Password</button>
            </form>
            
            <div class="back-link">
                <a href="login.php">← Back to Login</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Password strength indicator
        document.getElementById('password')?.addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strengthBar');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'password-strength-bar';
            if (strength < 3) {
                strengthBar.classList.add('strength-weak');
            } else if (strength < 5) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        });
        
        // Form submission
        document.getElementById('resetForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const alertContainer = document.getElementById('alert-container');
            
            // Disable button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Resetting Password...';
            
            // Get form data
            const formData = new FormData(this);
            
            // Send AJAX request
            fetch('<?php echo SITE_URL; ?>/api/reset_password.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    this.reset();
                    
                    // Redirect to login after 2 seconds
                    setTimeout(() => {
                        window.location.href = '<?php echo SITE_URL; ?>/auth/login.php';
                    }, 2000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Reset Password';
                }
            })
            .catch(error => {
                alertContainer.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Reset Password';
            });
        });
    </script>
</body>
</html>
<?php
// FILE: auth/forgot-password.php
// PURPOSE: Forgot password form - request password reset
// WHAT THIS DOES: User enters email, system generates token and sends reset link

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo SITE_NAME; ?></title>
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
        
        .forgot-container {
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
            line-height: 1.6;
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
        
        .info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border: 1px solid #e0e0e0;
            color: #000000;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="logo">
            <h1>🔒 Forgot Password?</h1>
            <p>No worries! Enter your email and we'll send you reset instructions.</p>
        </div>
        
        <div id="alert-container"></div>
        
        <form id="forgotForm">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your registered email" required autofocus>
            </div>
            
            <button type="submit" class="btn-reset" id="submitBtn">Send Reset Link</button>
        </form>
        
       
        
        <div class="back-link">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>
    
    <script>
        document.getElementById('forgotForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const alertContainer = document.getElementById('alert-container');
            const infoBox = document.getElementById('infoBox');
            
            // Disable button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
            
            // Get form data
            const formData = new FormData(this);
            
            // Send AJAX request
            fetch('<?php echo SITE_URL; ?>/api/forgot_password.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    this.reset();
                    infoBox.style.display = 'block';
                    
                    // Show reset link in console for development
                    if (data.data && data.data.reset_link) {
                        console.log('=================================');
                        console.log('PASSWORD RESET LINK (DEV MODE):');
                        console.log(data.data.reset_link);
                        console.log('=================================');
                    }
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                }
                
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Reset Link';
            })
            .catch(error => {
                alertContainer.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Reset Link';
            });
        });
    </script>
</body>
</html>
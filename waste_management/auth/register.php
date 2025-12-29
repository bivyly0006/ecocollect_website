<?php
// FILE: auth/register.php
// PURPOSE: User registration form
// WHAT THIS DOES: Displays registration form and handles submission via AJAX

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
    <title>Register - <?php echo SITE_NAME; ?></title>
    <style>
        /* --- existing CSS remains unchanged --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #4a7c59 0%, #2d4a35 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .register-container { background: #ffffff; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); max-width: 500px; width: 100%; padding: 40px; }
        .logo { text-align: center; margin-bottom: 30px; }
        .logo h1 { color: #4a7c59; font-size: 28px; margin-bottom: 10px; }
        .logo p { color: #000000; font-size: 14px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #000000; font-weight: 500; font-size: 14px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; transition: all 0.3s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #4a7c59; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn-register { width: 100%; padding: 14px; background: #4a7c59; color: #ffffff; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-register:hover { background: #2d4a35; transform: translateY(-2px); }
        .btn-register:disabled { opacity: 0.6; cursor: not-allowed; }
        .alert { padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert-error { background: #fee; color: #e74c3c; border: 1px solid #e74c3c; }
        .alert-success { background: #e8f5e9; color: #2d4a35; border: 1px solid #4a7c59; }
        .login-link { text-align: center; margin-top: 20px; color: #000000; font-size: 14px; }
        .login-link a { color: #4a7c59; text-decoration: none; font-weight: 600; }
        .login-link a:hover { color: #2d4a35; text-decoration: underline; }
        .password-strength { height: 4px; background: #e0e0e0; border-radius: 2px; margin-top: 8px; overflow: hidden; }
        .password-strength-bar { height: 100%; width: 0%; transition: all 0.3s; }
        .strength-weak { background: #e74c3c; width: 33%; }
        .strength-medium { background: #ffc107; width: 66%; }
        .strength-strong { background: #4a7c59; width: 100%; }

        /* --- New Checkbox Styling --- */
        .form-group.terms {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }
        .form-group.terms input[type="checkbox"] {
            width: 16px;
            height: 16px;
        }
        .form-group.terms a {
            color: #4a7c59;
            text-decoration: none;
            font-weight: 600;
        }
        .form-group.terms a:hover {
            color: #2d4a35;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <h1>🌱 <?php echo SITE_NAME; ?></h1>
            <p>Create your account</p>
        </div>

        <div id="alert-container"></div>

        <form id="registerForm">
            <!-- existing form fields -->
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" placeholder="0712345678" required>
            </div>
            <div class="form-group">
                <label for="role">Register as *</label>
                <select id="role" name="role" required>
                    <option value="resident">Resident (Request Pickups)</option>
                    <option value="collector">Collector (Provide Service)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="address">Address (Optional)</label>
                <textarea id="address" name="address" placeholder="Enter your address..."></textarea>
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required>
                <div class="password-strength">
                    <div class="password-strength-bar" id="strengthBar"></div>
                </div>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <!-- NEW: Privacy Policy & Terms Checkbox -->
            <div class="form-group terms">
                <input type="checkbox" id="agree_terms" name="agree_terms" required>
                <label for="agree_terms">
                    I agree to the 
                    <a href="privacy-policy.php" target="_blank">Privacy Policy</a> and 
                    <a href="terms-of-service.php" target="_blank">Terms of Service</a>
                </label>
            </div>

            <button type="submit" class="btn-register" id="submitBtn">Create Account</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>

    <script>
        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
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
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            const alertContainer = document.getElementById('alert-container');

            // Disable button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating Account...';

            // Ensure terms are checked
            if (!document.getElementById('agree_terms').checked) {
                alertContainer.innerHTML = '<div class="alert alert-error">You must agree to the Privacy Policy and Terms of Service.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Create Account';
                return;
            }

            // Get form data
            const formData = new FormData(this);

            // Send AJAX request
            fetch('<?php echo SITE_URL; ?>/api/register.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    this.reset();
                    
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = data.data.redirect;
                    }, 2000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Create Account';
                }
            })
            .catch(error => {
                alertContainer.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Create Account';
            });
        });
    </script>
</body>
</html>

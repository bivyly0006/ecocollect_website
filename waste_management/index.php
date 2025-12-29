<?php
session_start();
require_once 'config/database.php';
require_once 'config/config.php';

// Redirect logged-in users to their dashboard
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_role']) {
        case 'Admin':
            header("Location: admin/dashboard.php");
            break;
        case 'Collector':
            header("Location: collector/dashboard.php");
            break;
        case 'Resident':
            header("Location: resident/dashboard.php");
            break;
        default:
            header("Location: auth/login.php");
    }
    exit();
}

$page_title = SITE_NAME . " - Sustainable Waste Management";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #3f7d5a 0%, #1f3d2b 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Animations */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header */
        .header {
            background: rgba(0, 0, 0, 0.35);
            backdrop-filter: blur(12px);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .header h1 {
            color: white;
            font-size: 26px;
            letter-spacing: 1px;
        }

        .header-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 32px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid white;
        }

        .btn-outline {
            background: transparent;
            color: white;
        }

        .btn-outline:hover {
            background: white;
            color: #3f7d5a;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }

        .btn-solid {
            background: white;
            color: #3f7d5a;
        }

        .btn-solid:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        }

        /* Hero Section */
        .hero {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
            text-align: center;
            color: white;
            background: linear-gradient(
                rgba(0,0,0,0.35),
                rgba(0,0,0,0.6)
            );
        }

        .hero-content {
            max-width: 850px;
            animation: fadeUp 1s ease;
        }

        .hero h2 {
            font-size: 52px;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .hero p {
            font-size: 20px;
            margin-bottom: 40px;
            opacity: 0.95;
            max-width: 650px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Features Section */
        .features {
            background: #f9fafb;
            padding: 90px 40px;
        }

        .features-container {
            max-width: 1200px;
            margin: auto;
        }

        .features h3 {
            text-align: center;
            font-size: 38px;
            color: #2f2f2f;
            margin-bottom: 60px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 40px;
        }

        .feature-card {
            background: white;
            padding: 35px 30px;
            border-radius: 18px;
            text-align: center;
            transition: all 0.4s ease;
            border: 1px solid #eee;
            animation: fadeUp 0.8s ease;
        }

        .feature-card:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 25px 45px rgba(63,125,90,0.25);
        }

        .feature-icon {
            background: #eaf5ee;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            line-height: 90px;
            font-size: 42px;
            margin: 0 auto 25px;
        }

        .feature-card h4 {
            color: #3f7d5a;
            font-size: 22px;
            margin-bottom: 15px;
        }

        .feature-card p {
            color: #666;
            line-height: 1.6;
            font-size: 15px;
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, #000, #111);
            color: white;
            text-align: center;
            padding: 35px 20px;
        }

        .footer-links {
            margin-top: 15px;
        }

        .footer-links a {
            color: #3f7d5a;
            text-decoration: none;
            margin: 0 15px;
            font-weight: 500;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }

            .hero h2 {
                font-size: 34px;
            }

            .hero p {
                font-size: 16px;
            }

            .features {
                padding: 60px 20px;
            }

            .feature-icon {
                width: 70px;
                height: 70px;
                line-height: 70px;
                font-size: 36px;
            }
        }
    </style>
</head>

<body>

<!-- Header -->
<div class="header">
    <h1>🌱 <?php echo SITE_NAME; ?></h1>
    <div class="header-buttons">
        <a href="auth/login.php" class="btn btn-outline">Login</a>
        <a href="auth/register.php" class="btn btn-solid">Sign Up</a>
    </div>
</div>

<!-- Hero Section -->
<div class="hero">
    <div class="hero-content">
        <h2>🌍 Sustainable Waste Management Made Simple</h2>
        <p>
            Connect with trusted local waste collectors. Schedule pickups, track collections,
            and help create a cleaner, greener environment.
        </p>
    </div>
</div>

<!-- Features Section -->
<div class="features" id="features">
    <div class="features-container">
        <h3>Why Choose EcoCollect?</h3>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📅</div>
                <h4>Easy Scheduling</h4>
                <p>Book waste pickups at your convenience with a simple, fast scheduling system.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">📍</div>
                <h4>GPS Tracking</h4>
                <p>Track your collector in real time and know exactly when they will arrive.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">♻️</div>
                <h4>Waste Sorting</h4>
                <p>Support recycling by categorizing waste into recyclable, organic, and general.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">💳</div>
                <h4>Secure Payments</h4>
                <p>Pay easily via M-Pesa with transparent and affordable pricing.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">⭐</div>
                <h4>Rate & Review</h4>
                <p>Rate collectors and help maintain reliable, high-quality services.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🌱</div>
                <h4>Eco-Friendly</h4>
                <p>Contribute to environmental sustainability through responsible waste management.</p>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<div class="footer">
    <p>&copy; <?php echo date('Y'); ?> EcoCollect. All rights reserved.</p>
    <p style="color:#3f7d5a;font-size:14px;">Sustainable Waste Management Solution</p>

    <div class="footer-links">
        <a href="about.php">About Us</a>
        <a href="contact.php">Contact</a>
    </div>
</div>

</body>
</html>


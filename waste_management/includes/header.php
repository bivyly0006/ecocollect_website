<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : SITE_NAME; ?></title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            min-height: 100vh;
        }

        /* Header Styles */
        .header {
            background-color: #000000;
            color: white;
            padding: 20px 40px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-subtitle {
            font-size: 12px;
            color: #4a7c59;
            font-weight: normal;
            margin-top: 2px;
        }

        /* Navigation */
        .nav {
            background-color: #4a7c59;
            box-shadow: 0 2px 4px rgba(74,124,89,0.1);
        }

        .nav-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-left,
        .nav-right {
            display: flex;
            align-items: center;
        }

        .nav a {
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
        }

        .nav a:hover,
        .nav a.active {
            background-color: #2d4a35;
        }

        .nav a.active {
            border-bottom: 3px solid #ffffff;
        }

        .nav a.logout-btn {
            background-color: #e74c3c;
            border-radius: 5px;
            padding: 10px 20px;
            margin-left: 10px;
        }

        .nav a.logout-btn:hover {
            background-color: #c0392b;
        }

        /* User Info */
        .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
            color: white;
            padding: 10px 20px;
            background-color: rgba(255,255,255,0.1);
            border-radius: 20px;
            font-size: 14px;
            margin-right: 10px;
        }

        .user-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background-color: white;
            color: #4a7c59;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 12px;
        }

        .role-badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 10px;
            background-color: rgba(255,255,255,0.2);
            text-transform: uppercase;
            font-weight: 600;
        }

        /* Main Container */
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 30px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            min-height: calc(100vh - 200px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header {
                padding: 15px 20px;
            }

            .header-subtitle {
                display: none;
            }

            .nav-content {
                flex-direction: column;
                padding: 0;
            }

            .nav-left,
            .nav-right {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }

            .nav a {
                padding: 12px 15px;
                font-size: 13px;
            }

            .user-info {
                margin: 10px 0;
                font-size: 12px;
            }

            .container {
                margin: 15px;
                padding: 15px;
            }
        }

        /* Logo */
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo img {
            max-width: 60px;
            height: auto;
            margin-bottom: 10px;
        }
    </style>

    <?php
        $current_page = basename($_SERVER['PHP_SELF']);
    ?>
</head>

<body>

<div class="header">
    <div class="header-content">
        <div class="logo">
            <img src="assets/images/logo.png" alt="<?php echo SITE_NAME; ?> Logo">
            <div class="header-subtitle">Sustainable Waste Management Solution</div>
        </div>
    </div>
</div>

<div class="nav">
    <div class="nav-content">

        <div class="nav-left">
            <?php if (isset($_SESSION['user_id'])): ?>

                <?php if ($_SESSION['user_role'] === 'Admin'): ?>
                    <a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="<?= $current_page=='dashboard.php'?'active':'' ?>">📊 Dashboard</a>
                    <a href="<?php echo SITE_URL; ?>/admin/users.php" class="<?= $current_page=='users.php'?'active':'' ?>">👥 Users</a>

                <?php elseif ($_SESSION['user_role'] === 'Collector'): ?>
                    <a href="<?php echo SITE_URL; ?>/collector/dashboard.php" class="<?= $current_page=='dashboard.php'?'active':'' ?>">📊 Dashboard</a>

                <?php elseif ($_SESSION['user_role'] === 'Resident'): ?>
                    <a href="<?php echo SITE_URL; ?>/resident/dashboard.php" class="<?= $current_page=='dashboard.php'?'active':'' ?>">📊 Dashboard</a>
                <?php endif; ?>

            <?php else: ?>
                <a href="<?php echo SITE_URL; ?>">🏠 Home</a>
                <a href="<?php echo SITE_URL; ?>/about.php">ℹ️ About</a>
                <a href="<?php echo SITE_URL; ?>/contact.php">📧 Contact</a>
            <?php endif; ?>
        </div>

        <div class="nav-right">
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper($_SESSION['user_name'][0]); ?>
                    </div>
                    <div>
                        <div><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div class="role-badge"><?php echo htmlspecialchars($_SESSION['user_role']); ?></div>
                    </div>
                </div>
                <a href="<?php echo SITE_URL; ?>/auth/logout.php" class="logout-btn">🚪 Logout</a>
            <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/auth/login.php">🔐 Login</a>
                <a href="<?php echo SITE_URL; ?>/register.php">✨ Register</a>
            <?php endif; ?>
        </div>

    </div>
</div>

<div class="container">
    <!-- Page content goes here -->
</div>

</body>
</html>

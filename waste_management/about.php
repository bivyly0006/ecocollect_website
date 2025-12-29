<?php
$page_title = "About Us - EcoCollect";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>

    <style>
        body {
            margin: 0;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background: #f8f9fa;
            color: #000000;
        }

        .header {
            background: #4a7c59;
            color: #ffffff;
            padding: 20px 40px;
        }

        .header h1 {
            margin: 0;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            padding: 60px 20px;
        }

        .section {
            margin-bottom: 50px;
        }

        .section h2 {
            color: #4a7c59;
            margin-bottom: 15px;
            font-size: 32px;
        }

        .section p {
            line-height: 1.8;
            font-size: 16px;
        }

        .values {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .value-card {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .value-card h3 {
            color: #2d4a35;
            margin-bottom: 10px;
        }

        .footer {
            background: #000000;
            color: #ffffff;
            text-align: center;
            padding: 25px;
        }

        .footer a {
            color: #4a7c59;
            text-decoration: none;
            margin: 0 10px;
        }
    </style>
</head>

<body>

<div class="header">
    <h1>🌱 EcoCollect</h1>
</div>

<div class="container">
    <div class="section">
        <h2>Who We Are</h2>
        <p>
            EcoCollect is a sustainable waste management platform designed to connect
            residents with trusted waste collectors. Our goal is to make waste disposal
            efficient, transparent, and environmentally responsible.
        </p>
    </div>

    <div class="section">
        <h2>Our Mission</h2>
        <p>
            To promote cleaner communities by leveraging technology to improve waste
            collection, encourage recycling, and support eco-friendly practices.
        </p>
    </div>

    <div class="section">
        <h2>Our Core Values</h2>
        <div class="values">
            <div class="value-card">
                <h3>🌍 Sustainability</h3>
                <p>We prioritize environmentally responsible waste management.</p>
            </div>
            <div class="value-card">
                <h3>🤝 Trust</h3>
                <p>We connect residents with verified, reliable waste collectors.</p>
            </div>
            <div class="value-card">
                <h3>⚙️ Innovation</h3>
                <p>We use technology to simplify waste collection and tracking.</p>
            </div>
        </div>
    </div>
</div>

<div class="footer">
    <p>&copy; <?php echo date('Y'); ?> EcoCollect</p>
    <a href="index.php">Home</a>
    <a href="contact.php">Contact</a>
</div>

</body>
</html>

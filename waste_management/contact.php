<?php
$page_title = "Contact Us - EcoCollect";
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

        /* Header */
        .header {
            background: #4a7c59;
            color: #ffffff;
            padding: 20px 40px;
        }

        .header h1 {
            margin: 0;
        }

        /* Container */
        .container {
            max-width: 800px;
            margin: auto;
            padding: 60px 20px;
        }

        h2 {
            color: #4a7c59;
            margin-bottom: 10px;
        }

        p {
            margin-bottom: 30px;
            line-height: 1.6;
        }

        /* Success Message */
        .success-message {
            background: #4a7c59;
            color: #ffffff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        /* Form */
        form {
            background: #ffffff;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border-radius: 6px;
            border: 1px solid #ccc;
            margin-bottom: 20px;
            font-size: 14px;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: #4a7c59;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        button {
            background: #4a7c59;
            color: #ffffff;
            padding: 14px 32px;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        button:hover {
            background: #2d4a35;
        }

        /* Contact Info */
        .info {
            margin-top: 40px;
        }

        .info p {
            margin: 8px 0;
        }

        /* Footer */
        .footer {
            background: #000000;
            color: #ffffff;
            text-align: center;
            padding: 25px;
            margin-top: 60px;
        }

        .footer a {
            color: #4a7c59;
            text-decoration: none;
            margin: 0 10px;
        }

        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<!-- Header -->
<div class="header">
    <h1>📞 Contact EcoCollect</h1>
</div>

<div class="container">

    <h2>Get in Touch</h2>
    <p>
        Have questions, feedback, or need support? Send us a message and we’ll respond as soon as possible.
    </p>

    <!-- Success Message -->
    <?php if (isset($_GET['success'])): ?>
        <div class="success-message">
            ✅ Your message has been sent successfully. We’ll get back to you soon.
        </div>
    <?php endif; ?>

    <!-- Contact Form -->
    <form method="post" action="process_contact.php">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" required>

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" required>

        <label for="message">Message</label>
        <textarea id="message" name="message" required></textarea>

        <button type="submit">Send Message</button>
    </form>

    <!-- Contact Info -->
    <div class="info">
        <p><strong>Email:</strong> support@ecocollect.com</p>
        <p><strong>Phone:</strong> +254 700 000 000</p>
        <p><strong>Location:</strong> Nairobi, Kenya</p>
    </div>

</div>

<!-- Footer -->
<div class="footer">
    <p>&copy; <?php echo date('Y'); ?> EcoCollect</p>
    <a href="index.php">Home</a>
    <a href="about.php">About</a>
</div>

</body>
</html>

<?php
require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

// Fetch all contact messages
$result = $conn->query(
    "SELECT * FROM contact_messages ORDER BY created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Messages | Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        body {
            margin: 0;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background: #f8f9fa;
            color: #000000;
        }

        /* Navbar */
        .navbar {
            background: #000000;
            color: #ffffff;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            font-size: 18px;
            font-weight: 700;
        }

        .nav-right a {
            color: #ffffff;
            text-decoration: none;
            margin-left: 25px;
            font-weight: 600;
            position: relative;
        }

        .nav-right a:hover {
            color: #ffc107;
        }

        .nav-right a.active {
            color: #4a7c59;
        }

        .nav-right a.logout {
            color: #e74c3c;
        }

        /* Container */
        .container {
            padding: 40px;
            max-width: 1200px;
            margin: auto;
        }

        h2 {
            color: #4a7c59;
            margin-bottom: 20px;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        th, td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #4a7c59;
            color: #ffffff;
        }

        tr.unread {
            background: #fffbe6;
        }

        /* Badges */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-new {
            background: #ffc107;
            color: #000000;
        }

        .badge-read {
            background: #4a7c59;
            color: #ffffff;
        }

        /* Actions */
        .actions a {
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-right: 6px;
            font-weight: 600;
            display: inline-block;
        }

        .mark-read {
            background: #4a7c59;
            color: #ffffff;
        }

        .delete {
            background: #e74c3c;
            color: #ffffff;
        }

        .delete:hover,
        .mark-read:hover {
            opacity: 0.85;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            table, thead, tbody, th, td, tr {
                display: block;
            }

            th {
                display: none;
            }

            tr {
                margin-bottom: 20px;
                border: 1px solid #ddd;
                border-radius: 10px;
                padding: 15px;
                background: #ffffff;
            }

            td {
                border: none;
                padding: 8px 0;
            }
        }
    </style>
</head>

<body>

<!-- Admin Navbar -->
<div class="navbar">
    <div class="nav-left">
        <span class="brand">🌱 EcoCollect </span>
    </div>

    <div class="nav-right">
        <a href="dashboard.php"> Dashboard</a>
        <a href="contact-messages.php" class="active"> Contact Messages</a>
        <a href="../auth/logout.php" class="logout"> Logout</a>
    </div>
</div>

<!-- Page Content -->
<div class="container">
    <h2>Contact Messages</h2>

    <table>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Message</th>
            <th>Date</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
            <tr class="<?php echo $row['status'] === 'new' ? 'unread' : ''; ?>">
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo nl2br(htmlspecialchars($row['message'])); ?></td>
                <td><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                <td>
                    <?php if ($row['status'] === 'new'): ?>
                        <span class="badge badge-new">NEW</span>
                    <?php else: ?>
                        <span class="badge badge-read">READ</span>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <?php if ($row['status'] === 'new'): ?>
                        <a href="mark-read.php?id=<?php echo $row['id']; ?>" class="mark-read">
                            Mark Read
                        </a>
                    <?php endif; ?>

                    <a href="delete-message.php?id=<?php echo $row['id']; ?>"
                       class="delete"
                       onclick="return confirm('Are you sure you want to delete this message?');">
                        Delete
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

</body>
</html>

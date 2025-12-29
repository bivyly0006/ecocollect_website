<?php
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../includes/auth_check.php';

requireRole('admin');

$page_title = "User Management";
include '../includes/header.php';

/* Fetch users */
$query = "
SELECT id, name, email, phone, role, is_active, created_at
FROM users
ORDER BY created_at DESC
";
$result = $conn->query($query);
?>

<style>
body {
    background:#000;
    color:#fff;
}

.container {
    padding:30px;
}

table {
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th {
    background:#4a7c59;
    color:#fff;
    padding:12px;
    text-align:left;
}

td {
    padding:12px;
    border-bottom:1px solid #222;
}

.role {
    background:#4a7c59;
    padding:5px 10px;
    border-radius:4px;
    font-size:12px;
    text-transform:uppercase;
}

.status-active {
    color:#2ecc71;
    font-weight:bold;
}

.status-inactive {
    color:#e74c3c;
    font-weight:bold;
}

.actions button {
    background:#4a7c59;
    border:none;
    color:#fff;
    padding:6px 10px;
    border-radius:4px;
    cursor:pointer;
    font-size:12px;
}
</style>

<div class="container">

    <h2>User Management</h2>
    <p style="color:#aaa;">View and manage system users</p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Status</th>
                <th>Registered</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($user = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $user['id'] ?></td>
                    <td><?= htmlspecialchars($user['name']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= htmlspecialchars($user['phone']) ?></td>

                    <td>
                        <span class="role"><?= $user['role'] ?></span>
                    </td>

                    <td>
                        <?php if ($user['is_active']): ?>
                            <span class="status-active">Active</span>
                        <?php else: ?>
                            <span class="status-inactive">Inactive</span>
                        <?php endif; ?>
                    </td>

                    <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>

                    <td class="actions">
                        <!-- Placeholder actions -->
                        <button disabled>Edit</button>
                        <button disabled>Deactivate</button>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" style="text-align:center;color:#999;">
                    No users found
                </td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php include '../includes/footer.php'; ?>


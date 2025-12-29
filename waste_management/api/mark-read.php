<?php
require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['admin']);

if (!isset($_GET['id'])) {
    header("Location: contact-messages.php");
    exit();
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare(
    "UPDATE contact_messages SET status = 'read' WHERE id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header("Location: contact-messages.php");
exit();

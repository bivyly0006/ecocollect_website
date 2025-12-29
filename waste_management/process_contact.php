<?php
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: contact.php");
    exit();
}

// Sanitize input
$name    = trim($_POST['name']);
$email   = trim($_POST['email']);
$message = trim($_POST['message']);

if (empty($name) || empty($email) || empty($message)) {
    die("All fields are required.");
}

// Save to database
$stmt = $conn->prepare(
    "INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)"
);
$stmt->bind_param("sss", $name, $email, $message);

if (!$stmt->execute()) {
    die("Failed to save message.");
}
$stmt->close();

/* ===========================
   EMAIL NOTIFICATIONS
   =========================== */

// Admin email
$admin_email = "support@ecocollect.com"; // change if needed
$subject = "New Contact Message - EcoCollect";

$body = "
New contact message received:

Name: $name
Email: $email

Message:
$message
";

$headers = "From: EcoCollect <no-reply@ecocollect.com>\r\n";
$headers .= "Reply-To: $email\r\n";

// Send email to admin
@mail($admin_email, $subject, $body, $headers);

/* OPTIONAL: Confirmation email to user */
$user_subject = "We received your message - EcoCollect";
$user_body = "
Hello $name,

Thank you for contacting EcoCollect.
We have received your message and will get back to you shortly.

Regards,
EcoCollect Team
";

$user_headers = "From: EcoCollect <no-reply@ecocollect.com>\r\n";
@mail($email, $user_subject, $user_body, $user_headers);

// Redirect back with success
header("Location: contact.php?success=1");
exit();

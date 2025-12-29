<?php
// FILE: auth/logout.php
// PURPOSE: Handle user logout
// WHAT THIS DOES: Destroys session and redirects to login page

require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();

// Destroy all session data
$_SESSION = array();

// Delete session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: ' . SITE_URL . '/auth/login.php');
exit();
?>
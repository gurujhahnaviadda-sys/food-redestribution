<?php
// logout.php
require_once 'includes/session.php';

// Clear remember me cookie
setcookie('remember_token', '', time() - 3600, '/');

// Destroy session
logout();

// Redirect to login page
header("Location: login.php");
exit();
?>
<?php
// logout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset customer session keys (leaves admin keys intact)
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
session_regenerate_id(true);

// Redirect to home page
header("Location: index.php");
exit;
?>

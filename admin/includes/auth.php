<?php
// admin/includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $login_url = (strpos($script, '/admin/ajax/') !== false) ? '../login.php' : 'login.php';
    header("Location: " . $login_url);
    exit;
}
?>

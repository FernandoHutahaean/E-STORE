<?php
// config/database.php

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'estore';

// Create connection using mysqli_connect with exception handling for PHP 8.x
try {
    $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
} catch (mysqli_sql_exception $e) {
    http_response_code(503);
    die('<div style="font-family:sans-serif;max-width:520px;margin:60px auto;padding:24px;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:8px;">'
        . '<h3 style="margin-top:0;">Koneksi Database Gagal</h3>'
        . '<p style="margin-bottom:0;">Tidak dapat terhubung ke server MySQL. Pastikan layanan <strong>MySQL</strong> di XAMPP Control Panel sedang berjalan dan database <code>estore</code> sudah di-import.</p>'
        . '</div>');
}

// Check connection
if (!$conn) {
    http_response_code(503);
    die("Database connection failed.");
}

// Set charset to utf8mb4 to match database schema
mysqli_set_charset($conn, "utf8mb4");

// Stale customer session cleanup if user is deleted from DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id'])) {
    try {
        $check_user_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ?");
        if ($check_user_stmt) {
            $uid = (int)$_SESSION['user_id'];
            mysqli_stmt_bind_param($check_user_stmt, "i", $uid);
            mysqli_stmt_execute($check_user_stmt);
            mysqli_stmt_store_result($check_user_stmt);
            if (mysqli_stmt_num_rows($check_user_stmt) === 0) {
                // Clear stale user session
                unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['cart']);
            }
            mysqli_stmt_close($check_user_stmt);
        }
    } catch (mysqli_sql_exception $e) {
        // Ignore transient check failure
    }
}
?>

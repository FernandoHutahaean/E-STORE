<?php
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Forbidden: Admin reset script can only be run from localhost.');
}
require_once 'config/database.php';

$username = 'admin';
$name     = 'Administrator';
$email    = 'admin@estore.com';
$password = password_hash('admin123', PASSWORD_DEFAULT);

$cek = $conn->prepare("SELECT id FROM admins WHERE username = ? OR email = ? LIMIT 1");
$cek->bind_param("ss", $username, $email);
$cek->execute();
$result = $cek->get_result();
$cek->close();

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();

    $stmt = $conn->prepare("UPDATE admins SET username = ?, name = ?, email = ?, password = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $username, $name, $email, $password, $admin['id']);

    if ($stmt->execute()) {
        echo "<h2>Admin berhasil di-reset.</h2>";
        echo "Username: <b>admin</b><br>";
        echo "Email: <b>admin@estore.com</b><br>";
        echo "Password: <b>admin123</b><br><br>";
        echo '<a href="admin/login.php">Login Admin</a>';
    } else {
        echo "Gagal update admin: " . $stmt->error;
    }

    $stmt->close();
} else {
    $stmt = $conn->prepare("INSERT INTO admins (username, name, email, password, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssss", $username, $name, $email, $password);

    if ($stmt->execute()) {
        echo "<h2>Admin berhasil dibuat.</h2>";
        echo "Username: <b>admin</b><br>";
        echo "Email: <b>admin@estore.com</b><br>";
        echo "Password: <b>admin123</b><br><br>";
        echo '<a href="admin/login.php">Login Admin</a>';
    } else {
        echo "Gagal insert admin: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>
<?php
// register.php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($address)) {
        $error = "Semua field wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain.";
            $stmt->close();
        } else {
            $stmt->close();

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            try {
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $name, $email, $hashed_password, $phone, $address);
                $stmt->execute();
                $stmt->close();

                $success = "Pendaftaran berhasil! Silakan login menggunakan akun Anda.";

                // Clear inputs
                $name = '';
                $email = '';
                $phone = '';
                $address = '';
            } catch (mysqli_sql_exception $e) {
                $error = "Terjadi kesalahan saat mendaftar. Silakan coba lagi.";
            }
        }
    }
}

require_once 'header.php';
?>

<div class="auth-area section-padding" style="padding-top: 55px;">
    <div class="container">
        <div class="row">

            <div class="col-md-6 col-md-offset-3">
                <div style="background: #fdfdfd; border: 1px solid #eee; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">

                    <h3 style="margin-bottom: 15px; font-family: 'Bitter', serif; color: #4A148C; font-weight: 700; text-align: center;">
                        Buat Akun Baru
                    </h3>

                    <p style="text-align: center; margin-bottom: 30px; color: #666;">
                        Silakan isi formulir di bawah ini untuk mendaftar sebagai pelanggan 
                        <?php echo $shop_name ?? 'E-STORE'; ?>.
                    </p>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" style="border-radius: 6px;">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success" style="border-radius: 6px;">
                            <?php echo htmlspecialchars($success); ?>
                            <a href="login.php" style="font-weight: 700;">Login di sini</a>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="post">

                        <div class="form-group">
                            <label for="name">Nama Lengkap <span style="color:red;">*</span></label>
                            <input 
                                type="text" 
                                name="name" 
                                id="name" 
                                class="form-control" 
                                placeholder="Masukkan nama lengkap Anda" 
                                value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div class="form-group">
                            <label for="email">Alamat Email <span style="color:red;">*</span></label>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                class="form-control" 
                                placeholder="nama@email.com" 
                                value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div class="form-group">
                            <label for="password">Password <span style="color:red;">*</span></label>
                            <input 
                                type="password" 
                                name="password" 
                                id="password" 
                                class="form-control" 
                                placeholder="Buat password minimal 6 karakter" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div class="form-group">
                            <label for="phone">Nomor Telepon / WA <span style="color:red;">*</span></label>
                            <input 
                                type="text" 
                                name="phone" 
                                id="phone" 
                                class="form-control" 
                                placeholder="Contoh: 08123456789" 
                                value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div class="form-group">
                            <label for="address">Alamat Pengiriman <span style="color:red;">*</span></label>
                            <textarea 
                                name="address" 
                                id="address" 
                                class="form-control" 
                                rows="4" 
                                placeholder="Masukkan alamat lengkap pengiriman paket" 
                                required 
                                style="border-radius: 4px; resize: vertical;"
                            ><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                        </div>

                        <div style="margin-top: 30px;">
                            <button 
                                type="submit" 
                                name="register" 
                                class="btn btn-default" 
                                style="width: 100%; height: 45px; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; font-weight: 700; border-radius: 4px; font-size: 16px; transition: all 0.3s ease;"
                            >
                                DAFTAR SEKARANG
                            </button>
                        </div>
                    </form>

                    <div style="margin-top: 20px; text-align: center; color: #666;">
                        Sudah punya akun?
                        <a href="login.php" style="color: #7b1fa2; font-weight: 700;">
                            Login di sini
                        </a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
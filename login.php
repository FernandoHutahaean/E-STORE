<?php
// login.php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/helpers.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Pendaftaran berhasil! Silakan login.";
}

// Redirect URL fallback (prevent open redirect)
$redirect = safe_redirect_path($_GET['redirect'] ?? 'index.php', 'index.php');

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = "Email dan Password wajib diisi.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                // Sync session cart with database cart safely
                if (isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $product_id => $qty) {
                        $product_id = intval($product_id);
                        $qty = intval($qty);

                        if ($product_id <= 0 || $qty <= 0) {
                            continue;
                        }

                        // Verify product exists, is active, and has stock
                        $p_stmt = $conn->prepare("SELECT stock FROM products WHERE id = ? AND status = 'active' LIMIT 1");
                        $p_stmt->bind_param("i", $product_id);
                        $p_stmt->execute();
                        $p_res = $p_stmt->get_result();
                        $p_row = $p_res->fetch_assoc();
                        $p_stmt->close();

                        if (!$p_row || intval($p_row['stock']) <= 0) {
                            continue;
                        }
                        $stock = intval($p_row['stock']);

                        $check_stmt = $conn->prepare("SELECT id, quantity FROM carts WHERE user_id = ? AND product_id = ?");
                        $check_stmt->bind_param("ii", $user['id'], $product_id);
                        $check_stmt->execute();
                        $check_result = $check_stmt->get_result();

                        if ($check_result->num_rows > 0) {
                            $cart_item = $check_result->fetch_assoc();
                            $new_qty = min($stock, intval($cart_item['quantity']) + $qty);

                            $update_stmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE id = ?");
                            $update_stmt->bind_param("ii", $new_qty, $cart_item['id']);
                            $update_stmt->execute();
                            $update_stmt->close();
                        } else {
                            $final_qty = min($stock, $qty);
                            $insert_stmt = $conn->prepare("INSERT INTO carts (user_id, product_id, quantity) VALUES (?, ?, ?)");
                            $insert_stmt->bind_param("iii", $user['id'], $product_id, $final_qty);
                            $insert_stmt->execute();
                            $insert_stmt->close();
                        }

                        $check_stmt->close();
                    }

                    unset($_SESSION['cart']);
                }

                header("Location: " . $redirect);
                exit;
            } else {
                $error = "Email atau password yang Anda masukkan salah.";
            }
        } else {
            $error = "Email atau password yang Anda masukkan salah.";
        }

        $stmt->close();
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
                        Login Pelanggan
                    </h3>

                    <p style="text-align: center; margin-bottom: 30px; color: #666;">
                        Silakan masuk menggunakan akun <?php echo $shop_name ?? 'E-STORE'; ?> Anda.
                    </p>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" style="border-radius: 6px;">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success" style="border-radius: 6px;">
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>

                    <form action="login.php?redirect=<?php echo urlencode($redirect); ?>" method="post">
                        <div class="form-group">
                            <label for="email">Alamat Email</label>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                class="form-control" 
                                placeholder="Masukkan email Anda" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input 
                                type="password" 
                                name="password" 
                                id="password" 
                                class="form-control" 
                                placeholder="Masukkan password Anda" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div style="margin-top: 30px;">
                            <button 
                                type="submit" 
                                name="login" 
                                class="btn btn-default" 
                                style="width: 100%; height: 45px; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; font-weight: 700; border-radius: 4px; font-size: 16px; transition: all 0.3s ease;"
                            >
                                MASUK
                            </button>
                        </div>
                    </form>

                    <div style="margin-top: 20px; text-align: center; color: #666;">
                        Belum punya akun?
                        <a href="register.php" style="color: #7b1fa2; font-weight: 700;">
                            Daftar di sini
                        </a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
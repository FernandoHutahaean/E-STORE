<?php
// admin/login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = trim($_POST['username_or_email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username_or_email) || empty($password)) {
        $error = "Username/Email dan Password wajib diisi.";
    } else {
        // Query to check either username or email
        $stmt = mysqli_prepare($conn, "SELECT id, username, name, email, password FROM admins WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt, "ss", $username_or_email, $username_or_email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) === 1) {
            $admin = mysqli_fetch_assoc($result);
            if (password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                // Populate session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Username/Email atau Password salah.";
            }
        } else {
            $error = "Username/Email atau Password salah.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login - SECTOR-T</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <!-- Google Font Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #1A0B2E 0%, #311B92 40%, #4A148C 100%);
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Subtle background bubbles decoration */
        body::before, body::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(123,31,162,0.2) 0%, rgba(0,0,0,0) 70%);
            z-index: 1;
        }
        body::before {
            top: -100px;
            left: -100px;
        }
        body::after {
            bottom: -100px;
            right: -100px;
        }

        .login-container {
            width: 100%;
            max-width: 450px;
            z-index: 2;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 45px 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 45px rgba(123, 31, 162, 0.25);
        }

        .logo-section {
            text-align: center;
            margin-bottom: 35px;
        }

        .logo-text {
            font-size: 32px;
            font-weight: 800;
            background: linear-gradient(135deg, #7b1fa2, #311B92);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 2px;
            margin: 0;
            display: inline-block;
        }

        .logo-subtitle {
            color: #6a1b9a;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-top: 5px;
        }

        .login-title {
            font-size: 22px;
            font-weight: 700;
            color: #2D3748;
            margin-top: 0;
            margin-bottom: 25px;
            text-align: center;
            letter-spacing: 0.5px;
        }

        .form-group {
            margin-bottom: 22px;
            position: relative;
        }

        .form-label {
            font-weight: 600;
            color: #4A5568;
            font-size: 13px;
            margin-bottom: 8px;
            display: block;
        }

        .input-group-custom {
            position: relative;
        }

        .input-group-custom i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #A0AEC0;
            font-size: 16px;
            transition: color 0.3s;
        }

        .form-control {
            height: 48px;
            padding-left: 45px;
            padding-right: 15px;
            border-radius: 10px;
            border: 1.5px solid #E2E8F0;
            box-shadow: none;
            background-color: #F8FAFC;
            font-size: 14px;
            font-weight: 500;
            color: #2D3748;
            transition: all 0.3s;
        }

        .form-control:focus {
            background-color: #FFF;
            border-color: #7b1fa2;
            box-shadow: 0 0 0 3px rgba(123, 31, 162, 0.15);
            outline: none;
        }

        .form-control:focus + i {
            color: #7b1fa2;
        }

        .btn-login {
            background: linear-gradient(135deg, #7b1fa2, #4a148c);
            color: #fff;
            height: 50px;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: 1px;
            border: none;
            border-radius: 10px;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(123, 31, 162, 0.3);
            text-transform: uppercase;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #8e24aa, #5e17eb);
            box-shadow: 0 6px 20px rgba(123, 31, 162, 0.4);
            transform: translateY(-1px);
            color: #fff;
        }

        .btn-login:active {
            transform: translateY(1px);
        }

        .back-link {
            text-align: center;
            margin-top: 25px;
        }

        .back-link a {
            color: #718096;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: color 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .back-link a:hover {
            color: #7b1fa2;
        }

        /* Alert Styling */
        .alert-custom {
            background-color: #FFF5F5;
            border: 1px solid #FED7D7;
            color: #C53030;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="logo-section">
            <h1 class="logo-text">SECTOR-T</h1>
            <div class="logo-subtitle">Pusat Perlengkapan Paskibraka</div>
        </div>
        
        <h2 class="login-title">Admin Login</h2>
        
        <?php if (!empty($error)): ?>
            <div class="alert-custom">
                <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>
        
        <form action="login.php" method="post">
            <div class="form-group">
                <label for="username_or_email" class="form-label">Username atau Email</label>
                <div class="input-group-custom">
                    <input type="text" name="username_or_email" id="username_or_email" class="form-control" placeholder="Masukkan username atau email" value="<?php echo isset($_POST['username_or_email']) ? htmlspecialchars($_POST['username_or_email']) : ''; ?>" required autofocus>
                    <i class="fa fa-user" aria-hidden="true"></i>
                </div>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <div class="input-group-custom">
                    <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                    <i class="fa fa-lock" aria-hidden="true"></i>
                </div>
            </div>
            
            <button type="submit" class="btn btn-login">
                MASUK KE DASHBOARD
            </button>
        </form>
        
        <div class="back-link">
            <a href="../index.php">
                <i class="fa fa-arrow-left" aria-hidden="true"></i> Kembali ke Website
            </a>
        </div>
    </div>
</div>

</body>
</html>

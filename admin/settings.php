<?php
// admin/settings.php
require_once 'includes/auth.php';
require_once '../config/database.php';
require_once '../includes/helpers.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
$admin_id = (int)$_SESSION['admin_id'];

// Load current shop settings before any POST/GET processing
$shop_settings = [];
$init_res = mysqli_query($conn, "SELECT * FROM settings");
if ($init_res) {
    while ($r = mysqli_fetch_assoc($init_res)) {
        if ((int)$r['id'] === 1) {
            foreach ($r as $k => $v) {
                if ($v !== null && $k !== 'setting_key' && $k !== 'setting_value') {
                    $shop_settings[$k] = $v;
                }
            }
        }
        if (!empty($r['setting_key'])) {
            $shop_settings[$r['setting_key']] = $r['setting_value'];
        }
    }
}

// Check if qris_image column exists in settings table
$has_qris_col = false;
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM settings LIKE 'qris_image'");
if ($col_check && mysqli_num_rows($col_check) > 0) {
    $has_qris_col = true;
}

// Process Delete QRIS (before header.php output so redirect works!)
if (isset($_GET['action']) && $_GET['action'] === 'delete_qris') {
    $current_qris = $shop_settings['qris_image'] ?? '';

    if (!empty($current_qris) && strpos($current_qris, 'uploads/qris/qris_') !== false) {
        $old_qris_file = '../' . $current_qris;
        if (file_exists($old_qris_file)) {
            @unlink($old_qris_file);
        }
    }
    
    $conn->begin_transaction();
    try {
        if ($has_qris_col) {
            $stmt_del = $conn->prepare("UPDATE settings SET qris_image = NULL WHERE id = 1");
            $stmt_del->execute();
            $stmt_del->close();
        }
        
        $stmt_del2 = $conn->prepare("DELETE FROM settings WHERE setting_key = 'qris_image'");
        $stmt_del2->execute();
        $stmt_del2->close();
        
        $conn->commit();
        $_SESSION['success'] = "Gambar QRIS kustom berhasil dihapus dan dikembalikan ke bawaan.";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Gagal menghapus gambar QRIS.";
    }
    header("Location: settings.php");
    exit;
}

// Process Settings Save
if (isset($_POST['save_settings'])) {
    // 1. Store Settings Inputs
    $shop_name = trim($_POST['shop_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // 2. Admin Settings Inputs
    $admin_name = trim($_POST['admin_name'] ?? '');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $admin_password = $_POST['admin_password'] ?? '';

    if (empty($shop_name) || empty($email) || empty($phone) || empty($address) || empty($description) || empty($admin_name) || empty($admin_email)) {
        $error = "Semua kolom bertanda bintang (*) wajib diisi.";
    } elseif (!empty($admin_password) && strlen($admin_password) < 6) {
        $error = "Kata sandi baru minimal 6 karakter.";
    } else {
        // Collect current logo
        $logo_path = $shop_settings['logo'] ?? 'images/logo.png';

        // Process logo upload (strict MIME-to-extension)
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['logo'];
            $ext = safe_image_ext($file['tmp_name']);
            if ($ext === null || !in_array($ext, ['jpg', 'png', 'webp'], true)) {
                $error = "Format logo tidak valid. Hanya JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = "Ukuran file logo terlalu besar. Maksimal adalah 2MB.";
            } else {
                $upload_dir = '../uploads/settings/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $filename = 'logo_' . time() . '.' . $ext;
                $dest_path = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                    if (!empty($shop_settings['logo']) && strpos($shop_settings['logo'], 'uploads/settings/') === 0) {
                        $old_file = '../' . $shop_settings['logo'];
                        if (file_exists($old_file)) {
                            @unlink($old_file);
                        }
                    }
                    $logo_path = 'uploads/settings/' . $filename;
                } else {
                    $error = "Gagal mengunggah file logo baru.";
                }
            }
        }

        // Collect current QRIS path
        $qris_path = $shop_settings['qris_image'] ?? 'uploads/qris/qris-sector-tshirt.png';

        // Process QRIS upload (strict MIME-to-extension)
        if (empty($error) && isset($_FILES['qris_image']) && $_FILES['qris_image']['error'] === UPLOAD_ERR_OK) {
            $qris_file = $_FILES['qris_image'];
            $ext = safe_image_ext($qris_file['tmp_name']);
            if ($ext === null || !in_array($ext, ['jpg', 'png', 'webp'], true)) {
                $error = "Format QRIS tidak valid. Hanya JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
            } elseif ($qris_file['size'] > 2 * 1024 * 1024) {
                $error = "Ukuran file QRIS terlalu besar. Maksimal adalah 2MB.";
            } else {
                $upload_dir = '../uploads/qris/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $filename = 'qris_' . time() . '.' . $ext;
                $dest_path = $upload_dir . $filename;

                if (move_uploaded_file($qris_file['tmp_name'], $dest_path)) {
                    if (!empty($shop_settings['qris_image']) && strpos($shop_settings['qris_image'], 'uploads/qris/qris_') === 0) {
                        $old_qris_file = '../' . $shop_settings['qris_image'];
                        if (file_exists($old_qris_file)) {
                            @unlink($old_qris_file);
                        }
                    }
                    $qris_path = 'uploads/qris/' . $filename;
                } else {
                    $error = "Gagal mengunggah file QRIS baru.";
                }
            }
        }

        if (empty($error)) {
            $conn->begin_transaction();
            try {
                // A. Save to settings table (Row id=1 direct columns)
                $check_row = $conn->query("SELECT id FROM settings WHERE id = 1");
                if ($check_row && $check_row->num_rows > 0) {
                    if ($has_qris_col) {
                        $stmt1 = $conn->prepare("UPDATE settings SET store_name = ?, store_email = ?, store_phone = ?, store_address = ?, store_description = ?, logo = ?, qris_image = ? WHERE id = 1");
                        $stmt1->bind_param("sssssss", $shop_name, $email, $phone, $address, $description, $logo_path, $qris_path);
                    } else {
                        $stmt1 = $conn->prepare("UPDATE settings SET store_name = ?, store_email = ?, store_phone = ?, store_address = ?, store_description = ?, logo = ? WHERE id = 1");
                        $stmt1->bind_param("ssssss", $shop_name, $email, $phone, $address, $description, $logo_path);
                    }
                    $stmt1->execute();
                    $stmt1->close();
                } else {
                    if ($has_qris_col) {
                        $stmt1 = $conn->prepare("INSERT INTO settings (id, store_name, store_email, store_phone, store_address, store_description, logo, qris_image) VALUES (1, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt1->bind_param("sssssss", $shop_name, $email, $phone, $address, $description, $logo_path, $qris_path);
                    } else {
                        $stmt1 = $conn->prepare("INSERT INTO settings (id, store_name, store_email, store_phone, store_address, store_description, logo) VALUES (1, ?, ?, ?, ?, ?, ?)");
                        $stmt1->bind_param("ssssss", $shop_name, $email, $phone, $address, $description, $logo_path);
                    }
                    $stmt1->execute();
                    $stmt1->close();
                }

                // B. Save to settings table as key-value pairs (Double sync)
                $new_settings = [
                    'shop_name' => $shop_name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'description' => $description,
                    'logo' => $logo_path,
                    'qris_image' => $qris_path
                ];
                foreach ($new_settings as $key => $value) {
                    $stmt2 = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $stmt2->bind_param("sss", $key, $value, $value);
                    $stmt2->execute();
                    $stmt2->close();
                }

                // C. Save to admins table (Update Admin profile)
                if (!empty($admin_password)) {
                    $hashed_password = password_hash($admin_password, PASSWORD_BCRYPT);
                    $stmt3 = $conn->prepare("UPDATE admins SET name = ?, email = ?, password = ? WHERE id = ?");
                    $stmt3->bind_param("sssi", $admin_name, $admin_email, $hashed_password, $admin_id);
                } else {
                    $stmt3 = $conn->prepare("UPDATE admins SET name = ?, email = ? WHERE id = ?");
                    $stmt3->bind_param("ssi", $admin_name, $admin_email, $admin_id);
                }
                $stmt3->execute();
                $stmt3->close();

                $conn->commit();

                $_SESSION['admin_name'] = $admin_name;
                $_SESSION['admin_email'] = $admin_email;
                $_SESSION['success'] = "Pengaturan toko dan profil admin berhasil diperbarui!";
                header("Location: settings.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Terjadi kesalahan saat menyimpan pengaturan.";
            }
        }
    }
}

require_once 'header.php';

// Pre-fill Admin profile values
$curr_admin_name = '';
$curr_admin_email = '';
$curr_admin_user = '';
$stmt = $conn->prepare("SELECT name, email, username FROM admins WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$stmt->bind_result($curr_admin_name, $curr_admin_email, $curr_admin_user);
$stmt->fetch();
$stmt->close();
$curr_admin_name = $curr_admin_name ?? '';
$curr_admin_email = $curr_admin_email ?? '';
$curr_admin_user = $curr_admin_user ?? '';

// Setup setup from database or seed
$shop_name_val = $shop_settings['shop_name'] ?? 'SECTOR-T';
$shop_logo_val = $shop_settings['logo'] ?? 'uploads/settings/logo_1780296204.jpeg';
$shop_email_val = $shop_settings['email'] ?? 'admin@sector-t.com';
$shop_phone_val = $shop_settings['phone'] ?? '+62 812 3456 7890';
$shop_address_val = $shop_settings['address'] ?? 'Jl. Pemuda No. 10, Jakarta Pusat';
$shop_desc_val = $shop_settings['description'] ?? 'Penyedia perlengkapan Paskibraka terbaik.';
$shop_qris_val = $shop_settings['qris_image'] ?? 'uploads/qris/qris-sector-tshirt.png';
?>

<style>
    .settings-card {
        background: #ffffff;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.02);
        border: 1px solid var(--border-color);
        margin-bottom: 30px;
    }

    .settings-title {
        font-size: 16px;
        font-weight: 700;
        color: var(--primary-color);
        margin-top: 0;
        margin-bottom: 25px;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Live Preview Widgets */
    .preview-card {
        background: #ffffff;
        border-radius: 15px;
        border: 1px solid var(--border-color);
        box-shadow: 0 10px 30px rgba(0,0,0,0.03);
        overflow: hidden;
        margin-bottom: 25px;
        position: sticky;
        top: 90px;
    }

    .preview-header {
        background: var(--primary-gradient);
        color: #ffffff;
        padding: 25px;
        text-align: center;
        position: relative;
    }

    .preview-logo-wrapper {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: #ffffff;
        padding: 8px;
        margin: 0 auto 15px auto;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .preview-logo-wrapper img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .preview-shop-name {
        font-family: 'Outfit', sans-serif;
        font-size: 20px;
        font-weight: 800;
        margin: 0 0 5px 0;
        letter-spacing: 0.5px;
    }

    .preview-shop-tagline {
        font-size: 12px;
        opacity: 0.8;
        margin: 0;
        font-weight: 500;
    }

    .preview-body {
        padding: 25px;
    }

    .preview-item {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
        align-items: flex-start;
    }

    .preview-item:last-child {
        margin-bottom: 0;
    }

    .preview-item-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #f3e5f5;
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }

    .preview-item-content {
        flex: 1;
        font-size: 13px;
    }

    .preview-item-label {
        font-size: 11px;
        color: var(--text-muted);
        font-weight: 600;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .preview-item-value {
        color: var(--text-dark);
        font-weight: 600;
        word-break: break-word;
    }

    /* Admin Preview Card */
    .admin-preview-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 15px;
        border: 1px solid var(--border-color);
        margin-top: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .admin-preview-avatar {
        width: 45px;
        height: 45px;
        border-radius: 10px;
        background: var(--primary-gradient);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Outfit', sans-serif;
        font-weight: 700;
        font-size: 18px;
    }

    .admin-preview-info {
        flex: 1;
        min-width: 0;
    }

    .admin-preview-name {
        font-size: 13.5px;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0 0 2px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .admin-preview-email {
        font-size: 11.5px;
        color: var(--text-muted);
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .admin-preview-badge {
        background: #e8f5e9;
        color: var(--success-color);
        font-size: 10px;
        font-weight: 700;
        padding: 2px 6px;
        border-radius: 4px;
        display: inline-block;
        margin-top: 4px;
    }

    /* Tabs Styling */
    .settings-nav-tabs {
        border-bottom: 2px solid var(--border-color);
        margin-bottom: 25px;
        display: flex;
        gap: 10px;
    }

    .settings-tab-btn {
        background: none;
        border: none;
        padding: 12px 20px;
        font-weight: 700;
        color: var(--text-muted);
        border-bottom: 3px solid transparent;
        transition: all 0.2s ease;
        font-size: 14px;
        outline: none !important;
    }

    .settings-tab-btn.active {
        color: var(--primary-color);
        border-bottom-color: var(--primary-color);
    }

    .settings-tab-btn i {
        margin-right: 6px;
    }

    .form-group label {
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 8px;
    }

    .form-control:focus {
        border-color: var(--accent-color);
        box-shadow: 0 0 0 3px rgba(123, 31, 162, 0.1);
    }
</style>

<!-- Page Header -->
<div style="background-color: #ffffff; padding: 25px 30px; border-radius: 15px; border-left: 5px solid var(--accent-color); box-shadow: 0 4px 20px rgba(0,0,0,0.02); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Pengaturan Toko & Akun</h2>
        <p style="color: var(--text-muted); margin: 0; font-size: 14px; font-weight: 500;">Konfigurasi identitas toko <?php echo $shop_name; ?> dan perbarui keamanan profil administrator Anda.</p>
    </div>
</div>

<div class="row">
    <!-- Messages Box -->
    <div class="col-md-12">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success" style="border-radius:10px; font-weight:600;"><i class="fa fa-check-circle"></i> <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="border-radius:10px; font-weight:600;"><i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
    </div>

    <form action="settings.php" method="post" enctype="multipart/form-data">
        <!-- Forms Column -->
        <div class="col-md-7 col-sm-12">
            <div class="settings-card">
                <!-- Navigation Tabs -->
                <div class="settings-nav-tabs">
                    <button type="button" class="settings-tab-btn active" onclick="switchTab('tab-toko', this);">
                        <i class="fa fa-shopping-cart"></i> Informasi Toko
                    </button>
                    <button type="button" class="settings-tab-btn" onclick="switchTab('tab-admin', this);">
                        <i class="fa fa-user-secret"></i> Profil & Keamanan Admin
                    </button>
                </div>

                <!-- Tab 1: Store Settings -->
                <div id="tab-toko" class="tab-content-panel">
                    <h4 style="font-weight:700; color:var(--text-dark); margin-bottom:20px; font-size:15px;"><i class="fa fa-cogs"></i> Detail Identitas E-Commerce</h4>
                    
                    <div class="form-group">
                        <label for="shop_name">Nama Toko / Brand <span style="color:red;">*</span></label>
                        <input type="text" name="shop_name" id="shop_name" class="form-control" value="<?php echo htmlspecialchars($shop_name_val); ?>" required style="height:42px; border-radius:8px;" oninput="updateLivePreview('shop_name', this.value)">
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="email">Email Toko <span style="color:red;">*</span></label>
                            <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($shop_email_val); ?>" required style="height:42px; border-radius:8px;" oninput="updateLivePreview('email', this.value)">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="phone">Nomor Telepon / WA <span style="color:red;">*</span></label>
                            <input type="text" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($shop_phone_val); ?>" required style="height:42px; border-radius:8px;" oninput="updateLivePreview('phone', this.value)">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Alamat Fisik Toko <span style="color:red;">*</span></label>
                        <textarea name="address" id="address" class="form-control" rows="3" required style="border-radius:8px; resize:vertical;" oninput="updateLivePreview('address', this.value)"><?php echo htmlspecialchars($shop_address_val); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi Singkat / Slogan <span style="color:red;">*</span></label>
                        <textarea name="description" id="description" class="form-control" rows="3" required style="border-radius:8px; resize:vertical;" oninput="updateLivePreview('description', this.value)"><?php echo htmlspecialchars($shop_desc_val); ?></textarea>
                    </div>

                    <div class="form-group" style="margin-top:20px; padding-top:20px; border-top:1px solid #f1f5f9;">
                        <label for="logo">Unggah Logo Toko Baru (Maks 2MB, JPG/JPEG/PNG/WEBP)</label>
                        <input type="file" name="logo" id="logo" class="form-control" style="border: none; padding: 0;" onchange="previewUploadedFile(this)">
                        
                        <?php if (!empty($shop_logo_val)): ?>
                            <div style="margin-top: 15px; display: flex; align-items: center; gap: 10px;">
                                <span style="font-size:11px; color:var(--text-muted); font-weight:600;">Logo Saat Ini:</span>
                                <img src="../<?php echo htmlspecialchars($shop_logo_val, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo Toko" style="max-height: 40px; border: 1px solid var(--border-color); padding:4px; border-radius:6px; background:#fafafa;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group" style="margin-top:20px; padding-top:20px; border-top:1px solid #f1f5f9;">
                        <label for="qris_image">Unggah Gambar QRIS Toko Baru (Maks 2MB, JPG/JPEG/PNG/WEBP)</label>
                        <input type="file" name="qris_image" id="qris_image" class="form-control" style="border: none; padding: 0;">
                        
                        <?php if (!empty($shop_qris_val)): ?>
                            <div style="margin-top: 15px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                                <div>
                                    <span style="font-size:11px; color:var(--text-muted); font-weight:600; display:block; margin-bottom:5px;">QRIS Saat Ini:</span>
                                    <img src="../<?php echo htmlspecialchars($shop_qris_val, ENT_QUOTES, 'UTF-8'); ?>" alt="QRIS Toko" style="max-height: 120px; border: 1px solid var(--border-color); padding:4px; border-radius:6px; background:#fafafa;">
                                </div>
                                <?php if (strpos($shop_qris_val, 'uploads/qris/qris_') !== false): ?>
                                    <div style="margin-top: 25px;">
                                        <a href="settings.php?action=delete_qris" class="btn btn-sm btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus gambar QRIS kustom dan kembali ke QRIS bawaan?')" style="font-weight: 700; border-radius: 6px;"><i class="fa fa-trash"></i> Hapus QRIS Kustom</a>
                                    </div>
                                <?php else: ?>
                                    <div style="margin-top: 25px;">
                                        <span class="label label-info" style="font-size: 11px; padding: 6px 10px; font-weight: 600;"><i class="fa fa-info-circle"></i> Menggunakan QRIS Bawaan</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tab 2: Admin Profile -->
                <div id="tab-admin" class="tab-content-panel" style="display: none;">
                    <h4 style="font-weight:700; color:var(--text-dark); margin-bottom:20px; font-size:15px;"><i class="fa fa-lock"></i> Kredensial Administrator & Keamanan</h4>

                    <div class="form-group">
                        <label>Username Admin</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($curr_admin_user); ?>" readonly style="height:42px; border-radius:8px; background-color:#f8fafc; cursor:not-allowed;" title="Username tidak dapat diubah">
                        <span style="font-size:11px; color:var(--text-muted);"><i class="fa fa-info-circle"></i> Username bersifat permanen demi integritas sistem log audit.</span>
                    </div>

                    <div class="form-group">
                        <label for="admin_name">Nama Lengkap Administrator <span style="color:red;">*</span></label>
                        <input type="text" name="admin_name" id="admin_name" class="form-control" value="<?php echo htmlspecialchars($curr_admin_name); ?>" required style="height:42px; border-radius:8px;" oninput="updateLivePreview('admin_name', this.value)">
                    </div>

                    <div class="form-group">
                        <label for="admin_email">Email Administrator <span style="color:red;">*</span></label>
                        <input type="email" name="admin_email" id="admin_email" class="form-control" value="<?php echo htmlspecialchars($curr_admin_email); ?>" required style="height:42px; border-radius:8px;" oninput="updateLivePreview('admin_email', this.value)">
                    </div>

                    <div class="form-group" style="margin-top:20px; padding-top:20px; border-top:1px solid #f1f5f9;">
                        <label for="admin_password">Kata Sandi Baru (Kosongkan jika tidak ingin diubah)</label>
                        <input type="password" name="admin_password" id="admin_password" class="form-control" placeholder="Masukkan password baru..." style="height:42px; border-radius:8px;">
                        <span style="font-size:11px; color:var(--text-muted);"><i class="fa fa-lightbulb-o"></i> Sandi harus aman, minimal 6 karakter.</span>
                    </div>
                </div>

                <div style="margin-top: 30px; text-align: right; border-top:1px solid #f1f5f9; padding-top:20px;">
                    <button type="submit" name="save_settings" class="btn btn-gradient-primary" style="padding: 12px 30px; font-weight:700; border-radius:8px;">
                        <i class="fa fa-save"></i> SIMPAN SEMUA PERUBAHAN
                    </button>
                </div>
            </div>
        </div>

        <!-- Live Preview Column -->
        <div class="col-md-5 col-sm-12">
            <!-- Shop Preview Card -->
            <div class="preview-card">
                <div class="preview-header">
                    <div class="preview-logo-wrapper">
                        <!-- Real-time uploaded image preview -->
                        <img id="live-logo" src="../<?php echo htmlspecialchars($shop_logo_val, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo Toko">
                    </div>
                    <h3 class="preview-shop-name" id="live-shop_name"><?php echo htmlspecialchars($shop_name_val); ?></h3>
                    <p class="preview-shop-tagline" id="live-description"><?php echo htmlspecialchars($shop_desc_val); ?></p>
                </div>
                <div class="preview-body">
                    <div class="preview-item">
                        <div class="preview-item-icon"><i class="fa fa-envelope"></i></div>
                        <div class="preview-item-content">
                            <div class="preview-item-label">Email Toko</div>
                            <div class="preview-item-value" id="live-email"><?php echo htmlspecialchars($shop_email_val); ?></div>
                        </div>
                    </div>

                    <div class="preview-item">
                        <div class="preview-item-icon"><i class="fa fa-phone"></i></div>
                        <div class="preview-item-content">
                            <div class="preview-item-label">Nomor Telepon</div>
                            <div class="preview-item-value" id="live-phone"><?php echo htmlspecialchars($shop_phone_val); ?></div>
                        </div>
                    </div>

                    <div class="preview-item">
                        <div class="preview-item-icon"><i class="fa fa-map-marker"></i></div>
                        <div class="preview-item-content">
                            <div class="preview-item-label">Alamat Fisik</div>
                            <div class="preview-item-value" id="live-address" style="white-space: pre-line;"><?php echo htmlspecialchars($shop_address_val); ?></div>
                        </div>
                    </div>

                    <!-- Admin profile sub-card -->
                    <div class="admin-preview-box">
                        <div class="admin-preview-avatar" id="live-admin-avatar">
                            <?php 
                            $initials = '';
                            $words = explode(" ", $curr_admin_name);
                            foreach ($words as $w) {
                                $initials .= strtoupper(substr($w, 0, 1));
                            }
                            echo htmlspecialchars(substr($initials, 0, 2));
                            ?>
                        </div>
                        <div class="admin-preview-info">
                            <p class="admin-preview-name" id="live-admin_name"><?php echo htmlspecialchars($curr_admin_name); ?></p>
                            <p class="admin-preview-email" id="live-admin_email"><?php echo htmlspecialchars($curr_admin_email); ?></p>
                            <span class="admin-preview-badge">Super Admin</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    // Tab switching mechanism
    function switchTab(tabId, btnElement) {
        // Hide all tabs
        document.querySelectorAll('.tab-content-panel').forEach(panel => {
            panel.style.display = 'none';
        });
        
        // Deactivate all tab buttons
        document.querySelectorAll('.settings-tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Show selected tab and activate button
        document.getElementById(tabId).style.display = 'block';
        btnElement.classList.add('active');
    }

    // Dynamic Live Preview Updates via JS
    function updateLivePreview(field, val) {
        if (!val) {
            val = '-';
        }
        
        if (field === 'address') {
            document.getElementById('live-' + field).innerText = val;
        } else if (field === 'admin_name') {
            document.getElementById('live-admin_name').innerText = val;
            
            // Recalculate initials
            let initials = "";
            let words = val.trim().split(/\s+/);
            words.forEach(w => {
                if(w.length > 0) initials += w[0].toUpperCase();
            });
            document.getElementById('live-admin-avatar').innerText = initials.substring(0, 2);
        } else {
            let el = document.getElementById('live-' + field);
            if (el) {
                el.innerText = val;
            }
        }
    }

    // Live uploaded file preview
    function previewUploadedFile(input) {
        if (input.files && input.files[0]) {
            let reader = new FileReader();
            
            reader.onload = function(e) {
                document.getElementById('live-logo').setAttribute('src', e.target.result);
            }
            
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

<?php require_once 'footer.php'; ?>

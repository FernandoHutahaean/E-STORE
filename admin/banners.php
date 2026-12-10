<?php
// admin/banners.php
require_once 'includes/auth.php';
require_once '../config/database.php';
require_once '../includes/helpers.php';

// Flash alerts setup
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// 1. ADD BANNER
if (isset($_POST['add_banner'])) {
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $button_text = trim($_POST['button_text'] ?? '');
    $button_link = trim($_POST['button_link'] ?? '');
    $status = trim($_POST['status'] ?? 'active');
    $status = in_array($status, ['active', 'inactive'], true) ? $status : 'active';

    if (empty($title)) {
        $error = "Judul banner wajib diisi.";
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = "Silakan unggah gambar banner.";
    } else {
        $file = $_FILES['image'];
        $file_ext = safe_image_ext($file['tmp_name']);
        $file_size = $file['size'];

        if ($file_ext === null || !in_array($file_ext, ['jpg', 'png', 'webp'], true)) {
            $error = "Format gambar tidak valid. Hanya JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
        } elseif ($file_size > 2 * 1024 * 1024) { // 2MB
            $error = "Ukuran gambar terlalu besar. Maksimal 2MB.";
        } else {
            $upload_dir = '../uploads/banners/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $filename = 'banner_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
            $dest_path = $upload_dir . $filename;
            $db_img_path = 'uploads/banners/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                $insert_stmt = mysqli_prepare($conn, "INSERT INTO banners (title, subtitle, image, button_text, button_link, link, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($insert_stmt, "sssssss", $title, $subtitle, $db_img_path, $button_text, $button_link, $button_link, $status);
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    mysqli_stmt_close($insert_stmt);
                    $_SESSION['success'] = "Banner berhasil ditambahkan.";
                    header("Location: banners.php");
                    exit;
                } else {
                    $error = "Gagal menyimpan banner ke database.";
                    @unlink($dest_path);
                }
                mysqli_stmt_close($insert_stmt);
            } else {
                $error = "Gagal mengunggah gambar ke server.";
            }
        }
    }
}

// 2. EDIT BANNER
if (isset($_POST['edit_banner'])) {
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $button_text = trim($_POST['button_text'] ?? '');
    $button_link = trim($_POST['button_link'] ?? '');
    $status = trim($_POST['status'] ?? 'active');
    $status = in_array($status, ['active', 'inactive'], true) ? $status : 'active';

    // Get current image path
    $img_stmt = mysqli_prepare($conn, "SELECT image FROM banners WHERE id = ?");
    mysqli_stmt_bind_param($img_stmt, "i", $id);
    mysqli_stmt_execute($img_stmt);
    $img_res = mysqli_stmt_get_result($img_stmt);
    $banner = mysqli_fetch_assoc($img_res);
    mysqli_stmt_close($img_stmt);

    if (empty($title)) {
        $error = "Judul banner wajib diisi.";
    } elseif (!$banner) {
        $error = "Banner tidak ditemukan.";
    } else {
        $db_img_path = $banner['image'];
        $upload_ok = true;

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $file_ext = safe_image_ext($file['tmp_name']);
            $file_size = $file['size'];

            if ($file_ext === null || !in_array($file_ext, ['jpg', 'png', 'webp'], true)) {
                $error = "Format gambar tidak valid. Hanya JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
                $upload_ok = false;
            } elseif ($file_size > 2 * 1024 * 1024) {
                $error = "Ukuran gambar terlalu besar. Maksimal 2MB.";
                $upload_ok = false;
            } else {
                $upload_dir = '../uploads/banners/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $filename = 'banner_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                $dest_path = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                    if (!empty($banner['image']) && strpos($banner['image'], 'uploads/banners/') === 0) {
                        $old_path = '../' . $banner['image'];
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                    $db_img_path = 'uploads/banners/' . $filename;
                } else {
                    $error = "Gagal mengunggah gambar baru ke server.";
                    $upload_ok = false;
                }
            }
        }

        if ($upload_ok) {
            $update_stmt = mysqli_prepare($conn, "UPDATE banners SET title = ?, subtitle = ?, image = ?, button_text = ?, button_link = ?, link = ?, status = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_stmt, "sssssssi", $title, $subtitle, $db_img_path, $button_text, $button_link, $button_link, $status, $id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                mysqli_stmt_close($update_stmt);
                $_SESSION['success'] = "Banner berhasil diperbarui.";
                header("Location: banners.php");
                exit;
            } else {
                $error = "Gagal memperbarui data banner di database.";
            }
            mysqli_stmt_close($update_stmt);
        }
    }
}

// 3. DELETE BANNER
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Fetch image path for deletion
    $img_stmt = mysqli_prepare($conn, "SELECT image FROM banners WHERE id = ?");
    mysqli_stmt_bind_param($img_stmt, "i", $id);
    mysqli_stmt_execute($img_stmt);
    $img_res = mysqli_stmt_get_result($img_stmt);
    $banner = mysqli_fetch_assoc($img_res);
    mysqli_stmt_close($img_stmt);

    if ($banner) {
        $delete_stmt = mysqli_prepare($conn, "DELETE FROM banners WHERE id = ?");
        mysqli_stmt_bind_param($delete_stmt, "i", $id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            if (!empty($banner['image']) && strpos($banner['image'], 'uploads/banners/') === 0) {
                $file_path = '../' . $banner['image'];
                if (file_exists($file_path)) {
                    @unlink($file_path);
                }
            }
            $_SESSION['success'] = "Banner berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus banner dari database.";
        }
        mysqli_stmt_close($delete_stmt);
    } else {
        $_SESSION['error'] = "Banner tidak ditemukan.";
    }
    header("Location: banners.php");
    exit;
}

// Fetch all banners
$result = mysqli_query($conn, "SELECT * FROM banners ORDER BY id DESC");
$banners = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $banners[] = $row;
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    .banner-preview-img {
        width: 120px;
        height: 65px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        background-color: #f8fafc;
    }

    .btn-add-banner {
        height: 42px;
        padding: 0 22px;
        background: linear-gradient(135deg, #7b1fa2, #5e17eb);
        color: #ffffff !important;
        border: none;
        border-radius: 10px;
        font-weight: 700;
        font-size: 13.5px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none !important;
        box-shadow: 0 4px 15px rgba(94, 23, 235, 0.2);
        transition: all 0.3s;
    }

    .btn-add-banner:hover {
        opacity: 0.95;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(94, 23, 235, 0.3);
    }

    .badge-status-aktif {
        background-color: #e8f5e9;
        color: var(--success-color);
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
    }

    .badge-status-nonaktif {
        background-color: #f1f5f9;
        color: var(--text-muted);
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
    }

    .action-btn-group {
        display: flex;
        justify-content: center;
        gap: 6px;
    }

    .action-btn-edit {
        background-color: #faf5ff;
        color: var(--accent-color) !important;
        border: 1.5px solid rgba(123, 31, 162, 0.2);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .action-btn-edit:hover {
        background-color: var(--accent-color);
        color: #ffffff !important;
        border-color: var(--accent-color);
    }

    .action-btn-delete {
        background-color: #fff5f5;
        color: var(--danger-color) !important;
        border: 1.5px solid rgba(198, 40, 40, 0.2);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .action-btn-delete:hover {
        background-color: var(--danger-color);
        color: #ffffff !important;
        border-color: var(--danger-color);
    }
</style>

<!-- Welcome Section -->
<div style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Banner Promosi</h2>
        <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Kelola banner promosi beranda (slider).</p>
    </div>
    
    <button class="btn-add-banner" data-toggle="modal" data-target="#addBannerModal">
        <i class="fa fa-plus" aria-hidden="true"></i>
        <span>Tambah Banner</span>
    </button>
</div>

<!-- Alerts -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Banners Table -->
<div class="panel-custom">
    <div class="panel-custom-body" style="padding: 10px 0;">
        <div class="table-responsive-custom">
            <table class="table-custom-db" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">No</th>
                        <th style="width: 140px; text-align: center;">Gambar</th>
                        <th>Judul Banner</th>
                        <th>Sub-Judul</th>
                        <th>Teks Tombol</th>
                        <th>Tautan Link</th>
                        <th style="text-align: center; width: 120px;">Status</th>
                        <th style="text-align: center; width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($banners)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 30px; color: var(--text-muted);">Belum ada banner terdaftar.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = 1;
                        foreach ($banners as $b): 
                            $status_badge = ($b['status'] === 'active') 
                                ? "<span class='badge-status-aktif'><i class='fa fa-circle'></i> Aktif</span>" 
                                : "<span class='badge-status-nonaktif'><i class='fa fa-circle'></i> Nonaktif</span>";
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight:700; color:var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="text-align: center;">
                                    <img src="../<?php echo htmlspecialchars($b['image']); ?>" alt="Banner image" class="banner-preview-img" onerror="this.src='https://via.placeholder.com/120x65/4A148C/ffffff?text=BANNER'">
                                </td>
                                <td><strong style="color: var(--text-dark);"><?php echo htmlspecialchars($b['title']); ?></strong></td>
                                <td><span style="font-size:12.5px; color:var(--text-muted); font-weight:600;"><?php echo htmlspecialchars($b['subtitle'] ?: '-'); ?></span></td>
                                <td><code><?php echo htmlspecialchars($b['button_text'] ?: '-'); ?></code></td>
                                <td><code style="color:var(--accent-color);"><?php echo htmlspecialchars($b['button_link'] ?: ($b['link'] ?: '#')); ?></code></td>
                                <td style="text-align: center;"><?php echo $status_badge; ?></td>
                                <td style="text-align: center;">
                                    <div class="action-btn-group">
                                        <button class="action-btn-edit" data-toggle="modal" data-target="#editBannerModal<?php echo (int)$b['id']; ?>"><i class="fa fa-edit"></i> Edit</button>
                                        <a href="banners.php?delete=<?php echo (int)$b['id']; ?>" class="action-btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus banner ini?')"><i class="fa fa-trash"></i> Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php foreach ($banners as $b): ?>
    <!-- Edit Banner Modal -->
    <div class="modal fade" id="editBannerModal<?php echo (int)$b['id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content" style="border-radius:15px; overflow:hidden;">
                <div class="modal-header" style="background-color: #faf5ff; border-bottom: 1.5px solid rgba(123, 31, 162, 0.1);">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" style="font-weight:800; color:var(--primary-color);"><i class="fa fa-edit"></i> Edit Banner Slider</h4>
                </div>
                <form action="banners.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
                    <div class="modal-body" style="padding: 25px;">
                        <div class="form-group">
                            <label style="font-weight:600;">Judul Banner <span style="color:red;">*</span></label>
                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($b['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required style="height:40px; border-radius:8px;">
                        </div>
                        <div class="form-group" style="margin-top:12px;">
                            <label style="font-weight:600;">Sub-Judul</label>
                            <input type="text" name="subtitle" class="form-control" value="<?php echo htmlspecialchars($b['subtitle'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" style="height:40px; border-radius:8px;">
                        </div>
                        <div class="row" style="margin-top:12px;">
                            <div class="col-md-6 form-group">
                                <label style="font-weight:600;">Teks Tombol</label>
                                <input type="text" name="button_text" class="form-control" value="<?php echo htmlspecialchars($b['button_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" style="height:40px; border-radius:8px;">
                            </div>
                            <div class="col-md-6 form-group">
                                <label style="font-weight:600;">Tautan Link Tombol</label>
                                <input type="text" name="button_link" class="form-control" value="<?php echo htmlspecialchars(($b['button_link'] ?? '') ?: ($b['link'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" style="height:40px; border-radius:8px;">
                            </div>
                        </div>
                        <div class="form-group" style="margin-top:12px;">
                            <label style="font-weight:600;">Status Tampilan <span style="color:red;">*</span></label>
                            <select name="status" class="form-control" required style="height:40px; border-radius:8px;">
                                <option value="active" <?php echo (($b['status'] ?? '') === 'active') ? 'selected' : ''; ?>>Aktif (Tampilkan)</option>
                                <option value="inactive" <?php echo (($b['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Nonaktif (Sembunyikan)</option>
                            </select>
                        </div>
                        <div class="row" style="margin-top:15px; display:flex; align-items:center;">
                            <div class="col-md-7">
                                <label style="font-weight:600;">Ganti Gambar Banner (Maks 2MB)</label>
                                <input type="file" name="image" class="form-control" style="border:none; padding:0;">
                            </div>
                            <div class="col-md-5">
                                <span style="font-size:11px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Gambar Saat Ini:</span>
                                <img src="../<?php echo htmlspecialchars($b['image'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" alt="Current banner" style="max-height: 60px; border-radius: 6px; border:1px solid var(--border-color); width:100%; object-fit:cover;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" style="background-color:#f8fafc; border-top:1px solid var(--border-color);">
                        <button type="button" class="btn btn-default" data-dismiss="modal" style="font-weight:700; border-radius:8px;">Batal</button>
                        <button type="submit" name="edit_banner" class="btn btn-gradient-primary" style="font-weight:700; border-radius:8px;">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Add Banner Modal -->
<div class="modal fade" id="addBannerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content" style="border-radius:15px; overflow:hidden;">
            <div class="modal-header" style="background-color: #faf5ff; border-bottom: 1.5px solid rgba(123, 31, 162, 0.1);">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" style="font-weight:800; color:var(--primary-color);"><i class="fa fa-plus-circle"></i> Tambah Banner Baru</h4>
            </div>
            <form action="banners.php" method="post" enctype="multipart/form-data">
                <div class="modal-body" style="padding: 25px;">
                    <div class="form-group">
                        <label style="font-weight:600;">Judul Banner <span style="color:red;">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="Contoh: Diskon Perlengkapan Paskibraka" required style="height:40px; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-top:12px;">
                        <label style="font-weight:600;">Sub-Judul</label>
                        <input type="text" name="subtitle" class="form-control" placeholder="Contoh: Dapatkan diskon hingga 25% hari ini!" style="height:40px; border-radius:8px;">
                    </div>
                    <div class="row" style="margin-top:12px;">
                        <div class="col-md-6 form-group">
                            <label style="font-weight:600;">Teks Tombol</label>
                            <input type="text" name="button_text" class="form-control" placeholder="Contoh: Belanja Sekarang" style="height:40px; border-radius:8px;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label style="font-weight:600;">Tautan Link Tombol</label>
                            <input type="text" name="button_link" class="form-control" placeholder="Contoh: products.php" style="height:40px; border-radius:8px;">
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:12px;">
                        <label style="font-weight:600;">Status Tampilan <span style="color:red;">*</span></label>
                        <select name="status" class="form-control" required style="height:40px; border-radius:8px;">
                            <option value="active">Aktif (Tampilkan)</option>
                            <option value="inactive">Nonaktif (Sembunyikan)</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-top:15px;">
                        <label style="font-weight:600;">Gambar Banner <span style="color:red;">*</span> (Maks 2MB, JPG/JPEG/PNG/WEBP)</label>
                        <input type="file" name="image" class="form-control" required style="border:none; padding:0;">
                    </div>
                </div>
                <div class="modal-footer" style="background-color:#f8fafc; border-top:1px solid var(--border-color);">
                    <button type="button" class="btn btn-default" data-dismiss="modal" style="font-weight:700; border-radius:8px;">Batal</button>
                    <button type="submit" name="add_banner" class="btn btn-gradient-primary" style="font-weight:700; border-radius:8px;">Simpan Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<?php
// admin/product-edit.php
require_once 'includes/auth.php';
require_once '../config/database.php';
require_once '../includes/helpers.php';

$error = '';
$success = '';
$product = null;

// Helper to generate slug
function make_slug($string) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string), '-'));
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Fetch product details
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) === 1) {
        $product = mysqli_fetch_assoc($result);
    } else {
        $_SESSION['error'] = "Produk tidak ditemukan.";
        header("Location: products.php");
        exit;
    }
    mysqli_stmt_close($stmt);
} else {
    $_SESSION['error'] = "ID produk tidak valid.";
    header("Location: products.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? 'active');
    $status = in_array($status, ['active', 'inactive'], true) ? $status : 'active';

    if (empty($slug)) {
        $slug = make_slug($name);
    } else {
        $slug = make_slug($slug);
    }

    if (empty($name) || $category_id <= 0 || $price <= 0 || $stock < 0 || empty($description)) {
        $error = "Semua kolom bertanda bintang (*) wajib diisi.";
    } else {
        // Validate unique slug excluding current product
        $slug_stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE slug = ? AND id != ?");
        mysqli_stmt_bind_param($slug_stmt, "si", $slug, $id);
        mysqli_stmt_execute($slug_stmt);
        mysqli_stmt_store_result($slug_stmt);
        
        if (mysqli_stmt_num_rows($slug_stmt) > 0) {
            $error = "Slug produk sudah digunakan oleh produk lain. Silakan ganti nama produk atau masukkan slug kustom.";
        } else {
            $db_img_path = $product['image'];
            $upload_ok = true;

            // Check if new image is uploaded (verify real image & derive extension from MIME)
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['image'];
                $file_ext = safe_image_ext($file['tmp_name']);
                $file_size = $file['size'];

                if ($file_ext === null || !in_array($file_ext, ['jpg', 'png', 'webp'], true)) {
                    $error = "Format gambar tidak valid. Hanya JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
                    $upload_ok = false;
                } elseif ($file_size > 2 * 1024 * 1024) { // 2MB
                    $error = "Ukuran gambar terlalu besar. Maksimal 2MB.";
                    $upload_ok = false;
                } else {
                    // Process upload
                    $upload_dir = '../uploads/products/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    $filename = 'prod_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                    $dest_path = $upload_dir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                        // Delete old file if it is in uploads folder (don't delete original template seed images)
                        if (!empty($product['image']) && strpos($product['image'], 'uploads/products/') === 0) {
                            $old_file_path = '../' . $product['image'];
                            if (file_exists($old_file_path)) {
                                @unlink($old_file_path);
                            }
                        }
                        $db_img_path = 'uploads/products/' . $filename;
                    } else {
                        $error = "Gagal mengunggah gambar produk baru ke server.";
                        $upload_ok = false;
                    }
                }
            }

            if ($upload_ok) {
                // Update database
                $update_stmt = mysqli_prepare($conn, "UPDATE products SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, stock = ?, image = ?, status = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_stmt, "isssdissi", $category_id, $name, $slug, $description, $price, $stock, $db_img_path, $status, $id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $_SESSION['success'] = "Produk berhasil diperbarui.";
                    header("Location: products.php");
                    exit;
                } else {
                    $error = "Gagal memperbarui data produk ke database.";
                }
                mysqli_stmt_close($update_stmt);
            }
        }
        mysqli_stmt_close($slug_stmt);
    }
}

// Fetch all categories for dropdown
$categories_res = mysqli_query($conn, "SELECT id, name FROM categories ORDER BY name ASC");
$categories = [];
if ($categories_res) {
    while ($row = mysqli_fetch_assoc($categories_res)) {
        $categories[] = $row;
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-md-12" style="margin-bottom: 20px;">
        <a href="products.php" class="btn btn-default" style="border-color:#7b1fa2; color:#7b1fa2; font-weight:600;">
            <i class="fa fa-arrow-left"></i> Kembali ke Daftar Produk
        </a>
    </div>

    <div class="col-md-8 col-md-offset-2" style="margin-bottom: 30px;">
        <div class="panel-custom">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-edit" aria-hidden="true"></i> Edit Detail Produk</h3>
            </div>
            <div class="panel-custom-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="border-radius:10px; font-weight:600;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form action="product-edit.php?id=<?php echo $product['id']; ?>" method="post" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="name" style="font-weight:600;">Nama Produk <span style="color:red;">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required style="height:42px; border-radius:8px;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="slug" style="font-weight:600;">Slug</label>
                            <input type="text" name="slug" id="slug" class="form-control" value="<?php echo htmlspecialchars($product['slug']); ?>" style="height:42px; border-radius:8px;">
                            <span class="text-muted" style="font-size:11px;">Biarkan kosong untuk generate otomatis berdasarkan nama.</span>
                        </div>
                    </div>

                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-6 form-group">
                            <label for="category_id" style="font-weight:600;">Kategori <span style="color:red;">*</span></label>
                            <select name="category_id" id="category_id" class="form-control" required style="height:42px; border-radius:8px;">
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($product['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="stock" style="font-weight:600;">Jumlah Stok <span style="color:red;">*</span></label>
                            <input type="number" name="stock" id="stock" class="form-control" min="0" value="<?php echo htmlspecialchars($product['stock']); ?>" required style="height:42px; border-radius:8px;">
                        </div>
                    </div>

                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-6 form-group">
                            <label for="price" style="font-weight:600;">Harga (Rp) <span style="color:red;">*</span></label>
                            <input type="number" step="0.01" name="price" id="price" class="form-control" value="<?php echo htmlspecialchars($product['price']); ?>" required style="height:42px; border-radius:8px;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="status" style="font-weight:600;">Status Produk <span style="color:red;">*</span></label>
                            <select name="status" id="status" class="form-control" required style="height:42px; border-radius:8px;">
                                <option value="active" <?php echo ($product['status'] === 'active') ? 'selected' : ''; ?>>Aktif (Ditampilkan)</option>
                                <option value="inactive" <?php echo ($product['status'] === 'inactive') ? 'selected' : ''; ?>>Nonaktif (Disembunyikan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row" style="margin-top: 15px; display:flex; align-items:center; flex-wrap:wrap; gap:20px;">
                        <div class="col-md-5" style="padding:0;">
                            <label for="image" style="font-weight:600; margin-left:15px;">Ganti Gambar Produk (Opsional)</label>
                            <input type="file" name="image" id="image" class="form-control" style="border: none; padding: 0; height:auto; margin-left:15px;">
                            <span class="text-muted" style="font-size:11px; margin-left:15px; display:inline-block;">Format: JPG, JPEG, PNG, WEBP. Maks 2MB.</span>
                        </div>
                        <div class="col-md-5" style="border-left: 1px solid var(--border-color); padding-left:25px;">
                            <span style="font-size:12px; color:var(--text-muted); font-weight:700; display:block; margin-bottom:8px;">Gambar Saat Ini:</span>
                            <img src="../<?php echo htmlspecialchars($product['image']); ?>" alt="Product image" style="max-height: 90px; border-radius: 8px; border: 1px solid var(--border-color); padding: 3px; background:#fafafa; object-fit:contain;">
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 20px;">
                        <label for="description" style="font-weight:600;">Deskripsi Produk <span style="color:red;">*</span></label>
                        <textarea name="description" id="description" class="form-control" rows="6" required style="border-radius:8px; resize:vertical;"><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>

                    <div style="margin-top: 30px; text-align: right;">
                        <button type="submit" class="btn btn-gradient-primary" style="padding: 12px 30px; font-weight:700;">
                            SIMPAN PERUBAHAN
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

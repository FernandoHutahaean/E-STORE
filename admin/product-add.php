<?php
// admin/product-add.php
require_once 'includes/auth.php';
require_once '../config/database.php';
require_once '../includes/helpers.php';

$error = '';
$success = '';

// Helper to generate slug
function make_slug($string) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string), '-'));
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
    } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = "Silakan unggah gambar produk.";
    } else {
        // Validate unique slug
        $slug_stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE slug = ?");
        mysqli_stmt_bind_param($slug_stmt, "s", $slug);
        mysqli_stmt_execute($slug_stmt);
        mysqli_stmt_store_result($slug_stmt);
        
        if (mysqli_stmt_num_rows($slug_stmt) > 0) {
            $error = "Slug produk sudah digunakan. Silakan ganti nama produk atau masukkan slug kustom.";
        } else {
            // Validate image upload (verify real image & derive extension from MIME)
            $file = $_FILES['image'];
            $file_ext = safe_image_ext($file['tmp_name']);
            $file_size = $file['size'];

            if ($file_ext === null || !in_array($file_ext, ['jpg', 'png', 'webp'], true)) {
                $error = "Format gambar tidak valid. Hanya JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
            } elseif ($file_size > 2 * 1024 * 1024) { // 2MB
                $error = "Ukuran gambar terlalu besar. Maksimal 2MB.";
            } else {
                // Process upload
                $upload_dir = '../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $filename = 'prod_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                $dest_path = $upload_dir . $filename;
                $db_img_path = 'uploads/products/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                    // Save to database
                    $insert_stmt = mysqli_prepare($conn, "INSERT INTO products (category_id, name, slug, description, price, stock, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($insert_stmt, "isssdiss", $category_id, $name, $slug, $description, $price, $stock, $db_img_path, $status);
                    
                    if (mysqli_stmt_execute($insert_stmt)) {
                        $_SESSION['success'] = "Produk berhasil ditambahkan.";
                        header("Location: products.php");
                        exit;
                    } else {
                        $error = "Gagal menyimpan data produk ke database.";
                        unlink($dest_path); // remove file if sql failed
                    }
                    mysqli_stmt_close($insert_stmt);
                } else {
                    $error = "Gagal mengunggah gambar produk ke server.";
                }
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
                <h3 class="panel-custom-title"><i class="fa fa-plus-circle" aria-hidden="true"></i> Tambah Produk Baru</h3>
            </div>
            <div class="panel-custom-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="border-radius:10px; font-weight:600;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form action="product-add.php" method="post" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="name" style="font-weight:600;">Nama Produk <span style="color:red;">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="Contoh: Kaos Putih Premium" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required style="height:42px; border-radius:8px;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="slug" style="font-weight:600;">Slug (Opsional)</label>
                            <input type="text" name="slug" id="slug" class="form-control" placeholder="Contoh: kaos-putih-premium" value="<?php echo isset($_POST['slug']) ? htmlspecialchars($_POST['slug']) : ''; ?>" style="height:42px; border-radius:8px;">
                            <span class="text-muted" style="font-size:11px;">Biarkan kosong untuk generate otomatis berdasarkan nama.</span>
                        </div>
                    </div>

                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-6 form-group">
                            <label for="category_id" style="font-weight:600;">Kategori <span style="color:red;">*</span></label>
                            <select name="category_id" id="category_id" class="form-control" required style="height:42px; border-radius:8px;">
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="stock" style="font-weight:600;">Jumlah Stok <span style="color:red;">*</span></label>
                            <input type="number" name="stock" id="stock" class="form-control" placeholder="Contoh: 50" min="0" value="<?php echo isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : '0'; ?>" required style="height:42px; border-radius:8px;">
                        </div>
                    </div>

                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-6 form-group">
                            <label for="price" style="font-weight:600;">Harga (Rp) <span style="color:red;">*</span></label>
                            <input type="number" step="0.01" name="price" id="price" class="form-control" placeholder="Contoh: 75000" value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>" required style="height:42px; border-radius:8px;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="status" style="font-weight:600;">Status Produk <span style="color:red;">*</span></label>
                            <select name="status" id="status" class="form-control" required style="height:42px; border-radius:8px;">
                                <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] === 'active') ? 'selected' : ''; ?>>Aktif (Ditampilkan)</option>
                                <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] === 'inactive') ? 'selected' : ''; ?>>Nonaktif (Disembunyikan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 10px;">
                        <label for="image" style="font-weight:600;">Gambar Produk <span style="color:red;">*</span> (JPG, JPEG, PNG, WEBP - Max 2MB)</label>
                        <input type="file" name="image" id="image" class="form-control" required style="border: none; padding: 0; height:auto;">
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label for="description" style="font-weight:600;">Deskripsi Produk <span style="color:red;">*</span></label>
                        <textarea name="description" id="description" class="form-control" rows="6" placeholder="Masukkan deskripsi detail mengenai ukuran, bahan, dan kecocokan produk..." required style="border-radius:8px; resize:vertical;"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>

                    <div style="margin-top: 30px; text-align: right;">
                        <button type="submit" class="btn btn-gradient-primary" style="padding: 12px 30px; font-weight:700;">
                            SIMPAN PRODUK
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

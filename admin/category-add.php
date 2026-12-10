<?php
// admin/category-add.php
require_once 'includes/auth.php';
require_once '../config/database.php';

$error = '';
$success = '';

// Helper to generate slug
function make_slug($string) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string), '-'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-bars');

    if (empty($slug)) {
        $slug = make_slug($name);
    } else {
        $slug = make_slug($slug);
    }

    if (empty($name)) {
        $error = "Nama kategori wajib diisi.";
    } else {
        // Validate unique slug
        $slug_stmt = mysqli_prepare($conn, "SELECT id FROM categories WHERE slug = ?");
        mysqli_stmt_bind_param($slug_stmt, "s", $slug);
        mysqli_stmt_execute($slug_stmt);
        mysqli_stmt_store_result($slug_stmt);
        
        if (mysqli_stmt_num_rows($slug_stmt) > 0) {
            $error = "Slug kategori sudah digunakan. Silakan masukkan nama kategori lain atau ketik slug kustom.";
        } else {
            $insert_stmt = mysqli_prepare($conn, "INSERT INTO categories (name, slug, icon) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($insert_stmt, "sss", $name, $slug, $icon);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                $_SESSION['success'] = "Kategori berhasil ditambahkan.";
                header("Location: categories.php");
                exit;
            } else {
                $error = "Gagal menyimpan kategori ke database.";
            }
            mysqli_stmt_close($insert_stmt);
        }
        mysqli_stmt_close($slug_stmt);
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-md-12" style="margin-bottom: 20px;">
        <a href="categories.php" class="btn btn-default" style="border-color:#7b1fa2; color:#7b1fa2; font-weight:600;">
            <i class="fa fa-arrow-left"></i> Kembali ke Daftar Kategori
        </a>
    </div>

    <div class="col-md-6 col-md-offset-3" style="margin-bottom: 30px;">
        <div class="panel-custom">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-plus-circle" aria-hidden="true"></i> Tambah Kategori Baru</h3>
            </div>
            <div class="panel-custom-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="border-radius:10px; font-weight:600;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form action="category-add.php" method="post">
                    <div class="form-group">
                        <label for="name" style="font-weight:600;">Nama Kategori <span style="color:red;">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="Contoh: Pakaian Dinas Harian" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required style="height:42px; border-radius:8px;">
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label for="slug" style="font-weight:600;">Slug (Opsional)</label>
                        <input type="text" name="slug" id="slug" class="form-control" placeholder="Contoh: pakaian-dinas-harian" value="<?php echo isset($_POST['slug']) ? htmlspecialchars($_POST['slug']) : ''; ?>" style="height:42px; border-radius:8px;">
                        <span class="text-muted" style="font-size:11px;">Biarkan kosong untuk generate otomatis berdasarkan nama.</span>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label for="icon" style="font-weight:600;">Class Icon FontAwesome</label>
                        <input type="text" name="icon" id="icon" class="form-control" placeholder="Contoh: fa-male, fa-shield, fa-bars" value="<?php echo isset($_POST['icon']) ? htmlspecialchars($_POST['icon']) : 'fa-bars'; ?>" style="height:42px; border-radius:8px;">
                        <span class="text-muted" style="font-size:11px;">Gunakan kode class dari FontAwesome 4.7 (e.g. `fa-star`, `fa-tag`, `fa-user`).</span>
                    </div>

                    <div style="margin-top: 30px; text-align: right;">
                        <button type="submit" class="btn btn-gradient-primary" style="padding: 12px 30px; font-weight:700;">
                            SIMPAN KATEGORI
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

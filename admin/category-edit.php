<?php
// admin/category-edit.php
require_once 'includes/auth.php';
require_once '../config/database.php';

$error = '';
$success = '';
$category = null;

// Helper to generate slug
function make_slug($string) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string), '-'));
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Fetch current details
    $stmt = mysqli_prepare($conn, "SELECT * FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) === 1) {
        $category = mysqli_fetch_assoc($result);
    } else {
        $_SESSION['error'] = "Kategori tidak ditemukan.";
        header("Location: categories.php");
        exit;
    }
    mysqli_stmt_close($stmt);
} else {
    $_SESSION['error'] = "ID kategori tidak valid.";
    header("Location: categories.php");
    exit;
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
        // Validate unique slug excluding current category
        $slug_stmt = mysqli_prepare($conn, "SELECT id FROM categories WHERE slug = ? AND id != ?");
        mysqli_stmt_bind_param($slug_stmt, "si", $slug, $id);
        mysqli_stmt_execute($slug_stmt);
        mysqli_stmt_store_result($slug_stmt);
        
        if (mysqli_stmt_num_rows($slug_stmt) > 0) {
            $error = "Slug kategori sudah digunakan oleh kategori lain. Silakan masukkan slug lain.";
        } else {
            $update_stmt = mysqli_prepare($conn, "UPDATE categories SET name = ?, slug = ?, icon = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_stmt, "sssi", $name, $slug, $icon, $id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                $_SESSION['success'] = "Kategori berhasil diperbarui.";
                header("Location: categories.php");
                exit;
            } else {
                $error = "Gagal memperbarui kategori di database.";
            }
            mysqli_stmt_close($update_stmt);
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
                <h3 class="panel-custom-title"><i class="fa fa-edit" aria-hidden="true"></i> Edit Detail Kategori</h3>
            </div>
            <div class="panel-custom-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="border-radius:10px; font-weight:600;"><i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form action="category-edit.php?id=<?php echo (int)$category['id']; ?>" method="post">
                    <div class="form-group">
                        <label for="name" style="font-weight:600;">Nama Kategori <span style="color:red;">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($_POST['name'] ?? $category['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required style="height:42px; border-radius:8px;">
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label for="slug" style="font-weight:600;">Slug</label>
                        <input type="text" name="slug" id="slug" class="form-control" value="<?php echo htmlspecialchars($_POST['slug'] ?? $category['slug'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" style="height:42px; border-radius:8px;">
                        <span class="text-muted" style="font-size:11px;">Biarkan kosong untuk generate otomatis berdasarkan nama.</span>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label for="icon" style="font-weight:600;">Class Icon FontAwesome</label>
                        <input type="text" name="icon" id="icon" class="form-control" value="<?php echo htmlspecialchars($_POST['icon'] ?? $category['icon'] ?? 'fa-bars', ENT_QUOTES, 'UTF-8'); ?>" style="height:42px; border-radius:8px;">
                        <span class="text-muted" style="font-size:11px;">Gunakan kode class dari FontAwesome 4.7 (e.g. `fa-star`, `fa-tag`, `fa-user`).</span>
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

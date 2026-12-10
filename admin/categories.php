<?php
// admin/categories.php
require_once 'includes/auth.php';
require_once '../config/database.php';

// Flash alerts setup
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'deleted') {
        $success = "Kategori berhasil dihapus.";
    }
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'has_products') {
        $error = "Kategori tidak dapat dihapus karena masih memiliki produk.";
    } elseif ($_GET['error'] === 'invalid_id') {
        $error = "ID kategori tidak valid.";
    } elseif ($_GET['error'] === 'db_error') {
        $error = "Gagal menghapus kategori dari database.";
    }
}

// Query to get categories with their product count
$query = "SELECT c.*, COUNT(p.id) as product_count 
          FROM categories c 
          LEFT JOIN products p ON c.id = p.category_id 
          GROUP BY c.id 
          ORDER BY c.id DESC";

$result = mysqli_query($conn, $query);
$categories = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    .category-card-icon {
        width: 45px;
        height: 45px;
        background-color: #faf5ff;
        color: var(--accent-color);
        border: 1px solid rgba(123, 31, 162, 0.15);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .btn-add-category {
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

    .btn-add-category:hover {
        opacity: 0.95;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(94, 23, 235, 0.3);
    }

    .badge-count {
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        background-color: #edf2f7;
        color: var(--text-dark);
        display: inline-block;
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
        <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Kategori Produk</h2>
        <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Kelola kategori klasifikasi produk toko.</p>
    </div>
    
    <a href="category-add.php" class="btn-add-category">
        <i class="fa fa-plus" aria-hidden="true"></i>
        <span>Tambah Kategori</span>
    </a>
</div>

<!-- Success/Error Messages -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Categories Table -->
<div class="panel-custom">
    <div class="panel-custom-body" style="padding: 10px 0;">
        <div class="table-responsive-custom">
            <table class="table-custom-db" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 70px; text-align: center;">No</th>
                        <th style="width: 80px; text-align: center;">Icon</th>
                        <th>Nama Kategori</th>
                        <th>Slug</th>
                        <th style="text-align: center; width: 150px;">Jumlah Produk</th>
                        <th style="text-align: center; width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">Belum ada kategori.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = 1; 
                        foreach ($categories as $cat): 
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight:700; color:var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="text-align: center;">
                                    <div style="display:flex; justify-content:center;">
                                        <div class="category-card-icon">
                                            <i class="fa <?php echo htmlspecialchars($cat['icon'] ?: 'fa-bars'); ?>" aria-hidden="true"></i>
                                        </div>
                                    </div>
                                </td>
                                <td><strong style="font-size:14.5px; color: var(--text-dark);"><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                                <td><code><?php echo htmlspecialchars($cat['slug']); ?></code></td>
                                <td style="text-align: center;">
                                    <span class="badge-count"><?php echo $cat['product_count']; ?> Produk</span>
                                </td>
                                <td style="text-align: center;">
                                    <div class="action-btn-group">
                                        <a href="category-edit.php?id=<?php echo $cat['id']; ?>" class="action-btn-edit"><i class="fa fa-edit"></i> Edit</a>
                                        <a href="category-delete.php?id=<?php echo $cat['id']; ?>" class="action-btn-delete" onclick="return confirm('Yakin ingin menghapus kategori ini?')"><i class="fa fa-trash"></i> Hapus</a>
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

<?php require_once 'includes/footer.php'; ?>

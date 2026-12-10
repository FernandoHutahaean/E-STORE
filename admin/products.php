<?php
// admin/products.php
require_once 'includes/auth.php';
require_once '../config/database.php';

// Flash alerts setup
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'deleted') {
        $success = "Produk berhasil dihapus.";
    } elseif ($_GET['success'] === 'disabled') {
        $success = "Produk sudah memiliki riwayat transaksi, produk dinonaktifkan.";
    }
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'invalid_id') {
        $error = "ID produk tidak valid.";
    } elseif ($_GET['error'] === 'db_error') {
        $error = "Gagal menghapus produk dari database.";
    }
}

// Filter & Search variables
$search = trim($_GET['search'] ?? '');
$category_filter = intval($_GET['category_id'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');

// Base SQL query
$where_clauses = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_clauses[] = "p.name LIKE ?";
    $params[] = '%' . $search . '%';
    $types .= 's';
}

if ($category_filter > 0) {
    $where_clauses[] = "p.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

if (!empty($status_filter)) {
    $where_clauses[] = "p.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
}

$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          $where_sql 
          ORDER BY p.id DESC";

$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$products = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
}
mysqli_stmt_close($stmt);

// Fetch categories for filter dropdown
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

<style>
    /* Specific product page styles */
    .filter-section-wrapper {
        background-color: #ffffff;
        padding: 20px 25px;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.02);
        border: 1px solid var(--border-color);
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
    }

    .filter-left-forms {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        flex: 1;
    }

    .search-input-box {
        position: relative;
        width: 250px;
    }

    .search-input-box input {
        width: 100%;
        height: 42px;
        padding-left: 35px;
        padding-right: 15px;
        border: 1.5px solid var(--border-color);
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 500;
        transition: all 0.3s;
    }

    .search-input-box input:focus {
        border-color: var(--accent-color);
        outline: none;
    }

    .search-input-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        font-size: 14px;
    }

    .filter-select {
        height: 42px;
        padding: 0 15px;
        border: 1.5px solid var(--border-color);
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--text-dark);
        background-color: #ffffff;
        min-width: 160px;
        cursor: pointer;
        transition: all 0.3s;
    }

    .filter-select:focus {
        border-color: var(--accent-color);
        outline: none;
    }

    .btn-filter-apply {
        height: 42px;
        padding: 0 20px;
        background-color: var(--accent-color);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        font-weight: 700;
        font-size: 13.5px;
        transition: all 0.3s;
    }

    .btn-filter-apply:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }

    .btn-add-product {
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

    .btn-add-product:hover {
        opacity: 0.95;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(94, 23, 235, 0.3);
    }

    /* Product table preview */
    .table-prod-img {
        width: 55px;
        height: 55px;
        object-fit: contain;
        border-radius: 10px;
        background-color: #f8fafc;
        border: 1px solid var(--border-color);
        padding: 2px;
    }

    .table-prod-name {
        font-size: 14px;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0;
    }

    .table-prod-slug {
        font-family: monospace;
        color: var(--text-muted);
        font-size: 11px;
        display: block;
        margin-top: 2px;
    }

    /* Badges */
    .badge-stock-aman {
        background-color: #e8f5e9;
        color: var(--success-color);
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        display: inline-block;
    }

    .badge-stock-menipis {
        background-color: #fff3e0;
        color: var(--warning-color);
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        display: inline-block;
    }

    .badge-stock-habis {
        background-color: #ffebee;
        color: var(--danger-color);
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        display: inline-block;
    }

    .badge-status-aktif {
        background-color: #e8f5e9;
        color: var(--success-color);
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        display: inline-block;
    }

    .badge-status-nonaktif {
        background-color: #f1f5f9;
        color: var(--text-muted);
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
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
<div style="margin-bottom: 25px;">
    <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Manajemen Produk</h2>
    <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Kelola seluruh produk perlengkapan Paskibraka.</p>
</div>

<!-- Success/Error Messages -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Search and Filter Panel -->
<div class="filter-section-wrapper">
    <form action="products.php" method="get" class="filter-left-forms">
        <div class="search-input-box">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="text" name="search" placeholder="Cari produk..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        
        <select name="category_id" class="filter-select">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo ($category_filter === (int)$cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
            <?php endforeach; ?>
        </select>
        
        <select name="status" class="filter-select">
            <option value="">Semua Status</option>
            <option value="active" <?php echo ($status_filter === 'active') ? 'selected' : ''; ?>>Aktif</option>
            <option value="inactive" <?php echo ($status_filter === 'inactive') ? 'selected' : ''; ?>>Nonaktif</option>
        </select>
        
        <button type="submit" class="btn-filter-apply">Terapkan Filter</button>
    </form>
    
    <a href="product-add.php" class="btn-add-product">
        <i class="fa fa-plus" aria-hidden="true"></i>
        <span>Tambah Produk</span>
    </a>
</div>

<!-- Products Table -->
<div class="panel-custom">
    <div class="panel-custom-body" style="padding: 10px 0;">
        <div class="table-responsive-custom">
            <table class="table-custom-db" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">No</th>
                        <th style="width: 80px; text-align: center;">Gambar</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th style="text-align: center;">Stok</th>
                        <th style="text-align: center;">Status</th>
                        <th>Tanggal Dibuat</th>
                        <th style="text-align: center; width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 30px; color: var(--text-muted);">Belum ada produk.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = 1; 
                        foreach ($products as $p): 
                            // Stock styling
                            $stock = $p['stock'];
                            if ($stock > 10) {
                                $stock_badge = "<span class='badge-stock-aman'><i class='fa fa-check-circle'></i> Stok Aman ({$stock})</span>";
                            } elseif ($stock > 0) {
                                $stock_badge = "<span class='badge-stock-menipis'><i class='fa fa-exclamation-triangle'></i> Menipis ({$stock})</span>";
                            } else {
                                $stock_badge = "<span class='badge-stock-habis'><i class='fa fa-times-circle'></i> Habis ({$stock})</span>";
                            }

                            // Status styling
                            $status_badge = ($p['status'] === 'active') 
                                ? "<span class='badge-status-aktif'><i class='fa fa-circle'></i> Aktif</span>" 
                                : "<span class='badge-status-nonaktif'><i class='fa fa-circle'></i> Nonaktif</span>";

                            $price_f = 'Rp ' . number_format($p['price'], 0, ',', '.');
                            $created_f = date('d M Y H:i', strtotime($p['created_at']));
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight:700; color:var(--text-muted);"><?php echo $no++; ?></td>
                                <td style="text-align: center;">
                                    <img src="../<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" class="table-prod-img" onerror="this.src='https://via.placeholder.com/55/4A148C/ffffff?text=PR'">
                                </td>
                                <td>
                                    <h5 class="table-prod-name"><?php echo htmlspecialchars($p['name']); ?></h5>
                                    <span class="table-prod-slug">SKU: <?php echo htmlspecialchars($p['slug']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($p['category_name'] ?? 'Tanpa Kategori'); ?></td>
                                <td><strong style="font-weight: 700;"><?php echo $price_f; ?></strong></td>
                                <td style="text-align: center;"><?php echo $stock_badge; ?></td>
                                <td style="text-align: center;"><?php echo $status_badge; ?></td>
                                <td><?php echo $created_f; ?> WIB</td>
                                <td style="text-align: center;">
                                    <div class="action-btn-group">
                                        <a href="product-edit.php?id=<?php echo $p['id']; ?>" class="action-btn-edit"><i class="fa fa-edit"></i> Edit</a>
                                        <a href="product-delete.php?id=<?php echo $p['id']; ?>" class="action-btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini? Tindakan ini permanen.')"><i class="fa fa-trash"></i> Hapus</a>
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

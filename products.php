<?php
// products.php
require_once 'header.php';

// Pagination setup
$limit = 9;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Filter and Search
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = ["p.status = 'active'"];
$params = [];
$types = "";

if ($category_id > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

if (!empty($search)) {
    $like_search = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = $like_search;
    $params[] = $like_search;
    $types .= "ss";
}

$where_clause = "WHERE " . implode(" AND ", $where);

// Fetch categories with counts
$side_cats_query = "
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
    GROUP BY c.id 
    ORDER BY c.name ASC
";

$side_cats_result = $conn->query($side_cats_query);
$side_categories = [];

if ($side_cats_result) {
    while ($row = $side_cats_result->fetch_assoc()) {
        $side_categories[] = $row;
    }
}

// Fetch active category name if filter is on
$active_category_name = "All Products";

if ($category_id > 0) {
    foreach ($side_categories as $sc) {
        if ((int)$sc['id'] === $category_id) {
            $active_category_name = htmlspecialchars($sc['name']);
            break;
        }
    }
}

// Total Count
$count_query = "SELECT COUNT(p.id) AS total FROM products p $where_clause";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_products = 0;

if ($count_result) {
    $count_row = $count_result->fetch_assoc();
    $total_products = intval($count_row['total']);
}
$count_stmt->close();

$total_pages = ceil($total_products / $limit);

// Fetch Products
$products_query = "
    SELECT p.*, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    $where_clause 
    ORDER BY p.id DESC 
    LIMIT ?, ?
";
$prod_stmt = $conn->prepare($products_query);
$prod_types = $types . "ii";
$prod_params = array_merge($params, [$offset, $limit]);
$prod_stmt->bind_param($prod_types, ...$prod_params);
$prod_stmt->execute();
$products_result = $prod_stmt->get_result();
$products = [];

if ($products_result) {
    while ($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}
$prod_stmt->close();
?>

<!-- PRODUCT-LIST-AREA -->
<section class="product-list-area section-padding" style="padding-top: 50px;">
    <div class="container">
        <div class="row">

            <!-- Sidebar Categories -->
            <div class="col-md-3 col-sm-4 col-xs-12">
                <div class="brands-area" style="margin-bottom: 40px; background: #fafafa; padding: 20px; border: 1px solid #eee; border-radius: 6px;">
                    <h3 style="font-family: 'Bitter', serif; color: #4A148C; font-weight: 700; border-bottom: 2px solid #7b1fa2; padding-bottom: 10px; margin-bottom: 20px;">
                        Categories
                    </h3>

                    <ul class="nav nav-pills nav-stacked" style="padding-left: 0;">
                        <li class="<?php echo $category_id === 0 ? 'active' : ''; ?>">
                            <a href="products.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?>" style="padding: 12px 15px; border-radius: 4px;">
                                <i class="fa fa-list"></i> All Categories
                            </a>
                        </li>

                        <?php foreach ($side_categories as $sc): ?>
                            <li class="<?php echo $category_id === intval($sc['id']) ? 'active' : ''; ?>">
                                <a href="products.php?category_id=<?php echo $sc['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                                   style="padding: 12px 15px; border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                                    <span>
                                        <i class="fa <?php echo htmlspecialchars($sc['icon'] ?? 'fa-tag'); ?>"></i>
                                        <?php echo htmlspecialchars($sc['name']); ?>
                                    </span>
                                    <span class="badge" style="background-color: #7b1fa2;">
                                        <?php echo intval($sc['product_count']); ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <!-- Products Content -->
            <div class="col-md-9 col-sm-8 col-xs-12">
                <div class="row" style="margin-bottom: 25px;">
                    <div class="col-md-6 col-sm-6">
                        <h3 style="margin-top: 5px; font-family: 'Bitter', serif; font-weight: 700; color: #333;">
                            <?php echo $active_category_name; ?>

                            <?php if (!empty($search)): ?>
                                <span style="font-size: 16px; color: #666; font-family: 'Open Sans', sans-serif;">
                                    (Search: "<?php echo htmlspecialchars($search); ?>")
                                </span>
                            <?php endif; ?>
                        </h3>
                    </div>

                    <div class="col-md-6 col-sm-6 text-right" style="color: #666; padding-top: 8px;">
                        Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products
                    </div>
                </div>

                <?php if (empty($products)): ?>
                    <div class="alert alert-info" style="padding: 40px; text-align: center; border-radius: 8px; border: 1px dashed #7b1fa2; background: #fff;">
                        <i class="fa fa-folder-open-o" style="font-size: 42px; color: #7b1fa2; margin-bottom: 15px;"></i>
                        <p style="font-size: 17px; font-weight: 700; color: #333;">
                            Tidak ada produk ditemukan.
                        </p>
                        <p style="color: #666;">
                            Coba periksa kata kunci pencarian Anda atau pilih kategori lain.
                        </p>
                        <a href="products.php" class="btn btn-default" style="margin-top: 15px; background: #7b1fa2; color: #fff; border: none; padding: 10px 20px;">
                            Lihat Semua Produk
                        </a>
                    </div>
                <?php else: ?>

                    <div class="row">
                        <?php foreach ($products as $product): ?>
                            <?php
                            $product_id = intval($product['id']);
                            $product_name = htmlspecialchars($product['name']);
                            $product_image = !empty($product['image']) ? htmlspecialchars($product['image']) : 'images/no-image.png';
                            $product_price = $product['price'] ?? 0;
                            $discount_price = $product['discount_price'] ?? null;
                            $stock = intval($product['stock'] ?? 0);
                            ?>

                            <div class="col-md-4 col-sm-6 col-xs-12" style="margin-bottom: 30px;">
                                <div class="women-single" style="border: 1px solid #eee; border-radius: 6px; overflow: hidden; background: #fff; padding-bottom: 15px; transition: all 0.3s ease; height: 100%;">
                                    
                                    <div style="position: relative;">
                                        <a href="product-detail.php?id=<?php echo $product_id; ?>">
                                            <img src="<?php echo $product_image; ?>" 
                                                 alt="<?php echo $product_name; ?>" 
                                                 style="height: 250px; width: 100%; object-fit: contain; padding: 15px; background-color: #fafafa;">
                                        </a>

                                        <?php if ($stock <= 0): ?>
                                            <div class="tag percent" style="background-color: #d32f2f;">
                                                <span>Habis</span>
                                            </div>
                                        <?php elseif ($discount_price !== null && (float)$discount_price > 0 && (float)$discount_price < (float)$product_price): ?>
                                            <div class="tag percent" style="background-color: #7b1fa2;">
                                                <span>Promo</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="hot-wid-rating" style="padding: 15px 15px 0;">
                                        <h4 style="margin-bottom: 10px; height: 40px; overflow: hidden; line-height: 20px;">
                                            <a href="product-detail.php?id=<?php echo $product_id; ?>" 
                                               style="font-weight: 600; color: #333; transition: color 0.2s;">
                                                <?php echo $product_name; ?>
                                            </a>
                                        </h4>

                                        <div style="color: #ffb300; margin-bottom: 10px;">
                                            <i class="fa fa-star"></i>
                                            <i class="fa fa-star"></i>
                                            <i class="fa fa-star"></i>
                                            <i class="fa fa-star"></i>
                                            <i class="fa fa-star"></i>
                                        </div>

                                        <div class="product-wid-price" style="font-size: 18px; font-weight: 700; margin-bottom: 15px;">
                                            <?php if ($discount_price !== null && (float)$discount_price > 0 && (float)$discount_price < (float)$product_price): ?>
                                                <ins style="color: #7b1fa2; text-decoration: none;">
                                                    <?php echo formatRupiah($discount_price); ?>
                                                </ins>
                                                <del style="color: #999; font-size: 14px; margin-left: 5px;">
                                                    <?php echo formatRupiah($product_price); ?>
                                                </del>
                                            <?php else: ?>
                                                <ins style="color: #333; text-decoration: none;">
                                                    <?php echo formatRupiah($product_price); ?>
                                                </ins>
                                            <?php endif; ?>
                                        </div>

                                        <div style="display: flex; gap: 5px;">
                                            <a href="product-detail.php?id=<?php echo $product_id; ?>" 
                                               class="btn btn-default" 
                                               style="flex: 1; padding: 8px; font-size: 12px; background: #f5f5f5; border: 1px solid #ddd; color: #333;">
                                                Detail
                                            </a>

                                            <?php if ($stock > 0): ?>
                                                <form action="cart.php" method="post" style="flex: 1;">
                                                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit" 
                                                            name="add_to_cart" 
                                                            class="btn btn-default" 
                                                            style="width: 100%; padding: 8px; font-size: 12px; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none;">
                                                        + Beli
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button disabled 
                                                        class="btn btn-default" 
                                                        style="flex: 1; padding: 8px; font-size: 12px; background: #e0e0e0; border: 1px solid #ccc; color: #999; cursor: not-allowed;">
                                                    Habis
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="row">
                            <div class="col-md-12 text-center" style="margin-top: 30px;">
                                <ul class="pagination">

                                    <li class="<?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a href="products.php?page=<?php echo max(1, $page - 1); ?><?php echo $category_id > 0 ? '&category_id=' . $category_id : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                            &laquo;
                                        </a>
                                    </li>

                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="<?php echo $page == $i ? 'active' : ''; ?>">
                                            <a href="products.php?page=<?php echo $i; ?><?php echo $category_id > 0 ? '&category_id=' . $category_id : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <li class="<?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a href="products.php?page=<?php echo min($total_pages, $page + 1); ?><?php echo $category_id > 0 ? '&category_id=' . $category_id : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                            &raquo;
                                        </a>
                                    </li>

                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<!-- PRODUCT-LIST-AREA:END -->

<?php require_once 'footer.php'; ?>
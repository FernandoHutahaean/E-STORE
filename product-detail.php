<?php
// product-detail.php
require_once 'header.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product (only active)
$stmt = $conn->prepare("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "
        <div class='container' style='padding: 100px 0; text-align: center;'>
            <h2>Produk tidak ditemukan!</h2>
            <a href='products.php' class='btn btn-primary'>Kembali ke Toko</a>
        </div>
    ";
    require_once 'footer.php';
    exit;
}

$product = $result->fetch_assoc();
$stmt->close();

// Fetch Related Products
$cat_id = intval($product['category_id']);
$related_query = "
    SELECT * 
    FROM products 
    WHERE category_id = ? 
    AND id != ? 
    AND status = 'active'
    LIMIT 4
";
$r_stmt = $conn->prepare($related_query);
$r_stmt->bind_param("ii", $cat_id, $product_id);
$r_stmt->execute();
$related_result = $r_stmt->get_result();

$related_products = [];
if ($related_result) {
    while ($row = $related_result->fetch_assoc()) {
        $related_products[] = $row;
    }
}

$r_stmt->close();

$product_image = !empty($product['image']) ? htmlspecialchars($product['image']) : 'images/no-image.png';
?>

<!-- SINGLE-PRODUCT-DESCRIPTION-AREA -->
<section class="single-product-area section-padding" style="padding-top: 55px;">
    <div class="container">

        <div class="row">
            <div class="col-md-12">
                <div class="headline" style="margin-bottom: 35px;">
                    <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Product Images -->
            <div class="col-md-6 col-sm-6 col-xs-12">
                <div class="single-product-img" style="border: 1px solid #eee; padding: 20px; border-radius: 8px; background-color: #fafafa; text-align: center;">
                    <img 
                        id="zoom1" 
                        src="<?php echo $product_image; ?>" 
                        alt="<?php echo htmlspecialchars($product['name']); ?>" 
                        style="max-height: 450px; object-fit: contain; width: 100%;"
                    >
                </div>
            </div>

            <!-- Product Details -->
            <div class="col-md-6 col-sm-6 col-xs-12">
                <div class="single-product-details">
                    <h2 style="font-family: 'Bitter', serif; font-weight: 700; color: #333; margin-top: 0; margin-bottom: 15px;">
                        <?php echo htmlspecialchars($product['name']); ?>
                    </h2>

                    <div style="color: #ffb300; margin-bottom: 20px; font-size: 16px;">
                        <i class="fa fa-star"></i>
                        <i class="fa fa-star"></i>
                        <i class="fa fa-star"></i>
                        <i class="fa fa-star"></i>
                        <i class="fa fa-star"></i>
                        <span style="color: #666; font-size: 14px; margin-left: 10px;">(5.0 Customer Rating)</span>
                    </div>

                    <!-- Price -->
                    <div style="margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
                        <?php if ($product['discount_price'] !== null && (float)$product['discount_price'] > 0 && (float)$product['discount_price'] < (float)$product['price']): ?>
                            <span style="font-size: 28px; font-weight: 700; color: #7b1fa2;">
                                <?php echo formatRupiah($product['discount_price']); ?>
                            </span>
                            <span style="font-size: 18px; color: #999; text-decoration: line-through; margin-left: 10px;">
                                <?php echo formatRupiah($product['price']); ?>
                            </span>
                        <?php else: ?>
                            <span style="font-size: 28px; font-weight: 700; color: #333;">
                                <?php echo formatRupiah($product['price']); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Availability & Details -->
                    <div style="margin-bottom: 25px; line-height: 28px; font-size: 15px;">
                        <p>
                            <strong>Kategori:</strong>
                            <a href="products.php?category_id=<?php echo intval($product['category_id']); ?>" style="color: #7b1fa2; font-weight: 600;">
                                <?php echo htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori'); ?>
                            </a>
                        </p>

                        <p>
                            <strong>Stok:</strong>
                            <?php if (intval($product['stock']) > 0): ?>
                                <span class="label label-success" style="font-size: 12px;">
                                    <?php echo intval($product['stock']); ?> Ready
                                </span>
                            <?php else: ?>
                                <span class="label label-danger" style="font-size: 12px;">
                                    Stok Habis
                                </span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <!-- Description -->
                    <div style="margin-bottom: 30px; color: #555; font-size: 15px; line-height: 24px;">
                        <p><?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>
                    </div>

                    <!-- Form Purchase -->
                    <?php if (intval($product['stock']) > 0): ?>
                        <form action="cart.php" method="post" style="margin-bottom: 20px;">
                            <input type="hidden" name="product_id" value="<?php echo intval($product['id']); ?>">

                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px;">
                                <label for="quantity" style="margin-bottom: 0; font-weight: 600;">Jumlah:</label>
                                <input 
                                    type="number" 
                                    name="quantity" 
                                    id="quantity" 
                                    class="form-control" 
                                    value="1" 
                                    min="1" 
                                    max="<?php echo intval($product['stock']); ?>" 
                                    style="width: 80px; height: 45px; text-align: center; border-radius: 4px;" 
                                    required
                                >
                                <span style="color: #888; font-size: 13px;">
                                    Maksimal <?php echo intval($product['stock']); ?> pcs
                                </span>
                            </div>

                            <div style="display: flex; gap: 10px;">
                                <button 
                                    type="submit" 
                                    name="add_to_cart" 
                                    class="btn btn-default" 
                                    style="height: 50px; padding: 0 30px; font-weight: 700; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; border-radius: 4px; font-size: 15px; transition: all 0.3s ease;"
                                >
                                    <i class="fa fa-shopping-cart" style="margin-right: 8px;"></i>
                                    MASUKKAN KERANJANG
                                </button>

                                <a 
                                    href="wishlist.php?action=add&product_id=<?php echo intval($product['id']); ?>" 
                                    class="btn btn-default" 
                                    style="height: 50px; line-height: 48px; padding: 0 20px; border: 1px solid #ddd; background: #fff; color: #7b1fa2; border-radius: 4px; font-size: 18px; transition: all 0.3s ease;" 
                                    title="Tambah ke Wishlist"
                                >
                                    <i class="fa fa-heart-o"></i>
                                </a>
                            </div>
                        </form>
                    <?php else: ?>
                        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                            <button 
                                disabled 
                                class="btn btn-default" 
                                style="height: 50px; padding: 0 30px; font-weight: 700; background: #e0e0e0; color: #999; border: 1px solid #ccc; border-radius: 4px; cursor: not-allowed;"
                            >
                                STOK HABIS
                            </button>

                            <a 
                                href="wishlist.php?action=add&product_id=<?php echo intval($product['id']); ?>" 
                                class="btn btn-default" 
                                style="height: 50px; line-height: 48px; padding: 0 20px; border: 1px solid #ddd; background: #fff; color: #7b1fa2; border-radius: 4px; font-size: 18px;" 
                                title="Tambah ke Wishlist"
                            >
                                <i class="fa fa-heart-o"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- RELATED PRODUCTS -->
        <?php if (!empty($related_products)): ?>
            <div class="row" style="margin-top: 80px;">
                <div class="col-md-12">
                    <div class="headline">
                        <h2>Produk Terkait</h2>
                    </div>
                </div>
            </div>

            <div class="row">
                <?php foreach ($related_products as $rp): ?>
                    <?php
                    $rp_image = !empty($rp['image']) ? htmlspecialchars($rp['image']) : 'images/no-image.png';
                    ?>
                    <div class="col-md-3 col-sm-6 col-xs-12">
                        <div class="women-single" style="border: 1px solid #eee; border-radius: 6px; overflow: hidden; background: #fff; padding-bottom: 15px; margin-bottom: 30px;">
                            <a href="product-detail.php?id=<?php echo intval($rp['id']); ?>">
                                <img 
                                    src="<?php echo $rp_image; ?>" 
                                    alt="<?php echo htmlspecialchars($rp['name']); ?>" 
                                    style="height: 220px; width: 100%; object-fit: contain; padding: 10px; background-color: #fafafa;"
                                >
                            </a>

                            <div class="hot-wid-rating" style="padding: 15px 15px 0;">
                                <h4 style="margin-bottom: 8px; height: 40px; overflow: hidden;">
                                    <a href="product-detail.php?id=<?php echo intval($rp['id']); ?>">
                                        <?php echo htmlspecialchars($rp['name']); ?>
                                    </a>
                                </h4>

                                <div class="product-wid-price">
                                    <?php if ($rp['discount_price'] !== null && (float)$rp['discount_price'] > 0 && (float)$rp['discount_price'] < (float)$rp['price']): ?>
                                        <ins><?php echo formatRupiah($rp['discount_price']); ?></ins>
                                        <del><?php echo formatRupiah($rp['price']); ?></del>
                                    <?php else: ?>
                                        <ins><?php echo formatRupiah($rp['price']); ?></ins>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>
<!-- SINGLE-PRODUCT-DESCRIPTION-AREA END -->

<?php require_once 'footer.php'; ?>
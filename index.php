<?php
// index.php
require_once 'header.php';

// Fetch active banners
$banner_query = "SELECT * FROM banners WHERE status = 'active' ORDER BY id ASC";
$banner_result = $conn->query($banner_query);
$banners = [];

if ($banner_result) {
    while ($row = $banner_result->fetch_assoc()) {
        $banners[] = $row;
    }
}

// Fetch Pakaian / kategori pertama (fallback ke produk aktif terbaru jika kategori 1 kosong)
$men_query = "
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = 1
    AND p.status = 'active'
    ORDER BY p.id DESC
    LIMIT 8
";
$men_result = $conn->query($men_query);
$men_products = [];

if ($men_result) {
    while ($row = $men_result->fetch_assoc()) {
        $men_products[] = $row;
    }
}

// Fetch dynamic category name for Category 1
$cat1_query = $conn->query("SELECT name FROM categories WHERE id = 1 LIMIT 1");
$cat1_name = ($cat1_query && $cat1_query->num_rows > 0)
    ? $cat1_query->fetch_assoc()['name']
    : 'Produk Terbaru';

if (empty($men_products)) {
    $fallback_res = $conn->query("
        SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.status = 'active'
        ORDER BY p.is_featured DESC, p.id DESC
        LIMIT 8
    ");
    if ($fallback_res) {
        while ($row = $fallback_res->fetch_assoc()) {
            $men_products[] = $row;
        }
    }
    $cat1_name = 'Produk Terbaru';
}
?>

<style>
    /* Banner utama */
    .main_slider,
    .tp-banner-container,
    .tp-banner {
        width: 100%;
        overflow: hidden;
        position: relative;
    }

    .tp-banner ul,
    .tp-banner li {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .tp-banner li {
        overflow: hidden;
        position: relative;
    }

    .sector-banner-link {
        display: block;
        width: 100%;
        overflow: hidden;
        position: relative;
    }

    .sector-banner-img {
        width: 100% !important;
        height: auto !important;
        display: block;
        object-fit: cover;
        animation: sectorBannerMove 9s ease-in-out infinite alternate;
        transform-origin: center center;
    }

    /* Gerakan halus banner */
    @keyframes sectorBannerMove {
        0% {
            transform: scale(1) translateX(0);
            filter: brightness(1);
        }

        50% {
            transform: scale(1.035) translateX(-10px);
            filter: brightness(1.03);
        }

        100% {
            transform: scale(1.06) translateX(10px);
            filter: brightness(1.05);
        }
    }

    /* Hilangkan seluruh teks/button overlay bawaan slider */
    .tp-caption,
    .tp-caption *,
    .tp-bannertimer {
        display: none !important;
    }

    /* Efek fade halus saat banner tampil */
    .sector-banner-wrap {
        animation: sectorFadeIn 0.9s ease forwards;
    }

    @keyframes sectorFadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Rapikan jarak produk setelah banner */
    .men_clothingcurosel_area {
        padding-top: 55px;
    }

    /* Efek kartu produk agar lebih hidup */
    .men-single {
        transition: all 0.3s ease;
    }

    .men-single:hover {
        transform: translateY(-6px);
    }

    .men-single img {
        transition: all 0.3s ease;
    }

    .men-single:hover img {
        transform: scale(1.03);
    }
</style>

<!-- MAIN-SLIDER-AREA -->
<div class="main_slider sector-banner-wrap">
    <div class="tp-banner-container">
        <div class="tp-banner">
            <ul>
                <?php if (!empty($banners)): ?>
                    <?php foreach ($banners as $index => $banner): ?>
                        <?php
                        $transitions = ['fade', 'zoomout', 'slidedown'];
                        $trans = $transitions[$index % 3];

                        $banner_image = !empty($banner['image'])
                            ? htmlspecialchars($banner['image'])
                            : 'images/slider1.png';

                        $banner_link = htmlspecialchars(safe_url($banner['link'] ?? '', 'products.php'), ENT_QUOTES, 'UTF-8');
                        ?>

                        <li data-transition="<?php echo $trans; ?>" data-slotamount="7" data-masterspeed="1200">
                            <a href="<?php echo $banner_link; ?>" class="sector-banner-link">
                                <img src="<?php echo $banner_image; ?>"
                                     class="sector-banner-img"
                                     alt="Banner SECTOR-T"
                                     data-bgfit="cover"
                                     data-bgposition="center center"
                                     data-bgrepeat="no-repeat">
                            </a>
                        </li>
                    <?php endforeach; ?>

                <?php else: ?>
                    <li data-transition="fade" data-slotamount="7" data-masterspeed="1200">
                        <a href="products.php" class="sector-banner-link">
                            <img src="images/slider1.png"
                                 class="sector-banner-img"
                                 alt="Banner SECTOR-T"
                                 data-bgfit="cover"
                                 data-bgposition="center center"
                                 data-bgrepeat="no-repeat">
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<!-- MAIN-SLIDER-AREA END -->


<!-- PRODUCT CATEGORY AREA -->
<section class="men_clothingcurosel_area section-padding">
    <div class="container">
        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">

                <div class="headline">
                    <h2><?php echo htmlspecialchars($cat1_name); ?></h2>
                </div>

                <?php if (!empty($men_products)): ?>
                    <div class="menclothing-carousel">
                        <?php foreach ($men_products as $product): ?>
                            <?php
                            $product_id = (int) $product['id'];
                            $product_name = htmlspecialchars($product['name']);
                            $product_image = !empty($product['image'])
                                ? htmlspecialchars($product['image'])
                                : 'images/no-image.png';

                            $price = isset($product['price']) ? $product['price'] : 0;
                            $discount_price = $product['discount_price'] ?? null;
                            ?>

                            <div class="men-single">
                                <a href="product-detail.php?id=<?php echo $product_id; ?>">
                                    <img src="<?php echo $product_image; ?>"
                                         alt="<?php echo $product_name; ?>"
                                         style="max-height: 250px; object-fit: contain;">
                                </a>

                                <div class="tag new">
                                    <span>new</span>
                                </div>

                                <div class="hot-wid-rating">
                                    <h4>
                                        <a href="product-detail.php?id=<?php echo $product_id; ?>">
                                            <?php echo $product_name; ?>
                                        </a>
                                    </h4>

                                    <i class="fa fa-star"></i>
                                    <i class="fa fa-star"></i>
                                    <i class="fa fa-star"></i>
                                    <i class="fa fa-star"></i>
                                    <i class="fa fa-star"></i>

                                    <div class="product-wid-price">
                                        <?php if ($discount_price !== null && (float)$discount_price > 0 && (float)$discount_price < (float)$price): ?>
                                            <ins><?php echo formatRupiah($discount_price); ?></ins>
                                            <del><?php echo formatRupiah($price); ?></del>
                                        <?php else: ?>
                                            <ins><?php echo formatRupiah($price); ?></ins>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>
                    <div style="padding: 40px; text-align: center; background: #fff; border: 1px solid #eee; border-radius: 8px;">
                        <h3 style="margin-bottom: 10px;">Belum ada produk tersedia.</h3>
                        <p>Produk akan tampil setelah admin menambahkan produk aktif.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>
<!-- PRODUCT CATEGORY AREA END -->

<?php require_once 'footer.php'; ?>
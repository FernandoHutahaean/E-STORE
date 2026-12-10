<?php
// wishlist.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/helpers.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=wishlist.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Helper to check stock (active products only)
function check_stock($conn, $product_id) {
    $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $res = $stmt->get_result();
    $stock = 0;

    if ($res->num_rows > 0) {
        $p = $res->fetch_assoc();
        $stock = intval($p['stock']);
    }
    $stmt->close();

    return $stock;
}

// --------------------------------------------------------
// ACTION PROCESSING
// --------------------------------------------------------

// Add item to wishlist
if (isset($_GET['action']) && $_GET['action'] == 'add') {
    $product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

    if ($product_id > 0) {
        $p_check = $conn->prepare("SELECT id FROM products WHERE id = ? AND status = 'active' LIMIT 1");
        $p_check->bind_param("i", $product_id);
        $p_check->execute();
        $p_exists = $p_check->get_result()->num_rows > 0;
        $p_check->close();

        if (!$p_exists) {
            $_SESSION['wishlist_error'] = "Produk tidak ditemukan atau tidak tersedia.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();

            $res = $stmt->get_result();

            if ($res->num_rows === 0) {
                $stmt->close();

                $stmt = $conn->prepare("INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $user_id, $product_id);
                $stmt->execute();

                $_SESSION['wishlist_success'] = "Produk berhasil ditambahkan ke wishlist Anda.";
            } else {
                $_SESSION['wishlist_success'] = "Produk sudah ada di wishlist Anda.";
            }

            $stmt->close();
        }
    }

    header("Location: wishlist.php");
    exit;
}

// Remove item from wishlist
if (isset($_GET['action']) && $_GET['action'] == 'remove') {
    $product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

    if ($product_id > 0) {
        $stmt = $conn->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['wishlist_success'] = "Produk berhasil dihapus dari wishlist.";
    }

    header("Location: wishlist.php");
    exit;
}

// Clear all wishlist items
if (isset($_GET['action']) && $_GET['action'] == 'clear') {
    $stmt = $conn->prepare("DELETE FROM wishlists WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['wishlist_success'] = "Daftar wishlist berhasil dikosongkan.";

    header("Location: wishlist.php");
    exit;
}

// Move all to cart
if (isset($_GET['action']) && $_GET['action'] == 'move_all') {
    $query = "SELECT product_id FROM wishlists WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

    $moved_count = 0;

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $pid = intval($row['product_id']);
            $stock = check_stock($conn, $pid);

            if ($stock > 0) {
                $c_stmt = $conn->prepare("SELECT id, quantity FROM carts WHERE user_id = ? AND product_id = ?");
                $c_stmt->bind_param("ii", $user_id, $pid);
                $c_stmt->execute();

                $c_res = $c_stmt->get_result();

                if ($c_res->num_rows > 0) {
                    $c_item = $c_res->fetch_assoc();
                    $new_qty = min($stock, intval($c_item['quantity']) + 1);

                    $u_stmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE id = ?");
                    $u_stmt->bind_param("ii", $new_qty, $c_item['id']);
                    $u_stmt->execute();
                    $u_stmt->close();
                } else {
                    $i_stmt = $conn->prepare("INSERT INTO carts (user_id, product_id, quantity) VALUES (?, ?, 1)");
                    $i_stmt->bind_param("ii", $user_id, $pid);
                    $i_stmt->execute();
                    $i_stmt->close();
                }

                $c_stmt->close();

                // Delete only the moved item from wishlist
                $del_item = $conn->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?");
                $del_item->bind_param("ii", $user_id, $pid);
                $del_item->execute();
                $del_item->close();

                $moved_count++;
            }
        }

        if ($moved_count > 0) {
            $_SESSION['wishlist_success'] = "$moved_count produk berhasil dipindahkan ke keranjang.";
        } else {
            $_SESSION['wishlist_error'] = "Tidak ada produk yang bisa dipindahkan. Stok produk habis.";
        }
    }

    $stmt->close();

    header("Location: wishlist.php");
    exit;
}

if (!empty($_SESSION['wishlist_success'])) {
    $success = $_SESSION['wishlist_success'];
    unset($_SESSION['wishlist_success']);
}

if (!empty($_SESSION['wishlist_error'])) {
    $error = $_SESSION['wishlist_error'];
    unset($_SESSION['wishlist_error']);
}

// --------------------------------------------------------
// FETCH WISHLIST ITEMS
// --------------------------------------------------------
$wishlist_items = [];

$query = "
    SELECT w.product_id, p.* 
    FROM wishlists w 
    JOIN products p ON w.product_id = p.id 
    WHERE w.user_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $wishlist_items[] = $row;
    }
}

$stmt->close();

require_once 'header.php';
?>

<!-- WISH-AREA -->
<div class="wish-area section-padding" style="padding-top: 55px;">
    <div class="container">
        <div class="row">

            <div class="col-md-12">
                <div class="headline" style="margin-bottom: 30px;">
                    <h2>Wishlist Saya</h2>
                </div>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" style="border-radius: 6px;">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="border-radius: 6px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($wishlist_items)): ?>
                    <div class="text-center" style="padding: 60px 0; border: 1px dashed #7b1fa2; border-radius: 8px; background: #fff;">
                        <i class="fa fa-heart-o" style="font-size: 60px; color: #7b1fa2; margin-bottom: 20px;"></i>

                        <h3 style="font-family: 'Bitter', serif; margin-bottom: 10px;">
                            Wishlist Anda kosong!
                        </h3>

                        <p style="color: #666; margin-bottom: 25px;">
                            Simpan produk yang Anda minati di sini.
                        </p>

                        <a href="products.php" class="btn btn-default" style="background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; padding: 12px 30px; font-weight: 700; border-radius: 6px;">
                            JELAJAHI PRODUK
                        </a>
                    </div>
                <?php else: ?>

                    <div class="row">
                        <?php foreach ($wishlist_items as $item): ?>
                            <?php
                            $item_id = intval($item['id']);
                            $item_name = htmlspecialchars($item['name']);
                            $item_image = !empty($item['image']) ? htmlspecialchars($item['image']) : 'images/no-image.png';
                            $item_stock = intval($item['stock']);
                            $price = $item['price'] ?? 0;
                            $discount_price = $item['discount_price'] ?? null;
                            ?>

                            <div class="col-md-3 col-sm-4 col-xs-12">
                                <div class="product-single" style="border: 1px solid #eee; border-radius: 6px; overflow: hidden; background: #fff; padding-bottom: 15px; margin-bottom: 30px;">
                                    <div style="position: relative;">
                                        <a href="product-detail.php?id=<?php echo $item_id; ?>">
                                            <img 
                                                src="<?php echo $item_image; ?>" 
                                                alt="<?php echo $item_name; ?>" 
                                                style="height: 220px; width: 100%; object-fit: contain; padding: 15px; background: #fafafa;"
                                            >
                                        </a>

                                        <a 
                                            href="wishlist.php?action=remove&product_id=<?php echo $item_id; ?>" 
                                            class="btn btn-danger btn-sm" 
                                            style="position: absolute; top: 10px; right: 10px; border-radius: 50%; width: 30px; height: 30px; line-height: 20px; padding: 5px; z-index: 5;" 
                                            onclick="return confirm('Hapus produk ini dari wishlist?')" 
                                            title="Hapus"
                                        >
                                            <i class="fa fa-remove"></i>
                                        </a>
                                    </div>

                                    <div class="hot-wid-rating" style="padding: 15px 15px 0;">
                                        <h4 style="margin-bottom: 10px; height: 40px; overflow: hidden;">
                                            <a href="product-detail.php?id=<?php echo $item_id; ?>" style="font-weight: 600; color: #333;">
                                                <?php echo $item_name; ?>
                                            </a>
                                        </h4>

                                        <p style="margin-bottom: 10px;">
                                            <?php if ($item_stock > 0): ?>
                                                <span class="text-success" style="font-weight: 600;">
                                                    <i class="fa fa-check-circle"></i> Stok Tersedia
                                                </span>
                                            <?php else: ?>
                                                <span class="text-danger" style="font-weight: 600;">
                                                    <i class="fa fa-times-circle"></i> Stok Habis
                                                </span>
                                            <?php endif; ?>
                                        </p>

                                        <div class="product-wid-price" style="font-size: 16px; font-weight: 700; margin-bottom: 15px;">
                                            <?php if ($discount_price !== null && (float)$discount_price > 0 && (float)$discount_price < (float)$price): ?>
                                                <ins style="color: #7b1fa2;">
                                                    <?php echo formatRupiah($discount_price); ?>
                                                </ins>
                                                <del style="color: #999; font-size: 12px; margin-left: 5px;">
                                                    <?php echo formatRupiah($price); ?>
                                                </del>
                                            <?php else: ?>
                                                <ins style="color: #333;">
                                                    <?php echo formatRupiah($price); ?>
                                                </ins>
                                            <?php endif; ?>
                                        </div>

                                        <div>
                                            <?php if ($item_stock > 0): ?>
                                                <form action="cart.php" method="post">
                                                    <input type="hidden" name="product_id" value="<?php echo $item_id; ?>">
                                                    <input type="hidden" name="quantity" value="1">

                                                    <button 
                                                        type="submit" 
                                                        name="add_to_cart" 
                                                        class="btn btn-default" 
                                                        style="width: 100%; padding: 8px; font-size: 12px; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; font-weight: 600; border-radius: 4px;"
                                                    >
                                                        + Masukkan Keranjang
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button 
                                                    disabled 
                                                    class="btn btn-default" 
                                                    style="width: 100%; padding: 8px; font-size: 12px; background: #e0e0e0; color: #999; border: 1px solid #ccc; cursor: not-allowed; border-radius: 4px;"
                                                >
                                                    Stok Habis
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        <?php endforeach; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="wish-button" style="margin-top: 20px;">
                                <a 
                                    href="wishlist.php?action=move_all" 
                                    class="btn btn-default add-cart" 
                                    style="background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; padding: 12px 25px; font-weight: 700; border-radius: 6px;"
                                >
                                    Masukkan Semua ke Keranjang
                                </a>

                                <a 
                                    href="wishlist.php?action=clear" 
                                    class="btn btn-default clear-list" 
                                    style="background: #fff; color: #d32f2f; border: 1px solid #d32f2f; padding: 12px 25px; font-weight: 700; margin-left: 10px; border-radius: 6px;" 
                                    onclick="return confirm('Kosongkan semua wishlist Anda?')"
                                >
                                    Kosongkan List
                                </a>
                            </div>
                        </div>
                    </div>

                <?php endif; ?>

            </div>

        </div>
    </div>
</div>
<!-- WISH-AREA END -->

<?php require_once 'footer.php'; ?>
<?php
// cart.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/helpers.php';

$error = '';
$success = '';

// Helper to check stock (active products only)
function get_product_stock($conn, $product_id) {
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
// Proses harus sebelum require header.php agar tidak error redirect
// --------------------------------------------------------

// Add to Cart
if (isset($_POST['add_to_cart']) || (isset($_GET['action']) && $_GET['action'] == 'add')) {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : (isset($_GET['product_id']) ? intval($_GET['product_id']) : 0);
    $qty = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

    if ($qty < 1) {
        $qty = 1;
    }

    $stock = get_product_stock($conn, $product_id);

    if ($stock <= 0) {
        $error = "Produk ini sedang habis stok.";
    } else {
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];

            $stmt = $conn->prepare("SELECT id, quantity FROM carts WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $cart_item = $result->fetch_assoc();
                $new_qty = min($stock, $cart_item['quantity'] + $qty);

                $u_stmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE id = ?");
                $u_stmt->bind_param("ii", $new_qty, $cart_item['id']);
                $u_stmt->execute();
                $u_stmt->close();
            } else {
                $new_qty = min($stock, $qty);

                $i_stmt = $conn->prepare("INSERT INTO carts (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $i_stmt->bind_param("iii", $user_id, $product_id, $new_qty);
                $i_stmt->execute();
                $i_stmt->close();
            }

            $stmt->close();
        } else {
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] = min($stock, $_SESSION['cart'][$product_id] + $qty);
            } else {
                $_SESSION['cart'][$product_id] = min($stock, $qty);
            }
        }

        header("Location: cart.php?success_msg=1");
        exit;
    }
}

// Remove from Cart
if (isset($_GET['action']) && $_GET['action'] == 'remove') {
    $product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];

        $stmt = $conn->prepare("DELETE FROM carts WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->close();
    } else {
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
        }
    }

    header("Location: cart.php?remove_msg=1");
    exit;
}

// Update Cart Quantity
if (isset($_POST['update_cart'])) {
    if (isset($_POST['qty']) && is_array($_POST['qty'])) {
        $removed_oos = false;
        foreach ($_POST['qty'] as $product_id => $qty) {
            $product_id = intval($product_id);
            $qty = max(1, intval($qty));
            $stock = get_product_stock($conn, $product_id);

            if ($stock <= 0) {
                $removed_oos = true;
                if (isset($_SESSION['user_id'])) {
                    $user_id = (int)$_SESSION['user_id'];
                    $del_stmt = $conn->prepare("DELETE FROM carts WHERE user_id = ? AND product_id = ?");
                    $del_stmt->bind_param("ii", $user_id, $product_id);
                    $del_stmt->execute();
                    $del_stmt->close();
                } else {
                    unset($_SESSION['cart'][$product_id]);
                }
                continue;
            }

            $final_qty = min($stock, $qty);

            if (isset($_SESSION['user_id'])) {
                $user_id = (int)$_SESSION['user_id'];

                $stmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $stmt->bind_param("iii", $final_qty, $user_id, $product_id);
                $stmt->execute();
                $stmt->close();
            } else {
                if (isset($_SESSION['cart'][$product_id])) {
                    $_SESSION['cart'][$product_id] = $final_qty;
                }
            }
        }

        $success = $removed_oos
            ? "Keranjang belanja diperbarui. Produk yang stoknya habis telah dihapus otomatis."
            : "Keranjang belanja berhasil diperbarui.";
    }
}

// Clear Cart
if (isset($_GET['action']) && $_GET['action'] == 'clear') {
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];

        $stmt = $conn->prepare("DELETE FROM carts WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    } else {
        unset($_SESSION['cart']);
    }

    header("Location: cart.php?clear_msg=1");
    exit;
}

// Status messages
if (isset($_GET['success_msg'])) {
    $success = "Produk berhasil ditambahkan ke keranjang.";
}

if (isset($_GET['remove_msg'])) {
    $success = "Produk berhasil dihapus dari keranjang.";
}

if (isset($_GET['clear_msg'])) {
    $success = "Keranjang belanja berhasil dikosongkan.";
}

// --------------------------------------------------------
// FETCH CART ITEMS
// --------------------------------------------------------
$cart_items = [];
$total_amount = 0.0;

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    $query = "
        SELECT c.quantity AS cart_qty, p.*, cl.name AS category_name 
        FROM carts c 
        JOIN products p ON c.product_id = p.id 
        LEFT JOIN categories cl ON p.category_id = cl.id
        WHERE c.user_id = ? AND p.status = 'active' AND c.quantity > 0
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $price = ($row['discount_price'] !== null && (float)$row['discount_price'] > 0 && (float)$row['discount_price'] < (float)$row['price']) ? $row['discount_price'] : $row['price'];
            $subtotal = $price * $row['cart_qty'];

            $total_amount += $subtotal;
            $row['price_used'] = $price;
            $row['subtotal'] = $subtotal;
            $cart_items[] = $row;
        }
    }

    $stmt->close();
} else {
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        $ids = array_map('intval', array_keys($_SESSION['cart']));
        $ids = array_filter($ids, function ($id) {
            return $id > 0;
        });

        if (!empty($ids)) {
            $ids_str = implode(',', $ids);

            $query = "
                SELECT p.*, cl.name AS category_name 
                FROM products p 
                LEFT JOIN categories cl ON p.category_id = cl.id
                WHERE p.id IN ($ids_str) AND p.status = 'active'
            ";

            $result = $conn->query($query);

            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $pid = $row['id'];
                    $qty = (int)($_SESSION['cart'][$pid] ?? 0);
                    if ($qty <= 0) {
                        continue;
                    }
                    $price = ($row['discount_price'] !== null && (float)$row['discount_price'] > 0 && (float)$row['discount_price'] < (float)$row['price']) ? $row['discount_price'] : $row['price'];
                    $subtotal = $price * $qty;

                    $total_amount += $subtotal;
                    $row['cart_qty'] = $qty;
                    $row['price_used'] = $price;
                    $row['subtotal'] = $subtotal;
                    $cart_items[] = $row;
                }
            }
        }
    }
}

require_once 'header.php';
?>

<!-- CART-AREA -->
<section class="shopping-cart-area section-padding" style="padding-top: 55px;">
    <div class="container">
        <div class="row">
            <div class="col-md-12">

                <div class="headline" style="margin-bottom: 30px;">
                    <h2>Keranjang Belanja</h2>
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

                <?php if (empty($cart_items)): ?>
                    <div class="text-center" style="padding: 60px 0; border: 1px dashed #7b1fa2; border-radius: 8px; background: #fff;">
                        <i class="fa fa-shopping-cart" style="font-size: 60px; color: #7b1fa2; margin-bottom: 20px;"></i>
                        <h3 style="font-family: 'Bitter', serif; margin-bottom: 10px;">Keranjang belanja Anda kosong!</h3>
                        <p style="color: #666; margin-bottom: 25px;">Jelajahi produk unggulan kami dan mulailah berbelanja.</p>
                        <a href="products.php" class="btn btn-default" style="background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; padding: 12px 30px; font-weight: 700; border-radius: 6px;">
                            MULAI BELANJA
                        </a>
                    </div>
                <?php else: ?>

                    <form action="cart.php" method="post">
                        <div class="table-responsive">
                            <table class="table table-bordered" style="background: #fff;">
                                <thead>
                                    <tr style="background: #fcfcfc; font-weight: 700; color: #4A148C;">
                                        <th style="width: 100px; text-align: center;">Gambar</th>
                                        <th>Nama Produk</th>
                                        <th style="width: 150px; text-align: center;">Harga</th>
                                        <th style="width: 120px; text-align: center;">Jumlah</th>
                                        <th style="width: 150px; text-align: center;">Subtotal</th>
                                        <th style="width: 80px; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($cart_items as $item): ?>
                                        <?php
                                        $item_image = !empty($item['image']) ? htmlspecialchars($item['image']) : 'images/no-image.png';
                                        ?>
                                        <tr>
                                            <td style="text-align: center; vertical-align: middle;">
                                                <img src="<?php echo $item_image; ?>" 
                                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                     style="max-height: 70px; object-fit: contain;">
                                            </td>

                                            <td style="vertical-align: middle;">
                                                <a href="product-detail.php?id=<?php echo $item['id']; ?>" style="font-weight: 600; color: #333; font-size: 15px;">
                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                </a>
                                                <div style="font-size: 12px; color: #666; margin-top: 5px;">
                                                    Kategori: <?php echo htmlspecialchars($item['category_name'] ?? 'Tanpa Kategori'); ?>
                                                </div>
                                            </td>

                                            <td style="text-align: center; vertical-align: middle; font-weight: 600; font-size: 15px;">
                                                <?php echo formatRupiah($item['price_used']); ?>
                                            </td>

                                            <td style="text-align: center; vertical-align: middle;">
                                                <input 
                                                    type="number" 
                                                    name="qty[<?php echo $item['id']; ?>]" 
                                                    value="<?php echo $item['cart_qty']; ?>" 
                                                    min="1" 
                                                    max="<?php echo $item['stock']; ?>" 
                                                    class="form-control text-center" 
                                                    style="width: 70px; display: inline-block; height: 35px; border-radius: 4px;"
                                                >
                                            </td>

                                            <td style="text-align: center; vertical-align: middle; font-weight: 700; font-size: 15px; color: #7b1fa2;">
                                                <?php echo formatRupiah($item['subtotal']); ?>
                                            </td>

                                            <td style="text-align: center; vertical-align: middle;">
                                                <a 
                                                    href="cart.php?action=remove&product_id=<?php echo $item['id']; ?>" 
                                                    class="btn btn-danger btn-sm" 
                                                    onclick="return confirm('Hapus produk ini dari keranjang?')" 
                                                    style="border-radius: 4px; padding: 5px 10px;" 
                                                    title="Hapus"
                                                >
                                                    <i class="fa fa-trash-o"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Cart Actions -->
                        <div class="row" style="margin-top: 20px;">
                            <div class="col-md-6 col-sm-6">
                                <a href="products.php" class="btn btn-default" style="height: 45px; line-height: 43px; padding: 0 20px; font-weight: 700; border: 1px solid #ddd; background: #fff; color: #333; border-radius: 4px;">
                                    Lanjut Belanja
                                </a>

                                <button type="submit" name="update_cart" class="btn btn-default" style="height: 45px; padding: 0 20px; font-weight: 700; border: 1px solid #7b1fa2; background: #fff; color: #7b1fa2; border-radius: 4px; margin-left: 10px;">
                                    Perbarui Keranjang
                                </button>

                                <a href="cart.php?action=clear" class="btn btn-default" onclick="return confirm('Kosongkan keranjang belanja?')" style="height: 45px; line-height: 43px; padding: 0 20px; font-weight: 700; border: 1px solid #d32f2f; background: #fff; color: #d32f2f; border-radius: 4px; margin-left: 10px;">
                                    Kosongkan
                                </a>
                            </div>

                            <div class="col-md-6 col-sm-6 text-right">
                                <div style="background: #fafafa; border: 1px solid #eee; padding: 25px; border-radius: 6px; display: inline-block; min-width: 320px; text-align: left;">
                                    <div style="display: flex; justify-content: space-between; font-size: 16px; margin-bottom: 15px;">
                                        <span>Total Item:</span>
                                        <strong><?php echo $cart_count ?? count($cart_items); ?></strong>
                                    </div>

                                    <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 700; border-top: 1px solid #ddd; padding-top: 15px; margin-bottom: 20px; color: #4A148C;">
                                        <span>Total Belanja:</span>
                                        <span><?php echo formatRupiah($total_amount); ?></span>
                                    </div>

                                    <a href="checkout.php" class="btn btn-default" style="width: 100%; height: 45px; line-height: 43px; font-weight: 700; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; border-radius: 4px; font-size: 16px; text-align: center;">
                                        PROSES CHECKOUT
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                <?php endif; ?>

            </div>
        </div>
    </div>
</section>
<!-- CART-AREA:END -->

<?php require_once 'footer.php'; ?>
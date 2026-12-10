<?php
// checkout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/helpers.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';

// Check if cart is empty (only active products with positive quantity)
$cart_query = "
    SELECT c.quantity, p.price, p.discount_price, p.stock, p.name, p.id 
    FROM carts c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ? AND p.status = 'active' AND c.quantity > 0
";

$stmt = $conn->prepare($cart_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

if ($cart_result->num_rows === 0) {
    header("Location: cart.php");
    exit;
}

$cart_items = [];
$total_amount = 0.0;

while ($row = $cart_result->fetch_assoc()) {
    $price = ($row['discount_price'] !== null && (float)$row['discount_price'] > 0 && (float)$row['discount_price'] < (float)$row['price']) ? $row['discount_price'] : $row['price'];
    $subtotal = $price * $row['quantity'];
    $total_amount += $subtotal;

    $row['price_used'] = $price;
    $row['subtotal'] = $subtotal;
    $cart_items[] = $row;
}

$stmt->close();

// Fetch user profile info for pre-fill
$u_stmt = $conn->prepare("SELECT name, phone, address FROM users WHERE id = ?");
$u_stmt->bind_param("i", $user_id);
$u_stmt->execute();
$user_profile = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

if (!$user_profile) {
    $user_profile = [
        'name' => '',
        'phone' => '',
        'address' => ''
    ];
}

// Calculate shipping
// Ongkir dibuat gratis untuk semua pesanan
$shipping_fee = 0.00;
$grand_total = $total_amount;

// Process Order Submission
if (isset($_POST['place_order'])) {
    $shipping_name = trim($_POST['shipping_name'] ?? '');
    $shipping_phone = trim($_POST['shipping_phone'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $payment_method = 'QRIS';

    if (empty($shipping_name) || empty($shipping_phone) || empty($shipping_address)) {
        $error = "Semua field informasi pengiriman wajib diisi.";
    } else {
        $stock_ok = true;

        foreach ($cart_items as $item) {
            $current_stock = intval($item['stock']);

            if (intval($item['quantity']) <= 0 || intval($item['quantity']) > $current_stock) {
                $error = "Stok untuk produk '" . $item['name'] . "' tidak mencukupi. Tersisa: $current_stock pcs.";
                $stock_ok = false;
                break;
            }
        }

        if ($stock_ok) {
            $conn->begin_transaction();

            try {
                $order_code = "ORD-" . date("Ymd") . "-" . strtoupper(bin2hex(random_bytes(3)));
                $order_number = $order_code;

                // Get customer email
                $email_stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
                $email_stmt->bind_param("i", $user_id);
                $email_stmt->execute();
                $email_result = $email_stmt->get_result()->fetch_assoc();
                $c_email = $email_result['email'] ?? '';
                $email_stmt->close();

                // Insert order
                $order_stmt = $conn->prepare("
                    INSERT INTO orders 
                    (
                        user_id, 
                        order_code, 
                        order_number, 
                        total_amount, 
                        payment_method, 
                        shipping_name, 
                        shipping_phone, 
                        shipping_address, 
                        customer_name, 
                        customer_email, 
                        customer_phone, 
                        status
                    ) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
                ");

                $order_stmt->bind_param(
                    "issdsssssss",
                    $user_id,
                    $order_code,
                    $order_number,
                    $grand_total,
                    $payment_method,
                    $shipping_name,
                    $shipping_phone,
                    $shipping_address,
                    $shipping_name,
                    $c_email,
                    $shipping_phone
                );

                $order_stmt->execute();
                $order_id = $conn->insert_id;
                $order_stmt->close();

                // Insert order items and deduct stock
                foreach ($cart_items as $item) {
                    $item_stmt = $conn->prepare("
                        INSERT INTO order_items 
                        (order_id, product_id, product_name, price, quantity, subtotal) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    $item_stmt->bind_param(
                        "iisdid",
                        $order_id,
                        $item['id'],
                        $item['name'],
                        $item['price_used'],
                        $item['quantity'],
                        $item['subtotal']
                    );

                    $item_stmt->execute();
                    $item_stmt->close();

                    $qty_needed = intval($item['quantity']);
                    $prod_id = intval($item['id']);

                    $stock_stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND status = 'active' AND stock >= ?");
                    $stock_stmt->bind_param("iii", $qty_needed, $prod_id, $qty_needed);
                    $stock_stmt->execute();
                    if ($stock_stmt->affected_rows !== 1) {
                        $stock_stmt->close();
                        throw new Exception("Stok produk '" . $item['name'] . "' tidak mencukupi saat diproses.");
                    }
                    $stock_stmt->close();
                }

                // Clear cart
                $clear_stmt = $conn->prepare("DELETE FROM carts WHERE user_id = ?");
                $clear_stmt->bind_param("i", $user_id);
                $clear_stmt->execute();
                $clear_stmt->close();

                // Insert pending payment
                $pay_stmt = $conn->prepare("
                    INSERT INTO payments 
                    (order_id, payment_method, payment_status, payment_amount) 
                    VALUES (?, 'QRIS', 'Belum Dibayar', ?)
                ");

                $pay_stmt->bind_param("id", $order_id, $grand_total);
                $pay_stmt->execute();
                $pay_stmt->close();

                $conn->commit();

                header("Location: order-detail.php?id=" . $order_id . "&checkout_success=1");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Gagal memproses pesanan Anda. Silakan coba kembali.";
            }
        }
    }
}

require_once 'header.php';
?>

<section class="checkout-area section-padding" style="padding-top: 55px;">
    <div class="container">
        <div class="row">

            <div class="col-md-12">
                <div class="headline" style="margin-bottom: 30px;">
                    <h2>Checkout Pesanan</h2>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="border-radius: 6px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
            </div>

            <form action="checkout.php" method="post">

                <!-- Shipping Info Form -->
                <div class="col-md-7 col-sm-12 col-xs-12">
                    <div style="background: #fdfdfd; border: 1px solid #eee; padding: 30px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 30px;">
                        <h3 style="font-family: 'Bitter', serif; color: #4A148C; font-weight: 700; margin-top: 0; margin-bottom: 25px; border-bottom: 2px solid #7b1fa2; padding-bottom: 10px;">
                            Informasi Pengiriman
                        </h3>

                        <div class="form-group">
                            <label for="shipping_name">Nama Penerima <span style="color:red;">*</span></label>
                            <input 
                                type="text" 
                                name="shipping_name" 
                                id="shipping_name" 
                                class="form-control" 
                                value="<?php echo htmlspecialchars($_POST['shipping_name'] ?? $user_profile['name'] ?? ''); ?>" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div class="form-group">
                            <label for="shipping_phone">Nomor Telepon Penerima <span style="color:red;">*</span></label>
                            <input 
                                type="text" 
                                name="shipping_phone" 
                                id="shipping_phone" 
                                class="form-control" 
                                value="<?php echo htmlspecialchars($_POST['shipping_phone'] ?? $user_profile['phone'] ?? ''); ?>" 
                                required 
                                style="height: 45px; border-radius: 4px;"
                            >
                        </div>

                        <div class="form-group">
                            <label for="shipping_address">Alamat Lengkap Pengiriman <span style="color:red;">*</span></label>
                            <textarea 
                                name="shipping_address" 
                                id="shipping_address" 
                                class="form-control" 
                                rows="5" 
                                required 
                                style="border-radius: 4px; resize: vertical;"
                            ><?php echo htmlspecialchars($_POST['shipping_address'] ?? $user_profile['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group" style="margin-top: 25px;">
                            <label for="payment_method_display">Metode Pembayaran</label>
                            <input 
                                type="text" 
                                name="payment_method_display" 
                                id="payment_method_display" 
                                class="form-control" 
                                value="QRIS SECTOR-T" 
                                readonly 
                                style="height: 45px; border-radius: 4px; background-color: #fafafa; font-weight: 700; color: #4A148C;"
                            >
                            <input type="hidden" name="payment_method" value="QRIS">
                            <span style="color:#7b1fa2; font-size:12px; margin-top:5px; display:inline-block;">
                                <i class="fa fa-info-circle"></i>
                                Setelah checkout selesai, Anda akan diarahkan untuk scan QRIS dan mengunggah bukti pembayaran.
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="col-md-5 col-sm-12 col-xs-12">
                    <div style="background: #fafafa; border: 1px solid #ddd; padding: 30px; border-radius: 6px;">
                        <h3 style="font-family: 'Bitter', serif; color: #333; font-weight: 700; margin-top: 0; margin-bottom: 25px;">
                            Ringkasan Pesanan
                        </h3>

                        <div style="max-height: 250px; overflow-y: auto; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                            <?php foreach ($cart_items as $item): ?>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; align-items: center;">
                                    <div style="max-width: 70%;">
                                        <div style="font-weight: 600; font-size: 14px; color:#333;">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </div>
                                        <div style="font-size: 12px; color: #666;">
                                            <?php echo intval($item['quantity']); ?> x <?php echo formatRupiah($item['price_used']); ?>
                                        </div>
                                    </div>

                                    <div style="font-weight: 700; color:#555;">
                                        <?php echo formatRupiah($item['subtotal']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div style="display: flex; justify-content: space-between; font-size: 15px; margin-bottom: 10px;">
                            <span>Subtotal Belanja:</span>
                            <span style="font-weight: 600;"><?php echo formatRupiah($total_amount); ?></span>
                        </div>

                        <div style="display: flex; justify-content: space-between; font-size: 15px; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
                            <span>Biaya Pengiriman:</span>
                            <span style="font-weight: 600;">
                                <?php if ($shipping_fee == 0): ?>
                                    <span class="text-success" style="font-weight: 700;">GRATIS</span>
                                <?php else: ?>
                                    <?php echo formatRupiah($shipping_fee); ?>
                                <?php endif; ?>
                            </span>
                        </div>

                        <div style="display: flex; justify-content: space-between; font-size: 20px; font-weight: 700; color: #4A148C; margin-bottom: 30px;">
                            <span>Total Pembayaran:</span>
                            <span><?php echo formatRupiah($grand_total); ?></span>
                        </div>

                        <button 
                            type="submit" 
                            name="place_order" 
                            class="btn btn-default" 
                            style="width: 100%; height: 50px; line-height: 48px; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; font-weight: 700; border-radius: 4px; font-size: 16px;"
                        >
                            BUAT PESANAN SEKARANG
                        </button>
                    </div>
                </div>

            </form>

        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>
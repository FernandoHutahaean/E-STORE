<?php
// admin/invoice-print.php
require_once 'includes/auth.php';
require_once '../config/database.php';

if (!isset($_GET['id'])) {
    die("ID pesanan tidak valid.");
}

$order_id = intval($_GET['id']);

// Fetch Order detail (preserve historical order snapshot, fallback to user)
$query = "SELECT o.*,
                 COALESCE(NULLIF(o.customer_name, ''), u.name, 'Guest') AS resolved_customer_name,
                 COALESCE(NULLIF(o.customer_email, ''), u.email, '-') AS resolved_customer_email,
                 COALESCE(NULLIF(o.customer_phone, ''), u.phone, '-') AS resolved_customer_phone
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          WHERE o.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    die("Pesanan tidak ditemukan.");
}

$order = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Fetch order items
$items_query = "SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
$items_stmt = mysqli_prepare($conn, $items_query);
mysqli_stmt_bind_param($items_stmt, "i", $order_id);
mysqli_stmt_execute($items_stmt);
$items_res = mysqli_stmt_get_result($items_stmt);
$order_items = [];
$subtotal_items = 0;
if ($items_res) {
    while ($row = mysqli_fetch_assoc($items_res)) {
        $row['subtotal_calc'] = $row['price'] * $row['quantity'];
        $subtotal_items += $row['subtotal_calc'];
        $order_items[] = $row;
    }
}
mysqli_stmt_close($items_stmt);

// Fetch payment information
$pay_query = "SELECT * FROM payments WHERE order_id = ?";
$pay_stmt = mysqli_prepare($conn, $pay_query);
mysqli_stmt_bind_param($pay_stmt, "i", $order_id);
mysqli_stmt_execute($pay_stmt);
$pay_res = mysqli_stmt_get_result($pay_stmt);
$payment = mysqli_fetch_assoc($pay_res);
mysqli_stmt_close($pay_stmt);

$shipping_fee = $order['total_amount'] - $subtotal_items;

// Fetch global settings for logo
$settings_query = "SELECT * FROM settings WHERE id = 1";
$settings_res = mysqli_query($conn, $settings_query);
$settings = mysqli_fetch_assoc($settings_res);
$shop_name = $settings['store_name'] ?? 'E-STORE';
$shop_logo = $settings['logo'] ?? 'images/logo.png';
$shop_phone = $settings['store_phone'] ?? '+01 123 456 89';
$shop_email = $settings['store_email'] ?? 'info@e-store.co.id';
$shop_address = $settings['store_address'] ?? 'Jakarta, Indonesia';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['order_code']); ?></title>
    <!-- Google Fonts Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            color: #2D3748;
            margin: 0;
            padding: 20px;
            background-color: #ffffff;
        }

        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #E2E8F0;
            padding: 40px;
            border-radius: 12px;
            background-color: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
        }

        .action-bar {
            max-width: 800px;
            margin: 0 auto 20px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13.5px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-print {
            background-color: #4A148C;
            color: #ffffff;
            border: none;
        }

        .btn-print:hover {
            opacity: 0.9;
        }

        .btn-back {
            background-color: #EDF2F7;
            color: #4A5568;
            border: 1px solid #CBD5E0;
        }

        .btn-back:hover {
            background-color: #E2E8F0;
        }

        /* Invoice Header */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #edf2f7;
            padding-bottom: 25px;
            margin-bottom: 30px;
        }

        .shop-logo-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .shop-logo-img {
            max-height: 45px;
            object-fit: contain;
            align-self: flex-start;
        }

        .shop-info-text {
            font-size: 12.5px;
            color: #718096;
            font-weight: 500;
            line-height: 1.4;
        }

        .invoice-title-block {
            text-align: right;
        }

        .invoice-title-block h1 {
            font-size: 26px;
            font-weight: 800;
            color: #4A148C;
            margin: 0 0 5px 0;
            letter-spacing: 0.5px;
        }

        .invoice-code-text {
            font-size: 15px;
            font-weight: 700;
            color: #2D3748;
            margin: 0;
        }

        .invoice-date-text {
            font-size: 12.5px;
            color: #718096;
            font-weight: 500;
            margin-top: 5px;
        }

        /* Invoice Billing Information */
        .invoice-billing-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 35px;
            gap: 40px;
        }

        .billing-col {
            flex: 1;
        }

        .billing-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            color: #4A148C;
            border-bottom: 1.5px solid #edf2f7;
            padding-bottom: 6px;
            margin: 0 0 10px 0;
            letter-spacing: 0.5px;
        }

        .billing-details {
            font-size: 13.5px;
            line-height: 1.5;
            color: #2D3748;
        }

        .billing-details strong {
            font-size: 14.5px;
            color: #1A202C;
            display: block;
            margin-bottom: 4px;
        }

        /* Items Table */
        .items-table-wrapper {
            margin-bottom: 30px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th {
            background-color: #f8fafc;
            color: #4A148C;
            font-weight: 800;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 15px;
            border-bottom: 2px solid #e2e8f0;
            text-align: left;
        }

        .items-table td {
            padding: 14px 15px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13.5px;
            color: #2D3748;
            font-weight: 500;
        }

        /* Summary section */
        .summary-block-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-top: 15px;
            gap: 30px;
        }

        .payment-meta-details {
            font-size: 13px;
            line-height: 1.6;
            color: #718096;
            max-width: 380px;
        }

        .payment-meta-details strong {
            color: #2D3748;
        }

        .totals-table-box {
            width: 320px;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .totals-table td {
            padding: 8px 15px;
            color: #4A5568;
            font-weight: 600;
        }

        .totals-table tr.grand-total-row td {
            border-top: 1.5px solid #e2e8f0;
            font-size: 16px;
            color: #4A148C;
            font-weight: 800;
            padding-top: 12px;
        }

        .footer-note {
            text-align: center;
            font-size: 12.5px;
            color: #A0AEC0;
            font-weight: 600;
            margin-top: 50px;
            border-top: 1px solid #edf2f7;
            padding-top: 20px;
        }

        /* Print styling */
        @media print {
            body {
                padding: 0;
                background-color: #ffffff;
            }
            .action-bar {
                display: none !important;
            }
            .invoice-container {
                border: none !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<!-- Action Bar -->
<div class="action-bar">
    <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn-action btn-back">
        <i class="fa fa-arrow-left"></i> Kembali ke Detail
    </a>
    <button onclick="window.print();" class="btn-action btn-print">
        <i class="fa fa-print"></i> Cetak Invoice
    </button>
</div>

<!-- Invoice Container -->
<div class="invoice-container">
    <!-- Invoice Header -->
    <div class="invoice-header">
        <div class="shop-logo-info">
            <img src="../<?php echo htmlspecialchars($shop_logo); ?>" alt="<?php echo htmlspecialchars($shop_name); ?>" class="shop-logo-img" onerror="this.src='https://via.placeholder.com/150x45/4A148C/ffffff?text=E-STORE'">
            <div class="shop-info-text" style="margin-top: 8px;">
                <?php echo htmlspecialchars($shop_address); ?><br>
                Telp: <?php echo htmlspecialchars($shop_phone); ?> | Email: <?php echo htmlspecialchars($shop_email); ?>
            </div>
        </div>
        
        <div class="invoice-title-block">
            <h1>INVOICE PESANAN</h1>
            <p class="invoice-code-text">#<?php echo htmlspecialchars($order['order_code']); ?></p>
            <p class="invoice-date-text">Tanggal: <?php echo date('d F Y H:i', strtotime($order['created_at'])); ?></p>
        </div>
    </div>

    <!-- Billing Details Row -->
    <div class="invoice-billing-row">
        <!-- Customer Info -->
        <div class="billing-col">
            <h3 class="billing-title">Pembeli</h3>
            <div class="billing-details">
                <strong><?php echo htmlspecialchars($order['resolved_customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></strong>
                Email: <?php echo htmlspecialchars($order['resolved_customer_email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?><br>
                Telp: <?php echo htmlspecialchars($order['resolved_customer_phone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
        
        <!-- Shipping Address -->
        <div class="billing-col">
            <h3 class="billing-title">Alamat Pengiriman</h3>
            <div class="billing-details">
                <strong>Penerima: <?php echo htmlspecialchars(($order['shipping_name'] ?? '') ?: ($order['resolved_customer_name'] ?? 'Guest'), ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php echo nl2br(htmlspecialchars($order['shipping_address'] ?? '', ENT_QUOTES, 'UTF-8')); ?>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="items-table-wrapper">
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50px; text-align: center;">No</th>
                    <th>Nama Produk</th>
                    <th style="text-align: right; width: 120px;">Harga</th>
                    <th style="text-align: center; width: 80px;">Qty</th>
                    <th style="text-align: right; width: 140px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                foreach ($order_items as $item): 
                ?>
                    <tr>
                        <td style="text-align: center; font-weight:700; color: #718096;"><?php echo $no++; ?></td>
                        <td style="font-weight:700;"><?php echo htmlspecialchars($item['product_name'] ?? 'Produk Dihapus', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td style="text-align: right;">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                        <td style="text-align: center; font-weight: 700; color: #4A148C;"><?php echo $item['quantity']; ?></td>
                        <td style="text-align: right; font-weight: 700;">Rp <?php echo number_format($item['subtotal_calc'], 0, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Summary Row -->
    <div class="summary-block-wrapper">
        <!-- Payment Metadata -->
        <div class="payment-meta-details">
            <h4 style="font-size: 13.5px; font-weight:800; color: #4A148C; margin: 0 0 8px 0; text-transform:uppercase;">Metode & Status</h4>
            Metode Pembayaran: <strong><?php echo htmlspecialchars($order['payment_method']); ?></strong><br>
            Status Pembayaran: <strong><?php echo $payment['payment_status'] ?? 'Belum Dibayar'; ?></strong><br>
            Status Pesanan: <strong style="text-transform:uppercase;"><?php echo $order['status']; ?></strong>
        </div>
        
        <!-- Totals -->
        <div class="totals-table-box">
            <table class="totals-table">
                <tr>
                    <td>Subtotal Belanja</td>
                    <td style="text-align: right; font-weight:700;">Rp <?php echo number_format($subtotal_items, 0, ',', '.'); ?></td>
                </tr>
                <tr>
                    <td>Ongkos Kirim</td>
                    <td style="text-align: right; font-weight:700;">Rp <?php echo number_format($shipping_fee, 0, ',', '.'); ?></td>
                </tr>
                <tr class="grand-total-row">
                    <td>Total Bayar</td>
                    <td style="text-align: right;">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Footer Note -->
    <div class="footer-note">
        Terima kasih telah berbelanja di <?php echo htmlspecialchars($shop_name); ?>.
    </div>
</div>

</body>
</html>

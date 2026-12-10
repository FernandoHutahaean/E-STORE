<?php
// admin/order-detail.php
require_once 'includes/auth.php';
require_once '../config/database.php';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "ID pesanan tidak valid.";
    header("Location: orders.php");
    exit;
}

$order_id = intval($_GET['id']);

// Fetch Order detail with user information (preserve historical order snapshot)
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
    $_SESSION['error'] = "Pesanan tidak ditemukan.";
    header("Location: orders.php");
    exit;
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

// Fetch payment information if exists
$pay_query = "SELECT * FROM payments WHERE order_id = ?";
$pay_stmt = mysqli_prepare($conn, $pay_query);
mysqli_stmt_bind_param($pay_stmt, "i", $order_id);
mysqli_stmt_execute($pay_stmt);
$pay_res = mysqli_stmt_get_result($pay_stmt);
$payment = mysqli_fetch_assoc($pay_res);
mysqli_stmt_close($pay_stmt);

$shipping_fee = $order['total_amount'] - $subtotal_items;

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    .order-invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1.5px dashed var(--border-color);
        padding-bottom: 20px;
        margin-bottom: 25px;
    }

    .order-meta-info {
        font-size: 13.5px;
        color: var(--text-muted);
        font-weight: 500;
        margin-top: 5px;
    }

    .order-detail-grid {
        display: flex;
        gap: 25px;
    }

    .order-detail-left {
        flex: 2;
        min-width: 0;
    }

    .order-detail-right {
        flex: 1;
        min-width: 0;
    }

    .customer-info-section {
        background-color: #f8fafc;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        padding: 20px;
        margin-bottom: 25px;
    }

    .customer-info-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--primary-color);
        text-transform: uppercase;
        margin: 0 0 15px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .customer-info-title i {
        color: var(--accent-color);
    }

    .customer-info-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
        font-size: 13.5px;
    }

    .customer-info-item {
        display: flex;
        justify-content: space-between;
    }

    .customer-info-label {
        font-weight: 600;
        color: var(--text-muted);
    }

    .customer-info-val {
        font-weight: 700;
        color: var(--text-dark);
        text-align: right;
        max-width: 200px;
    }

    /* Table custom styles */
    .table-invoice-items {
        width: 100%;
        border-collapse: collapse;
    }

    .table-invoice-items th {
        background-color: #f8fafc;
        color: var(--text-muted);
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        padding: 10px 12px;
        border-bottom: 2px solid var(--border-color);
    }

    .table-invoice-items td {
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
        font-size: 13px;
        vertical-align: middle;
    }

    .table-invoice-items tr:last-child td {
        border-bottom: none;
    }

    .badge-status {
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-block;
        text-transform: uppercase;
    }

    .badge-pending { background-color: #fff3e0; color: #e65100; }
    .badge-diproses { background-color: #e3f2fd; color: #0d47a1; }
    .badge-dikirim { background-color: #e8eaf6; color: #1a237e; }
    .badge-selesai { background-color: #e8f5e9; color: #1b5e20; }
    .badge-dibatalkan { background-color: #ffebee; color: #b71c1c; }

    /* Summary list */
    .summary-list {
        list-style: none;
        padding: 15px;
        margin: 15px 0 0 0;
        background-color: #f8fafc;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        gap: 10px;
        font-size: 13.5px;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
    }

    .summary-label {
        font-weight: 600;
        color: var(--text-muted);
    }

    .summary-val {
        font-weight: 700;
        color: var(--text-dark);
    }

    .summary-total {
        border-top: 1.5px solid var(--border-color);
        padding-top: 10px;
        font-size: 15px;
        color: var(--primary-color);
        font-weight: 800;
    }
</style>

<!-- Welcome Section -->
<div style="margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Detail Transaksi</h2>
        <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Pantau rincian pemesanan pelanggan.</p>
    </div>
    <a href="orders.php" class="btn btn-default" style="border-color:#7b1fa2; color:#7b1fa2; font-weight:600;">
        <i class="fa fa-arrow-left"></i> Kembali
    </a>
</div>

<!-- Alerts -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div class="order-detail-grid">
    <!-- Left Column: Invoice Items & Billing -->
    <div class="order-detail-left">
        <div class="panel-custom">
            <div class="panel-custom-body" style="padding: 25px;">
                <div class="order-invoice-header">
                    <div>
                        <span style="font-size: 12px; font-weight: 800; background-color: var(--bg-soft); color: var(--accent-color); padding: 4px 10px; border-radius: 6px;">INVOICE PESANAN</span>
                        <h3 style="font-size: 20px; font-weight: 800; margin: 10px 0 0 0; color: var(--text-dark);">#<?php echo htmlspecialchars($order['order_code']); ?></h3>
                        <div class="order-meta-info">
                            <i class="fa fa-calendar"></i> Tanggal Pesanan: <?php echo date('d F Y H:i', strtotime($order['created_at'])); ?> WIB
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <span class="badge-status badge-<?php echo strtolower($order['status']); ?>"><?php echo $order['status']; ?></span>
                    </div>
                </div>

                <!-- Products Table -->
                <h4 style="font-size:15px; font-weight:800; color: var(--primary-color); margin-bottom:15px;"><i class="fa fa-shopping-basket"></i> Produk Yang Dipesan</h4>
                <div class="table-responsive-custom" style="border: 1px solid var(--border-color); border-radius: 12px; overflow:hidden; margin-bottom: 20px;">
                    <table class="table-invoice-items">
                        <thead>
                            <tr>
                                <th style="width: 50px; text-align: center;">No</th>
                                <th>Nama Produk</th>
                                <th style="text-align: right; width: 120px;">Harga</th>
                                <th style="text-align: center; width: 80px;">Qty</th>
                                <th style="text-align: right; width: 130px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($order_items as $item): 
                                $img_src = !empty($item['image']) ? '../' . $item['image'] : '../images/no-image.png';
                                $p_name = $item['product_name'] ?? 'Produk Dihapus';
                            ?>
                                <tr>
                                    <td style="text-align: center; font-weight:700; color: var(--text-muted);"><?php echo $no++; ?></td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <img src="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($p_name, ENT_QUOTES, 'UTF-8'); ?>" style="width:40px; height:40px; object-fit:contain; border-radius:6px; border:1px solid var(--border-color); padding:1px; background:#fafafa;" onerror="this.src='../images/no-image.png'">
                                            <span style="font-weight:700; color: var(--text-dark);"><?php echo htmlspecialchars($p_name, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </td>
                                    <td style="text-align: right; font-weight:600;">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                    <td style="text-align: center; font-weight:700; color: var(--accent-color);"><?php echo $item['quantity']; ?></td>
                                    <td style="text-align: right; font-weight:700; color: var(--text-dark);">Rp <?php echo number_format($item['subtotal_calc'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Invoice Total Summary -->
                <div style="display:flex; justify-content: flex-end;">
                    <div style="width: 320px;">
                        <ul class="summary-list">
                            <li class="summary-item">
                                <span class="summary-label">Subtotal</span>
                                <span class="summary-val">Rp <?php echo number_format($subtotal_items, 0, ',', '.'); ?></span>
                            </li>
                            <li class="summary-item">
                                <span class="summary-label">Ongkos Kirim</span>
                                <span class="summary-val">Rp <?php echo number_format($shipping_fee, 0, ',', '.'); ?></span>
                            </li>
                            <li class="summary-item summary-total">
                                <span class="summary-label" style="color:var(--primary-color);">Total Pembayaran</span>
                                <span class="summary-val">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Status updates & Customer Info -->
    <div class="order-detail-right">
        <!-- Status Action Box -->
        <div class="panel-custom" style="margin-bottom: 25px;">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-pencil-square-o" aria-hidden="true"></i> Aksi Kelola Status</h3>
            </div>
            <div class="panel-custom-body" style="padding: 20px;">
                <form action="order-update-status.php" method="post">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <div class="form-group">
                        <label for="status" style="font-weight:700; font-size:13px; color: var(--text-dark);">Ubah Status Pesanan</label>
                        <select name="status" id="status" class="form-control" style="height:42px; border-radius:8px; font-weight:600;">
                            <option value="Pending" <?php echo ($order['status'] === 'Pending') ? 'selected' : ''; ?>>Pending (Menunggu Pembayaran)</option>
                            <option value="Diproses" <?php echo ($order['status'] === 'Diproses') ? 'selected' : ''; ?>>Diproses (Sedang Dikemas)</option>
                            <option value="Dikirim" <?php echo ($order['status'] === 'Dikirim') ? 'selected' : ''; ?>>Dikirim (Sedang Perjalanan)</option>
                            <option value="Selesai" <?php echo ($order['status'] === 'Selesai') ? 'selected' : ''; ?>>Selesai (Sudah Diterima)</option>
                            <option value="Dibatalkan" <?php echo ($order['status'] === 'Dibatalkan') ? 'selected' : ''; ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-gradient-primary btn-block" style="height:42px; font-weight:700;">UBAH STATUS</button>
                </form>

                <div style="margin-top: 15px; display:flex; gap:10px;">
                    <a href="invoice-print.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn btn-default btn-block" style="border-color: var(--accent-color); color: var(--accent-color); font-weight: 700; height: 42px; line-height: 28px; border-radius: 8px;">
                        <i class="fa fa-print"></i> Cetak Invoice
                    </a>
                </div>
            </div>
        </div>

        <!-- Customer & Shipping Panel -->
        <div class="customer-info-section">
            <h4 class="customer-info-title"><i class="fa fa-user" aria-hidden="true"></i> Data Pelanggan</h4>
            <ul class="customer-info-list" style="margin-bottom: 20px; border-bottom: 1.5px dashed var(--border-color); padding-bottom: 15px;">
                <li class="customer-info-item">
                    <span class="customer-info-label">Nama</span>
                    <span class="customer-info-val"><?php echo htmlspecialchars($order['resolved_customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8'); ?></span>
                </li>
                <li class="customer-info-item">
                    <span class="customer-info-label">Email</span>
                    <span class="customer-info-val"><?php echo htmlspecialchars($order['resolved_customer_email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
                </li>
                <li class="customer-info-item">
                    <span class="customer-info-label">No. Telepon</span>
                    <span class="customer-info-val"><?php echo htmlspecialchars($order['resolved_customer_phone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
                </li>
            </ul>

            <h4 class="customer-info-title"><i class="fa fa-map-marker" aria-hidden="true"></i> Alamat Pengiriman</h4>
            <div style="font-size: 13px; font-weight: 700; line-height: 1.5; color: var(--text-dark); margin-bottom: 20px; border-bottom: 1.5px dashed var(--border-color); padding-bottom: 15px;">
                <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
            </div>

            <h4 class="customer-info-title"><i class="fa fa-credit-card" aria-hidden="true"></i> Informasi Pembayaran</h4>
            <ul class="customer-info-list" style="margin-bottom:15px;">
                <li class="customer-info-item">
                    <span class="customer-info-label">Metode</span>
                    <span class="customer-info-val"><strong style="color:var(--accent-color);"><?php echo htmlspecialchars($order['payment_method']); ?></strong></span>
                </li>
                <li class="customer-info-item">
                    <span class="customer-info-label">Status Bayar</span>
                    <?php 
                    $p_status = $payment['payment_status'] ?? 'Belum Dibayar';
                    $p_color = 'var(--warning-color)';
                    if ($p_status === 'Sudah Dibayar' || $p_status === 'Success') {
                        $p_color = 'var(--success-color)';
                    } elseif ($p_status === 'Ditolak') {
                        $p_color = 'var(--danger-color)';
                    } elseif ($p_status === 'Menunggu Verifikasi') {
                        $p_color = '#1565c0';
                    }
                    ?>
                    <span class="customer-info-val" style="color: <?php echo $p_color; ?>; font-weight:800;"><?php echo $p_status; ?></span>
                </li>
                <?php
                $pay_sender = $payment ? ($payment['sender_name'] ?? $payment['account_name'] ?? '') : '';
                $pay_note = $payment ? ($payment['payment_note'] ?? '') : '';
                $pay_proof = $payment ? ($payment['proof_image'] ?? $payment['payment_proof'] ?? '') : '';
                ?>
                <?php if ($payment): ?>
                    <?php if (!empty($pay_sender)): ?>
                        <li class="customer-info-item">
                            <span class="customer-info-label">Nama Pengirim</span>
                            <span class="customer-info-val"><?php echo htmlspecialchars($pay_sender, ENT_QUOTES, 'UTF-8'); ?></span>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($pay_note)): ?>
                        <li class="customer-info-item" style="flex-direction:column; gap:4px; align-items:flex-start;">
                            <span class="customer-info-label">Catatan</span>
                            <span class="customer-info-val" style="text-align:left; font-style:italic; font-size:12px; color:#555;"><?php echo nl2br(htmlspecialchars($pay_note, ENT_QUOTES, 'UTF-8')); ?></span>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($payment['payment_date'])): ?>
                        <li class="customer-info-item">
                            <span class="customer-info-label">Tgl Pembayaran</span>
                            <span class="customer-info-val"><?php echo date('d M Y H:i', strtotime($payment['payment_date'])); ?> WIB</span>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <?php if ($payment && !empty($pay_proof)): ?>
                <div style="margin-top: 15px; border-top: 1px solid var(--border-color); padding-top: 15px;">
                    <span class="customer-info-label" style="display:block; margin-bottom:8px;">File Bukti Pembayaran:</span>
                    <a href="../<?php echo htmlspecialchars($pay_proof, ENT_QUOTES, 'UTF-8'); ?>" target="_blank">
                        <img src="../<?php echo htmlspecialchars($pay_proof, ENT_QUOTES, 'UTF-8'); ?>" alt="Bukti Pembayaran" style="width: 100%; max-height: 150px; object-fit: contain; border: 1px solid var(--border-color); padding: 4px; border-radius: 8px; background: #fff;">
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($payment && ($payment['payment_status'] === 'Menunggu Verifikasi' || ($payment['payment_status'] === 'Pending' && !empty($pay_proof)))): ?>
                <div style="margin-top: 20px; display:flex; flex-direction:column; gap:8px;">
                    <a href="payment-verify.php?id=<?php echo $payment['id']; ?>&action=approve" class="btn btn-block" style="background:#e8f5e9; color:var(--success-color); border:1.5px solid rgba(46,125,50,0.2); font-weight:700; border-radius:8px; height: 40px; line-height: 26px;" onclick="return confirm('Terima pembayaran ini?')">
                        <i class="fa fa-check-circle"></i> Terima Pembayaran
                    </a>
                    <a href="payment-verify.php?id=<?php echo $payment['id']; ?>&action=reject" class="btn btn-block" style="background:#fff5f5; color:var(--danger-color); border:1.5px solid rgba(198,40,40,0.2); font-weight:700; border-radius:8px; height: 40px; line-height: 26px;" onclick="return confirm('Tolak pembayaran ini?')">
                        <i class="fa fa-times-circle"></i> Tolak Pembayaran
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

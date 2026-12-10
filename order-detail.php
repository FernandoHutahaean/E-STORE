<?php
// order-detail.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/helpers.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    $req_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $redir = $req_id > 0 ? "order-detail.php?id=" . $req_id : "order-history.php";
    header("Location: login.php?redirect=" . urlencode($redir));
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$success = '';
$error = '';

// Fetch Order Header
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: order-history.php");
    exit;
}

$order = $order_result->fetch_assoc();
$stmt->close();

if (isset($_GET['checkout_success']) && $_GET['checkout_success'] == 1) {
    $success = "Pesanan berhasil dibuat! Silakan scan QRIS di bawah ini untuk melakukan pembayaran dan unggah bukti pembayaran.";
}

// Confirm order received
if (isset($_POST['confirm_received'])) {
    if ($order['status'] === 'Dikirim') {
        $update_stmt = $conn->prepare("UPDATE orders SET status = 'Selesai' WHERE id = ? AND user_id = ?");
        $update_stmt->bind_param("ii", $order_id, $user_id);

        if ($update_stmt->execute()) {
            $order['status'] = 'Selesai';
            $success = "Terima kasih! Pesanan Anda telah ditandai sebagai selesai.";
        } else {
            $error = "Gagal memperbarui status pesanan.";
        }

        $update_stmt->close();
    }
}

// Fetch Payment Info
$pay_stmt = $conn->prepare("SELECT * FROM payments WHERE order_id = ?");
$pay_stmt->bind_param("i", $order_id);
$pay_stmt->execute();
$payment = $pay_stmt->get_result()->fetch_assoc();
$pay_stmt->close();

// Upload payment proof
$current_p_status = $payment['payment_status'] ?? 'Belum Dibayar';
$can_upload_proof = ($order['status'] === 'Pending') && in_array($current_p_status, ['Belum Dibayar', 'Menunggu Verifikasi', 'Ditolak', 'Gagal', 'Pending', 'Failed'], true);

if (isset($_POST['upload_proof'])) {
    if (!$can_upload_proof) {
        $error = "Bukti pembayaran tidak dapat diunggah untuk status pesanan ini.";
    } else {
        $sender_name = trim($_POST['sender_name'] ?? '');
        $payment_note = trim($_POST['payment_note'] ?? '');
        $payment_amount = floatval($order['total_amount']);

        if (empty($sender_name)) {
            $error = "Nama pengirim pembayaran wajib diisi.";
        } elseif (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
            $error = "Silakan pilih file gambar bukti pembayaran.";
        } else {
            $file = $_FILES['payment_proof'];
            $ext = safe_image_ext($file['tmp_name']);

            if ($ext === null || !in_array($ext, ['jpg', 'png', 'webp'], true)) {
                $error = "Format file tidak valid. Hanya JPG, JPEG, PNG, dan WEBP yang diperbolehkan.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = "Ukuran file terlalu besar. Maksimal 2MB.";
            } else {
                $upload_dir = 'uploads/payment_proofs/';

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $filename = 'proof_' . $order_id . '_' . time() . '.' . $ext;
                $dest_path = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                    try {
                        $chk = $conn->prepare("SELECT * FROM payments WHERE order_id = ? LIMIT 1");
                        $chk->bind_param("i", $order_id);
                        $chk->execute();
                        $chk_res = $chk->get_result();

                        if ($chk_res->num_rows > 0) {
                            $existing = $chk_res->fetch_assoc();
                            $old_proof = $existing['proof_image'] ?? $existing['payment_proof'] ?? '';
                            if (!empty($old_proof) && strpos($old_proof, 'uploads/') === 0 && file_exists($old_proof)) {
                                @unlink($old_proof);
                            }
                            $chk->close();

                            $stmt = $conn->prepare("
                                UPDATE payments 
                                SET 
                                    sender_name = ?, 
                                    account_name = ?,
                                    payment_note = ?, 
                                    payment_amount = ?, 
                                    proof_image = ?, 
                                    payment_proof = ?,
                                    payment_status = 'Menunggu Verifikasi', 
                                    payment_date = NOW() 
                                WHERE order_id = ?
                            ");
                            $stmt->bind_param("sssdssi", $sender_name, $sender_name, $payment_note, $payment_amount, $dest_path, $dest_path, $order_id);
                        } else {
                            $chk->close();

                            $stmt = $conn->prepare("
                                INSERT INTO payments 
                                (
                                    order_id, 
                                    payment_method, 
                                    sender_name, 
                                    account_name,
                                    payment_note, 
                                    payment_amount, 
                                    proof_image, 
                                    payment_proof,
                                    payment_status, 
                                    payment_date
                                ) 
                                VALUES 
                                (?, 'QRIS', ?, ?, ?, ?, ?, ?, 'Menunggu Verifikasi', NOW())
                            ");
                            $stmt->bind_param("isssdss", $order_id, $sender_name, $sender_name, $payment_note, $payment_amount, $dest_path, $dest_path);
                        }

                        $stmt->execute();
                        $stmt->close();

                        $success = "Bukti pembayaran berhasil diunggah! Admin akan segera memverifikasi pembayaran Anda.";
                    } catch (mysqli_sql_exception $e) {
                        @unlink($dest_path);
                        $error = "Gagal menyimpan data pembayaran. Pastikan migrasi database sudah dijalankan (migrate_db.php).";
                    }
                } else {
                    $error = "Gagal mengunggah file bukti pembayaran.";
                }
            }
        }
    }

    // Reload payment after upload
    $pay_stmt = $conn->prepare("SELECT * FROM payments WHERE order_id = ?");
    $pay_stmt->bind_param("i", $order_id);
    $pay_stmt->execute();
    $payment = $pay_stmt->get_result()->fetch_assoc();
    $pay_stmt->close();
}

// Fetch Order Items (preserve historical product_name if product deleted)
$items_query = "
    SELECT oi.*, COALESCE(p.name, oi.product_name, 'Produk Dihapus') AS product_name, p.image 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
";
$i_stmt = $conn->prepare($items_query);
$i_stmt->bind_param("i", $order_id);
$i_stmt->execute();
$items_result = $i_stmt->get_result();

$items = [];
$items_subtotal = 0.0;

while ($row = $items_result->fetch_assoc()) {
    $sub = floatval($row['price']) * intval($row['quantity']);
    $items_subtotal += $sub;
    $row['subtotal'] = $sub;
    $items[] = $row;
}

$i_stmt->close();

$shipping_fee = floatval($order['total_amount']) - $items_subtotal;
if ($shipping_fee < 0) {
    $shipping_fee = 0;
}

$p_status = $payment['payment_status'] ?? 'Belum Dibayar';

require_once 'header.php';
?>

<section class="order-detail-area section-padding" style="padding-top: 55px;">
    <div class="container">
        <div class="row">

            <div class="col-md-12">
                <div class="headline" style="margin-bottom: 30px;">
                    <h2>Detail Pesanan</h2>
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
            </div>

            <!-- Left column -->
            <div class="col-md-7 col-sm-12 col-xs-12">

                <!-- Shipping and Order Info -->
                <div style="background: #fff; border: 1px solid #eee; padding: 25px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 25px;">
                    <h3 style="font-family: 'Bitter', serif; color: #4A148C; font-weight: 700; margin-top: 0; margin-bottom: 20px; border-bottom: 2px solid #7b1fa2; padding-bottom: 10px;">
                        Detail Pengiriman
                    </h3>

                    <table class="table" style="font-size: 14px; margin-bottom: 0;">
                        <tr>
                            <td style="width: 180px; border-top: none;"><strong>Nomor Pesanan:</strong></td>
                            <td style="border-top: none;"><?php echo htmlspecialchars($order['order_number']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Nama Penerima:</strong></td>
                            <td><?php echo e($order['shipping_name'] ?? $order['customer_name'] ?? ''); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Nomor Telepon:</strong></td>
                            <td><?php echo e($order['shipping_phone'] ?? $order['customer_phone'] ?? ''); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Alamat Tujuan:</strong></td>
                            <td><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Metode Pembayaran:</strong></td>
                            <td><strong style="color: #7b1fa2;"><?php echo htmlspecialchars($order['payment_method']); ?></strong></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Transaksi:</strong></td>
                            <td><?php echo date("d F Y H:i", strtotime($order['created_at'])); ?> WIB</td>
                        </tr>
                    </table>
                </div>

                <!-- Status Pesanan -->
                <div style="background: #fff; border: 1px solid #eee; padding: 25px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 25px; text-align: center;">
                    <span style="font-size: 13px; color: #777; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 5px;">
                        Status Pesanan
                    </span>

                    <?php
                    $stat = $order['status'];
                    $color = '#4A148C';

                    if ($stat === 'Selesai') {
                        $color = '#2e7d32';
                    } elseif ($stat === 'Dibatalkan') {
                        $color = '#c62828';
                    } elseif ($stat === 'Dikirim') {
                        $color = '#1565c0';
                    }
                    ?>

                    <h2 style="font-family: 'Bitter', serif; font-weight: 800; margin-top: 0; margin-bottom: 15px; color: <?php echo $color; ?>;">
                        <?php echo htmlspecialchars($stat); ?>
                    </h2>

                    <?php if ($order['status'] === 'Pending'): ?>
                        <?php if ($p_status === 'Belum Dibayar'): ?>
                            <div style="color:#e65100; background:#fff3e0; border:1px solid #ffe0b2; padding: 12px; border-radius:6px; font-size:13.5px; font-weight: 600;">
                                <i class="fa fa-info-circle"></i> Menunggu pembayaran QRIS. Silakan scan QRIS di bawah dan unggah bukti pembayaran.
                            </div>
                        <?php elseif ($p_status === 'Menunggu Verifikasi'): ?>
                            <div style="color:#0d47a1; background:#e3f2fd; border:1px solid #bbdefb; padding: 12px; border-radius:6px; font-size:13.5px; font-weight: 600;">
                                <i class="fa fa-clock-o"></i> Bukti pembayaran Anda sedang diverifikasi admin.
                            </div>
                        <?php elseif ($p_status === 'Ditolak'): ?>
                            <div style="color:#c62828; background:#ffebee; border:1px solid #ffcdd2; padding: 12px; border-radius:6px; font-size:13.5px; font-weight: 600;">
                                <i class="fa fa-times-circle"></i> Pembayaran ditolak. Silakan upload ulang bukti pembayaran.
                            </div>
                        <?php endif; ?>
                    <?php elseif ($order['status'] === 'Diproses'): ?>
                        <div style="color:#2e7d32; background:#e8f5e9; border:1px solid #c8e6c9; padding: 12px; border-radius:6px; font-size:13.5px; font-weight: 600;">
                            <i class="fa fa-cogs"></i> Pembayaran diterima. Pesanan sedang diproses.
                        </div>
                    <?php elseif ($order['status'] === 'Dikirim'): ?>
                        <div style="margin-bottom: 15px; color:#1565c0; background:#e3f2fd; border:1px solid #bbdefb; padding: 12px; border-radius:6px; font-size:13.5px; font-weight: 600;">
                            <i class="fa fa-truck"></i> Pesanan sedang dikirim ke alamat tujuan Anda.
                        </div>

                        <form action="order-detail.php?id=<?php echo $order_id; ?>" method="post">
                            <button type="submit" name="confirm_received" class="btn btn-default" style="width:100%; height:45px; background:#4caf50; color:#fff; font-weight:700; border:none; border-radius: 4px;" onclick="return confirm('Apakah Anda yakin paket pesanan telah diterima dengan baik?')">
                                KONFIRMASI PENERIMAAN BARANG
                            </button>
                        </form>
                    <?php elseif ($order['status'] === 'Selesai'): ?>
                        <div style="color:#2e7d32; background:#e8f5e9; border:1px solid #c8e6c9; padding: 12px; border-radius:6px; font-size:13.5px; font-weight: 600;">
                            <i class="fa fa-check-circle"></i> Transaksi selesai! Terima kasih telah berbelanja di <?php echo $shop_name ?? 'E-STORE'; ?>.
                        </div>
                    <?php elseif ($order['status'] === 'Dibatalkan'): ?>
                        <div style="color:#c62828; background:#ffebee; border:1px solid #ffcdd2; padding: 12px; border-radius:6px; font-size:13.5px; font-weight: 600;">
                            <i class="fa fa-times-circle"></i> Pesanan telah dibatalkan.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pembayaran QRIS -->
                <?php
                if ($p_status !== 'Sudah Dibayar' && $p_status !== 'Success' && $order['status'] !== 'Dibatalkan'):
                    $qris_image_path = !empty($shop_settings['qris_image']) ? htmlspecialchars($shop_settings['qris_image']) : 'uploads/qris/qris-sector-tshirt.png';
                ?>
                    <div style="background: #fff; border: 1px solid #eee; padding: 25px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 25px; text-align: center;">
                        <h3 style="font-family: 'Bitter', serif; color: #4A148C; font-weight: 700; margin-top: 0; margin-bottom: 15px; border-bottom: 2px solid #7b1fa2; padding-bottom: 10px;">
                            Pembayaran QRIS
                        </h3>

                        <p style="color: #666; font-size: 13.5px; margin-bottom: 20px;">
                            Silakan scan QRIS di bawah ini untuk melakukan pembayaran sesuai total pesanan.
                        </p>

                        <div style="margin: 20px auto; max-width: 280px; padding: 15px; border: 1px solid #eee; border-radius: 12px; background: #fafafa;">
                            <img src="<?php echo $qris_image_path; ?>" alt="QRIS SECTOR-T" style="width: 100%; height: auto; display: block; border-radius: 6px;">
                        </div>

                        <div style="margin-top: 15px; margin-bottom: 20px;">
                            <span style="font-size: 13px; color: #666; display: block; margin-bottom: 2px;">TOTAL PEMBAYARAN:</span>
                            <span style="font-size: 26px; font-weight: 800; color: #4A148C;">
                                <?php echo formatRupiah($order['total_amount']); ?>
                            </span>
                        </div>

                        <a href="<?php echo $qris_image_path; ?>" download="QRIS-SECTOR-T.png" class="btn btn-default" style="height: 42px; line-height: 40px; padding: 0 25px; border-color: #7b1fa2; color: #7b1fa2; font-weight: 700; border-radius: 4px; text-decoration: none;">
                            <i class="fa fa-download"></i> Download Gambar QRIS
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Upload Bukti Pembayaran -->
                <div style="background: #fff; border: 1px solid #eee; padding: 25px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 25px;">
                    <h3 style="font-family: 'Bitter', serif; color: #4A148C; font-weight: 700; margin-top: 0; margin-bottom: 20px; border-bottom: 2px solid #7b1fa2; padding-bottom: 10px;">
                        Bukti Pembayaran QRIS
                    </h3>

                    <?php
                    $show_upload_form = ($order['status'] === 'Pending') && (
                        $p_status === 'Belum Dibayar' ||
                        $p_status === 'Ditolak' ||
                        $p_status === 'Gagal' ||
                        (isset($_GET['reupload']) && in_array($p_status, ['Menunggu Verifikasi', 'Ditolak', 'Gagal', 'Belum Dibayar'], true))
                    );
                    $pay_sender_val = $payment ? ($payment['sender_name'] ?? $payment['account_name'] ?? '') : '';
                    $pay_note_val = $payment ? ($payment['payment_note'] ?? '') : '';
                    $pay_proof_val = $payment ? ($payment['proof_image'] ?? $payment['payment_proof'] ?? '') : '';
                    ?>
                    <?php if ($show_upload_form): ?>
                        <form action="order-detail.php?id=<?php echo $order_id; ?>" method="post" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="sender_name">Nama Pengirim Pembayaran <span style="color:red;">*</span></label>
                                <input type="text" name="sender_name" id="sender_name" class="form-control" placeholder="Nama pengirim di aplikasi pembayaran" value="<?php echo e($pay_sender_val); ?>" required style="height: 42px; border-radius: 4px;">
                            </div>

                            <div class="form-group">
                                <label for="payment_note">Catatan Pembayaran</label>
                                <textarea name="payment_note" id="payment_note" class="form-control" rows="3" placeholder="Tambahkan catatan jika diperlukan" style="border-radius: 4px; resize: vertical;"><?php echo e($pay_note_val); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="payment_proof">File Bukti Pembayaran <span style="color:red;">*</span></label>
                                <input type="file" name="payment_proof" id="payment_proof" class="form-control" required style="height: auto; border: none; padding: 0;">
                                <small>Format JPG, JPEG, PNG, WEBP. Maksimal 2MB.</small>
                            </div>

                            <button type="submit" name="upload_proof" class="btn btn-default" style="width: 100%; height: 45px; background: linear-gradient(135deg, #7b1fa2, #4a148c); color: #fff; border: none; font-weight: 700; border-radius: 4px; font-size: 15px;">
                                UNGGAH BUKTI PEMBAYARAN
                            </button>
                        </form>
                    <?php else: ?>
                        <?php if ($payment): ?>
                            <table class="table" style="font-size: 14px; margin-bottom: 15px;">
                                <tr>
                                    <td style="width: 180px; border-top: none;"><strong>Nama Pengirim:</strong></td>
                                    <td style="border-top: none;"><?php echo e($pay_sender_val ?: '-'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Catatan:</strong></td>
                                    <td><?php echo !empty($pay_note_val) ? nl2br(e($pay_note_val)) : '-'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Total Pembayaran:</strong></td>
                                    <td style="font-weight: 700; color: #7b1fa2;"><?php echo formatRupiah($payment['payment_amount']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status Pembayaran:</strong></td>
                                    <td><strong style="color: #1565c0;"><?php echo e($p_status); ?></strong></td>
                                </tr>
                            </table>

                            <?php if (!empty($pay_proof_val)): ?>
                                <div style="margin-top: 15px;">
                                    <strong>File Bukti Pembayaran:</strong><br>
                                    <a href="<?php echo e($pay_proof_val); ?>" target="_blank">
                                        <img src="<?php echo e($pay_proof_val); ?>" alt="Bukti Pembayaran" style="max-height: 200px; border: 1px solid #ddd; padding: 5px; border-radius: 4px; margin-top: 10px; object-fit: contain;">
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if ($order['status'] === 'Pending' && ($p_status === 'Menunggu Verifikasi' || $p_status === 'Ditolak' || $p_status === 'Gagal')): ?>
                                <div style="margin-top: 20px;">
                                    <a href="order-detail.php?id=<?php echo $order_id; ?>&reupload=1" class="btn btn-default btn-xs" style="border-color: #7b1fa2; color: #7b1fa2; font-weight:700; border-radius:4px; padding: 8px 15px;">
                                        <i class="fa fa-refresh"></i> Unggah Ulang Bukti Pembayaran
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p style="color:#666;">Data pembayaran belum tersedia.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right column -->
            <div class="col-md-5 col-sm-12 col-xs-12">
                <div style="background: #fff; border: 1px solid #eee; padding: 25px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <h3 style="font-family: 'Bitter', serif; color: #333; font-weight: 700; margin-top: 0; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 10px;">
                        Rincian Barang
                    </h3>

                    <div style="border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 15px;">
                        <?php foreach ($items as $item): ?>
                            <?php $item_image = !empty($item['image']) ? htmlspecialchars($item['image']) : 'images/no-image.png'; ?>

                            <div style="display: flex; gap: 12px; margin-bottom: 12px; align-items: center;">
                                <img src="<?php echo $item_image; ?>" alt="item" style="width: 45px; height: 45px; object-fit: contain; border:1px solid #eee; padding:2px; border-radius:4px;">

                                <div style="flex: 1;">
                                    <div style="font-weight: 600; font-size: 13px; color: #333;">
                                        <?php echo e($item['product_name'] ?? 'Produk Dihapus'); ?>
                                    </div>
                                    <div style="font-size: 11.5px; color: #666;">
                                        <?php echo intval($item['quantity']); ?> x <?php echo formatRupiah($item['price']); ?>
                                    </div>
                                </div>

                                <div style="font-weight: 700; color: #555; font-size:13.5px;">
                                    <?php echo formatRupiah($item['subtotal']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 13.5px; margin-bottom: 8px;">
                        <span>Subtotal Belanja:</span>
                        <span style="font-weight: 600;"><?php echo formatRupiah($items_subtotal); ?></span>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 13.5px; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #eee;">
                        <span>Biaya Pengiriman:</span>
                        <span style="font-weight: 600;">
                            <?php if ($shipping_fee == 0): ?>
                                <span class="text-success" style="font-weight: 700;">GRATIS</span>
                            <?php else: ?>
                                <?php echo formatRupiah($shipping_fee); ?>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 800; color: #4A148C; margin-bottom: 5px;">
                        <span>Total Pembayaran:</span>
                        <span><?php echo formatRupiah($order['total_amount']); ?></span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>
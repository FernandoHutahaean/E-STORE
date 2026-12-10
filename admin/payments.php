<?php
// admin/payments.php
require_once 'includes/auth.php';
require_once '../config/database.php';

// Flash alerts setup
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'verified') {
        $success = "Pembayaran berhasil diverifikasi.";
    }
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'invalid_id') {
        $error = "ID pembayaran tidak valid.";
    } elseif ($_GET['error'] === 'db_error') {
        $error = "Terjadi kesalahan database.";
    }
}

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment_status'])) {
    $payment_id = intval($_POST['payment_id'] ?? 0);
    $new_status = trim($_POST['payment_status'] ?? '');

    $allowed_statuses = ['Belum Dibayar', 'Sudah Dibayar', 'Gagal', 'Pending', 'Success', 'Failed'];

    if ($payment_id > 0 && in_array($new_status, $allowed_statuses)) {
        mysqli_begin_transaction($conn);
        try {
            // Get order ID of this payment
            $order_stmt = mysqli_prepare($conn, "SELECT order_id FROM payments WHERE id = ?");
            mysqli_stmt_bind_param($order_stmt, "i", $payment_id);
            mysqli_stmt_execute($order_stmt);
            $order_res = mysqli_stmt_get_result($order_stmt);
            $pay_row = mysqli_fetch_assoc($order_res);
            mysqli_stmt_close($order_stmt);

            if ($pay_row) {
                $order_id = $pay_row['order_id'];

                // Update payment status
                $pay_update = mysqli_prepare($conn, "UPDATE payments SET payment_status = ? WHERE id = ?");
                mysqli_stmt_bind_param($pay_update, "si", $new_status, $payment_id);
                mysqli_stmt_execute($pay_update);
                mysqli_stmt_close($pay_update);

                // If updated to "Sudah Dibayar" or "Success", automatically set order status to "Diproses"
                if ($new_status === 'Sudah Dibayar' || $new_status === 'Success') {
                    $order_update = mysqli_prepare($conn, "UPDATE orders SET status = 'Diproses' WHERE id = ?");
                    mysqli_stmt_bind_param($order_update, "i", $order_id);
                    mysqli_stmt_execute($order_update);
                    mysqli_stmt_close($order_update);
                }

                mysqli_commit($conn);
                $_SESSION['success'] = "Status pembayaran berhasil diperbarui.";
            } else {
                mysqli_rollback($conn);
                $_SESSION['error'] = "Data pembayaran tidak ditemukan.";
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
        }
        header("Location: payments.php");
        exit;
    } else {
        $_SESSION['error'] = "Status pembayaran tidak valid.";
        header("Location: payments.php");
        exit;
    }
}

// Filter variables
$status_filter = trim($_GET['status'] ?? '');

$where_clause = '';
$params = [];
$types = '';
if (!empty($status_filter)) {
    $where_clause = " WHERE p.payment_status = ? ";
    $params[] = $status_filter;
    $types .= 's';
}

$query = "SELECT p.*, o.order_code, o.total_amount as order_total, o.customer_name as cust_name_fallback, u.name as cust_name_db 
          FROM payments p 
          JOIN orders o ON p.order_id = o.id 
          LEFT JOIN users u ON o.user_id = u.id 
          $where_clause 
          ORDER BY p.id DESC";

$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$payments = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $payments[] = $row;
    }
}
mysqli_stmt_close($stmt);

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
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

    .filter-select {
        height: 42px;
        padding: 0 15px;
        border: 1.5px solid var(--border-color);
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--text-dark);
        background-color: #ffffff;
        min-width: 180px;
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

    /* Badges */
    .badge-status {
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        display: inline-block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .badge-sudah { background-color: #e8f5e9; color: var(--success-color); }
    .badge-belum { background-color: #fff3e0; color: var(--warning-color); }
    .badge-gagal { background-color: #ffebee; color: var(--danger-color); }
    .badge-verif { background-color: #e8eaf6; color: #1a237e; }
    .badge-ditolak { background-color: #ffebee; color: var(--danger-color); }
</style>

<!-- Welcome Section -->
<div style="margin-bottom: 25px;">
    <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Data Pembayaran</h2>
    <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Pantau konfirmasi pembayaran dari pelanggan.</p>
</div>

<!-- Alerts -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<!-- Filters Form -->
<div class="filter-section-wrapper">
    <form action="payments.php" method="get" style="display:flex; align-items:center; gap:15px; flex-wrap:wrap;">
        <select name="status" class="filter-select">
            <option value="">Semua Status Pembayaran</option>
            <option value="Belum Dibayar" <?php echo ($status_filter === 'Belum Dibayar') ? 'selected' : ''; ?>>Belum Dibayar</option>
            <option value="Menunggu Verifikasi" <?php echo ($status_filter === 'Menunggu Verifikasi') ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
            <option value="Sudah Dibayar" <?php echo ($status_filter === 'Sudah Dibayar') ? 'selected' : ''; ?>>Sudah Dibayar</option>
            <option value="Ditolak" <?php echo ($status_filter === 'Ditolak') ? 'selected' : ''; ?>>Ditolak</option>
        </select>
        <button type="submit" class="btn-filter-apply">Terapkan Filter</button>
    </form>
</div>

<!-- Payments Table -->
<div class="panel-custom">
    <div class="panel-custom-body" style="padding: 10px 0;">
        <div class="table-responsive-custom">
            <table class="table-custom-db" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th>Kode Order</th>
                        <th>Nama Pelanggan</th>
                        <th>Metode</th>
                        <th>Bukti Pembayaran</th>
                        <th style="text-align: center;">Status</th>
                        <th>Tanggal Pembayaran</th>
                        <th>Total</th>
                        <th style="text-align: center; width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 30px; color: var(--text-muted);">Tidak ada transaksi pembayaran ditemukan.</td>
                        </tr>
                    <?php else: ?>
                            <?php 
                            $no = 1;
                            foreach ($payments as $p): 
                                $status = $p['payment_status'] ?? 'Belum Dibayar';
                                $badge_class = 'badge-belum';
                                if ($status === 'Sudah Dibayar' || $status === 'Success') {
                                    $badge_class = 'badge-sudah';
                                    $status_lbl = 'Sudah Dibayar';
                                } elseif ($status === 'Ditolak' || $status === 'Gagal' || $status === 'Failed') {
                                    $badge_class = 'badge-ditolak';
                                    $status_lbl = ($status === 'Ditolak') ? 'Ditolak' : 'Gagal';
                                } elseif ($status === 'Menunggu Verifikasi') {
                                    $badge_class = 'badge-verif';
                                    $status_lbl = 'Menunggu Verifikasi';
                                } else {
                                    $badge_class = 'badge-belum';
                                    $status_lbl = 'Belum Dibayar';
                                }

                                $amount = $p['payment_amount'] ?: $p['order_total'];
                                $amount_f = 'Rp ' . number_format((float)$amount, 0, ',', '.');
                                $date_f = !empty($p['payment_date']) ? date('d M Y H:i', strtotime($p['payment_date'])) . ' WIB' : '-';
                                $sender_val = $p['sender_name'] ?? $p['account_name'] ?? '';
                                $proof_val = $p['proof_image'] ?? $p['payment_proof'] ?? '';
                                $note_val = $p['payment_note'] ?? '';
                            ?>
                                <tr>
                                    <td style="text-align: center; font-weight:700; color:var(--text-muted);"><?php echo $no++; ?></td>
                                    <td><a href="order-detail.php?id=<?php echo (int)$p['order_id']; ?>" style="color: var(--accent-color); font-weight:700;">#<?php echo htmlspecialchars($p['order_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></td>
                                    <td><strong style="color:var(--text-dark);"><?php echo htmlspecialchars(($p['cust_name_db'] ?? '') ?: (($p['cust_name_fallback'] ?? '') ?: ($sender_val ?: 'Guest')), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td><span style="font-size:12px; font-weight:700; color: var(--text-muted);"><i class="fa fa-qrcode"></i> <?php echo htmlspecialchars(($p['payment_method'] ?? '') ?: 'QRIS', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td>
                                        <?php if (!empty($proof_val)): ?>
                                            <a href="../<?php echo htmlspecialchars($proof_val, ENT_QUOTES, 'UTF-8'); ?>" target="_blank">
                                                <img src="../<?php echo htmlspecialchars($proof_val, ENT_QUOTES, 'UTF-8'); ?>" alt="Bukti" style="width: 45px; height: 45px; object-fit: contain; border: 1px solid #ddd; padding: 2px; border-radius: 6px; background:#fff;">
                                            </a>
                                            <?php if (!empty($sender_val)): ?>
                                                <div style="font-size:11.5px; color:#555; font-weight:700; margin-top:4px;">Pengirim: <?php echo htmlspecialchars($sender_val, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($note_val)): ?>
                                                <div style="font-size:10.5px; color:#777; font-style:italic;">Note: <?php echo htmlspecialchars($note_val, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color:#aaa;">Belum ada bukti</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="badge-status <?php echo $badge_class; ?>"><?php echo $status_lbl; ?></span>
                                    </td>
                                    <td><?php echo $date_f; ?></td>
                                    <td><strong style="font-weight: 700; color: var(--text-dark);"><?php echo $amount_f; ?></strong></td>
                                    <td style="text-align: center;">
                                        <?php if ($status === 'Menunggu Verifikasi' || ($status === 'Pending' && !empty($proof_val))): ?>
                                            <div style="display:flex; gap:6px; justify-content:center;">
                                                <a href="payment-verify.php?id=<?php echo (int)$p['id']; ?>&action=approve" class="btn btn-xs" style="background:#e8f5e9; color:var(--success-color); border:1.5px solid rgba(46,125,50,0.2); font-weight:700; border-radius:6px; padding: 5px 10px;" onclick="return confirm('Terima pembayaran ini?')"><i class="fa fa-check"></i> Terima</a>
                                                <a href="payment-verify.php?id=<?php echo (int)$p['id']; ?>&action=reject" class="btn btn-xs" style="background:#fff5f5; color:var(--danger-color); border:1.5px solid rgba(198,40,40,0.2); font-weight:700; border-radius:6px; padding: 5px 10px;" onclick="return confirm('Tolak pembayaran ini?')"><i class="fa fa-times"></i> Tolak</a>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size:12px; font-weight:700; color:var(--text-muted);"><?php echo $status_lbl; ?></span>
                                        <?php endif; ?>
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

<?php
// admin/customers.php
require_once 'includes/auth.php';
require_once '../config/database.php';

// Flash alerts setup
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'deleted') {
        $success = "Pelanggan berhasil dihapus.";
    }
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'has_orders') {
        $error = "Pelanggan tidak dapat dihapus karena memiliki riwayat pesanan.";
    } elseif ($_GET['error'] === 'invalid_id') {
        $error = "ID pelanggan tidak valid.";
    } elseif ($_GET['error'] === 'db_error') {
        $error = "Gagal menghapus pelanggan dari database.";
    }
}

// Query to get all customers with orders and spent amount
$query = "SELECT u.*, 
                 COUNT(o.id) as total_orders, 
                 COALESCE(SUM(CASE WHEN o.status = 'Selesai' THEN o.total_amount ELSE 0 END), 0) as total_spent 
          FROM users u 
          LEFT JOIN orders o ON u.id = o.user_id 
          GROUP BY u.id 
          ORDER BY u.id DESC";
$result = mysqli_query($conn, $query);
$customers = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $customers[] = $row;
    }
}

// Check if specific customer is selected for detail panel
$selected_customer = null;
$customer_orders = [];
if (isset($_GET['id'])) {
    $selected_id = intval($_GET['id']);
    
    // Fetch selected customer details
    $detail_q = "SELECT u.*, 
                        COUNT(o.id) as total_orders, 
                        COALESCE(SUM(CASE WHEN o.status = 'Selesai' THEN o.total_amount ELSE 0 END), 0) as total_spent 
                 FROM users u 
                 LEFT JOIN orders o ON u.id = o.user_id 
                 WHERE u.id = ?
                 GROUP BY u.id";
    $detail_stmt = mysqli_prepare($conn, $detail_q);
    mysqli_stmt_bind_param($detail_stmt, "i", $selected_id);
    mysqli_stmt_execute($detail_stmt);
    $detail_res = mysqli_stmt_get_result($detail_stmt);
    if ($detail_res && mysqli_num_rows($detail_res) === 1) {
        $selected_customer = mysqli_fetch_assoc($detail_res);
        
        // Fetch recent orders for this customer
        $orders_q = "SELECT id, order_code, total_amount, status, created_at 
                     FROM orders 
                     WHERE user_id = ? 
                     ORDER BY id DESC LIMIT 5";
        $orders_stmt = mysqli_prepare($conn, $orders_q);
        mysqli_stmt_bind_param($orders_stmt, "i", $selected_id);
        mysqli_stmt_execute($orders_stmt);
        $orders_res = mysqli_stmt_get_result($orders_stmt);
        if ($orders_res) {
            while ($o_row = mysqli_fetch_assoc($orders_res)) {
                $customer_orders[] = $o_row;
            }
        }
        mysqli_stmt_close($orders_stmt);
    }
    mysqli_stmt_close($detail_stmt);
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    .layout-split-wrapper {
        display: flex;
        gap: 25px;
    }

    .layout-left-table {
        flex: <?php echo $selected_customer ? '1.8' : '1'; ?>;
        min-width: 0;
    }

    .layout-right-panel {
        width: 380px;
        flex-shrink: 0;
        min-width: 0;
    }

    .profile-card-header {
        background-color: #faf5ff;
        border-radius: 12px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        border: 1px solid rgba(123, 31, 162, 0.1);
        margin-bottom: 20px;
    }

    .profile-avatar-box {
        width: 55px;
        height: 55px;
        border-radius: 50%;
        background-color: var(--accent-color);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        font-weight: 800;
    }

    .profile-meta-info h4 {
        font-size: 16px;
        font-weight: 800;
        color: var(--text-dark);
        margin: 0 0 4px 0;
    }

    .profile-meta-info span {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 600;
    }

    /* Info list */
    .info-list-custom {
        list-style: none;
        padding: 0;
        margin: 0 0 20px 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
        font-size: 13px;
        border-bottom: 1.5px dashed var(--border-color);
        padding-bottom: 15px;
    }

    .info-item-custom {
        display: flex;
        justify-content: space-between;
    }

    .info-label-custom {
        font-weight: 600;
        color: var(--text-muted);
    }

    .info-val-custom {
        font-weight: 700;
        color: var(--text-dark);
        text-align: right;
        max-width: 220px;
        word-wrap: break-word;
    }

    /* Small stat card box */
    .mini-stat-row {
        display: flex;
        gap: 12px;
        margin-bottom: 25px;
    }

    .mini-stat-card {
        flex: 1;
        background-color: #f8fafc;
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 12px;
        text-align: center;
    }

    .mini-stat-num {
        font-size: 16px;
        font-weight: 800;
        color: var(--primary-color);
        display: block;
        margin-bottom: 2px;
    }

    .mini-stat-lbl {
        font-size: 10px;
        font-weight: 700;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .mini-table-order {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    .mini-table-order th {
        color: var(--text-muted);
        font-weight: 700;
        text-transform: uppercase;
        padding: 8px 10px;
        border-bottom: 1.5px solid var(--border-color);
        text-align: left;
    }

    .mini-table-order td {
        padding: 10px;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-dark);
        font-weight: 600;
    }

    .mini-table-order tr:last-child td {
        border-bottom: none;
    }

    /* Action triggers */
    .btn-detail-trigger {
        background-color: #faf5ff;
        color: var(--accent-color) !important;
        border: 1.5px solid rgba(123, 31, 162, 0.2);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .btn-detail-trigger:hover {
        background-color: var(--accent-color);
        color: #ffffff !important;
        border-color: var(--accent-color);
    }

    .btn-delete-trigger {
        background-color: #fff5f5;
        color: var(--danger-color) !important;
        border: 1.5px solid rgba(198, 40, 40, 0.2);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .btn-delete-trigger:hover {
        background-color: var(--danger-color);
        color: #ffffff !important;
        border-color: var(--danger-color);
    }

    .btn-force-delete-trigger {
        background-color: #fffaf0;
        color: #dd6b20 !important;
        border: 1.5px solid rgba(221, 107, 32, 0.2);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .btn-force-delete-trigger:hover {
        background-color: #dd6b20;
        color: #ffffff !important;
        border-color: #dd6b20;
    }
</style>

<!-- Welcome Section -->
<div style="margin-bottom: 25px;">
    <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Data Pelanggan</h2>
    <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Daftar seluruh pelanggan terdaftar di <?php echo $shop_name; ?>.</p>
</div>

<!-- Success/Error Messages -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<div class="layout-split-wrapper">
    <!-- Left Column: Customer Listing Table -->
    <div class="layout-left-table">
        <div class="panel-custom">
            <div class="panel-custom-body" style="padding: 10px 0;">
                <div class="table-responsive-custom">
                    <table class="table-custom-db" style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 50px; text-align: center;">No</th>
                                <th>Nama Pelanggan</th>
                                <th>Email</th>
                                <th>Nomor HP</th>
                                <th>Total Pesanan</th>
                                <th>Total Belanja</th>
                                <th>Terdaftar</th>
                                <th style="text-align: center; width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 30px; color: var(--text-muted);">Belum ada pelanggan terdaftar.</td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $no = 1; 
                                foreach ($customers as $c): 
                                    $spent_f = 'Rp ' . number_format($c['total_spent'], 0, ',', '.');
                                    $date_reg = date('d M Y', strtotime($c['created_at']));
                                ?>
                                    <tr style="<?php echo ($selected_customer && $selected_customer['id'] == $c['id']) ? 'background-color: #faf5ff;' : ''; ?>">
                                        <td style="text-align: center; font-weight:700; color:var(--text-muted);"><?php echo $no++; ?></td>
                                        <td><strong style="color: var(--text-dark); font-size:13.5px;"><?php echo htmlspecialchars($c['name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                                        <td><span style="font-weight:600; color:var(--text-muted);"><i class="fa fa-phone"></i> <?php echo htmlspecialchars($c['phone']); ?></span></td>
                                        <td style="text-align: center; font-weight:700; color: var(--accent-color);"><?php echo $c['total_orders']; ?>x</td>
                                        <td><strong style="font-weight: 700; color: var(--text-dark);"><?php echo $spent_f; ?></strong></td>
                                        <td><?php echo $date_reg; ?></td>
                                        <td style="text-align: center;">
                                            <div style="display: flex; gap: 6px; justify-content: center; align-items: center;">
                                                <a href="customers.php?id=<?php echo $c['id']; ?>" class="btn-detail-trigger"><i class="fa fa-search"></i> Detail</a>
                                                <?php if ($c['total_orders'] > 0): ?>
                                                    <a href="customer-delete.php?id=<?php echo (int)$c['id']; ?>&force=1" class="btn-force-delete-trigger" onclick="return confirm('PERINGATAN: Semua data pelanggan, pesanan, pembayaran, dan riwayat transaksi akan dihapus permanen. Lanjutkan?')"><i class="fa fa-warning"></i> Hapus Paksa</a>
                                                <?php else: ?>
                                                    <a href="customer-delete.php?id=<?php echo (int)$c['id']; ?>" class="btn-delete-trigger" onclick="return confirm('Yakin ingin menghapus pelanggan ini? Data akun pelanggan akan dihapus permanen.')"><i class="fa fa-trash"></i> Hapus</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Selected Customer Detail Panel -->
    <?php if ($selected_customer): ?>
        <div class="layout-right-panel">
            <div class="panel-custom" style="position: sticky; top: 95px; margin-bottom: 0;">
                <div class="panel-custom-header">
                    <h3 class="panel-custom-title"><i class="fa fa-info-circle" aria-hidden="true"></i> Rincian Profil</h3>
                    <a href="customers.php" style="color: var(--text-muted); font-size: 16px;"><i class="fa fa-times-circle" aria-hidden="true"></i></a>
                </div>
                
                <div class="panel-custom-body" style="padding: 20px;">
                    <!-- Header Profile Card -->
                    <div class="profile-card-header">
                        <div class="profile-avatar-box">
                            <?php echo htmlspecialchars(strtoupper(substr($selected_customer['name'] ?? '?', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="profile-meta-info">
                            <h4><?php echo htmlspecialchars($selected_customer['name']); ?></h4>
                            <span>User ID: #<?php echo $selected_customer['id']; ?></span>
                        </div>
                    </div>

                    <!-- Statistics mini grid -->
                    <div class="mini-stat-row">
                        <div class="mini-stat-card">
                            <span class="mini-stat-num"><?php echo $selected_customer['total_orders']; ?>x</span>
                            <span class="mini-stat-lbl">Total Order</span>
                        </div>
                        <div class="mini-stat-card" style="flex:1.4;">
                            <span class="mini-stat-num" style="color:var(--success-color);">Rp <?php echo number_format($selected_customer['total_spent'], 0, ',', '.'); ?></span>
                            <span class="mini-stat-lbl">Total Belanja</span>
                        </div>
                    </div>

                    <!-- Info list -->
                    <ul class="info-list-custom">
                        <li class="info-item-custom">
                            <span class="info-label-custom">Email</span>
                            <span class="info-val-custom"><?php echo htmlspecialchars($selected_customer['email']); ?></span>
                        </li>
                        <li class="info-item-custom">
                            <span class="info-label-custom">No. Telepon</span>
                            <span class="info-val-custom"><?php echo htmlspecialchars($selected_customer['phone']); ?></span>
                        </li>
                        <li class="info-item-custom" style="flex-direction:column; gap:6px;">
                            <span class="info-label-custom">Alamat Terdaftar</span>
                            <span class="info-val-custom" style="text-align: left; max-width: 100%; font-size:12.5px;"><?php echo nl2br(htmlspecialchars($selected_customer['address'])); ?></span>
                        </li>
                        <li class="info-item-custom">
                            <span class="info-label-custom">Tanggal Daftar</span>
                            <span class="info-val-custom"><?php echo date('d F Y', strtotime($selected_customer['created_at'])); ?></span>
                        </li>
                    </ul>

                    <!-- Order History -->
                    <h4 style="font-size:13px; font-weight:800; color: var(--primary-color); text-transform:uppercase; margin-bottom:10px;"><i class="fa fa-shopping-bag"></i> Riwayat Order Terbaru</h4>
                    <?php if (empty($customer_orders)): ?>
                        <p class="text-muted text-center" style="font-size:12px; padding:15px 0;">Belum ada pesanan.</p>
                    <?php else: ?>
                        <div class="table-responsive-custom">
                            <table class="mini-table-order">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th style="text-align: right;">Total</th>
                                        <th style="text-align: center;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($customer_orders as $co): 
                                        $co_class = strtolower($co['status']);
                                        $co_total = 'Rp ' . number_format($co['total_amount'], 0, ',', '.');
                                    ?>
                                        <tr>
                                            <td><a href="order-detail.php?id=<?php echo $co['id']; ?>" style="color:var(--accent-color); font-weight:700;">#<?php echo $co['order_code']; ?></a></td>
                                            <td style="text-align: right;"><?php echo $co_total; ?></td>
                                            <td style="text-align: center;">
                                                <span class="badge-status badge-<?php echo $co_class; ?>" style="font-size:9.5px; padding:2px 6px;"><?php echo $co['status']; ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>

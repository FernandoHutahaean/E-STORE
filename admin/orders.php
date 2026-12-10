<?php
// admin/orders.php
require_once 'includes/auth.php';
require_once '../config/database.php';

// Flash alerts setup
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'deleted') {
        $success = "Pesanan berhasil dihapus.";
    }
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'invalid_id') {
        $error = "ID pesanan tidak valid.";
    } elseif ($_GET['error'] === 'db_error') {
        $error = "Gagal menghapus pesanan dari database.";
    }
}

// Filter variables
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

// Base SQL query
$where_clauses = [];
$params = [];
$types = '';

// Check if filter status is payments, which means status = 'Sudah Dibayar' or 'Success' on payments table!
// Wait! If status_filter is 'payments', we should handle it. But wait, in sidebar.php we set 'orders.php?status=payments' to link to payments. Let's see if this page needs to handle that or if it is handled in payments.php.
// The user requests a payments.php file in Phase 2! "7. Buat Data Pembayaran: payments.php". So the payments page is in payments.php. We will also let orders.php handle status=payments or regular status filters. Let's make orders.php a pure orders listing.

if (!empty($search)) {
    $where_clauses[] = "(o.order_code LIKE ? OR o.customer_name LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $types .= 'ss';
}

if (!empty($status_filter)) {
    $where_clauses[] = "o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($start_date)) {
    $where_clauses[] = "DATE(o.created_at) >= ?";
    $params[] = $start_date;
    $types .= 's';
}

if (!empty($end_date)) {
    $where_clauses[] = "DATE(o.created_at) <= ?";
    $params[] = $end_date;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
}

$query = "SELECT o.*, u.name as customer_name_db, p.payment_status 
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          LEFT JOIN (
              SELECT p1.order_id, p1.payment_status
              FROM payments p1
              INNER JOIN (SELECT order_id, MAX(id) AS max_id FROM payments GROUP BY order_id) p2
              ON p1.id = p2.max_id
          ) p ON o.id = p.order_id
          $where_sql 
          ORDER BY o.id DESC";

$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$orders = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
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

    .filter-left-forms {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        flex: 1;
    }

    .search-input-box {
        position: relative;
        width: 280px;
    }

    .search-input-box input {
        width: 100%;
        height: 42px;
        padding-left: 35px;
        padding-right: 15px;
        border: 1.5px solid var(--border-color);
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 500;
        transition: all 0.3s;
    }

    .search-input-box input:focus {
        border-color: var(--accent-color);
        outline: none;
    }

    .search-input-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        font-size: 14px;
    }

    .date-input-wrapper {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .date-input {
        height: 42px;
        padding: 0 12px;
        border: 1.5px solid var(--border-color);
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--text-dark);
        background-color: #ffffff;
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
        min-width: 150px;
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

    .btn-export-excel {
        height: 42px;
        padding: 0 20px;
        border: 1.5px solid var(--accent-color);
        color: var(--accent-color);
        background-color: #ffffff;
        border-radius: 10px;
        font-weight: 700;
        font-size: 13.5px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .btn-export-excel:hover {
        background-color: #faf5ff;
        transform: translateY(-1px);
    }

    /* Badges */
    .badge-status {
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 8px;
        display: inline-block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .badge-pending { background-color: #fff3e0; color: #e65100; }
    .badge-diproses { background-color: #e3f2fd; color: #0d47a1; }
    .badge-dikirim { background-color: #e8eaf6; color: #1a237e; }
    .badge-selesai { background-color: #e8f5e9; color: #1b5e20; }
    .badge-dibatalkan { background-color: #ffebee; color: #b71c1c; }

    .action-btn-group {
        display: flex;
        justify-content: center;
        gap: 6px;
    }

    .action-btn-detail {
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

    .action-btn-detail:hover {
        background-color: var(--accent-color);
        color: #ffffff !important;
        border-color: var(--accent-color);
    }

    .action-btn-invoice {
        background-color: #f8fafc;
        color: var(--text-dark) !important;
        border: 1.5px solid var(--border-color);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        text-decoration: none !important;
        transition: all 0.3s;
    }

    .action-btn-invoice:hover {
        background-color: #edf2f7;
    }

    .action-btn-delete {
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

    .action-btn-delete:hover {
        background-color: var(--danger-color);
        color: #ffffff !important;
        border-color: var(--danger-color);
    }
</style>

<!-- Welcome Section -->
<div style="margin-bottom: 25px;">
    <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Manajemen Pesanan</h2>
    <p style="color: var(--text-muted); margin: 0; font-size:14px; font-weight:500;">Pantau dan kelola pesanan pelanggan.</p>
</div>

<!-- Success/Error Messages -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-check-circle"></i> <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="border-radius:12px; font-weight:600; margin-bottom:25px;"><i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<!-- Filters Form -->
<div class="filter-section-wrapper">
    <form action="orders.php" method="get" class="filter-left-forms">
        <div class="search-input-box">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="text" name="search" placeholder="Cari kode pesanan / pelanggan..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        
        <div class="date-input-wrapper">
            <input type="date" name="start_date" class="date-input" value="<?php echo htmlspecialchars($start_date); ?>" placeholder="Dari tanggal">
            <span style="font-size: 14px; font-weight: 700; color: var(--text-muted);">→</span>
            <input type="date" name="end_date" class="date-input" value="<?php echo htmlspecialchars($end_date); ?>" placeholder="Sampai tanggal">
        </div>
        
        <select name="status" class="filter-select">
            <option value="">Semua Status</option>
            <option value="Pending" <?php echo ($status_filter === 'Pending') ? 'selected' : ''; ?>>Pending</option>
            <option value="Diproses" <?php echo ($status_filter === 'Diproses') ? 'selected' : ''; ?>>Diproses</option>
            <option value="Dikirim" <?php echo ($status_filter === 'Dikirim') ? 'selected' : ''; ?>>Dikirim</option>
            <option value="Selesai" <?php echo ($status_filter === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
            <option value="Dibatalkan" <?php echo ($status_filter === 'Dibatalkan') ? 'selected' : ''; ?>>Dibatalkan</option>
        </select>
        
        <button type="submit" class="btn-filter-apply">Terapkan Filter</button>
    </form>
    
    <a href="reports.php" class="btn-export-excel">
        <i class="fa fa-bar-chart" aria-hidden="true"></i>
        <span>Laporan</span>
    </a>
</div>

<!-- Orders Table -->
<div class="panel-custom">
    <div class="panel-custom-body" style="padding: 10px 0;">
        <div class="table-responsive-custom">
            <table class="table-custom-db" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Metode</th>
                        <th style="text-align: center;">Status Bayar</th>
                        <th style="text-align: center;">Status Pesanan</th>
                        <th style="text-align: center; width: 220px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 30px; color: var(--text-muted);">Belum ada pesanan masuk.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        foreach ($orders as $o): 
                            $status_class = strtolower($o['status']);
                            $total_f = 'Rp ' . number_format($o['total_amount'], 0, ',', '.');
                            $date_f = date('d M Y H:i', strtotime($o['created_at']));
                        ?>
                            <tr>
                                <td><strong style="color: var(--accent-color);">#<?php echo htmlspecialchars($o['order_code']); ?></strong></td>
                                <td>
                                    <strong style="color: var(--text-dark);"><?php echo htmlspecialchars($o['customer_name'] ?: ($o['customer_name_db'] ?: 'Guest')); ?></strong>
                                </td>
                                <td><?php echo $date_f; ?> WIB</td>
                                <td><strong style="font-weight: 700; color: var(--text-dark);"><?php echo $total_f; ?></strong></td>
                                <td><span style="font-size:12px; font-weight:700; color: var(--text-muted);"><i class="fa fa-qrcode"></i> <?php echo htmlspecialchars($o['payment_method']); ?></span></td>
                                <td style="text-align: center;">
                                    <?php 
                                    $p_status = $o['payment_status'] ?? 'Belum Dibayar';
                                    $p_badge = 'badge-pending';
                                    if ($p_status === 'Sudah Dibayar' || $p_status === 'Success') {
                                        $p_badge = 'badge-selesai';
                                        $p_status = 'Sudah Dibayar';
                                    } elseif ($p_status === 'Menunggu Verifikasi') {
                                        $p_badge = 'badge-dikirim';
                                    } elseif ($p_status === 'Ditolak') {
                                        $p_badge = 'badge-dibatalkan';
                                    } else {
                                        $p_badge = 'badge-pending';
                                        $p_status = 'Belum Dibayar';
                                    }
                                    ?>
                                    <span class="badge-status <?php echo $p_badge; ?>"><?php echo $p_status; ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge-status badge-<?php echo $status_class; ?>"><?php echo $o['status']; ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <div class="action-btn-group">
                                        <a href="order-detail.php?id=<?php echo $o['id']; ?>" class="action-btn-detail"><i class="fa fa-search"></i> Detail</a>
                                        <a href="invoice-print.php?id=<?php echo $o['id']; ?>" target="_blank" class="action-btn-invoice"><i class="fa fa-print"></i> Invoice</a>
                                        <a href="order-delete.php?id=<?php echo $o['id']; ?>" class="action-btn-delete" onclick="return confirm('Yakin ingin menghapus pesanan ini? Data invoice, item pesanan, dan pembayaran terkait juga akan dihapus.')"><i class="fa fa-trash"></i> Hapus</a>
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

<?php require_once 'includes/footer.php'; ?>

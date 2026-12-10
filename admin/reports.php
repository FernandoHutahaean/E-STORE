<?php
// admin/reports.php
require_once 'header.php';

// Default filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build SQL conditions safely
$conditions = [];
$params = [];
$types = '';

// Date range filters
if (!empty($start_date)) {
    $conditions[] = "DATE(o.created_at) >= ?";
    $params[] = $start_date;
    $types .= 's';
}
if (!empty($end_date)) {
    $conditions[] = "DATE(o.created_at) <= ?";
    $params[] = $end_date;
    $types .= 's';
}
if ($status_filter !== 'all') {
    $conditions[] = "o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_clause = '';
if (count($conditions) > 0) {
    $where_clause = "WHERE " . implode(" AND ", $conditions);
}

// 1. Calculate Summary Widgets
// Widget A: Total Orders
$q_orders = "SELECT COUNT(*) FROM orders o $where_clause";
$stmt = $conn->prepare($q_orders);
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($total_orders);
$stmt->fetch();
$stmt->close();

// Widget B: Total Revenue (Only Selesai orders within the date range)
$rev_conditions = [];
$rev_params = [];
$rev_types = '';
if (!empty($start_date)) {
    $rev_conditions[] = "DATE(created_at) >= ?";
    $rev_params[] = $start_date;
    $rev_types .= 's';
}
if (!empty($end_date)) {
    $rev_conditions[] = "DATE(created_at) <= ?";
    $rev_params[] = $end_date;
    $rev_types .= 's';
}
$rev_conditions[] = "status = 'Selesai'";
$rev_where = "WHERE " . implode(" AND ", $rev_conditions);

$q_rev = "SELECT SUM(total_amount) FROM orders $rev_where";
$stmt = $conn->prepare($q_rev);
if (count($rev_params) > 0) {
    $stmt->bind_param($rev_types, ...$rev_params);
}
$stmt->execute();
$stmt->bind_result($total_revenue);
$stmt->fetch();
$stmt->close();
$total_revenue = $total_revenue ?? 0;

// Widget C: Total Products Sold
$q_sold = "SELECT SUM(oi.quantity) 
           FROM order_items oi 
           JOIN orders o ON oi.order_id = o.id 
           $where_clause";
$stmt = $conn->prepare($q_sold);
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($total_sold);
$stmt->fetch();
$stmt->close();
$total_sold = $total_sold ?? 0;

// Widget D: Active Customers (Unique users who placed orders in this period/status)
$q_cust = "SELECT COUNT(DISTINCT o.user_id) FROM orders o $where_clause";
$stmt = $conn->prepare($q_cust);
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($active_customers);
$stmt->fetch();
$stmt->close();

// 2. Fetch Orders for the report table
$q_list = "SELECT o.id, o.order_code, o.created_at, o.customer_name, o.total_amount, o.status, o.payment_method,
           (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) as total_qty
           FROM orders o 
           $where_clause 
           ORDER BY o.id DESC";
$stmt = $conn->prepare($q_list);
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orders_result = $stmt->get_result();
?>

<style>
    .report-filter-panel {
        background-color: #ffffff;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.02);
        border: 1px solid var(--border-color);
        margin-bottom: 30px;
    }

    .report-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        margin-bottom: 30px;
    }

    .report-stat-card {
        background-color: #ffffff;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.02);
        border: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 15px;
        transition: all 0.3s ease;
    }

    .report-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(123, 31, 162, 0.05);
    }

    .report-stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }

    .report-stat-number {
        font-size: 20px;
        font-weight: 800;
        color: var(--text-dark);
        margin-bottom: 2px;
        line-height: 1.2;
    }

    .report-stat-label {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .rs-purple { background-color: #f3e5f5; color: #7b1fa2; }
    .rs-green { background-color: #e8f5e9; color: #2e7d32; }
    .rs-blue { background-color: #e3f2fd; color: #1565c0; }
    .rs-orange { background-color: #fff3e0; color: #ef6c00; }

    @media (max-width: 991px) {
        .report-stat-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 575px) {
        .report-stat-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Page Header -->
<div style="background-color: #ffffff; padding: 25px 30px; border-radius: 15px; border-left: 5px solid var(--accent-color); box-shadow: 0 4px 20px rgba(0,0,0,0.02); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 800; color: var(--primary-color); margin: 0 0 5px 0;">Laporan Penjualan</h2>
        <p style="color: var(--text-muted); margin: 0; font-size: 14px; font-weight: 500;">Pantau performa penjualan, total pendapatan, dan produk terjual.</p>
    </div>
</div>

<!-- Filters Panel -->
<div class="report-filter-panel">
    <form method="GET" action="reports.php">
        <div class="row">
            <div class="col-md-3 col-sm-6 form-group">
                <label style="font-weight: 600; color: var(--text-dark);">Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>" style="border-radius:8px; height: 40px;">
            </div>
            <div class="col-md-3 col-sm-6 form-group">
                <label style="font-weight: 600; color: var(--text-dark);">Tanggal Akhir</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>" style="border-radius:8px; height: 40px;">
            </div>
            <div class="col-md-3 col-sm-6 form-group">
                <label style="font-weight: 600; color: var(--text-dark);">Status Pesanan</label>
                <select name="status" class="form-control" style="border-radius:8px; height: 40px;">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Diproses" <?php echo $status_filter === 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                    <option value="Dikirim" <?php echo $status_filter === 'Dikirim' ? 'selected' : ''; ?>>Dikirim</option>
                    <option value="Selesai" <?php echo $status_filter === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                    <option value="Dibatalkan" <?php echo $status_filter === 'Dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 form-group" style="padding-top: 25px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-gradient-primary" style="flex: 1; height: 40px; padding: 0;"><i class="fa fa-filter"></i> Filter</button>
                <a href="reports.php" class="btn btn-default" style="flex: 1; height: 40px; border-radius: 8px; border-color: var(--border-color); display: flex; align-items: center; justify-content: center;"><i class="fa fa-refresh"></i> Reset</a>
            </div>
        </div>
    </form>
</div>

<!-- Widgets Section -->
<div class="report-stat-grid">
    <div class="report-stat-card">
        <div class="report-stat-icon rs-purple">
            <i class="fa fa-shopping-bag"></i>
        </div>
        <div>
            <div class="report-stat-number"><?php echo number_format($total_orders, 0, ',', '.'); ?></div>
            <div class="report-stat-label">Total Pesanan</div>
        </div>
    </div>

    <div class="report-stat-card">
        <div class="report-stat-icon rs-green">
            <i class="fa fa-money"></i>
        </div>
        <div>
            <div class="report-stat-number">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
            <div class="report-stat-label">Total Pendapatan</div>
        </div>
    </div>

    <div class="report-stat-card">
        <div class="report-stat-icon rs-blue">
            <i class="fa fa-cubes"></i>
        </div>
        <div>
            <div class="report-stat-number"><?php echo number_format($total_sold, 0, ',', '.'); ?> Pcs</div>
            <div class="report-stat-label">Produk Terjual</div>
        </div>
    </div>

    <div class="report-stat-card">
        <div class="report-stat-icon rs-orange">
            <i class="fa fa-users"></i>
        </div>
        <div>
            <div class="report-stat-number"><?php echo number_format($active_customers, 0, ',', '.'); ?></div>
            <div class="report-stat-label">Pelanggan Aktif</div>
        </div>
    </div>
</div>

<!-- Main Table Card -->
<div class="panel-custom">
    <div class="panel-custom-header" style="flex-wrap: wrap; gap: 15px;">
        <h3 class="panel-custom-title"><i class="fa fa-file-text-o"></i> Tabel Laporan Penjualan</h3>
        <div style="display: flex; gap: 10px;">
            <a href="report-print.php?start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>&status=<?php echo urlencode($status_filter); ?>" target="_blank" class="btn btn-default" style="border-radius: 8px; font-weight: 700; border-color: var(--accent-color); color: var(--accent-color);">
                <i class="fa fa-print"></i> Cetak Laporan
            </a>
            <a href="report-export-excel.php?start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>&status=<?php echo urlencode($status_filter); ?>" class="btn btn-success" style="border-radius: 8px; font-weight: 700; background-color: var(--success-color); border: none;">
                <i class="fa fa-file-excel-o"></i> Export Excel
            </a>
        </div>
    </div>
    
    <div class="panel-custom-body" style="padding: 10px 0;">
        <div class="table-responsive-custom">
            <table class="table-custom-db">
                <thead>
                    <tr>
                        <th style="padding-left: 25px; width: 60px;">No</th>
                        <th>Kode Pesanan</th>
                        <th>Tanggal</th>
                        <th>Nama Pelanggan</th>
                        <th>Total Qty</th>
                        <th>Total Pembayaran</th>
                        <th>Status</th>
                        <th>Metode</th>
                        <th style="padding-right: 25px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($orders_result && $orders_result->num_rows > 0) {
                        $no = 1;
                        while ($row = $orders_result->fetch_assoc()) {
                            $status_class = strtolower($row['status']);
                            $total_f = 'Rp ' . number_format($row['total_amount'], 0, ',', '.');
                            $date_f = date('d M Y H:i', strtotime($row['created_at']));
                            $total_qty = $row['total_qty'] ?? 0;
                            echo "
                            <tr>
                                <td style='padding-left: 25px;'>{$no}</td>
                                <td><strong style='color: var(--accent-color);'>#{$row['order_code']}</strong></td>
                                <td>{$date_f}</td>
                                <td>" . htmlspecialchars($row['customer_name']) . "</td>
                                <td>{$total_qty} pcs</td>
                                <td><strong style='font-weight: 700;'>{$total_f}</strong></td>
                                <td><span class='badge-status badge-{$status_class}'>{$row['status']}</span></td>
                                <td>" . htmlspecialchars($row['payment_method']) . "</td>
                                <td style='padding-right: 25px; text-align: center;'>
                                    <a href='order-detail.php?id={$row['id']}' class='btn btn-xs btn-gradient-primary'>
                                        <i class='fa fa-eye'></i> Detail
                                    </a>
                                </td>
                            </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='9' style='text-align:center; padding: 30px;'>Tidak ada data pesanan yang sesuai dengan filter.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$stmt->close();
require_once 'footer.php';
?>

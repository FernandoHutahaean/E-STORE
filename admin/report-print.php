<?php
// admin/report-print.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Fetch global settings from row id=1
$settings_query = "SELECT * FROM settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
$shop_settings = [];
if ($settings_result && $settings_result->num_rows > 0) {
    $shop_settings = $settings_result->fetch_assoc();
}

$shop_name = !empty($shop_settings['store_name']) ? htmlspecialchars($shop_settings['store_name']) : 'SECTOR-T';
$shop_tagline = !empty($shop_settings['store_tagline']) ? htmlspecialchars($shop_settings['store_tagline']) : 'Pusat Perlengkapan Paskibraka';
$shop_phone = !empty($shop_settings['store_phone']) ? htmlspecialchars($shop_settings['store_phone']) : '+62 812 3456 7890';
$shop_email = !empty($shop_settings['store_email']) ? htmlspecialchars($shop_settings['store_email']) : 'admin@sector-t.com';
$shop_address = !empty($shop_settings['store_address']) ? htmlspecialchars($shop_settings['store_address']) : 'Jl. Pemuda No. 10, Jakarta Pusat';

// Get active admin info
$admin_name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Administrator';

// Get & validate filters
$start_date = (isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])) ? $_GET['start_date'] : date('Y-m-01');
$end_date = (isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])) ? $_GET['end_date'] : date('Y-m-d');
$allowed_statuses = ['all', 'Pending', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
$status_filter = (isset($_GET['status']) && in_array($_GET['status'], $allowed_statuses, true)) ? $_GET['status'] : 'all';

// Build SQL conditions safely
$conditions = [];
$params = [];
$types = '';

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

// 1. Fetch Summary Statistics
// Total Orders
$stmt = $conn->prepare("SELECT COUNT(*) FROM orders o $where_clause");
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($total_orders);
$stmt->fetch();
$stmt->close();

// Total Revenue (Only Selesai orders within the date range)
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

$stmt = $conn->prepare("SELECT SUM(total_amount) FROM orders $rev_where");
if (count($rev_params) > 0) {
    $stmt->bind_param($rev_types, ...$rev_params);
}
$stmt->execute();
$stmt->bind_result($total_revenue);
$stmt->fetch();
$stmt->close();
$total_revenue = $total_revenue ?? 0;

// Total Products Sold
$stmt = $conn->prepare("SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o ON oi.order_id = o.id $where_clause");
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($total_sold);
$stmt->fetch();
$stmt->close();
$total_sold = $total_sold ?? 0;

// Active Customers
$stmt = $conn->prepare("SELECT COUNT(DISTINCT o.user_id) FROM orders o $where_clause");
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stmt->bind_result($active_customers);
$stmt->fetch();
$stmt->close();

// Fetch orders list
$q_list = "SELECT o.order_code, o.created_at, o.customer_name, o.total_amount, o.status, o.payment_method,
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

// Format period dates
$period_text = 'Semua Periode';
if (!empty($start_date) && !empty($end_date)) {
    $period_text = date('d F Y', strtotime($start_date)) . ' s.d ' . date('d F Y', strtotime($end_date));
} elseif (!empty($start_date)) {
    $period_text = 'Dari ' . date('d F Y', strtotime($start_date));
} elseif (!empty($end_date)) {
    $period_text = 'Sampai ' . date('d F Y', strtotime($end_date));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Penjualan - <?php echo $shop_name; ?></title>
    <!-- Outfit Font -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            color: #333333;
            background-color: #ffffff;
            margin: 0;
            padding: 40px;
            font-size: 13px;
            line-height: 1.5;
        }

        .header-kop {
            border-bottom: 3px double #333333;
            padding-bottom: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-kop .store-info h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 28px;
            font-weight: 800;
            margin: 0 0 5px 0;
            color: #4A148C;
            letter-spacing: 0.5px;
        }

        .header-kop .store-info p {
            margin: 0 0 4px 0;
            font-size: 12px;
            color: #666666;
        }

        .header-kop .report-title {
            text-align: right;
        }

        .header-kop .report-title h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 8px 0;
            color: #333333;
            text-transform: uppercase;
        }

        .header-kop .report-title p {
            margin: 0;
            font-size: 12px;
            color: #555555;
            font-weight: 500;
        }

        .meta-print {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px;
            background-color: #f8f9fa;
            padding: 12px 18px;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }

        .meta-print-item {
            font-size: 12px;
        }

        .meta-print-item strong {
            color: #333333;
        }

        /* Stats Widgets for Print */
        .stats-print-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .stats-print-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 12px 15px;
            text-align: center;
            background-color: #ffffff;
        }

        .stats-print-card .num {
            font-family: 'Outfit', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #4A148C;
            margin-bottom: 3px;
        }

        .stats-print-card .lbl {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            color: #6c757d;
            letter-spacing: 0.5px;
        }

        /* Printable Table */
        .table-print {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .table-print th {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: #495057;
            text-align: left;
        }

        .table-print td {
            border: 1px solid #dee2e6;
            padding: 10px 12px;
            font-size: 12px;
            vertical-align: middle;
        }

        .table-print tr:nth-child(even) {
            background-color: #fdfdfd;
        }

        .badge-print {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 4px;
            border: 1px solid #cccccc;
            display: inline-block;
        }

        .badge-Pending { background-color: #fff3e0; color: #e65100; border-color: #ffe0b2; }
        .badge-Diproses { background-color: #e3f2fd; color: #0d47a1; border-color: #bbdefb; }
        .badge-Dikirim { background-color: #e8eaf6; color: #1a237e; border-color: #c5cae9; }
        .badge-Selesai { background-color: #e8f5e9; color: #1b5e20; border-color: #c8e6c9; }
        .badge-Dibatalkan { background-color: #ffebee; color: #b71c1c; border-color: #ffcdd2; }

        .total-summary-row td {
            background-color: #f8f9fa !important;
            font-weight: 800;
            font-size: 13px;
            border-top: 2px solid #6c757d;
        }

        .footer-signature {
            margin-top: 50px;
            display: flex;
            justify-content: flex-end;
        }

        .signature-box {
            text-align: center;
            width: 200px;
        }

        .signature-box .date {
            margin-bottom: 60px;
            font-size: 12px;
        }

        .signature-box .name {
            font-weight: 700;
            text-decoration: underline;
            font-size: 13px;
        }

        /* Action Buttons Box (Hidden on Print) */
        .actions-bar {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 15px;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .btn-action {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            padding: 10px 25px;
            border-radius: 6px;
            text-decoration: none !important;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .btn-print {
            background-color: #4A148C;
            color: #ffffff;
            border: none;
        }

        .btn-print:hover {
            background-color: #311B92;
        }

        .btn-close {
            background-color: #ffffff;
            color: #333333;
            border: 1px solid #cccccc;
        }

        .btn-close:hover {
            background-color: #eeeeee;
        }

        @media print {
            body {
                padding: 0;
            }
            .actions-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Actions Bar (Hidden when printing) -->
    <div class="actions-bar">
        <button onclick="window.print();" class="btn-action btn-print">
            <i class="fa fa-print"></i> Cetak Laporan
        </button>
        <button onclick="window.close();" class="btn-action btn-close">
            <i class="fa fa-times"></i> Tutup Halaman
        </button>
    </div>

    <!-- Kop Header -->
    <div class="header-kop">
        <div class="store-info">
            <h1><?php echo $shop_name; ?></h1>
            <p><i class="fa fa-map-marker"></i> <?php echo $shop_address; ?></p>
            <p><i class="fa fa-envelope"></i> <?php echo $shop_email; ?> | <i class="fa fa-phone"></i> <?php echo $shop_phone; ?></p>
        </div>
        <div class="report-title">
            <h2>Laporan Penjualan</h2>
            <p>Periode: <strong><?php echo htmlspecialchars($period_text, ENT_QUOTES, 'UTF-8'); ?></strong></p>
            <p>Filter Status: <strong><?php echo htmlspecialchars($status_filter === 'all' ? 'Semua Status' : $status_filter, ENT_QUOTES, 'UTF-8'); ?></strong></p>
        </div>
    </div>

    <!-- Meta Information -->
    <div class="meta-print">
        <div class="meta-print-item">Tanggal Cetak: <strong><?php echo date('d F Y H:i'); ?> WIB</strong></div>
        <div class="meta-print-item">Dicetak Oleh: <strong><?php echo htmlspecialchars($admin_name); ?></strong></div>
    </div>

    <!-- Stats summary grid -->
    <div class="stats-print-grid">
        <div class="stats-print-card">
            <div class="num"><?php echo number_format($total_orders, 0, ',', '.'); ?></div>
            <div class="lbl">Total Pesanan</div>
        </div>
        <div class="stats-print-card">
            <div class="num">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
            <div class="lbl">Total Pendapatan</div>
        </div>
        <div class="stats-print-card">
            <div class="num"><?php echo number_format($total_sold, 0, ',', '.'); ?> Pcs</div>
            <div class="lbl">Produk Terjual</div>
        </div>
        <div class="stats-print-card">
            <div class="num"><?php echo number_format($active_customers, 0, ',', '.'); ?></div>
            <div class="lbl">Pelanggan Aktif</div>
        </div>
    </div>

    <!-- Listing Table -->
    <table class="table-print">
        <thead>
            <tr>
                <th style="width: 40px; text-align: center;">No</th>
                <th>Kode Pesanan</th>
                <th>Tanggal Pesanan</th>
                <th>Nama Pelanggan</th>
                <th>Total Qty</th>
                <th>Metode</th>
                <th>Status</th>
                <th style="text-align: right;">Total Pembayaran</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $sum_amount = 0;
            $sum_qty = 0;
            if ($orders_result && $orders_result->num_rows > 0) {
                while ($row = $orders_result->fetch_assoc()) {
                    $sum_amount += $row['total_amount'];
                    $qty = $row['total_qty'] ?? 0;
                    $sum_qty += $qty;
                    $date_f = date('d M Y H:i', strtotime($row['created_at']));
                    $total_f = 'Rp ' . number_format($row['total_amount'], 0, ',', '.');
                    
                    $oc_esc = htmlspecialchars($row['order_code'] ?? '', ENT_QUOTES, 'UTF-8');
                    $st_esc = htmlspecialchars($row['status'] ?? '', ENT_QUOTES, 'UTF-8');
                    echo "
                    <tr>
                        <td style='text-align: center;'>{$no}</td>
                        <td><strong style='color: #4A148C;'>#{$oc_esc}</strong></td>
                        <td>{$date_f}</td>
                        <td>" . htmlspecialchars($row['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>
                        <td>" . (int)$qty . " pcs</td>
                        <td>" . htmlspecialchars($row['payment_method'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>
                        <td><span class='badge-print badge-{$st_esc}'>{$st_esc}</span></td>
                        <td style='text-align: right; font-weight: 600;'>{$total_f}</td>
                    </tr>";
                    $no++;
                }
                
                // Print total summary row
                $total_sum_f = 'Rp ' . number_format($sum_amount, 0, ',', '.');
                echo "
                <tr class='total-summary-row'>
                    <td colspan='4' style='text-align: right;'>TOTAL KESELURUHAN:</td>
                    <td>{$sum_qty} pcs</td>
                    <td colspan='2'></td>
                    <td style='text-align: right;'>{$total_sum_f}</td>
                </tr>";
                
            } else {
                echo "<tr><td colspan='8' style='text-align:center; padding: 25px;'>Tidak ada data laporan untuk ditampilkan.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <!-- Signature Block -->
    <div class="footer-signature">
        <div class="signature-box">
            <div class="date">Jakarta, <?php echo date('d F Y'); ?></div>
            <div class="name"><?php echo htmlspecialchars($admin_name); ?></div>
            <div style="font-size: 11px; color: #666666; margin-top: 5px;">Admin <?php echo $shop_name; ?></div>
        </div>
    </div>

</body>
</html>
<?php
$stmt->close();
?>

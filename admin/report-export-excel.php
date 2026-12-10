<?php
// admin/report-export-excel.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Get & validate filters
$start_date = (isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])) ? $_GET['start_date'] : date('Y-m-01');
$end_date = (isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])) ? $_GET['end_date'] : date('Y-m-d');
$allowed_statuses = ['all', 'Pending', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
$status_filter = (isset($_GET['status']) && in_array($_GET['status'], $allowed_statuses, true)) ? $_GET['status'] : 'all';

// Fetch global settings from row id=1
$settings_query = "SELECT * FROM settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
$raw_shop_name = 'SECTOR-T';
if ($settings_result && $settings_result->num_rows > 0) {
    $shop_settings = $settings_result->fetch_assoc();
    if (!empty($shop_settings['store_name'])) {
        $raw_shop_name = $shop_settings['store_name'];
    }
}
$shop_name = htmlspecialchars($raw_shop_name, ENT_QUOTES, 'UTF-8');

function excel_safe($val) {
    $str = (string)($val ?? '');
    if ($str !== '' && preg_match('/^[=+\-@]/', $str)) {
        $str = "'" . $str;
    }
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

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
    $period_text = date('d-m-Y', strtotime($start_date)) . ' s.d ' . date('d-m-Y', strtotime($end_date));
} elseif (!empty($start_date)) {
    $period_text = 'Sejak ' . date('d-m-Y', strtotime($start_date));
} elseif (!empty($end_date)) {
    $period_text = 'Sampai ' . date('d-m-Y', strtotime($end_date));
}

// Set excel headers (safe filename)
$safe_shop_file = preg_replace('/[^A-Za-z0-9_-]/', '_', $raw_shop_name);
$filename = "Laporan_Penjualan_" . $safe_shop_file . "_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<meta charset="UTF-8">
<style>
    .excel-title {
        font-family: Arial, sans-serif;
        font-size: 16px;
        font-weight: bold;
        text-align: center;
    }
    .excel-table {
        border-collapse: collapse;
        font-family: Arial, sans-serif;
        font-size: 12px;
        width: 100%;
    }
    .excel-table th {
        background-color: #4A148C;
        color: #ffffff;
        border: 1px solid #cccccc;
        font-weight: bold;
        height: 35px;
        text-align: center;
    }
    .excel-table td {
        border: 1px solid #cccccc;
        height: 25px;
        padding: 5px;
    }
    .excel-table tr.total-row td {
        background-color: #f2f2f2;
        font-weight: bold;
    }
</style>

<table border="0" width="100%">
    <tr>
        <td colspan="8" class="excel-title" style="text-align: center; font-size: 16px; font-weight: bold;">
            LAPORAN PENJUALAN <?php echo strtoupper($shop_name); ?>
        </td>
    </tr>
    <tr>
        <td colspan="8" style="text-align: center; font-size: 12px; color: #555555;">
            Periode: <?php echo htmlspecialchars($period_text, ENT_QUOTES, 'UTF-8'); ?> | Status: <?php echo htmlspecialchars($status_filter === 'all' ? 'Semua Status' : $status_filter, ENT_QUOTES, 'UTF-8'); ?>
        </td>
    </tr>
    <tr>
        <td colspan="8" style="text-align: center; font-size: 11px; color: #777777;">
            Tanggal Unduh: <?php echo date('d-m-Y H:i:s'); ?> | Diunduh Oleh: <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>
        </td>
    </tr>
    <tr>
        <td colspan="8" height="20"></td>
    </tr>
</table>

<table border="1" class="excel-table">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Pesanan</th>
            <th>Tanggal Pesanan</th>
            <th>Nama Pelanggan</th>
            <th>Total Qty Item</th>
            <th>Metode Pembayaran</th>
            <th>Status</th>
            <th>Total Pembayaran (IDR)</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        $total_amount = 0;
        $total_qty = 0;
        
        if ($orders_result && $orders_result->num_rows > 0) {
            while ($row = $orders_result->fetch_assoc()) {
                $total_amount += $row['total_amount'];
                $qty = $row['total_qty'] ?? 0;
                $total_qty += $qty;
                $date_f = date('d-m-Y H:i', strtotime($row['created_at']));
                
                echo "
                <tr>
                    <td style='text-align: center;'>{$no}</td>
                    <td style='mso-number-format:\"\@\";'>#" . excel_safe($row['order_code']) . "</td>
                    <td>{$date_f}</td>
                    <td>" . excel_safe($row['customer_name']) . "</td>
                    <td style='text-align: center;'>" . (int)$qty . "</td>
                    <td>" . excel_safe($row['payment_method']) . "</td>
                    <td style='text-align: center;'>" . excel_safe($row['status']) . "</td>
                    <td style='text-align: right; mso-number-format:\"\#\,\#\#0\";'>" . (float)$row['total_amount'] . "</td>
                </tr>";
                $no++;
            }
            
            // Render total row
            echo "
            <tr class='total-row'>
                <td colspan='4' style='text-align: right; font-weight: bold;'>TOTAL KESELURUHAN:</td>
                <td style='text-align: center; font-weight: bold;'>{$total_qty}</td>
                <td colspan='2'></td>
                <td style='text-align: right; font-weight: bold; mso-number-format:\"\#\,\#\#0\";'>{$total_amount}</td>
            </tr>";
        } else {
            echo "<tr><td colspan='8' style='text-align:center;'>Tidak ada data laporan untuk diekspor.</td></tr>";
        }
        ?>
    </tbody>
</table>
<?php
$stmt->close();
?>

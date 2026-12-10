<?php
// admin/ajax/dashboard-stats.php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Access protection for AJAX endpoint
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

require_once '../../config/database.php';

// Helper function to query single value
function queryValue($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $row = mysqli_fetch_row($result);
        return $row[0] ?? 0;
    }
    return 0;
}

// 1. Total Products
$total_products = (int)queryValue($conn, "SELECT COUNT(*) FROM products");

// 2. Total Orders Today
$total_orders_today = (int)queryValue($conn, "SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()");

// 3. Total Customers
$total_customers = (int)queryValue($conn, "SELECT COUNT(*) FROM users");

// 4. Total Revenue Month (Only 'Selesai')
$total_revenue_month = (float)queryValue($conn, "SELECT SUM(total_amount) FROM orders WHERE status = 'Selesai' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");

// 5. Orders per status
$pending_orders = (int)queryValue($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Pending'");
$processing_orders = (int)queryValue($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Diproses'");
$shipped_orders = (int)queryValue($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Dikirim'");
$completed_orders = (int)queryValue($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Selesai'");

// 5b. Payments per status
$pay_sudah = (int)queryValue($conn, "SELECT COUNT(*) FROM payments WHERE payment_status IN ('Sudah Dibayar', 'Success')");
$pay_verif = (int)queryValue($conn, "SELECT COUNT(*) FROM payments WHERE payment_status = 'Menunggu Verifikasi'");
$pay_belum = (int)queryValue($conn, "SELECT COUNT(*) FROM payments WHERE payment_status IN ('Belum Dibayar', 'Pending')");
$pay_ditolak = (int)queryValue($conn, "SELECT COUNT(*) FROM payments WHERE payment_status IN ('Ditolak', 'Gagal', 'Failed')");

// 6. Latest Orders List (last 5)
$latest_orders = [];
$orders_query = "SELECT id, order_code, order_number, customer_name, total_amount, status, created_at FROM orders ORDER BY id DESC LIMIT 5";
$orders_result = mysqli_query($conn, $orders_query);
if ($orders_result) {
    while ($row = mysqli_fetch_assoc($orders_result)) {
        // format total amount to IDR
        $row['total_formatted'] = 'Rp ' . number_format($row['total_amount'], 0, ',', '.');
        // format date time
        $row['time_formatted'] = date('d M Y H:i', strtotime($row['created_at']));
        $latest_orders[] = $row;
    }
}

// 7. Low Stock Products (stock <= 10)
$low_stock_products = [];
$stock_query = "SELECT id, name, stock, image FROM products WHERE stock <= 10 ORDER BY stock ASC LIMIT 5";
$stock_result = mysqli_query($conn, $stock_query);
if ($stock_result) {
    while ($row = mysqli_fetch_assoc($stock_result)) {
        $low_stock_products[] = $row;
    }
}

// 8. Today's Activities Timeline
$today_activities = [];

// Activity: Today's Orders
$act_orders_query = "SELECT order_code, customer_name, DATE_FORMAT(created_at, '%H:%i') as order_time FROM orders WHERE DATE(created_at) = CURDATE() ORDER BY created_at DESC LIMIT 5";
$act_orders_res = mysqli_query($conn, $act_orders_query);
if ($act_orders_res) {
    while ($row = mysqli_fetch_assoc($act_orders_res)) {
        $oc = htmlspecialchars($row['order_code'] ?? '', ENT_QUOTES, 'UTF-8');
        $cn = htmlspecialchars($row['customer_name'] ?? '', ENT_QUOTES, 'UTF-8');
        $today_activities[] = [
            'type' => 'order',
            'title' => "Pesanan baru <strong style='font-weight: 700;'>#{$oc}</strong> oleh {$cn}",
            'time' => $row['order_time'] . ' WIB',
            'timestamp' => $row['order_time']
        ];
    }
}

// Activity: Today's Payments
$act_payments_query = "SELECT o.order_code, p.payment_amount, DATE_FORMAT(p.payment_date, '%H:%i') as payment_time FROM payments p JOIN orders o ON p.order_id = o.id WHERE DATE(p.payment_date) = CURDATE() AND p.payment_status = 'Sudah Dibayar' ORDER BY p.payment_date DESC LIMIT 5";
$act_payments_res = mysqli_query($conn, $act_payments_query);
if ($act_payments_res) {
    while ($row = mysqli_fetch_assoc($act_payments_res)) {
        $amt_formatted = 'Rp ' . number_format((float)$row['payment_amount'], 0, ',', '.');
        $oc = htmlspecialchars($row['order_code'] ?? '', ENT_QUOTES, 'UTF-8');
        $today_activities[] = [
            'type' => 'payment',
            'title' => "Pembayaran QRIS masuk <strong style='font-weight: 700;'>#{$oc}</strong> sebesar {$amt_formatted}",
            'time' => $row['payment_time'] . ' WIB',
            'timestamp' => $row['payment_time']
        ];
    }
}

// Activity: Today's Contact Messages
$act_msg_query = "SELECT name, DATE_FORMAT(created_at, '%H:%i') as msg_time FROM contact_messages WHERE DATE(created_at) = CURDATE() ORDER BY created_at DESC LIMIT 5";
$act_msg_res = mysqli_query($conn, $act_msg_query);
if ($act_msg_res) {
    while ($row = mysqli_fetch_assoc($act_msg_res)) {
        $mn = htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8');
        $today_activities[] = [
            'type' => 'message',
            'title' => "Pesan baru masuk dari pelanggan <strong style='font-weight: 700;'>{$mn}</strong>",
            'time' => $row['msg_time'] . ' WIB',
            'timestamp' => $row['msg_time']
        ];
    }
}

// Activity: Low stock alerts
$act_stock_query = "SELECT name, stock FROM products WHERE stock <= 10 ORDER BY stock ASC LIMIT 3";
$act_stock_res = mysqli_query($conn, $act_stock_query);
if ($act_stock_res) {
    while ($row = mysqli_fetch_assoc($act_stock_res)) {
        $pn = htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8');
        $ps = (int)$row['stock'];
        $today_activities[] = [
            'type' => 'stock',
            'title' => "Stok produk <strong style='font-weight: 700;'>{$pn}</strong> tersisa {$ps} pcs",
            'time' => 'Hari ini',
            'timestamp' => '00:00'
        ];
    }
}

// Sort activities by timestamp DESC (fake simple sorting)
usort($today_activities, function($a, $b) {
    return strcmp($b['timestamp'], $a['timestamp']);
});

// Limit activities to 5
$today_activities = array_slice($today_activities, 0, 5);

// If no activities, add a default one
if (empty($today_activities)) {
    $today_activities[] = [
        'type' => 'default',
        'title' => 'Belum ada aktivitas signifikan hari ini.',
        'time' => '-',
        'timestamp' => '00:00'
    ];
}

// Return JSON response
echo json_encode([
    'total_products' => $total_products,
    'total_orders_today' => $total_orders_today,
    'total_customers' => $total_customers,
    'total_revenue_month' => $total_revenue_month,
    'total_revenue_month_formatted' => 'Rp ' . number_format($total_revenue_month, 0, ',', '.'),
    'pending_orders' => $pending_orders,
    'processing_orders' => $processing_orders,
    'shipped_orders' => $shipped_orders,
    'completed_orders' => $completed_orders,
    'pay_sudah' => $pay_sudah,
    'pay_verif' => $pay_verif,
    'pay_belum' => $pay_belum,
    'pay_ditolak' => $pay_ditolak,
    'latest_orders' => $latest_orders,
    'low_stock_products' => $low_stock_products,
    'today_activities' => $today_activities
]);
exit;
?>

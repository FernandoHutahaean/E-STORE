<?php
// admin/dashboard.php
require_once 'includes/auth.php';
require_once '../config/database.php';

// Fetch initial data for dashboard rendering (to avoid blank screen before AJAX updates)
$total_products = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM products"))[0];
$total_orders_today = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()"))[0];
$total_customers = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users"))[0];
$total_revenue_month = (float)mysqli_fetch_row(mysqli_query($conn, "SELECT SUM(total_amount) FROM orders WHERE status = 'Selesai' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())"))[0];

$pending_orders = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Pending'"))[0];
$processing_orders = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Diproses'"))[0];
$shipped_orders = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Dikirim'"))[0];
$completed_orders = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status = 'Selesai'"))[0];

// Line Chart Data: Monthly revenue for 'Selesai' orders this year
$monthly_revenue = array_fill(1, 12, 0);
$line_chart_query = "SELECT MONTH(created_at) as month, SUM(total_amount) as total 
                     FROM orders 
                     WHERE status = 'Selesai' AND YEAR(created_at) = YEAR(CURDATE()) 
                     GROUP BY MONTH(created_at)";
$line_chart_res = mysqli_query($conn, $line_chart_query);
if ($line_chart_res) {
    while ($row = mysqli_fetch_assoc($line_chart_res)) {
        $monthly_revenue[(int)$row['month']] = (float)$row['total'];
    }
}
$line_chart_data = array_values($monthly_revenue);

// Donut Chart Data: Top selling categories
$category_labels = [];
$category_totals = [];
$donut_query = "SELECT c.name as category_name, SUM(oi.subtotal) as total_sales 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                JOIN categories c ON p.category_id = c.id 
                GROUP BY c.id 
                ORDER BY total_sales DESC";
$donut_res = mysqli_query($conn, $donut_query);
if ($donut_res) {
    while ($row = mysqli_fetch_assoc($donut_res)) {
        $category_labels[] = $row['category_name'];
        $category_totals[] = (float)$row['total_sales'];
    }
}

// Payment Statuses Counts
$p_belum = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM payments WHERE payment_status = 'Belum Dibayar'"))[0];
$p_verif = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM payments WHERE payment_status = 'Menunggu Verifikasi'"))[0];
$p_sudah = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM payments WHERE payment_status = 'Sudah Dibayar' OR payment_status = 'Success'"))[0];
$p_ditolak = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM payments WHERE payment_status = 'Ditolak'"))[0];

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    /* Specific Dashboard Styles */
    .welcome-header {
        background-color: #ffffff;
        padding: 25px 30px;
        border-radius: 15px;
        border-left: 5px solid var(--accent-color);
        box-shadow: 0 4px 20px rgba(0,0,0,0.02);
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .welcome-text h2 {
        font-size: 24px;
        font-weight: 800;
        color: var(--primary-color);
        margin: 0 0 5px 0;
    }

    .welcome-text p {
        color: var(--text-muted);
        margin: 0;
        font-size: 14px;
        font-weight: 500;
    }

    .live-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background-color: #e8f5e9;
        color: var(--success-color);
        padding: 6px 14px;
        border-radius: 20px;
        font-weight: 700;
        font-size: 13px;
    }

    .live-dot {
        width: 8px;
        height: 8px;
        background-color: var(--success-color);
        border-radius: 50%;
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0% { transform: scale(0.9); opacity: 0.7; }
        50% { transform: scale(1.2); opacity: 1; }
        100% { transform: scale(0.9); opacity: 0.7; }
    }

    /* Stat Cards Grid */
    .stat-cards-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        margin-bottom: 30px;
    }

    .stat-card-custom {
        background-color: #ffffff;
        border-radius: 15px;
        padding: 22px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.02);
        border: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.3s ease;
    }

    .stat-card-custom:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(123, 31, 162, 0.08);
        border-color: rgba(123, 31, 162, 0.2);
    }

    .stat-card-icon-box {
        width: 55px;
        height: 55px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }

    .stat-card-info {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .stat-card-number {
        font-size: 22px;
        font-weight: 800;
        color: var(--text-dark);
        line-height: 1.2;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .stat-card-title {
        font-size: 13px;
        color: var(--text-muted);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Status card styling */
    .sc-purple { background-color: #f3e5f5; color: #7b1fa2; }
    .sc-blue { background-color: #e3f2fd; color: #1976d2; }
    .sc-green { background-color: #e8f5e9; color: #388e3c; }
    .sc-orange { background-color: #fff3e0; color: #f57c00; }
    .sc-red { background-color: #ffebee; color: #c62828; }

    /* Orders status mini grid */
    .status-cards-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    .status-card {
        background-color: #ffffff;
        border-radius: 12px;
        padding: 15px 20px;
        border: 1px solid var(--border-color);
        box-shadow: 0 4px 10px rgba(0,0,0,0.01);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
    }

    .status-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(0,0,0,0.03);
    }

    .status-card-details h4 {
        margin: 0 0 4px 0;
        font-size: 18px;
        font-weight: 800;
        color: var(--text-dark);
    }

    .status-card-details p {
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
    }

    .status-card-indicator {
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }

    .ind-pending { background-color: var(--warning-color); }
    .ind-processing { background-color: var(--info-color); }
    .ind-shipped { background-color: #3f51b5; }
    .ind-completed { background-color: var(--success-color); }

    /* Layout Grids */
    .dashboard-layout-row {
        display: flex;
        gap: 25px;
        margin-bottom: 30px;
    }

    .dl-col-8 {
        flex: 2;
        min-width: 0;
    }

    .dl-col-4 {
        flex: 1;
        min-width: 0;
    }

    /* Charts styles */
    .chart-container-box {
        position: relative;
        height: 280px;
        width: 100%;
    }

    /* Activity timeline styling */
    .timeline-widget {
        list-style: none;
        padding: 0;
        margin: 0;
        position: relative;
    }

    .timeline-widget::before {
        content: "";
        position: absolute;
        top: 0;
        bottom: 0;
        left: 20px;
        width: 2px;
        background-color: var(--border-color);
    }

    .timeline-item {
        position: relative;
        padding-left: 45px;
        margin-bottom: 22px;
    }

    .timeline-item:last-child {
        margin-bottom: 0;
    }

    .timeline-icon {
        position: absolute;
        left: 10px;
        top: 3px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background-color: #ffffff;
        border: 2px solid var(--accent-color);
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        color: var(--accent-color);
    }

    .timeline-icon.payment { border-color: var(--success-color); color: var(--success-color); }
    .timeline-icon.message { border-color: var(--info-color); color: var(--info-color); }
    .timeline-icon.stock { border-color: var(--danger-color); color: var(--danger-color); }

    .timeline-content {
        background-color: #f8fafc;
        padding: 12px 15px;
        border-radius: 10px;
        border: 1px solid var(--border-color);
    }

    .timeline-title {
        font-size: 13px;
        color: var(--text-dark);
        margin: 0 0 5px 0;
        font-weight: 500;
        line-height: 1.4;
    }

    .timeline-time {
        font-size: 11px;
        color: var(--text-muted);
        font-weight: 600;
    }

    /* Best seller list */
    .best-seller-item {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 18px;
        padding-bottom: 15px;
        border-bottom: 1px solid #f1f5f9;
    }

    .best-seller-item:last-child {
        margin-bottom: 0;
        padding-bottom: 0;
        border-bottom: none;
    }

    .best-seller-img {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        object-fit: cover;
        background-color: #f8fafc;
        border: 1px solid var(--border-color);
        flex-shrink: 0;
    }

    .best-seller-info {
        flex: 1;
        min-width: 0;
    }

    .best-seller-name {
        font-size: 14px;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0 0 4px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .best-seller-meta {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 600;
        display: flex;
        justify-content: space-between;
    }

    .progress-bar-custom {
        height: 6px;
        background-color: #f1f5f9;
        border-radius: 10px;
        overflow: hidden;
        margin-top: 8px;
    }

    .progress-bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #7b1fa2, #4A148C);
        border-radius: 10px;
    }

    /* Stock widget */
    .stock-widget-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 15px;
        background-color: #fdf2f2;
        border: 1px solid #fde8e8;
        border-radius: 10px;
        margin-bottom: 10px;
    }

    .stock-widget-item.warning {
        background-color: #fffaf0;
        border-color: #feebc8;
    }

    .stock-widget-item:last-child {
        margin-bottom: 0;
    }

    .stock-p-name {
        font-size: 13px;
        font-weight: 700;
        color: var(--text-dark);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 180px;
    }

    .stock-badge-critical {
        background-color: var(--danger-color);
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 6px;
    }

    .stock-badge-warning {
        background-color: var(--warning-color);
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 6px;
    }

    /* Quick Actions */
    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    .btn-quick-action {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 15px 10px;
        border: 1.5px solid var(--border-color);
        border-radius: 12px;
        background-color: #ffffff;
        color: var(--text-dark);
        font-weight: 700;
        font-size: 12px;
        text-decoration: none !important;
        transition: all 0.3s ease;
    }

    .btn-quick-action i {
        font-size: 20px;
        color: var(--accent-color);
        transition: transform 0.3s ease;
    }

    .btn-quick-action:hover {
        border-color: var(--accent-color);
        background-color: #faf5ff;
        color: var(--accent-color);
    }

    .btn-quick-action:hover i {
        transform: translateY(-2px);
    }

    /* Payments Widget */
    .payment-summary-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .payment-summary-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 15px;
        border-radius: 10px;
        background-color: #f8fafc;
        border: 1px solid var(--border-color);
    }

    .payment-summary-label {
        font-weight: 700;
        font-size: 13px;
        color: var(--text-dark);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .payment-summary-label i {
        width: 16px;
    }

    .payment-summary-value {
        font-size: 14px;
        font-weight: 800;
    }

    .payment-label-sudah { color: var(--success-color); }
    .payment-label-belum { color: var(--warning-color); }
    .payment-label-gagal { color: var(--danger-color); }

    /* Tables */
    .table-responsive-custom {
        overflow-x: auto;
    }

    .table-custom-db {
        width: 100%;
        border-collapse: collapse;
    }

    .table-custom-db th {
        background-color: #f8fafc;
        color: var(--text-muted);
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        padding: 12px 15px;
        border-bottom: 2px solid var(--border-color);
        text-align: left;
    }

    .table-custom-db td {
        padding: 14px 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 13.5px;
        color: var(--text-dark);
        font-weight: 500;
    }

    .table-custom-db tr:last-child td {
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

    @media (max-width: 1199px) {
        .stat-cards-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .status-cards-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .dashboard-layout-row {
            flex-direction: column;
        }
    }

    @media (max-width: 575px) {
        .stat-cards-grid {
            grid-template-columns: 1fr;
        }
        .status-cards-grid {
            grid-template-columns: 1fr;
        }
        .quick-actions-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<!-- Welcome Section -->
<div class="welcome-header">
    <div class="welcome-text">
        <h2>Dashboard Admin</h2>
        <p>Monitor aktivitas toko <?php echo $shop_name; ?> secara real-time.</p>
    </div>
    <div class="live-status-badge">
        <span class="live-dot"></span>
        <span>LIVE</span>
        <span style="color: var(--text-muted); font-weight: 500; font-size:11px; margin-left: 5px;" id="lastUpdatedText">Data diperbarui otomatis setiap 30 detik.</span>
    </div>
</div>

<!-- Primary Stats Grid -->
<div class="stat-cards-grid">
    <div class="stat-card-custom">
        <div class="stat-card-icon-box sc-purple">
            <i class="fa fa-cubes" aria-hidden="true"></i>
        </div>
        <div class="stat-card-info">
            <span class="stat-card-number" id="valTotalProducts"><?php echo number_format($total_products, 0, ',', '.'); ?></span>
            <span class="stat-card-title">Total Produk</span>
        </div>
    </div>
    
    <div class="stat-card-custom">
        <div class="stat-card-icon-box sc-blue">
            <i class="fa fa-shopping-bag" aria-hidden="true"></i>
        </div>
        <div class="stat-card-info">
            <span class="stat-card-number" id="valTotalOrdersToday"><?php echo number_format($total_orders_today, 0, ',', '.'); ?></span>
            <span class="stat-card-title">Pesanan Hari Ini</span>
        </div>
    </div>
    
    <div class="stat-card-custom">
        <div class="stat-card-icon-box sc-green">
            <i class="fa fa-users" aria-hidden="true"></i>
        </div>
        <div class="stat-card-info">
            <span class="stat-card-number" id="valTotalCustomers"><?php echo number_format($total_customers, 0, ',', '.'); ?></span>
            <span class="stat-card-title">Total Pelanggan</span>
        </div>
    </div>
    
    <div class="stat-card-custom">
        <div class="stat-card-icon-box sc-orange">
            <i class="fa fa-money" aria-hidden="true"></i>
        </div>
        <div class="stat-card-info">
            <span class="stat-card-number" id="valTotalRevenueMonth">Rp <?php echo number_format($total_revenue_month, 0, ',', '.'); ?></span>
            <span class="stat-card-title">Pendapatan Bulan Ini</span>
        </div>
    </div>
</div>

<!-- Orders Status Sub-grid -->
<div class="status-cards-grid">
    <div class="status-card">
        <div class="status-card-details">
            <h4 id="valPendingOrders"><?php echo $pending_orders; ?></h4>
            <p>Pending</p>
        </div>
        <span class="status-card-indicator ind-pending"></span>
    </div>
    
    <div class="status-card">
        <div class="status-card-details">
            <h4 id="valProcessingOrders"><?php echo $processing_orders; ?></h4>
            <p>Diproses</p>
        </div>
        <span class="status-card-indicator ind-processing"></span>
    </div>
    
    <div class="status-card">
        <div class="status-card-details">
            <h4 id="valShippedOrders"><?php echo $shipped_orders; ?></h4>
            <p>Dikirim</p>
        </div>
        <span class="status-card-indicator ind-shipped"></span>
    </div>
    
    <div class="status-card">
        <div class="status-card-details">
            <h4 id="valCompletedOrders"><?php echo $completed_orders; ?></h4>
            <p>Selesai</p>
        </div>
        <span class="status-card-indicator ind-completed"></span>
    </div>
</div>

<!-- Layout Row 1: Charts -->
<div class="dashboard-layout-row">
    <!-- Line Chart (Sales) -->
    <div class="dl-col-8">
        <div class="panel-custom">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-line-chart" aria-hidden="true"></i> Grafik Penjualan Real-Time (Pendapatan Bulanan)</h3>
                <span class="text-muted" style="font-size:11px; font-weight:700;">Hanya status "Selesai"</span>
            </div>
            <div class="panel-custom-body">
                <div class="chart-container-box">
                    <canvas id="salesLineChart"></canvas>
                </div>
                <div style="margin-top: 15px; display: flex; justify-content: space-between; font-size:12px; color: var(--text-muted); font-weight: 600;">
                    <span>Total Pendapatan Tahun Ini: <strong style="color: var(--text-dark);" id="totalAnnualSales">Calculating...</strong></span>
                    <span>Update Terakhir: <strong style="color: var(--text-dark);" id="lastUpdatedSalesTime"><?php echo date('H:i:s'); ?> WIB</strong></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Donut Chart (Categories) -->
    <div class="dl-col-4">
        <div class="panel-custom">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-pie-chart" aria-hidden="true"></i> Kategori Terlaris</h3>
            </div>
            <div class="panel-custom-body">
                <div class="chart-container-box" style="height:280px;">
                    <canvas id="categoryDonutChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Layout Row 2: Tables & Side Panels -->
<div class="dashboard-layout-row">
    <!-- Latest Orders Table -->
    <div class="dl-col-8">
        <div class="panel-custom" style="height: 100%; margin-bottom: 0;">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-shopping-basket" aria-hidden="true"></i> Pesanan Terbaru</h3>
                <a href="orders.php" class="btn btn-default btn-xs" style="border-color: var(--accent-color); color: var(--accent-color); font-weight:700;">Lihat Semua</a>
            </div>
            <div class="panel-custom-body" style="padding: 10px 0;">
                <div class="table-responsive-custom">
                    <table class="table-custom-db">
                        <thead>
                            <tr>
                                <th>Kode Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th style="text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="latestOrdersTableBody">
                            <?php
                            $lat_orders_query = "SELECT id, order_code, customer_name, total_amount, status, created_at FROM orders ORDER BY id DESC LIMIT 5";
                            $lat_orders_res = mysqli_query($conn, $lat_orders_query);
                            if ($lat_orders_res && mysqli_num_rows($lat_orders_res) > 0) {
                                while ($ro = mysqli_fetch_assoc($lat_orders_res)) {
                                    $status_class = htmlspecialchars(strtolower($ro['status'] ?? ''), ENT_QUOTES, 'UTF-8');
                                    $status_text = htmlspecialchars($ro['status'] ?? '', ENT_QUOTES, 'UTF-8');
                                    $code_text = htmlspecialchars($ro['order_code'] ?? '', ENT_QUOTES, 'UTF-8');
                                    $cust_text = htmlspecialchars($ro['customer_name'] ?? '', ENT_QUOTES, 'UTF-8');
                                    $ro_id = (int)$ro['id'];
                                    $total_f = 'Rp ' . number_format((float)$ro['total_amount'], 0, ',', '.');
                                    $date_f = date('d M Y H:i', strtotime($ro['created_at']));
                                    echo "
                                    <tr>
                                        <td><strong style='color: var(--accent-color);'>#{$code_text}</strong></td>
                                        <td>{$cust_text}</td>
                                        <td>{$date_f}</td>
                                        <td><strong style='font-weight: 700;'>{$total_f}</strong></td>
                                        <td><span class='badge-status badge-{$status_class}'>{$status_text}</span></td>
                                        <td style='text-align: center;'><a href='order-detail.php?id={$ro_id}' class='btn btn-xs btn-gradient-primary'><i class='fa fa-eye'></i> Detail</a></td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6' style='text-align:center;'>Belum ada pesanan masuk.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Side Panel (Quick Action & Stocks) -->
    <div class="dl-col-4">
        <!-- Quick Actions Panel -->
        <div class="panel-custom" style="margin-bottom: 25px;">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-bolt" aria-hidden="true"></i> Quick Action</h3>
            </div>
            <div class="panel-custom-body" style="padding: 20px;">
                <div class="quick-actions-grid">
                    <a href="product-add.php" class="btn-quick-action">
                        <i class="fa fa-plus-circle" aria-hidden="true"></i>
                        <span>+ Produk</span>
                    </a>
                    <a href="category-add.php" class="btn-quick-action">
                        <i class="fa fa-folder-open" aria-hidden="true"></i>
                        <span>+ Kategori</span>
                    </a>
                    <a href="orders.php" class="btn-quick-action">
                        <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                        <span>Pesanan</span>
                    </a>
                    <a href="reports.php" class="btn-quick-action">
                        <i class="fa fa-print" aria-hidden="true"></i>
                        <span>Laporan</span>
                    </a>
                    <a href="banners.php" class="btn-quick-action">
                        <i class="fa fa-picture-o" aria-hidden="true"></i>
                        <span>Banner</span>
                    </a>
                    <a href="settings.php" class="btn-quick-action">
                        <i class="fa fa-cogs" aria-hidden="true"></i>
                        <span>Set Toko</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Layout Row 3: Best Seller, Low Stock, Activity, Payments -->
<div class="dashboard-layout-row">
    <!-- Best Seller & Low Stock -->
    <div class="dl-col-8">
        <div style="display:flex; gap:25px; height:100%;">
            <!-- Best Seller -->
            <div class="panel-custom" style="flex:1; margin-bottom: 0;">
                <div class="panel-custom-header">
                    <h3 class="panel-custom-title"><i class="fa fa-star" aria-hidden="true"></i> Produk Terlaris</h3>
                </div>
                <div class="panel-custom-body">
                    <div id="bestSellersWrapper">
                        <?php
                        $best_query = "SELECT p.name, p.image, p.stock, SUM(oi.quantity) as sold_qty, SUM(oi.subtotal) as total_sales
                                       FROM order_items oi
                                       JOIN products p ON oi.product_id = p.id
                                       GROUP BY p.id
                                       ORDER BY sold_qty DESC
                                       LIMIT 3";
                        $best_res = mysqli_query($conn, $best_query);
                        if ($best_res && mysqli_num_rows($best_res) > 0) {
                            // Find max sold quantity for progress bar proportion
                            $max_sold = 1;
                            $best_arr = [];
                            while ($r = mysqli_fetch_assoc($best_res)) {
                                $best_arr[] = $r;
                            }
                            if (!empty($best_arr)) {
                                $max_sold = (int)$best_arr[0]['sold_qty'];
                            }
                            
                            foreach ($best_arr as $item) {
                                $progress = ($max_sold > 0) ? round(($item['sold_qty'] / $max_sold) * 100) : 0;
                                $sales_f = 'Rp ' . number_format((float)$item['total_sales'], 0, ',', '.');
                                $item_img = htmlspecialchars($item['image'] ?? '', ENT_QUOTES, 'UTF-8');
                                $item_name = htmlspecialchars($item['name'] ?? '', ENT_QUOTES, 'UTF-8');
                                $sold_qty = (int)$item['sold_qty'];
                                $item_stock = (int)$item['stock'];
                                echo "
                                <div class='best-seller-item'>
                                    <img src='../{$item_img}' alt='{$item_name}' class='best-seller-img' onerror=\"this.src='../images/no-image.png'\">
                                    <div class='best-seller-info'>
                                        <h5 class='best-seller-name'>{$item_name}</h5>
                                        <div class='best-seller-meta'>
                                            <span>Terjual: <strong>{$sold_qty} pcs</strong></span>
                                            <span style='color: var(--accent-color);'>{$sales_f}</span>
                                        </div>
                                        <div class='progress-bar-custom'>
                                            <div class='progress-bar-fill' style='width: {$progress}%;'></div>
                                        </div>
                                        <span style='font-size:10.5px; color: var(--text-muted); font-weight:600; margin-top:4px; display:inline-block;'>Stok tersisa: {$item_stock} pcs</span>
                                    </div>
                                </div>";
                            }
                        } else {
                            echo "<p class='text-muted' style='text-align:center; padding: 20px 0;'>Belum ada data penjualan.</p>";
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <!-- Low Stock -->
            <div class="panel-custom" style="flex:1; margin-bottom: 0;">
                <div class="panel-custom-header">
                    <h3 class="panel-custom-title"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Stok Hampir Habis</h3>
                </div>
                <div class="panel-custom-body">
                    <div id="lowStockWrapper">
                        <?php
                        $low_stock_q = "SELECT name, stock FROM products WHERE stock <= 10 ORDER BY stock ASC LIMIT 4";
                        $low_stock_res = mysqli_query($conn, $low_stock_q);
                        if ($low_stock_res && mysqli_num_rows($low_stock_res) > 0) {
                            while ($rl = mysqli_fetch_assoc($low_stock_res)) {
                                $is_critical = ($rl['stock'] <= 5);
                                $badge_class = $is_critical ? 'stock-badge-critical' : 'stock-badge-warning';
                                $status_lbl = $is_critical ? 'Kritis' : 'Waspada';
                                $item_class = $is_critical ? '' : 'warning';
                                $rl_name = htmlspecialchars($rl['name'] ?? '', ENT_QUOTES, 'UTF-8');
                                $rl_stock = (int)$rl['stock'];
                                echo "
                                <div class='stock-widget-item {$item_class}'>
                                    <span class='stock-p-name'>{$rl_name}</span>
                                    <div style='display:flex; align-items:center; gap:8px;'>
                                        <span style='font-size:12px; font-weight:700; color: var(--text-dark);'>{$rl_stock} pcs</span>
                                        <span class='{$badge_class}'>{$status_lbl}</span>
                                    </div>
                                </div>";
                            }
                        } else {
                            echo "<div style='text-align:center; padding: 30px 0; color: var(--success-color); font-weight:700;'>
                                    <i class='fa fa-check-circle' style='font-size:32px; margin-bottom:10px;'></i>
                                    <p style='margin:0;'>Semua stok produk aman!</p>
                                  </div>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Timeline Activities & Payment Status -->
    <div class="dl-col-4">
        <!-- Payments summary card -->
        <div class="panel-custom" style="margin-bottom:25px;">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-credit-card" aria-hidden="true"></i> Status Pembayaran</h3>
            </div>
            <div class="panel-custom-body">
                <ul class="payment-summary-list">
                    <li class="payment-summary-item">
                        <span class="payment-summary-label payment-label-sudah"><i class="fa fa-check-circle" aria-hidden="true"></i> Sudah Dibayar</span>
                        <span class="payment-summary-value payment-label-sudah" id="valPaySudah"><?php echo $p_sudah; ?> Transaksi</span>
                    </li>
                    <li class="payment-summary-item">
                        <span class="payment-summary-label" style="color:var(--accent-color); font-weight:700;"><i class="fa fa-clock-o" aria-hidden="true"></i> Menunggu Verifikasi</span>
                        <span class="payment-summary-value" style="color:var(--accent-color); font-weight:700;" id="valPayVerif"><?php echo $p_verif; ?> Transaksi</span>
                    </li>
                    <li class="payment-summary-item">
                        <span class="payment-summary-label payment-label-belum"><i class="fa fa-exclamation-circle" aria-hidden="true"></i> Belum Dibayar</span>
                        <span class="payment-summary-value payment-label-belum" id="valPayBelum"><?php echo $p_belum; ?> Transaksi</span>
                    </li>
                    <li class="payment-summary-item">
                        <span class="payment-summary-label payment-label-gagal"><i class="fa fa-times-circle" aria-hidden="true"></i> Ditolak</span>
                        <span class="payment-summary-value payment-label-gagal" id="valPayDitolak"><?php echo $p_ditolak; ?> Transaksi</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Activity Timeline -->
        <div class="panel-custom" style="margin-bottom: 0;">
            <div class="panel-custom-header">
                <h3 class="panel-custom-title"><i class="fa fa-history" aria-hidden="true"></i> Aktivitas Hari Ini</h3>
            </div>
            <div class="panel-custom-body" style="max-height: 380px; overflow-y: auto;">
                <ul class="timeline-widget" id="activitiesTimelineList">
                    <!-- Loaded via JavaScript or Server Side initially -->
                    <?php
                    // Initial activities list
                    $act_list = [];
                    // Orders today
                    $res_ord = mysqli_query($conn, "SELECT order_code, customer_name, DATE_FORMAT(created_at, '%H:%i') as o_time FROM orders WHERE DATE(created_at) = CURDATE() ORDER BY created_at DESC LIMIT 5");
                    if ($res_ord) {
                        while ($row = mysqli_fetch_assoc($res_ord)) {
                            $oc = htmlspecialchars($row['order_code'] ?? '', ENT_QUOTES, 'UTF-8');
                            $cn = htmlspecialchars($row['customer_name'] ?? '', ENT_QUOTES, 'UTF-8');
                            $act_list[] = [
                                'type' => 'order',
                                'title' => "Pesanan baru <strong>#{$oc}</strong> oleh {$cn}",
                                'time' => $row['o_time'] . ' WIB',
                                'ts' => $row['o_time']
                            ];
                        }
                    }
                    // Payments today
                    $res_pay = mysqli_query($conn, "SELECT o.order_code, p.payment_amount, DATE_FORMAT(p.payment_date, '%H:%i') as p_time FROM payments p JOIN orders o ON p.order_id = o.id WHERE DATE(p.payment_date) = CURDATE() AND p.payment_status = 'Sudah Dibayar' ORDER BY p.payment_date DESC LIMIT 5");
                    if ($res_pay) {
                        while ($row = mysqli_fetch_assoc($res_pay)) {
                            $amt = 'Rp ' . number_format((float)$row['payment_amount'], 0, ',', '.');
                            $oc = htmlspecialchars($row['order_code'] ?? '', ENT_QUOTES, 'UTF-8');
                            $act_list[] = [
                                'type' => 'payment',
                                'title' => "Pembayaran QRIS masuk <strong>#{$oc}</strong> sebesar {$amt}",
                                'time' => $row['p_time'] . ' WIB',
                                'ts' => $row['p_time']
                            ];
                        }
                    }
                    
                    // Sort by timestamp desc
                    usort($act_list, function($a, $b) {
                        return strcmp($b['ts'], $a['ts']);
                    });
                    
                    $act_list = array_slice($act_list, 0, 4);
                    
                    if (!empty($act_list)) {
                        foreach ($act_list as $act) {
                            $icon_class = 'fa-shopping-cart';
                            $color_class = '';
                            if ($act['type'] == 'payment') {
                                $icon_class = 'fa-check';
                                $color_class = 'payment';
                            }
                            echo "
                            <li class='timeline-item'>
                                <span class='timeline-icon {$color_class}'><i class='fa {$icon_class}' aria-hidden='true'></i></span>
                                <div class='timeline-content'>
                                    <p class='timeline-title'>{$act['title']}</p>
                                    <span class='timeline-time'>{$act['time']}</span>
                                </div>
                            </li>";
                        }
                    } else {
                        echo "<li style='list-style:none; text-align:center; color: var(--text-muted); font-size:12px; padding:20px 0;'>Belum ada aktivitas hari ini.</li>";
                    }
                    ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- AJAX and Charts Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- 1. CHARTS INITIALIZATION ---
        
        // Line Chart (Monthly Sales)
        const lineCtx = document.getElementById('salesLineChart');
        let salesLineChart = null;
        
        if (lineCtx) {
            const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const initialSalesData = <?php echo json_encode($line_chart_data); ?>;
            
            // Calculate sum for label display
            const sumSales = initialSalesData.reduce((a, b) => a + b, 0);
            document.getElementById('totalAnnualSales').innerText = 'Rp ' + concatNumberFormat(sumSales);
            
            salesLineChart = new Chart(lineCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Pendapatan (Rp)',
                        data: initialSalesData,
                        borderColor: '#7b1fa2',
                        backgroundColor: 'rgba(123, 31, 162, 0.05)',
                        borderWidth: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#7b1fa2',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: {
                                font: { family: 'Outfit' },
                                callback: function(value) {
                                    if (value >= 1000000) return (value / 1000000) + ' jt';
                                    if (value >= 1000) return (value / 1000) + ' rb';
                                    return value;
                                }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: 'Outfit' } }
                        }
                    }
                }
            });
        }
        
        // Donut Chart (Categories)
        const donutCtx = document.getElementById('categoryDonutChart');
        let categoryDonutChart = null;
        
        if (donutCtx) {
            const catLabels = <?php echo json_encode($category_labels); ?>;
            const catTotals = <?php echo json_encode($category_totals); ?>;
            
            // Fallback if no categories sold yet
            const finalLabels = catLabels.length > 0 ? catLabels : ['Belum Ada Penjualan'];
            const finalTotals = catTotals.length > 0 ? catTotals : [1];
            const finalColors = catLabels.length > 0 ? ['#7b1fa2', '#1976d2', '#388e3c', '#ef6c00', '#c62828'] : ['#e2e8f0'];
            
            categoryDonutChart = new Chart(donutCtx, {
                type: 'doughnut',
                data: {
                    labels: finalLabels,
                    datasets: [{
                        data: finalTotals,
                        backgroundColor: finalColors,
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: { family: 'Outfit', size: 12, weight: '600' },
                                boxWidth: 12,
                                padding: 15
                            }
                        }
                    },
                    cutout: '65%'
                }
            });
        }
        
        function concatNumberFormat(number) {
            return new Intl.NumberFormat('id-ID').format(number);
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, function(m) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
            });
        }

        // --- 2. AJAX AUTO-REFRESH (Every 30 seconds) ---
        function refreshDashboardStats() {
            fetch('ajax/dashboard-stats.php')
                .then(response => {
                    if (!response.ok) throw new Error('Network response not ok');
                    return response.json();
                })
                .then(data => {
                    // Update main cards
                    document.getElementById('valTotalProducts').innerText = concatNumberFormat(data.total_products);
                    document.getElementById('valTotalOrdersToday').innerText = concatNumberFormat(data.total_orders_today);
                    document.getElementById('valTotalCustomers').innerText = concatNumberFormat(data.total_customers);
                    document.getElementById('valTotalRevenueMonth').innerText = data.total_revenue_month_formatted;
                    
                    // Update status counts
                    document.getElementById('valPendingOrders').innerText = data.pending_orders;
                    document.getElementById('valProcessingOrders').innerText = data.processing_orders;
                    document.getElementById('valShippedOrders').innerText = data.shipped_orders;
                    document.getElementById('valCompletedOrders').innerText = data.completed_orders;
                    
                    // Update payment statuses counts accurately
                    if (typeof data.pay_sudah !== 'undefined') {
                        document.getElementById('valPaySudah').innerText = `${data.pay_sudah} Transaksi`;
                        document.getElementById('valPayVerif').innerText = `${data.pay_verif} Transaksi`;
                        document.getElementById('valPayBelum').innerText = `${data.pay_belum} Transaksi`;
                        document.getElementById('valPayDitolak').innerText = `${data.pay_ditolak} Transaksi`;
                    }
                    
                    // Update last updated labels
                    const now = new Date();
                    const timeString = String(now.getHours()).padStart(2, '0') + ':' + 
                                     String(now.getMinutes()).padStart(2, '0') + ':' + 
                                     String(now.getSeconds()).padStart(2, '0');
                    document.getElementById('lastUpdatedSalesTime').innerText = `${timeString} WIB`;
                    document.getElementById('lastUpdatedText').innerText = `Data diperbarui otomatis pada ${timeString} WIB.`;

                    // Update Latest Orders Table
                    const tableBody = document.getElementById('latestOrdersTableBody');
                    if (tableBody && data.latest_orders.length > 0) {
                        let html = '';
                        data.latest_orders.forEach(ro => {
                            const statusClass = escapeHtml((ro.status || '').toLowerCase());
                            html += `
                            <tr>
                                <td><strong style='color: var(--accent-color);'>#${escapeHtml(ro.order_code)}</strong></td>
                                <td>${escapeHtml(ro.customer_name)}</td>
                                <td>${escapeHtml(ro.time_formatted)}</td>
                                <td><strong style='font-weight: 700;'>${escapeHtml(ro.total_formatted)}</strong></td>
                                <td><span class='badge-status badge-${statusClass}'>${escapeHtml(ro.status)}</span></td>
                                <td style='text-align: center;'><a href='order-detail.php?id=${parseInt(ro.id, 10)}' class='btn btn-xs btn-gradient-primary'><i class='fa fa-eye'></i> Detail</a></td>
                            </tr>`;
                        });
                        tableBody.innerHTML = html;
                    }

                    // Update Timeline
                    const timelineList = document.getElementById('activitiesTimelineList');
                    if (timelineList && data.today_activities.length > 0) {
                        let html = '';
                        data.today_activities.forEach(act => {
                            let icon = 'fa-shopping-cart';
                            let colorClass = '';
                            if (act.type === 'payment') {
                                icon = 'fa-check';
                                colorClass = 'payment';
                            } else if (act.type === 'message') {
                                icon = 'fa-envelope';
                                colorClass = 'message';
                            } else if (act.type === 'stock') {
                                icon = 'fa-exclamation-triangle';
                                colorClass = 'stock';
                            }
                            html += `
                            <li class='timeline-item'>
                                <span class='timeline-icon ${colorClass}'><i class='fa ${icon}' aria-hidden='true'></i></span>
                                <div class='timeline-content'>
                                    <p class='timeline-title'>${act.title}</p>
                                    <span class='timeline-time'>${act.time}</span>
                                </div>
                            </li>`;
                        });
                        timelineList.innerHTML = html;
                    }
                })
                .catch(err => {
                    console.error('Failed to fetch dashboard stats:', err);
                });
        }

        // Run fetch every 30 seconds
        setInterval(refreshDashboardStats, 30000);
    });
</script>

<?php require_once 'includes/footer.php'; ?>

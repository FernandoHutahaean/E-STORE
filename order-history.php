<?php
// order-history.php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/helpers.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=order-history.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user profile info
$u_stmt = $conn->prepare("SELECT name, email, phone, address, created_at FROM users WHERE id = ?");
$u_stmt->bind_param("i", $user_id);
$u_stmt->execute();
$user_profile = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

if (!$user_profile) {
    $user_profile = [
        'name' => '',
        'email' => '',
        'phone' => '',
        'address' => '',
        'created_at' => date('Y-m-d H:i:s')
    ];
}

// Fetch orders list
$orders_query = "SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC";
$o_stmt = $conn->prepare($orders_query);
$o_stmt->bind_param("i", $user_id);
$o_stmt->execute();
$o_result = $o_stmt->get_result();

$orders = [];

if ($o_result) {
    while ($row = $o_result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$o_stmt->close();

require_once 'header.php';
?>

<section class="profile-area section-padding" style="padding-top: 55px;">
    <div class="container">
        <div class="row">

            <div class="col-md-12">
                <div class="headline" style="margin-bottom: 30px;">
                    <h2>Profil & Riwayat Pesanan</h2>
                </div>
            </div>

            <!-- Sidebar: Account Profile -->
            <div class="col-md-4 col-sm-12 col-xs-12">
                <div style="background: #fdfdfd; border: 1px solid #eee; padding: 30px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 30px;">
                    
                    <div class="text-center" style="margin-bottom: 20px;">
                        <img 
                            src="images/account.png" 
                            alt="Avatar" 
                            style="width: 80px; height: 80px; border-radius: 50%; padding: 5px; border: 2px solid #7b1fa2; background: #fff;"
                        >

                        <h4 style="font-family: 'Bitter', serif; font-weight: 700; margin-top: 15px;">
                            <?php echo e($user_profile['name'] ?? ''); ?>
                        </h4>

                        <span style="font-size: 13px; color: #888;">
                            Member sejak: <?php echo !empty($user_profile['created_at']) ? date("d M Y", strtotime($user_profile['created_at'])) : '-'; ?>
                        </span>
                    </div>

                    <div style="border-top: 1px solid #eee; padding-top: 20px; font-size: 14px; line-height: 25px;">
                        <p>
                            <strong>
                                <i class="fa fa-envelope-o" style="width: 20px; color: #7b1fa2;"></i> Email:
                            </strong>
                            <br>
                            <?php echo htmlspecialchars($user_profile['email']); ?>
                        </p>

                        <p>
                            <strong>
                                <i class="fa fa-phone" style="width: 20px; color: #7b1fa2;"></i> Telepon:
                            </strong>
                            <br>
                            <?php echo htmlspecialchars($user_profile['phone']); ?>
                        </p>

                        <p>
                            <strong>
                                <i class="fa fa-map-marker" style="width: 20px; color: #7b1fa2;"></i> Alamat Utama:
                            </strong>
                            <br>
                            <?php echo nl2br(htmlspecialchars($user_profile['address'])); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Main Content: Order History -->
            <div class="col-md-8 col-sm-12 col-xs-12">
                <div style="background: #fff; border: 1px solid #eee; padding: 30px; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    
                    <h3 style="font-family: 'Bitter', serif; color: #4A148C; font-weight: 700; margin-top: 0; margin-bottom: 25px; border-bottom: 2px solid #7b1fa2; padding-bottom: 10px;">
                        Riwayat Pesanan Saya
                    </h3>

                    <?php if (empty($orders)): ?>
                        <div class="text-center" style="padding: 40px 0;">
                            <i class="fa fa-file-text-o" style="font-size: 50px; color: #ccc; margin-bottom: 15px;"></i>
                            
                            <p style="font-size: 16px; color: #666;">
                                Anda belum memiliki riwayat pesanan.
                            </p>

                            <a 
                                href="products.php" 
                                class="btn btn-default" 
                                style="margin-top: 10px; background: #7b1fa2; color: #fff; border: none; padding: 10px 25px; border-radius: 6px; font-weight: 700;"
                            >
                                Mulai Berbelanja
                            </a>
                        </div>
                    <?php else: ?>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" style="background: #fff; font-size: 14px;">
                                <thead>
                                    <tr style="background: #fafafa; font-weight: 700; color: #4A148C;">
                                        <th>No. Pesanan</th>
                                        <th>Tanggal</th>
                                        <th>Total Pembayaran</th>
                                        <th>Metode</th>
                                        <th style="text-align: center;">Status</th>
                                        <th style="text-align: center;">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <?php
                                        $status = $order['status'];
                                        $badge_class = 'label-warning';

                                        if ($status === 'Diproses') {
                                            $badge_class = 'label-info';
                                        } elseif ($status === 'Dikirim') {
                                            $badge_class = 'label-primary';
                                        } elseif ($status === 'Selesai') {
                                            $badge_class = 'label-success';
                                        } elseif ($status === 'Dibatalkan') {
                                            $badge_class = 'label-danger';
                                        }
                                        ?>

                                        <tr>
                                            <td style="vertical-align: middle; font-weight: 600; color: #7b1fa2;">
                                                <?php echo htmlspecialchars($order['order_number']); ?>
                                            </td>

                                            <td style="vertical-align: middle;">
                                                <?php echo !empty($order['created_at']) ? date("d M Y H:i", strtotime($order['created_at'])) : '-'; ?>
                                            </td>

                                            <td style="vertical-align: middle; font-weight: 700; color: #333;">
                                                <?php echo formatRupiah($order['total_amount']); ?>
                                            </td>

                                            <td style="vertical-align: middle; font-size: 12px;">
                                                <?php echo e($order['payment_method'] ?? '-'); ?>
                                            </td>

                                            <td style="vertical-align: middle; text-align: center;">
                                                <span class="label <?php echo $badge_class; ?>" style="font-size: 11px; padding: 5px 8px; font-weight: 600;">
                                                    <?php echo e($status ?? 'Pending'); ?>
                                                </span>
                                            </td>

                                            <td style="vertical-align: middle; text-align: center;">
                                                <a 
                                                    href="order-detail.php?id=<?php echo intval($order['id']); ?>" 
                                                    class="btn btn-default btn-xs" 
                                                    style="padding: 5px 12px; border-radius: 4px; border: 1px solid #7b1fa2; color: #7b1fa2; font-weight: 600;"
                                                >
                                                    Detail / Bayar
                                                </a>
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
    </div>
</section>

<?php require_once 'footer.php'; ?>
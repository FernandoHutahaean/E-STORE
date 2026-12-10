<?php
// admin/payment-verify.php
require_once 'includes/auth.php';
require_once '../config/database.php';

$payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($payment_id > 0 && ($action === 'approve' || $action === 'reject')) {
    $admin_id = $_SESSION['admin_id'] ?? 1; // Fallback to 1 if not set

    // Get order ID of this payment
    $stmt = mysqli_prepare($conn, "SELECT order_id FROM payments WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $payment_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $pay = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($pay) {
        $order_id = $pay['order_id'];
        mysqli_begin_transaction($conn);

        // Check if verified_at / verified_by columns exist
        $has_verified_cols = false;
        $vc = mysqli_query($conn, "SHOW COLUMNS FROM payments LIKE 'verified_at'");
        if ($vc && mysqli_num_rows($vc) > 0) {
            $has_verified_cols = true;
        }

        try {
            if ($action === 'approve') {
                // Update payments
                if ($has_verified_cols) {
                    $pay_stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = 'Sudah Dibayar', verified_at = NOW(), verified_by = ? WHERE id = ?");
                    mysqli_stmt_bind_param($pay_stmt, "ii", $admin_id, $payment_id);
                } else {
                    $pay_stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = 'Sudah Dibayar' WHERE id = ?");
                    mysqli_stmt_bind_param($pay_stmt, "i", $payment_id);
                }
                mysqli_stmt_execute($pay_stmt);
                mysqli_stmt_close($pay_stmt);

                // Update orders
                $order_stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'Diproses' WHERE id = ?");
                mysqli_stmt_bind_param($order_stmt, "i", $order_id);
                mysqli_stmt_execute($order_stmt);
                mysqli_stmt_close($order_stmt);

                $_SESSION['success'] = "Pembayaran berhasil diterima. Status pesanan diubah menjadi Diproses.";
            } else {
                // Update payments to Ditolak (fallback to Gagal if ENUM not yet migrated)
                try {
                    if ($has_verified_cols) {
                        $pay_stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = 'Ditolak', verified_at = NOW(), verified_by = ? WHERE id = ?");
                        mysqli_stmt_bind_param($pay_stmt, "ii", $admin_id, $payment_id);
                    } else {
                        $pay_stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = 'Ditolak' WHERE id = ?");
                        mysqli_stmt_bind_param($pay_stmt, "i", $payment_id);
                    }
                    mysqli_stmt_execute($pay_stmt);
                    mysqli_stmt_close($pay_stmt);
                } catch (mysqli_sql_exception $enum_ex) {
                    $pay_stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = 'Gagal' WHERE id = ?");
                    mysqli_stmt_bind_param($pay_stmt, "i", $payment_id);
                    mysqli_stmt_execute($pay_stmt);
                    mysqli_stmt_close($pay_stmt);
                }

                $_SESSION['success'] = "Pembayaran ditolak. Pelanggan dipersilakan mengunggah bukti ulang.";
            }

            mysqli_commit($conn);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Gagal memverifikasi pembayaran. Pastikan migrasi database sudah dijalankan.";
        }
    } else {
        $_SESSION['error'] = "Data pembayaran tidak ditemukan.";
    }
} else {
    $_SESSION['error'] = "Parameter verifikasi tidak valid.";
}

header("Location: payments.php");
exit;
?>

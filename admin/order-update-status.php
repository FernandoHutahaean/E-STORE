<?php
// admin/order-update-status.php
require_once 'includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = intval($_POST['order_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');

    // Allowed status validations
    $allowed_statuses = ['Pending', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

    if ($order_id <= 0 || !in_array($new_status, $allowed_statuses)) {
        $_SESSION['error'] = "Data status atau ID pesanan tidak valid.";
        header("Location: orders.php");
        exit;
    }

    // Get current status of the order
    $status_stmt = mysqli_prepare($conn, "SELECT status FROM orders WHERE id = ?");
    mysqli_stmt_bind_param($status_stmt, "i", $order_id);
    mysqli_stmt_execute($status_stmt);
    $result = mysqli_stmt_get_result($status_stmt);
    
    if ($result && mysqli_num_rows($result) === 1) {
        $order = mysqli_fetch_assoc($result);
        $old_status = $order['status'];

        if ($old_status !== $new_status) {
            // Begin Transaction for Stock Safety
            mysqli_begin_transaction($conn);
            try {
                // Scenario A: Order changed to Dibatalkan (Return Stock)
                if ($new_status === 'Dibatalkan') {
                    $items_stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                    mysqli_stmt_bind_param($items_stmt, "i", $order_id);
                    mysqli_stmt_execute($items_stmt);
                    $items_res = mysqli_stmt_get_result($items_stmt);
                    
                    while ($item = mysqli_fetch_assoc($items_res)) {
                        if ($item['product_id'] !== null) {
                            $up_stock = mysqli_prepare($conn, "UPDATE products SET stock = stock + ? WHERE id = ?");
                            mysqli_stmt_bind_param($up_stock, "ii", $item['quantity'], $item['product_id']);
                            mysqli_stmt_execute($up_stock);
                            mysqli_stmt_close($up_stock);
                        }
                    }
                    mysqli_stmt_close($items_stmt);
                }

                // Scenario B: Order recovering from Dibatalkan to active (Deduct Stock)
                if ($old_status === 'Dibatalkan' && $new_status !== 'Dibatalkan') {
                    $items_stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                    mysqli_stmt_bind_param($items_stmt, "i", $order_id);
                    mysqli_stmt_execute($items_stmt);
                    $items_res = mysqli_stmt_get_result($items_stmt);
                    
                    while ($item = mysqli_fetch_assoc($items_res)) {
                        if ($item['product_id'] !== null) {
                            $down_stock = mysqli_prepare($conn, "UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");
                            mysqli_stmt_bind_param($down_stock, "ii", $item['quantity'], $item['product_id']);
                            mysqli_stmt_execute($down_stock);
                            mysqli_stmt_close($down_stock);
                        }
                    }
                    mysqli_stmt_close($items_stmt);
                }

                // Update orders status
                $update_stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_stmt, "si", $new_status, $order_id);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);

                // Commit transaction
                mysqli_commit($conn);
                $_SESSION['success'] = "Status pesanan berhasil diperbarui menjadi '{$new_status}'.";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $_SESSION['error'] = "Gagal memperbarui status: " . $e->getMessage();
            }
        } else {
            $_SESSION['success'] = "Status pesanan tidak berubah.";
        }
    } else {
        $_SESSION['error'] = "Pesanan tidak ditemukan.";
    }
    mysqli_stmt_close($status_stmt);
    
    header("Location: order-detail.php?id=" . $order_id);
    exit;
} else {
    header("Location: orders.php");
    exit;
}
?>

<?php
// admin/customer-delete.php
require_once 'includes/auth.php';
require_once '../config/database.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
    $force = isset($_GET['force']) && $_GET['force'] == '1';

    // 1. Check if the customer has order history
    $order_check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
    mysqli_stmt_bind_param($order_check_stmt, "i", $id);
    mysqli_stmt_execute($order_check_stmt);
    $order_check_res = mysqli_stmt_get_result($order_check_stmt);
    $order_count = 0;
    if ($order_check_res) {
        $row = mysqli_fetch_assoc($order_check_res);
        $order_count = intval($row['order_count']);
    }
    mysqli_stmt_close($order_check_stmt);

    if ($order_count > 0 && !$force) {
        // If customer has orders and force delete is not enabled, block deletion
        $_SESSION['error'] = "Pelanggan tidak dapat dihapus karena memiliki riwayat pesanan.";
        header("Location: customers.php?error=has_orders");
        exit;
    }

    // Begin transaction
    mysqli_begin_transaction($conn);

    try {
        if ($force) {
            // Fetch all order IDs of the customer
            $orders_stmt = mysqli_prepare($conn, "SELECT id FROM orders WHERE user_id = ?");
            mysqli_stmt_bind_param($orders_stmt, "i", $id);
            mysqli_stmt_execute($orders_stmt);
            $orders_res = mysqli_stmt_get_result($orders_stmt);
            $order_ids = [];
            if ($orders_res) {
                while ($o_row = mysqli_fetch_assoc($orders_res)) {
                    $order_ids[] = intval($o_row['id']);
                }
            }
            mysqli_stmt_close($orders_stmt);

            if (!empty($order_ids)) {
                // Delete related payments and order items for all user orders
                foreach ($order_ids as $order_id) {
                    $pay_del = mysqli_prepare($conn, "DELETE FROM payments WHERE order_id = ?");
                    mysqli_stmt_bind_param($pay_del, "i", $order_id);
                    mysqli_stmt_execute($pay_del);
                    mysqli_stmt_close($pay_del);

                    $item_del = mysqli_prepare($conn, "DELETE FROM order_items WHERE order_id = ?");
                    mysqli_stmt_bind_param($item_del, "i", $order_id);
                    mysqli_stmt_execute($item_del);
                    mysqli_stmt_close($item_del);
                }

                // Delete related orders
                $orders_del = mysqli_prepare($conn, "DELETE FROM orders WHERE user_id = ?");
                mysqli_stmt_bind_param($orders_del, "i", $id);
                mysqli_stmt_execute($orders_del);
                mysqli_stmt_close($orders_del);
            }
        }

        // Delete from carts
        $cart_stmt = mysqli_prepare($conn, "DELETE FROM carts WHERE user_id = ?");
        mysqli_stmt_bind_param($cart_stmt, "i", $id);
        mysqli_stmt_execute($cart_stmt);
        mysqli_stmt_close($cart_stmt);

        // Delete from wishlists
        $wish_stmt = mysqli_prepare($conn, "DELETE FROM wishlists WHERE user_id = ?");
        mysqli_stmt_bind_param($wish_stmt, "i", $id);
        mysqli_stmt_execute($wish_stmt);
        mysqli_stmt_close($wish_stmt);

        // Delete the user from users table
        $user_stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($user_stmt, "i", $id);
        mysqli_stmt_execute($user_stmt);

        if (mysqli_stmt_affected_rows($user_stmt) > 0) {
            mysqli_commit($conn);
            $_SESSION['success'] = "Pelanggan berhasil dihapus.";
            header("Location: customers.php?success=deleted");
        } else {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Pelanggan tidak ditemukan atau sudah dihapus.";
            header("Location: customers.php?error=invalid_id");
        }
        mysqli_stmt_close($user_stmt);
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Gagal menghapus pelanggan dari database.";
        header("Location: customers.php?error=db_error");
        exit;
    }
} else {
    $_SESSION['error'] = "ID pelanggan tidak valid.";
    header("Location: customers.php?error=invalid_id");
    exit;
}
?>

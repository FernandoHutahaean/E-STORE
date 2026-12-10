<?php
// admin/order-delete.php
require_once 'includes/auth.php';
require_once '../config/database.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);

    // Begin transaction for safety
    mysqli_begin_transaction($conn);

    try {
        // 1. Delete related payments
        $pay_stmt = mysqli_prepare($conn, "DELETE FROM payments WHERE order_id = ?");
        mysqli_stmt_bind_param($pay_stmt, "i", $id);
        mysqli_stmt_execute($pay_stmt);
        mysqli_stmt_close($pay_stmt);

        // 2. Delete related order_items
        $item_stmt = mysqli_prepare($conn, "DELETE FROM order_items WHERE order_id = ?");
        mysqli_stmt_bind_param($item_stmt, "i", $id);
        mysqli_stmt_execute($item_stmt);
        mysqli_stmt_close($item_stmt);

        // 3. Delete the order
        $order_stmt = mysqli_prepare($conn, "DELETE FROM orders WHERE id = ?");
        mysqli_stmt_bind_param($order_stmt, "i", $id);
        mysqli_stmt_execute($order_stmt);
        
        if (mysqli_stmt_affected_rows($order_stmt) > 0) {
            mysqli_commit($conn);
            $_SESSION['success'] = "Pesanan berhasil dihapus.";
            header("Location: orders.php?success=deleted");
        } else {
            // Order not found or not deleted
            mysqli_rollback($conn);
            $_SESSION['error'] = "Pesanan tidak ditemukan atau sudah dihapus.";
            header("Location: orders.php?error=invalid_id");
        }
        mysqli_stmt_close($order_stmt);
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Gagal menghapus pesanan dari database.";
        header("Location: orders.php?error=db_error");
        exit;
    }
} else {
    $_SESSION['error'] = "ID pesanan tidak valid.";
    header("Location: orders.php?error=invalid_id");
    exit;
}
?>

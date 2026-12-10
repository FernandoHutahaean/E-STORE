<?php
// admin/product-delete.php
require_once 'includes/auth.php';
require_once '../config/database.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);

    // 1. Check if product is in order_items
    $check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as order_count FROM order_items WHERE product_id = ?");
    mysqli_stmt_bind_param($check_stmt, "i", $id);
    mysqli_stmt_execute($check_stmt);
    $check_res = mysqli_stmt_get_result($check_stmt);
    $order_count = 0;
    if ($check_res) {
        $row = mysqli_fetch_assoc($check_res);
        $order_count = intval($row['order_count']);
    }
    mysqli_stmt_close($check_stmt);

    if ($order_count > 0) {
        // If product has been ordered, do not delete permanently, set to 'inactive'
        $disable_stmt = mysqli_prepare($conn, "UPDATE products SET status = 'inactive' WHERE id = ?");
        mysqli_stmt_bind_param($disable_stmt, "i", $id);
        
        if (mysqli_stmt_execute($disable_stmt)) {
            $_SESSION['success'] = "Produk sudah memiliki riwayat transaksi, produk dinonaktifkan.";
            header("Location: products.php?success=disabled");
        } else {
            $_SESSION['error'] = "Gagal menonaktifkan produk.";
            header("Location: products.php?error=db_error");
        }
        mysqli_stmt_close($disable_stmt);
        exit;
    } else {
        // If product has NOT been ordered, hard-delete it
        // First retrieve the image path to unlink later
        $img_stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE id = ?");
        mysqli_stmt_bind_param($img_stmt, "i", $id);
        mysqli_stmt_execute($img_stmt);
        $img_res = mysqli_stmt_get_result($img_stmt);
        $image_path = '';
        if ($img_res && mysqli_num_rows($img_res) === 1) {
            $product = mysqli_fetch_assoc($img_res);
            $image_path = $product['image'];
        }
        mysqli_stmt_close($img_stmt);

        // Delete from database
        $delete_stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
        mysqli_stmt_bind_param($delete_stmt, "i", $id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            // Delete image file ONLY if it is inside uploads/products/ (never delete shared seed images in images/)
            if (!empty($image_path) && strpos($image_path, 'uploads/products/') === 0) {
                $full_image_path = '../' . $image_path;
                if (file_exists($full_image_path) && is_file($full_image_path)) {
                    @unlink($full_image_path);
                }
            }
            $_SESSION['success'] = "Produk berhasil dihapus.";
            header("Location: products.php?success=deleted");
        } else {
            $_SESSION['error'] = "Gagal menghapus produk dari database.";
            header("Location: products.php?error=db_error");
        }
        mysqli_stmt_close($delete_stmt);
        exit;
    }
} else {
    $_SESSION['error'] = "ID produk tidak valid.";
    header("Location: products.php?error=invalid_id");
    exit;
}
?>

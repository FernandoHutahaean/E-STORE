<?php
// admin/category-delete.php
require_once 'includes/auth.php';
require_once '../config/database.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);

    // 1. Check if the category has associated products
    $check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as prod_count FROM products WHERE category_id = ?");
    mysqli_stmt_bind_param($check_stmt, "i", $id);
    mysqli_stmt_execute($check_stmt);
    $check_res = mysqli_stmt_get_result($check_stmt);
    $prod_count = 0;
    if ($check_res) {
        $row = mysqli_fetch_assoc($check_res);
        $prod_count = intval($row['prod_count']);
    }
    mysqli_stmt_close($check_stmt);

    if ($prod_count > 0) {
        // If there are products inside this category, block deletion
        $_SESSION['error'] = "Kategori tidak dapat dihapus karena masih memiliki produk.";
        header("Location: categories.php?error=has_products");
        exit;
    }

    // 2. Delete category from database using prepared statement
    $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    
    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['success'] = "Kategori berhasil dihapus.";
            header("Location: categories.php?success=deleted");
        } else {
            $_SESSION['error'] = "Kategori tidak ditemukan atau sudah dihapus.";
            header("Location: categories.php?error=invalid_id");
        }
    } else {
        $_SESSION['error'] = "Gagal menghapus kategori. Pastikan database terhubung.";
        header("Location: categories.php?error=db_error");
    }
    mysqli_stmt_close($stmt);
    exit;
} else {
    $_SESSION['error'] = "ID kategori tidak valid.";
    header("Location: categories.php?error=invalid_id");
    exit;
}
?>

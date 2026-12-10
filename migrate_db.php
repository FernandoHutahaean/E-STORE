<?php
// migrate_db.php
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Forbidden: Migration script can only be run from localhost.');
}
require_once 'config/database.php';

echo "<h2>Starting E-STORE Database Migration...</h2>";

// 1. Array of required columns for settings table
$columns = [
    'store_name' => "VARCHAR(150) DEFAULT NULL AFTER id",
    'store_tagline' => "VARCHAR(255) DEFAULT NULL AFTER store_name",
    'store_email' => "VARCHAR(150) DEFAULT NULL AFTER store_tagline",
    'store_phone' => "VARCHAR(50) DEFAULT NULL AFTER store_email",
    'store_address' => "TEXT DEFAULT NULL AFTER store_phone",
    'store_description' => "TEXT DEFAULT NULL AFTER store_address",
    'logo' => "VARCHAR(255) DEFAULT NULL AFTER store_description",
    'qris_image' => "VARCHAR(255) DEFAULT NULL AFTER logo",
    'topbar_welcome_text' => "VARCHAR(255) DEFAULT NULL AFTER qris_image",
    'footer_text' => "TEXT DEFAULT NULL AFTER topbar_welcome_text",
    'hero_title_default' => "VARCHAR(255) DEFAULT NULL AFTER footer_text",
    'hero_subtitle_default' => "VARCHAR(255) DEFAULT NULL AFTER hero_title_default",
    'contact_heading' => "VARCHAR(255) DEFAULT NULL AFTER hero_subtitle_default",
    'contact_description' => "TEXT DEFAULT NULL AFTER contact_heading",
    'created_at' => "DATETIME DEFAULT CURRENT_TIMESTAMP",
    'updated_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
];

// Check current columns of settings table
$res = mysqli_query($conn, "DESCRIBE settings");
$existing_cols = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $existing_cols[] = $row['Field'];
    }
}

// Perform ALTER TABLE for missing columns in settings
foreach ($columns as $col => $definition) {
    if (!in_array($col, $existing_cols, true)) {
        try {
            $alter_query = "ALTER TABLE settings ADD COLUMN $col $definition";
            mysqli_query($conn, $alter_query);
            echo "Successfully added settings column: <b>$col</b><br>";
        } catch (mysqli_sql_exception $e) {
            echo "Failed to add settings column <b>$col</b>: " . htmlspecialchars($e->getMessage()) . "<br>";
        }
    } else {
        echo "Settings column <b>$col</b> already exists.<br>";
    }
}

// 1b. Migrate payments table columns and ENUM
$payment_columns = [
    'proof_image' => "VARCHAR(255) DEFAULT NULL",
    'sender_name' => "VARCHAR(150) DEFAULT NULL",
    'payment_note' => "TEXT DEFAULT NULL",
    'verified_at' => "DATETIME DEFAULT NULL",
    'verified_by' => "INT DEFAULT NULL"
];
$p_res = mysqli_query($conn, "DESCRIBE payments");
$existing_p_cols = [];
if ($p_res) {
    while ($row = mysqli_fetch_assoc($p_res)) {
        $existing_p_cols[] = $row['Field'];
    }
}
foreach ($payment_columns as $col => $definition) {
    if (!in_array($col, $existing_p_cols, true)) {
        try {
            mysqli_query($conn, "ALTER TABLE payments ADD COLUMN $col $definition");
            echo "Successfully added payments column: <b>$col</b><br>";
        } catch (mysqli_sql_exception $e) {
            echo "Failed to add payments column <b>$col</b>: " . htmlspecialchars($e->getMessage()) . "<br>";
        }
    }
}
try {
    mysqli_query($conn, "ALTER TABLE payments MODIFY COLUMN payment_status ENUM('Belum Dibayar','Menunggu Verifikasi','Sudah Dibayar','Ditolak','Gagal','Pending','Success','Failed') DEFAULT 'Belum Dibayar'");
    echo "Updated payments.payment_status ENUM successfully.<br>";
} catch (mysqli_sql_exception $e) {
    echo "Failed to update payments.payment_status ENUM: " . htmlspecialchars($e->getMessage()) . "<br>";
}

// 2. Ensure row ID = 1 exists with initialized values
$check_row = mysqli_query($conn, "SELECT id FROM settings WHERE id = 1");
if ($check_row && mysqli_num_rows($check_row) > 0) {
    // Row exists, let's sync/fill nulls
    $update_init = "UPDATE settings SET 
        store_name = COALESCE(store_name, 'SECTOR-T'),
        store_tagline = COALESCE(store_tagline, 'Pusat Perlengkapan Paskibraka'),
        store_email = COALESCE(store_email, 'admin@sector-t.com'),
        store_phone = COALESCE(store_phone, '+62 812 3456 7890'),
        store_address = COALESCE(store_address, 'Jl. Pemuda No. 10, Jakarta Pusat'),
        store_description = COALESCE(store_description, 'SECTOR-T adalah toko online terpercaya yang menyediakan berbagai macam kebutuhan perlengkapan Paskibraka berkualitas terbaik dengan harga bersahabat.'),
        logo = COALESCE(logo, 'uploads/settings/logo_1780296204.jpeg'),
        topbar_welcome_text = COALESCE(topbar_welcome_text, 'Welcome to SECTOR-T'),
        footer_text = COALESCE(footer_text, 'SECTOR-T adalah penyedia terpercaya untuk atribut, seragam, dan perlengkapan latihan Paskibraka.'),
        hero_title_default = COALESCE(hero_title_default, 'Perlengkapan Paskibraka Terbaik'),
        hero_subtitle_default = COALESCE(hero_subtitle_default, 'Dapatkan kaos, kaos kaki, dan handuk berkualitas premium standar Paskibraka.'),
        contact_heading = COALESCE(contact_heading, 'Hubungi Support Kami'),
        contact_description = COALESCE(contact_description, 'Silakan hubungi kami untuk info produk, grosir sekolah, dan pemesanan custom.')
        WHERE id = 1";
    if (mysqli_query($conn, $update_init)) {
        echo "Row id=1 initialized/synced successfully.<br>";
    } else {
        echo "Failed to sync row id=1: " . mysqli_error($conn) . "<br>";
    }
} else {
    // Insert new initial settings row
    $insert_init = "INSERT INTO settings (
        id, store_name, store_tagline, store_email, store_phone, store_address, store_description, logo,
        topbar_welcome_text, footer_text, hero_title_default, hero_subtitle_default, contact_heading, contact_description
    ) VALUES (
        1, 'SECTOR-T', 'Pusat Perlengkapan Paskibraka', 'admin@sector-t.com', '+62 812 3456 7890', 'Jl. Pemuda No. 10, Jakarta Pusat', 
        'SECTOR-T adalah toko online terpercaya yang menyediakan berbagai macam kebutuhan perlengkapan Paskibraka berkualitas terbaik dengan harga bersahabat.',
        'uploads/settings/logo_1780296204.jpeg', 'Welcome to SECTOR-T', 
        'SECTOR-T adalah penyedia terpercaya untuk atribut, seragam, dan perlengkapan latihan Paskibraka.',
        'Perlengkapan Paskibraka Terbaik', 'Dapatkan kaos, kaos kaki, dan handuk berkualitas premium standar Paskibraka.',
        'Hubungi Support Kami', 'Silakan hubungi kami untuk info produk, grosir sekolah, dan pemesanan custom.'
    )";
    if (mysqli_query($conn, $insert_init)) {
        echo "Inserted initial settings configuration successfully.<br>";
    } else {
        echo "Failed to insert initial settings: " . mysqli_error($conn) . "<br>";
    }
}

// 3. Double sync key-value entries in settings table if they are used by old/legacy pages
$legacy_keys = [
    'shop_name' => 'SECTOR-T',
    'logo' => 'uploads/settings/logo_1780296204.jpeg',
    'email' => 'admin@sector-t.com',
    'phone' => '+62 812 3456 7890',
    'address' => 'Jl. Pemuda No. 10, Jakarta Pusat',
    'description' => 'SECTOR-T adalah toko online terpercaya yang menyediakan berbagai macam kebutuhan perlengkapan Paskibraka berkualitas terbaik dengan harga bersahabat.'
];
foreach ($legacy_keys as $key => $val) {
    $stmt = mysqli_prepare($conn, "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    mysqli_stmt_bind_param($stmt, "sss", $key, $val, $val);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
echo "Legacy key-value pairs synchronized successfully.<br>";

echo "<h3>Database Settings Migration completed!</h3>";
?>

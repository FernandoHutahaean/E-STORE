-- E-STORE Database Initialization Script (Phase 1)
-- Database: estore

CREATE DATABASE IF NOT EXISTS estore;
USE estore;

-- Drop tables in reverse order to handle foreign keys
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS banners;
DROP TABLE IF EXISTS settings;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. admins table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) UNIQUE NOT NULL,
    icon VARCHAR(100) DEFAULT 'fa-bars',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) UNIQUE NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    discount_price DECIMAL(12,2) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255) NOT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    is_featured TINYINT(1) DEFAULT 0,
    is_hot_deal TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. carts table
CREATE TABLE carts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. wishlists table
CREATE TABLE wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_code VARCHAR(50) UNIQUE NOT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    customer_name VARCHAR(150) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    shipping_address TEXT NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    status ENUM('Pending','Diproses','Dikirim','Selesai','Dibatalkan') DEFAULT 'Pending',
    payment_method VARCHAR(100) NOT NULL,
    shipping_name VARCHAR(100) NULL,
    shipping_phone VARCHAR(30) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. order_items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT,
    product_name VARCHAR(200) DEFAULT NULL,
    price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    payment_method VARCHAR(100) DEFAULT NULL,
    payment_status ENUM('Belum Dibayar','Menunggu Verifikasi','Sudah Dibayar','Ditolak','Gagal','Pending','Success','Failed') DEFAULT 'Belum Dibayar',
    payment_date DATETIME DEFAULT NULL,
    payment_amount DECIMAL(12,2) DEFAULT NULL,
    payment_proof VARCHAR(255) DEFAULT NULL,
    proof_image VARCHAR(255) DEFAULT NULL,
    sender_name VARCHAR(150) DEFAULT NULL,
    payment_note TEXT DEFAULT NULL,
    bank_name VARCHAR(100) DEFAULT NULL,
    account_number VARCHAR(50) DEFAULT NULL,
    account_name VARCHAR(100) DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    verified_by INT DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. contact_messages table
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. banners table
CREATE TABLE banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    subtitle VARCHAR(255) DEFAULT NULL,
    image VARCHAR(255) NOT NULL,
    button_text VARCHAR(100) DEFAULT NULL,
    button_link VARCHAR(255) DEFAULT NULL,
    link VARCHAR(255) DEFAULT '#',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. settings table
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    store_name VARCHAR(150) DEFAULT NULL,
    store_tagline VARCHAR(255) DEFAULT NULL,
    store_email VARCHAR(150) DEFAULT NULL,
    store_phone VARCHAR(50) DEFAULT NULL,
    store_address TEXT DEFAULT NULL,
    store_description TEXT DEFAULT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    qris_image VARCHAR(255) DEFAULT NULL,
    topbar_welcome_text VARCHAR(255) DEFAULT NULL,
    footer_text TEXT DEFAULT NULL,
    hero_title_default VARCHAR(255) DEFAULT NULL,
    hero_subtitle_default VARCHAR(255) DEFAULT NULL,
    contact_heading VARCHAR(255) DEFAULT NULL,
    contact_description TEXT DEFAULT NULL,
    setting_key VARCHAR(50) UNIQUE DEFAULT NULL,
    setting_value TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- DATA SEED & DUMMY
-- --------------------------------------------------------

-- Seed Admin (password: admin123)
INSERT INTO admins (username, name, email, password) VALUES 
('admin', 'Administrator', 'admin@estore.com', '$2y$10$p43H8YfJ8O3mK1.xY5uY3O/8dK4tZJp.qKCeF/zQ.Uf8j5kM9dM2O')
ON DUPLICATE KEY UPDATE id=id;

-- Seed Categories
INSERT INTO categories (id, name, slug, icon) VALUES
(1, 'Pakaian', 'pakaian', 'fa-male'),
(2, 'Kaos Kaki', 'kaos-kaki', 'fa-clock-o'),
(3, 'Handuk', 'handuk', 'fa-home')
ON DUPLICATE KEY UPDATE id=id;

-- Seed Products
INSERT INTO products (id, category_id, name, slug, description, price, discount_price, stock, image, status, is_featured, is_hot_deal) VALUES
(1, 1, 'Kaos Putih Paskibraka', 'kaos-putih-paskibraka', 'Kaos latihan Paskibraka warna putih polos dengan bahan katun premium combed 30s yang menyerap keringat dan adem digunakan saat latihan di luar ruangan.', 75000.00, NULL, 28, 'images/men_clothing_1.png', 'active', 1, 0),
(2, 1, 'Kaos Putih Polos Premium', 'kaos-putih-polos-premium', 'Kaos putih polos dengan jahitan rapi dan bahan tebal premium, sangat nyaman digunakan untuk kegiatan sehari-hari maupun latihan fisik.', 95000.00, NULL, 22, 'images/men_clothing_2.png', 'active', 1, 0),
(3, 1, 'Kaos Latihan Paskibraka', 'kaos-latihan-paskibraka', 'Kaos khusus latihan Paskibraka dengan kerah merah/hitam dan logo di bagian dada. Bahan lacoste pique berkualitas tinggi.', 80000.00, NULL, 15, 'images/men_clothing_1.png', 'active', 0, 1),
(4, 2, 'Kaos Kaki Putih Paskibraka', 'kaos-kaki-putih-paskibraka', 'Kaos kaki putih panjang khusus untuk Paskibraka dengan bahan spandek katun lentur, tidak gampang kendur, dan menyerap keringat.', 15000.00, NULL, 8, 'images/hot_3.png', 'active', 0, 1),
(5, 2, 'Kaos Kaki Panjang Putih', 'kaos-kaki-panjang-putih', 'Kaos kaki panjang putih polos sebetis, sangat cocok untuk kelengkapan seragam dinas harian (PDH) Paskibraka.', 20000.00, 18000.00, 25, 'images/hot_1.png', 'active', 0, 1),
(6, 2, 'Kaos Kaki Latihan', 'kaos-kaki-latihan', 'Kaos kaki latihan tebal warna putih dengan telapak hitam agar tidak mudah terlihat kotor saat dipakai beraktivitas berat.', 18000.00, NULL, 5, 'images/hot_4.png', 'active', 0, 1),
(7, 3, 'Handuk Putih Paskibraka', 'handuk-putih-paskibraka', 'Handuk putih polos berukuran sedang (50x100 cm) dengan daya serap air yang sangat tinggi, wajib dibawa saat latihan lapangan.', 35000.00, NULL, 15, 'images/wish1.png', 'active', 0, 0),
(8, 3, 'Handuk Latihan', 'handuk-latihan', 'Handuk microfiber ukuran kecil yang praktis dibawa saat latihan fisik. Cepat kering dan anti bakteri.', 30000.00, NULL, 40, 'images/wish2.png', 'active', 1, 0),
(9, 3, 'Handuk Wajah Putih', 'handuk-wajah-putih', 'Handuk wajah kecil warna putih polos berbahan katun handuk lembut, aman untuk kulit sensitif dan wajah.', 12000.00, NULL, 18, 'images/wish3.png', 'active', 0, 0),
(10, 1, 'Paket Perlengkapan Paskibraka', 'paket-perlengkapan-paskibraka', 'Paket hemat kelengkapan Paskibraka berisi 1 Kaos Latihan, 2 pasang Kaos Kaki, dan 1 Handuk Putih Paskibraka.', 180000.00, 160000.00, 12, 'images/wish4.png', 'active', 1, 0)
ON DUPLICATE KEY UPDATE id=id;

-- Seed 8 Users (password: password123)
INSERT INTO users (id, name, email, password, phone, address) VALUES
(1, 'Budi Santoso', 'budi@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '081234567890', 'Jl. Pemuda No. 10, Jakarta Pusat'),
(2, 'Dewi Lestari', 'dewi@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '081298765432', 'Jl. Mawar No. 4, Bandung'),
(3, 'Rizky Pratama', 'rizky@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '081345678901', 'Jl. Melati No. 15, Surabaya'),
(4, 'Andi Setiawan', 'andi@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '081234599999', 'Jl. Merdeka No. 8, Semarang'),
(5, 'Siti Nurhaliza', 'siti@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '085712345678', 'Jl. Kenanga No. 22, Yogyakarta'),
(6, 'Rian Hidayat', 'rian@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '089876543210', 'Jl. Dahlia No. 12, Medan'),
(7, 'Mega Utami', 'mega@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '082134567890', 'Jl. Flamboyan No. 7, Makassar'),
(8, 'Yusuf Habibi', 'yusuf@estore.com', '$2y$10$4n9/eF4Z6f41QJm.Xl2QLeMpxhLw0T98D.Z945Q5v25T.bXz0vQpG', '087812345678', 'Jl. Anggrek No. 3, Denpasar')
ON DUPLICATE KEY UPDATE id=id;

-- Seed 15 Orders (with varying dates & statuses)
INSERT INTO orders (id, user_id, order_code, order_number, customer_name, customer_email, customer_phone, shipping_address, total_amount, status, payment_method, shipping_name, shipping_phone, created_at) VALUES
(1, 1, 'ORD-20260520-0001', 'ORD-20260520-0001', 'Budi Santoso', 'budi@estore.com', '081234567890', 'Jl. Pemuda No. 10, Jakarta Pusat', 150000.00, 'Selesai', 'Transfer Bank', 'Budi Santoso', '081234567890', '2026-05-20 10:00:00'),
(2, 2, 'ORD-20260521-0002', 'ORD-20260521-0002', 'Dewi Lestari', 'dewi@estore.com', '081298765432', 'Jl. Mawar No. 4, Bandung', 95000.00, 'Selesai', 'Transfer Bank', 'Dewi Lestari', '081298765432', '2026-05-21 11:30:00'),
(3, 3, 'ORD-20260522-0003', 'ORD-20260522-0003', 'Rizky Pratama', 'rizky@estore.com', '081345678901', 'Jl. Melati No. 15, Surabaya', 80000.00, 'Selesai', 'Transfer Bank', 'Rizky Pratama', '081345678901', '2026-05-22 14:15:00'),
(4, 4, 'ORD-20260523-0004', 'ORD-20260523-0004', 'Andi Setiawan', 'andi@estore.com', '081234599999', 'Jl. Merdeka No. 8, Semarang', 30000.00, 'Selesai', 'E-Wallet', 'Andi Setiawan', '081234599999', '2026-05-23 09:00:00'),
(5, 5, 'ORD-20260524-0005', 'ORD-20260524-0005', 'Siti Nurhaliza', 'siti@estore.com', '085712345678', 'Jl. Kenanga No. 22, Yogyakarta', 160000.00, 'Selesai', 'Transfer Bank', 'Siti Nurhaliza', '085712345678', '2026-05-24 08:45:00'),
(6, 6, 'ORD-20260525-0006', 'ORD-20260525-0006', 'Rian Hidayat', 'rian@estore.com', '089876543210', 'Jl. Dahlia No. 12, Medan', 35000.00, 'Dikirim', 'Transfer Bank', 'Rian Hidayat', '089876543210', '2026-05-25 15:20:00'),
(7, 7, 'ORD-20260526-0007', 'ORD-20260526-0007', 'Mega Utami', 'mega@estore.com', '082134567890', 'Jl. Flamboyan No. 7, Makassar', 20000.00, 'Diproses', 'Transfer Bank', 'Mega Utami', '082134567890', '2026-05-26 13:10:00'),
(8, 8, 'ORD-20260527-0008', 'ORD-20260527-0008', 'Yusuf Habibi', 'yusuf@estore.com', '087812345678', 'Jl. Anggrek No. 3, Denpasar', 75000.00, 'Pending', 'E-Wallet', 'Yusuf Habibi', '087812345678', '2026-05-27 10:45:00'),
(9, 1, 'ORD-20260528-0009', 'ORD-20260528-0009', 'Budi Santoso', 'budi@estore.com', '081234567890', 'Jl. Pemuda No. 10, Jakarta Pusat', 180000.00, 'Diproses', 'Transfer Bank', 'Budi Santoso', '081234567890', '2026-05-28 16:30:00'),
(10, 2, 'ORD-20260529-0010', 'ORD-20260529-0010', 'Dewi Lestari', 'dewi@estore.com', '081298765432', 'Jl. Mawar No. 4, Bandung', 95000.00, 'Pending', 'Transfer Bank', 'Dewi Lestari', '081298765432', '2026-05-29 08:30:00'),
(11, 3, 'ORD-20260529-0011', 'ORD-20260529-0011', 'Rizky Pratama', 'rizky@estore.com', '081345678901', 'Jl. Melati No. 15, Surabaya', 150000.00, 'Dikirim', 'Transfer Bank', 'Rizky Pratama', '081345678901', '2026-05-29 09:15:00'),
(12, 4, 'ORD-20260529-0012', 'ORD-20260529-0012', 'Andi Setiawan', 'andi@estore.com', '081234599999', 'Jl. Merdeka No. 8, Semarang', 110000.00, 'Pending', 'COD', 'Andi Setiawan', '081234599999', '2026-05-29 10:20:00'),
(13, 5, 'ORD-20260529-0013', 'ORD-20260529-0013', 'Siti Nurhaliza', 'siti@estore.com', '085712345678', 'Jl. Kenanga No. 22, Yogyakarta', 230000.00, 'Diproses', 'Transfer Bank', 'Siti Nurhaliza', '085712345678', '2026-05-29 11:10:00'),
(14, 6, 'ORD-20260529-0014', 'ORD-20260529-0014', 'Rian Hidayat', 'rian@estore.com', '089876543210', 'Jl. Dahlia No. 12, Medan', 12000.00, 'Pending', 'E-Wallet', 'Rian Hidayat', '089876543210', '2026-05-29 12:45:00'),
(15, 7, 'ORD-20260529-0015', 'ORD-20260529-0015', 'Mega Utami', 'mega@estore.com', '082134567890', 'Jl. Flamboyan No. 7, Makassar', 80000.00, 'Dibatalkan', 'Transfer Bank', 'Mega Utami', '082134567890', '2026-05-29 13:00:00')
ON DUPLICATE KEY UPDATE id=id;

-- Seed 15 Order Items
INSERT INTO order_items (id, order_id, product_id, product_name, price, quantity, subtotal) VALUES
(1, 1, 1, 'Kaos Putih Paskibraka', 75000.00, 2, 150000.00),
(2, 2, 2, 'Kaos Putih Polos Premium', 95000.00, 1, 95000.00),
(3, 3, 3, 'Kaos Latihan Paskibraka', 80000.00, 1, 80000.00),
(4, 4, 5, 'Kaos Kaki Panjang Putih', 15000.00, 2, 30000.00),
(5, 5, 10, 'Paket Perlengkapan Paskibraka', 160000.00, 1, 160000.00),
(6, 6, 7, 'Handuk Putih Paskibraka', 35000.00, 1, 35000.00),
(7, 7, 5, 'Kaos Kaki Panjang Putih', 20000.00, 1, 20000.00),
(8, 8, 1, 'Kaos Putih Paskibraka', 75000.00, 1, 75000.00),
(9, 9, 10, 'Paket Perlengkapan Paskibraka', 180000.00, 1, 180000.00),
(10, 10, 2, 'Kaos Putih Polos Premium', 95000.00, 1, 95000.00),
(11, 11, 1, 'Kaos Putih Paskibraka', 75000.00, 2, 150000.00),
(12, 12, 3, 'Kaos Latihan Paskibraka', 80000.00, 1, 80000.00),
(13, 12, 8, 'Handuk Latihan', 30000.00, 1, 30000.00),
(14, 13, 10, 'Paket Perlengkapan Paskibraka', 180000.00, 1, 180000.00),
(15, 13, 8, 'Handuk Latihan', 30000.00, 1, 30000.00),
(16, 13, 5, 'Kaos Kaki Panjang Putih', 20000.00, 1, 20000.00),
(17, 14, 9, 'Handuk Wajah Putih', 12000.00, 1, 12000.00),
(18, 15, 3, 'Kaos Latihan Paskibraka', 80000.00, 1, 80000.00)
ON DUPLICATE KEY UPDATE id=id;

-- Seed 10 Payments
INSERT INTO payments (id, order_id, payment_method, payment_status, payment_date, payment_amount, payment_proof, bank_name, account_number, account_name) VALUES
(1, 1, 'Transfer Bank', 'Sudah Dibayar', '2026-05-20 10:15:00', 150000.00, 'uploads/payments/proof_1.png', 'BCA', '1234567890', 'Budi Santoso'),
(2, 2, 'Transfer Bank', 'Sudah Dibayar', '2026-05-21 11:45:00', 95000.00, 'uploads/payments/proof_2.png', 'Mandiri', '9876543210', 'Dewi Lestari'),
(3, 3, 'Transfer Bank', 'Sudah Dibayar', '2026-05-22 14:30:00', 80000.00, 'uploads/payments/proof_3.png', 'BNI', '1122334455', 'Rizky Pratama'),
(4, 4, 'E-Wallet', 'Sudah Dibayar', '2026-05-23 09:10:00', 30000.00, 'uploads/payments/proof_4.png', 'GoPay', '081234599999', 'Andi Setiawan'),
(5, 5, 'Transfer Bank', 'Sudah Dibayar', '2026-05-24 09:00:00', 160000.00, 'uploads/payments/proof_5.png', 'BCA', '2233445566', 'Siti Nurhaliza'),
(6, 6, 'Transfer Bank', 'Sudah Dibayar', '2026-05-25 15:40:00', 35000.00, 'uploads/payments/proof_6.png', 'BRI', '3344556677', 'Rian Hidayat'),
(7, 7, 'Transfer Bank', 'Sudah Dibayar', '2026-05-26 13:30:00', 20000.00, 'uploads/payments/proof_7.png', 'BCA', '4455667788', 'Mega Utami'),
(8, 9, 'Transfer Bank', 'Sudah Dibayar', '2026-05-28 17:00:00', 180000.00, 'uploads/payments/proof_9.png', 'Mandiri', '5566778899', 'Budi Santoso'),
(9, 11, 'Transfer Bank', 'Sudah Dibayar', '2026-05-29 09:30:00', 150000.00, 'uploads/payments/proof_11.png', 'BCA', '1122334455', 'Rizky Pratama'),
(10, 13, 'Transfer Bank', 'Sudah Dibayar', '2026-05-29 11:30:00', 230000.00, 'uploads/payments/proof_13.png', 'BNI', '2233445566', 'Siti Nurhaliza')
ON DUPLICATE KEY UPDATE id=id;

-- Seed 5 Contact Messages
INSERT INTO contact_messages (id, name, email, phone, subject, message, created_at) VALUES
(1, 'Hendra Wijaya', 'hendra@gmail.com', '081234567800', 'Tanya Stok', 'Apakah Kaos Kaki Putih Paskibraka ukuran XL ready stok banyak untuk grup?', '2026-05-28 09:00:00'),
(2, 'Larasati', 'laras@gmail.com', '081234567801', 'Pengiriman Instan', 'Bisa kirim pakai Grab/Gojek instan hari ini untuk daerah Bandung?', '2026-05-28 11:30:00'),
(3, 'Fajar Ramadhan', 'fajar@gmail.com', '081234567802', 'Diskon Grosir', 'Apakah ada potongan harga untuk pembelian Paket Perlengkapan Paskibraka sebanyak 30 paket?', '2026-05-29 08:15:00'),
(4, 'Sinta Bella', 'sinta@gmail.com', '081234567803', 'Salah Ukuran', 'Saya mau ganti ukuran kaos yang baru saya pesan tadi pagi, bagaimana caranya?', '2026-05-29 10:00:00'),
(5, 'Eko Prasetyo', 'eko@gmail.com', '081234567804', 'Kemitraan Sekolah', 'Kami dari SMA 1 ingin bekerjasama untuk pengadaan perlengkapan Paskibraka tahunan.', '2026-05-29 12:00:00')
ON DUPLICATE KEY UPDATE id=id;

-- Seed 3 Banners
INSERT INTO banners (id, title, subtitle, image, button_text, button_link, link, status) VALUES
(1, 'Perlengkapan Paskibraka Terbaik', 'Dapatkan kaos, kaos kaki, dan handuk berkualitas premium standar Paskibraka.', 'images/slider1.png', 'Belanja Sekarang', 'products.php', 'products.php', 'active'),
(2, 'Latihan Nyaman & Maksimal', 'Koleksi pakaian latihan khusus dengan bahan penyerap keringat terbaik.', 'images/slider2.png', 'Lihat Produk', 'products.php', 'products.php', 'active'),
(3, 'Paket Hemat Kelengkapan', 'Beli paketan lebih murah dan hemat biaya pengiriman ke seluruh Indonesia.', 'images/slider3.png', 'Beli Paket', 'products.php', 'products.php', 'active')
ON DUPLICATE KEY UPDATE id=id;

-- Seed Settings (compatible with both Key-Value and direct columns)
INSERT INTO settings (id, store_name, store_email, store_phone, store_address, store_description, logo, setting_key, setting_value) VALUES
(1, 'E-STORE', 'admin@estore.com', '+01 123 456 89', '09 Ecommerceshop, Design Street, Victoria, Australia', 'E-STORE adalah toko online terpercaya yang menyediakan berbagai macam kebutuhan perlengkapan Paskibraka berkualitas terbaik dengan harga bersahabat.', 'images/logo.png', 'shop_name', 'E-STORE'),
(2, NULL, NULL, NULL, NULL, NULL, NULL, 'logo', 'images/logo.png'),
(3, NULL, NULL, NULL, NULL, NULL, NULL, 'email', 'info@ecommerceshop.com'),
(4, NULL, NULL, NULL, NULL, NULL, NULL, 'phone', '+01 123 456 89'),
(5, NULL, NULL, NULL, NULL, NULL, NULL, 'address', '09 Ecommerceshop, Design Street, Victoria, Australia'),
(6, NULL, NULL, NULL, NULL, NULL, NULL, 'description', 'E-STORE adalah toko online terpercaya yang menyediakan berbagai macam kebutuhan perlengkapan Paskibraka berkualitas terbaik dengan harga bersahabat.')
ON DUPLICATE KEY UPDATE id=id;

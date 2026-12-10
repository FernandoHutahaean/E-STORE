<?php
// admin/includes/sidebar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    /* Sidebar Styling */
    .admin-sidebar {
        width: 260px;
        background: linear-gradient(180deg, #1A0B2E 0%, #311B92 40%, #4A148C 100%);
        color: #ffffff;
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        z-index: 100;
        box-shadow: 4px 0 25px rgba(0, 0, 0, 0.15);
        display: flex;
        flex-direction: column;
        transition: all 0.3s ease;
    }

    .sidebar-brand-wrapper {
        padding: 25px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .brand-logo-icon {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .brand-logo-icon i {
        font-size: 20px;
        color: #ffffff;
    }

    .brand-info {
        display: flex;
        flex-direction: column;
    }

    .brand-name {
        font-size: 20px;
        font-weight: 800;
        letter-spacing: 1.5px;
        margin: 0;
        line-height: 1.2;
    }

    .brand-subtitle {
        font-size: 10px;
        color: rgba(255, 255, 255, 0.6);
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        margin-top: 2px;
    }

    .sidebar-menu-wrapper {
        flex: 1;
        overflow-y: auto;
        padding: 25px 15px;
    }

    .sidebar-menu-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .sidebar-menu-item a {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 18px;
        color: rgba(255, 255, 255, 0.75);
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        border-radius: 10px;
        transition: all 0.3s ease;
    }

    .sidebar-menu-item-link-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .sidebar-menu-item-link-left i {
        font-size: 18px;
        width: 22px;
        text-align: center;
        transition: transform 0.3s ease;
    }

    .sidebar-menu-item a:hover {
        color: #ffffff;
        background-color: rgba(255, 255, 255, 0.08);
    }

    .sidebar-menu-item a:hover i {
        transform: scale(1.15);
    }

    .sidebar-menu-item.active a {
        color: #ffffff;
        background: linear-gradient(135deg, #7b1fa2, #5e17eb);
        font-weight: 600;
        box-shadow: 0 4px 15px rgba(94, 23, 235, 0.3);
    }

    .sidebar-menu-item.active a i {
        color: #ffffff;
    }

    .sidebar-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 8px;
        background-color: var(--accent-color);
        color: #ffffff;
    }

    .sidebar-badge.danger {
        background-color: var(--danger-color);
    }

    /* Mobile Sidebar overlay */
    @media (max-width: 991px) {
        .admin-sidebar {
            left: -260px;
        }
        .admin-sidebar.open {
            left: 0;
        }
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 90;
        }
        .sidebar-overlay.show {
            display: block;
        }
    }
</style>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand-wrapper">
        <div class="brand-logo-icon">
            <i class="fa fa-star" aria-hidden="true"></i>
        </div>
        <div class="brand-info">
            <span class="brand-name"><?php echo $shop_name; ?></span>
            <span class="brand-subtitle">Pusat Paskibraka</span>
        </div>
    </div>
    
    <div class="sidebar-menu-wrapper">
        <ul class="sidebar-menu-list">
            <li class="sidebar-menu-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-th-large" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
                <a href="products.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-cubes" aria-hidden="true"></i>
                        <span>Produk</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'categories.php' ? 'active' : ''; ?>">
                <a href="categories.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-tags" aria-hidden="true"></i>
                        <span>Kategori</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'orders.php' && !isset($_GET['status']) ? 'active' : ''; ?>">
                <a href="orders.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                        <span>Pesanan</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'customers.php' ? 'active' : ''; ?>">
                <a href="customers.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-users" aria-hidden="true"></i>
                        <span>Pelanggan</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'payments.php' ? 'active' : ''; ?>">
                <a href="payments.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-credit-card" aria-hidden="true"></i>
                        <span>Pembayaran</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'messages.php' ? 'active' : ''; ?>">
                <a href="messages.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-envelope" aria-hidden="true"></i>
                        <span>Pesan Masuk</span>
                    </span>
                    <?php
                    // Count unread contact messages if table exists
                    $msg_count_query = "SELECT COUNT(*) as count FROM contact_messages";
                    $msg_count_res = mysqli_query($conn, $msg_count_query);
                    if ($msg_count_res) {
                        $msg_count_row = mysqli_fetch_assoc($msg_count_res);
                        $msg_count = $msg_count_row['count'];
                        if ($msg_count > 0) {
                            echo '<span class="sidebar-badge danger">' . $msg_count . '</span>';
                        }
                    }
                    ?>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'banners.php' ? 'active' : ''; ?>">
                <a href="banners.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-file-image-o" aria-hidden="true"></i>
                        <span>Banner</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                <a href="reports.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-bar-chart" aria-hidden="true"></i>
                        <span>Laporan</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                <a href="settings.php">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-cog" aria-hidden="true"></i>
                        <span>Pengaturan Toko</span>
                    </span>
                </a>
            </li>
            
            <li class="sidebar-menu-item" style="margin-top: 15px; border-top: 1px solid rgba(255, 255, 255, 0.08); padding-top: 15px;">
                <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari Admin Panel?')">
                    <span class="sidebar-menu-item-link-left">
                        <i class="fa fa-sign-out" aria-hidden="true"></i>
                        <span>Logout</span>
                    </span>
                </a>
            </li>
        </ul>
    </div>
</div>

<div class="admin-main-wrapper">
    <!-- Topbar -->
    <div class="admin-topbar">
        <button class="menu-toggle-btn" id="menuToggleBtn">
            <i class="fa fa-bars" aria-hidden="true"></i>
        </button>

        <div class="topbar-search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="text" placeholder="Cari produk, pesanan, pelanggan...">
        </div>

        <div class="topbar-actions">
            <!-- JavaScript Clock -->
            <div class="digital-clock-wrapper">
                <i class="fa fa-clock-o" aria-hidden="true"></i>
                <span id="digitalClock">Loading time...</span>
            </div>

            <!-- Notifications -->
            <div class="notification-icon-wrapper">
                <i class="fa fa-bell" aria-hidden="true"></i>
                <span class="notification-badge">8</span>
            </div>

            <!-- Admin Profile -->
            <div class="admin-profile-topbar">
                <img src="../images/account.png" alt="Admin" class="admin-avatar" onerror="this.src='https://via.placeholder.com/40/4A148C/ffffff?text=AD'">
                <div class="admin-info-text">
                    <span class="admin-name-text"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator'); ?></span>
                    <span class="admin-role-text">Administrator</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="admin-content-body">

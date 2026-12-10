<?php
// admin/includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../config/database.php';

// Fetch settings for site title & logo
$settings_query = "SELECT * FROM settings";
$settings_result = mysqli_query($conn, $settings_query);
$shop_settings = [];
if ($settings_result) {
    while ($row = mysqli_fetch_assoc($settings_result)) {
        if (!empty($row['setting_key'])) {
            $shop_settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}
$shop_name = isset($shop_settings['shop_name']) ? htmlspecialchars($shop_settings['shop_name']) : 'E-STORE';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - <?php echo $shop_name; ?></title>
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <!-- Google Fonts Outfit & Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4A148C;
            --primary-gradient: linear-gradient(135deg, #311B92 0%, #4A148C 100%);
            --accent-color: #7b1fa2;
            --success-color: #2e7d32;
            --warning-color: #ef6c00;
            --info-color: #1565c0;
            --danger-color: #c62828;
            --bg-soft: #f4f5f9;
            --text-dark: #2d3748;
            --text-muted: #718096;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-soft);
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar styling resides in sidebar.php, but layout here */
        .admin-main-wrapper {
            flex: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
            min-width: 0;
            transition: all 0.3s ease;
        }

        /* Topbar styling */
        .admin-topbar {
            background-color: #ffffff;
            height: 70px;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 99;
        }

        /* Searchbar */
        .topbar-search {
            position: relative;
            width: 350px;
        }

        .topbar-search input {
            width: 100%;
            height: 40px;
            padding-left: 40px;
            padding-right: 15px;
            background-color: #f7fafc;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .topbar-search input:focus {
            background-color: #ffffff;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(123, 31, 162, 0.1);
            outline: none;
        }

        .topbar-search i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 15px;
        }

        /* Topbar Actions */
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        /* Live Badge clock */
        .digital-clock-wrapper {
            background-color: #f7fafc;
            border: 1px solid var(--border-color);
            padding: 8px 15px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .digital-clock-wrapper i {
            color: var(--accent-color);
        }

        /* Notifications */
        .notification-icon-wrapper {
            position: relative;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background-color: #f7fafc;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .notification-icon-wrapper:hover {
            background-color: #edf2f7;
            color: var(--accent-color);
        }

        .notification-icon-wrapper i {
            font-size: 18px;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 10px;
            border: 2px solid #ffffff;
        }

        /* Admin Profile Info */
        .admin-profile-topbar {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid var(--border-color);
        }

        .admin-info-text {
            display: flex;
            flex-direction: column;
        }

        .admin-name-text {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0;
            line-height: 1.2;
        }

        .admin-role-text {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            margin: 0;
        }

        /* Content area spacing */
        .admin-content-body {
            padding: 30px;
            flex: 1;
        }

        /* Card styles for general panels */
        .panel-custom {
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
            border: 1px solid var(--border-color);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .panel-custom-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .panel-custom-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0;
        }

        .panel-custom-body {
            padding: 25px;
        }

        /* Standard buttons */
        .btn-gradient-primary {
            background: var(--primary-gradient);
            color: #ffffff !important;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            padding: 8px 16px;
            transition: all 0.3s ease;
        }

        .btn-gradient-primary:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(74, 20, 140, 0.2);
        }

        /* Shared Table & Status Badge Styles across all admin pages */
        .table-responsive-custom {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table-custom-db {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .table-custom-db thead th {
            background: #f8f9fc;
            color: #4b5563;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 13px 16px;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        .table-custom-db tbody td {
            padding: 13px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: var(--text-dark);
        }

        .table-custom-db tbody tr:hover {
            background-color: #faf9fd;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-pending { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .badge-diproses { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .badge-dikirim { background: #f3e8ff; color: #6b21a8; border: 1px solid #e9d5ff; }
        .badge-selesai { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .badge-dibatalkan { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

        /* Toggle Menu for mobile */
        .menu-toggle-btn {
            display: none;
            font-size: 20px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-dark);
        }

        @media (max-width: 991px) {
            .admin-main-wrapper {
                margin-left: 0;
            }
            .menu-toggle-btn {
                display: block;
            }
            .topbar-search {
                display: none; /* Hide search bar on tablets/mobile topbar to save space */
            }
        }
    </style>
</head>
<body>

<div class="admin-layout">

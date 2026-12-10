<?php
// header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'includes/helpers.php';

// Fetch global settings from row id=1
$settings_query = "SELECT * FROM settings WHERE id = 1";
$settings_result = $conn->query($settings_query);
$shop_settings = [];
if ($settings_result && $settings_result->num_rows > 0) {
    $shop_settings = $settings_result->fetch_assoc();
}

$shop_name = !empty($shop_settings['store_name']) ? htmlspecialchars($shop_settings['store_name']) : 'E-STORE';
$shop_tagline = !empty($shop_settings['store_tagline']) ? htmlspecialchars($shop_settings['store_tagline']) : 'Perlengkapan Paskibraka Premium';
$shop_logo = !empty($shop_settings['logo']) ? htmlspecialchars($shop_settings['logo']) : 'images/logo.png';
$shop_phone = !empty($shop_settings['store_phone']) ? htmlspecialchars($shop_settings['store_phone']) : '+62 812 3456 7890';
$shop_email = !empty($shop_settings['store_email']) ? htmlspecialchars($shop_settings['store_email']) : 'admin@estore.com';
$shop_address = !empty($shop_settings['store_address']) ? htmlspecialchars($shop_settings['store_address']) : 'Jl. Pemuda No. 10, Jakarta Pusat';
$topbar_welcome_text = !empty($shop_settings['topbar_welcome_text']) ? htmlspecialchars($shop_settings['topbar_welcome_text']) : 'Welcome to E-STORE';

// Fetch categories
$categories_query = "SELECT * FROM categories ORDER BY name ASC";
$categories_result = $conn->query($categories_query);
$categories = [];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Calculate cart count
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $cart_stmt = $conn->prepare("SELECT SUM(quantity) as total FROM carts WHERE user_id = ?");
    if ($cart_stmt) {
        $cart_stmt->bind_param("i", $user_id);
        $cart_stmt->execute();
        $cart_result = $cart_stmt->get_result();
        if ($cart_result) {
            $cart_row = $cart_result->fetch_assoc();
            $cart_count = isset($cart_row['total']) ? intval($cart_row['total']) : 0;
        }
        $cart_stmt->close();
    }
} else {
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $qty) {
            $cart_count += (int)$qty;
        }
    }
}

// Calculate wishlist count
$wishlist_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $wish_stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlists WHERE user_id = ?");
    if ($wish_stmt) {
        $wish_stmt->bind_param("i", $user_id);
        $wish_stmt->execute();
        $wish_result = $wish_stmt->get_result();
        if ($wish_result) {
            $wish_row = $wish_result->fetch_assoc();
            $wishlist_count = isset($wish_row['total']) ? intval($wish_row['total']) : 0;
        }
        $wish_stmt->close();
    }
}
?>
<!DOCTYPE html>
<!--[if IE]><![endif]-->
<!--[if lt IE 6 ]> <html lang="en" class="ie6">    <![endif]-->
<!--[if IE 7 ]>    <html lang="en" class="ie7">    <![endif]-->
<!--[if IE 8 ]>    <html lang="en" class="ie8">    <![endif]-->
<!--[if IE 9 ]>    <html lang="en" class="ie9">    <![endif]-->
<!--[if (gt IE 9)|!(IE)]><!-->
<html lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="description" content="<?php echo e($shop_settings['store_description'] ?? ''); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $shop_name; ?> - <?php echo $shop_tagline; ?></title>
	
	<!-- Font css  -->
    <link href='https://fonts.googleapis.com/css?family=Open+Sans:300,400,700,800' rel='stylesheet' type='text/css'>
	<link href='https://fonts.googleapis.com/css?family=Bitter' rel='stylesheet' type='text/css'>
    <link href='https://fonts.googleapis.com/css?family=Lato:400,400italic,700' rel='stylesheet' type='text/css'>
    <link rel="stylesheet" href="fonts/fonts.css">
	
    <!-- Fontawesome css      -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="css/normalize.css">
	
    <!-- Bootstrap css      -->
    <link rel="stylesheet" href="css/bootstrap.css">
	
    <!-- Owncarousel css      -->
    <link rel="stylesheet" href="css/owl.carousel.css">
	
	<!-- image zoom -->
	<link rel="stylesheet" href="css/glasscase.css">
	<link rel="stylesheet" href="css/glasscase.minf195.css">
	
    <!-- CSS STYLE-->
    <link rel="stylesheet" type="text/css" href="css/style.css" media="screen" />
	
    <!-- SLIDER REVOLUTION 4.x CSS SETTINGS -->
    <link rel="stylesheet" type="text/css" href="css/extralayers.css" media="screen" />
    <link rel="stylesheet" type="text/css" href="rs-plugin/css/settings.css" media="screen" />
	
    <!-- Main css   -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="css/responsive.css">
	
	<!-- Favicons -->
	<link rel="apple-touch-icon-precomposed" href="images/apple-touch-icon-precomposed.png">
	<link rel="shortcut icon" type="image/png" href="images/favicon.png"/>
    
    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
	  <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
	  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
	<![endif]-->
	
	<!-- Google Fonts Outfit & Inter -->
	<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
	
	<style>
		/* Custom Premium SECTOR-T Styles */
		:root {
			--sector-primary: #4A148C;
			--sector-primary-gradient: linear-gradient(135deg, #311B92 0%, #4A148C 100%);
			--sector-accent: #7b1fa2;
			--sector-dark: #120E2E;
			--sector-light: #f8f9fa;
			--sector-border: #e2e8f0;
			--sector-gold: #f89d18;
		}

		/* Topbar Modern Styles */
		.header-area {
			background-color: var(--sector-dark) !important;
			padding: 10px 0 !important;
			border-bottom: 1px solid rgba(255,255,255,0.05);
		}
		.header-area a, .header-area li {
			color: #cbd5e1 !important;
			font-size: 13px !important;
			font-family: 'Outfit', sans-serif !important;
			font-weight: 500 !important;
		}
		.header-area a:hover {
			color: var(--sector-gold) !important;
		}
		.header-area ul li a {
			border-right: 1px solid rgba(255,255,255,0.15) !important;
			padding-right: 15px !important;
		}
		.header-area ul li:last-child a {
			border-right: none !important;
		}
		
		/* Dropdown Menu in Topbar */
		.header-right .dropdown-menu {
			background-color: #ffffff !important;
			border: 1px solid var(--sector-border) !important;
			box-shadow: 0 10px 25px rgba(0,0,0,0.08) !important;
			border-radius: 8px !important;
			padding: 8px 0 !important;
		}
		.header-right .dropdown-menu li {
			padding: 0 !important;
			display: block !important;
		}
		.header-right .dropdown-menu li a {
			color: #334155 !important;
			padding: 8px 18px !important;
			display: block !important;
			font-family: 'Outfit', sans-serif !important;
			font-size: 13px !important;
			font-weight: 600 !important;
			border-right: none !important;
			transition: all 0.2s ease !important;
		}
		.header-right .dropdown-menu li a:hover {
			background-color: #f1f5f9 !important;
			color: var(--sector-primary) !important;
		}

		/* Logo Area Redesign */
		.logo_area {
			background: #ffffff !important;
			padding: 22px 0 !important;
			box-shadow: 0 4px 15px rgba(0,0,0,0.03);
			border-bottom: 1px solid var(--sector-border);
		}
		.brand-identity {
			display: flex;
			align-items: center;
			gap: 15px;
			text-decoration: none;
		}
		.brand-logo-img {
			max-height: 55px;
			width: auto;
			object-fit: contain;
			transition: transform 0.3s ease;
		}
		.brand-logo-img:hover {
			transform: scale(1.05);
		}
		.brand-text-wrapper {
			display: flex;
			flex-direction: column;
			justify-content: center;
		}
		.brand-title-text {
			font-family: 'Outfit', sans-serif !important;
			font-size: 24px !important;
			font-weight: 800 !important;
			color: var(--sector-primary) !important;
			margin: 0 !important;
			letter-spacing: 0.5px;
			line-height: 1.1;
		}
		.brand-tagline-text {
			font-size: 10px !important;
			color: #64748b !important;
			margin: 4px 0 0 0 !important;
			font-weight: 700 !important;
			text-transform: uppercase;
			letter-spacing: 0.7px;
		}

		/* Search Bar Premium */
		.search-area-new {
			width: 100%;
			position: relative;
			margin-top: 5px;
		}
		.search-field-new {
			width: 100% !important;
			height: 46px !important;
			padding: 10px 50px 10px 20px !important;
			background: #f8fafc !important;
			border: 1.5px solid #cbd5e1 !important;
			border-radius: 23px !important;
			font-size: 14px !important;
			font-weight: 500 !important;
			color: #334155 !important;
			transition: all 0.3s ease !important;
			font-family: 'Outfit', sans-serif !important;
		}
		.search-field-new:focus {
			background: #ffffff !important;
			border-color: var(--sector-accent) !important;
			box-shadow: 0 0 0 4px rgba(123, 31, 162, 0.15) !important;
			outline: none !important;
		}
		.search-btn-new {
			position: absolute !important;
			right: 5px !important;
			top: 50% !important;
			transform: translateY(-50%) !important;
			width: 36px !important;
			height: 36px !important;
			background: var(--sector-primary-gradient) !important;
			border: none !important;
			border-radius: 50% !important;
			color: #ffffff !important;
			cursor: pointer !important;
			display: flex !important;
			align-items: center !important;
			justify-content: center !important;
			transition: all 0.3s ease !important;
			outline: none !important;
		}
		.search-btn-new:hover {
			opacity: 0.9 !important;
			transform: translateY(-50%) scale(1.05) !important;
		}
		.search-btn-new i {
			font-size: 14px !important;
		}

		/* Header Right Widgets */
		.header-widgets-wrapper {
			display: flex;
			align-items: center;
			justify-content: flex-end;
			gap: 25px;
			margin-top: 5px;
		}
		.widget-call {
			display: flex;
			align-items: center;
			gap: 12px;
			text-decoration: none !important;
		}
		.widget-call-icon {
			width: 40px;
			height: 40px;
			background: #f3e5f5;
			color: var(--sector-primary);
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 18px;
			transition: all 0.3s ease;
		}
		.widget-call:hover .widget-call-icon {
			background: var(--sector-primary);
			color: #ffffff;
			transform: rotate(15deg);
		}
		.widget-call-info {
			display: flex;
			flex-direction: column;
		}
		.widget-call-label {
			font-size: 10px;
			color: #64748b;
			font-weight: 700;
			text-transform: uppercase;
			margin: 0;
			line-height: 1.2;
		}
		.widget-call-value {
			font-size: 14px;
			font-weight: 700;
			color: #1e293b;
			text-decoration: none;
			font-family: 'Outfit', sans-serif !important;
		}

		.widget-cart-new {
			display: flex;
			align-items: center;
			background: var(--sector-primary-gradient);
			color: #ffffff !important;
			padding: 10px 18px;
			border-radius: 20px;
			gap: 8px;
			font-weight: 700;
			font-size: 13px;
			transition: all 0.3s ease;
			box-shadow: 0 4px 10px rgba(74, 20, 140, 0.15);
			font-family: 'Outfit', sans-serif !important;
			text-decoration: none !important;
		}
		.widget-cart-new:hover {
			transform: translateY(-2px);
			box-shadow: 0 6px 15px rgba(74, 20, 140, 0.25);
			color: #ffffff !important;
		}
		.widget-cart-count {
			background: #ffffff;
			color: var(--sector-primary);
			font-size: 11px;
			padding: 2px 7px;
			border-radius: 10px;
			font-weight: 800;
			min-width: 20px;
			text-align: center;
		}

		/* Menu Area Premium Violet */
		.menu-area {
			background-color: #ffffff !important;
			border-bottom: 2px solid #f1f5f9 !important;
			box-shadow: 0 2px 8px rgba(0,0,0,0.02) !important;
			padding: 0 !important;
		}
		.categories {
			background: var(--sector-primary-gradient) !important;
			border-radius: 6px 6px 0 0 !important;
			margin-top: 0 !important;
		}
		.categories ul#nav li {
			padding: 15px 20px !important;
			font-family: 'Outfit', sans-serif !important;
			font-weight: 700 !important;
		}
		.categories ul#nav li i {
			margin-left: 20px !important;
		}
		.main-menu ul li {
			padding: 15px 20px !important;
		}
		.main-menu ul li a {
			font-family: 'Outfit', sans-serif !important;
			font-weight: 600 !important;
			color: #334155 !important;
			transition: all 0.2s ease !important;
			font-size: 14px !important;
		}
		.main-menu ul li a:hover, .main-menu ul#navigation li.active a {
			color: var(--sector-primary) !important;
			background: transparent !important;
		}
		.main-menu ul li.active {
			border-bottom: 3px solid var(--sector-primary);
		}
	</style>
</head>

<body>
    <!--  HEADER-AREA  -->
	<header class="entire_header">
		<div class="header-area">
			<div class="container">
				<div class="row">
					<div class="col-md-6 col-sm-5">
						<div class="user-menu">
							<ul class="list-unstyled list-inline">
								<li><i class="fa fa-bullhorn" style="margin-right: 5px; color: var(--sector-gold);"></i> <?php echo $topbar_welcome_text; ?></li>
							</ul>
						</div>
					</div>
					<div class="col-md-6 col-sm-7">
						<div class="header-right">
							<ul>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <li class="dropdown dropdown-small">
                                        <a data-toggle="dropdown" data-hover="dropdown" class="dropdown-toggle" href="#"><img class="account" src="images/account.png" alt="#"><span class="value">Hai, <?php echo e($_SESSION['user_name'] ?? 'Pelanggan'); ?> </span><i class="fa fa-angle-down"></i>
                                        </a>
                                        <ul class="dropdown-menu account-menu">
                                            <li><a href="order-history.php"><i class="fa fa-user" style="width: 15px; margin-right: 5px;"></i> My Account</a></li>
                                            <li><a href="wishlist.php"><i class="fa fa-heart" style="width: 15px; margin-right: 5px;"></i> Wishlist</a></li>
                                            <li><a href="logout.php"><i class="fa fa-sign-out" style="width: 15px; margin-right: 5px;"></i> Logout</a></li>
                                        </ul>
                                    </li>
                                    <li><a href="wishlist.php"><i class="fa fa-heart-o"></i> Wishlist (<?php echo $wishlist_count; ?>)</a></li>
                                <?php else: ?>
                                    <li><a href="register.php"><i class="fa fa-user-plus"></i> Register</a></li>
                                    <li><a href="login.php"><i class="fa fa-sign-in"></i> Login</a></li>
                                <?php endif; ?>
								<li>
									<a href="checkout.php"><i class="fa fa-shopping-bag"></i> Checkout</a>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>
		<!-- Header-area:END -->
		
		<!-- Logo-area -->
		<div class="logo_area">
			<div class="container">
				<div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
					<!-- Brand Logo & Identity -->
					<div class="col-sm-4 col-md-4 col-xs-12">
						<a href="index.php" class="brand-identity">
							<img src="<?php echo $shop_logo; ?>" alt="<?php echo $shop_name; ?>" class="brand-logo-img">
							<div class="brand-text-wrapper">
								<h1 class="brand-title-text"><?php echo $shop_name; ?></h1>
								<p class="brand-tagline-text"><?php echo $shop_tagline; ?></p>
							</div>
						</a>
					</div>
					<!-- Modern Search Bar -->
					<div class="col-sm-5 col-md-5 col-xs-12">
						<div class="search-area-new">
							<form action="products.php" method="get">
								<input class="search-field-new" name="search" placeholder="Search product..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" />
								<button type="submit" class="search-btn-new">
									<i class="fa fa-search"></i>
								</button>
							</form>
						</div>
					</div>
					<!-- Quick Widgets (Call & Cart) -->
					<div class="col-sm-3 col-md-3 col-xs-12">
						<div class="header-widgets-wrapper">
							<!-- Call Center -->
							<a href="tel:<?php echo str_replace(' ', '', $shop_phone); ?>" class="widget-call hidden-xs">
								<div class="widget-call-icon">
									<i class="fa fa-phone"></i>
								</div>
								<div class="widget-call-info">
									<span class="widget-call-label">CALL CENTER</span>
									<span class="widget-call-value"><?php echo $shop_phone; ?></span>
								</div>
							</a>
							<!-- Shopping Cart -->
							<a href="cart.php" class="widget-cart-new">
								<i class="fa fa-shopping-cart" style="font-size: 16px;"></i>
								<span>Cart</span>
								<span class="widget-cart-count"><?php echo $cart_count; ?></span>
							</a>
						</div>
					</div>
				</div>
			</div>
		</div>
		<!-- LOGO-AREA:END -->
		
		<!-- MENU-AREA -->
		<div class="menu-area">
			<div class="container">
				<div class="row">
					<div class="col-md-3 col-sm-4 col-xs-12">
						<div class="categories">
							<ul id="nav">
								<li>Categories <i class="fa fa-bars" style="margin-left: 10px;"></i>
									<ul>
                                        <?php foreach ($categories as $cat): ?>
                                            <li><a href="products.php?category_id=<?php echo (int)$cat['id']; ?>"><i class="fa <?php echo e($cat['icon'] ?? 'fa-bars'); ?>"></i> <?php echo e($cat['name'] ?? ''); ?></a></li>
                                        <?php endforeach; ?>
									</ul>
								</li>
							</ul>
						</div>
					</div>
					<div class="col-md-9 col-sm-8 col-xs-12">
						<nav class="main-menu">
							<ul id="navigation">
								<li class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><a href="index.php">Home</a></li>
								<li class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>"><a href="products.php">Shop</a></li>
								<li class="<?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>"><a href="contact.php">Contact Us</a></li>
							</ul>
						</nav>
						
						<!-- Mobile Navigation -->
						<div class="only-for-mobile">
							<div class="col-xs-12">
								<ul class="ofm">
									<li class="m_nav"><i class="fa fa-bars"></i> Navigation</li>
								</ul>
								<!-- MOBILE MENU -->
								<div class="mobi-menu">
									<div id='cssmenu'>
										<ul>
											<li><a href='index.php'><span>Home</span></a></li>
											<li><a href='products.php'><span>Shop</span></a></li>
											<li><a href='contact.php'><span>Contact Us</span></a></li>
										</ul>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<!-- MENU-AREA:END -->
	</header>
    <!-- Header-AREA END -->

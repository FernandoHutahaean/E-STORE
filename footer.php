<?php
// footer.php
?>

	<!-- Entire FOOTER START -->
	<footer class="entire_footer">
		
		<!-- FOOTER-WIDGET-AREA -->
		<div class="footer-widget">
			<div class="ovelay">
				<div class="container">
					<div class="row">

						<div class="col-sm-4 col-xs-12">
							<div class="widget_logo">
								<a href="index.php">
									<img src="<?php echo $shop_logo; ?>" alt="logo" style="max-height: 40px; margin-bottom: 15px;">
								</a>

								<?php if (!empty($shop_settings['footer_text'])): ?>
									<p style="color:#bbb; font-size:13px; line-height: 1.6; margin-bottom: 15px;">
										<?php echo htmlspecialchars($shop_settings['footer_text']); ?>
									</p>
								<?php endif; ?>

								<ul>
									<li>
										<div class="wl_left">
											<i class="fa fa-location-arrow"></i>
										</div>
										<div class="wl_right">
											<span>Address :</span> <?php echo $shop_address; ?>
										</div>
									</li>

									<li>
										<div class="wl_left">
											<i class="fa fa-envelope-o"></i>
										</div>
										<div class="wl_right">
											<span>E-mail :</span> <?php echo $shop_email; ?>
										</div>
									</li>

									<li>
										<div class="wl_left">
											<i class="fa fa-phone"></i>
										</div>
										<div class="wl_right">
											<span>Phone :</span> <?php echo $shop_phone; ?>
										</div>
									</li>
								</ul>
							</div>
						</div>

						<div class="col-sm-3 col-xs-12">
							<div class="widget_single">
								<h4><a href="#">My Account</a></h4>
								<ul>
									<li><a href="order-history.php">Order History</a></li>
									<li><a href="wishlist.php">Wishlist</a></li>
									<li><a href="cart.php">Shopping Cart</a></li>
									<li><a href="checkout.php">Checkout</a></li>
								</ul>
							</div>
						</div>

						<div class="col-sm-3 col-xs-12">
							<div class="widget_single">
								<h4><a href="#">Quick Links</a></h4>
								<ul>
									<li><a href="index.php">Home</a></li>
									<li><a href="products.php">Shop Products</a></li>
									<li><a href="contact.php">Contact Us</a></li>
								</ul>
							</div>
						</div>

						<div class="col-sm-2 col-xs-12">
							<div class="widget_single">
								<h4><a href="#">Services</a></h4>
								<ul>
									<li><a href="#">Shipping & Returns</a></li>
									<li><a href="#">Secure Shopping</a></li>
									<li><a href="#">Easy Replacement</a></li>
								</ul>
							</div>
						</div>

					</div>
				</div>
			</div>
		</div>
		<!-- FOOTER-WIDGET-AREA:END -->
		
		<!-- FOOTER-AREA -->
		<div class="footer_area">
			<div class="container">
				<div class="row">

					<div class="col-md-6 col-sm-6 col-xs-12">
						<div class="footer_text">
							<p>&copy; 2026 <a href="index.php"><?php echo $shop_name; ?></a>. All rights reserved</p>
						</div>
					</div>

					<div class="col-md-6 col-sm-6 col-xs-12">
						<div class="footer_right">
							<ul>
								<li><a href="#"><img src="images/mc.png" alt="" /></a></li>
								<li><a href="#"><img src="images/visa.png" alt="" /></a></li>
								<li><a href="#"><img src="images/crr.png" alt="" /></a></li>
								<li><a href="#"><img src="images/disco.png" alt="" /></a></li>
								<li><a href="#"><img src="images/bank.png" alt="" /></a></li>
							</ul>
						</div>
					</div>

				</div>
			</div>
		</div>
		<!-- FOOTER-AREA:END -->

	</footer>
	<!-- Entire FOOTER END -->
	
	<!-- jQuery latest -->
	<script type="text/javascript" src="js/jQuery.2.1.4.js"></script>
	
	<!-- js Modernizr -->
	<script src="js/modernizr-2.6.2.min.js"></script>
	
	<!-- js CounterUp -->
	<script src="js/jquery.counterup.min.js"></script>
	<script type="text/javascript">
		jQuery(document).ready(function($){
			if (typeof $.fn.counterUp !== 'undefined') {
				$('.counter').counterUp({ delay: 10, time: 1000 });
			}
		});
	</script>

	<!-- Revolution slider -->
	<script type="text/javascript" src="rs-plugin/js/jquery.themepunch.tools.min.js"></script>
	<script type="text/javascript" src="rs-plugin/js/jquery.themepunch.revolution.min.js"></script>
	
	<!-- Bootstrap js -->
	<script src="js/bootstrap.min.js"></script>
	
	<!-- Plugins js -->
	<script src="js/plugins.js"></script>
	
	<!-- Owl js -->
	<script src="js/owl.carousel.min.js"></script>
	
	<!-- Custom js -->
	<script src="js/main.js"></script>

</body>
</html>
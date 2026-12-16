</main>

<footer class="foot">
	<div class="wrap">
		<div class="foot-main">
			<div>
				<?php echo eg_logo(); // phpcs:ignore ?>
				<a class="foot-phone" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
				<p>Monday to Saturday, 6:30am to 4pm</p>
			</div>
			<nav class="foot-links" aria-label="Footer">
				<?php echo eg_nav_items(); // phpcs:ignore ?>
				<a href="<?php echo esc_url( home_url( '/#quote' ) ); ?>">Get a quote</a>
				<a href="<?php echo esc_url( eg_detail( 'instagram' ) ); ?>" target="_blank" rel="noopener">Instagram</a>
				<a href="<?php echo esc_url( eg_detail( 'facebook' ) ); ?>">Facebook</a>
			</nav>
		</div>
		<p class="copy">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Evolution Group QLD. Brisbane, Gold Coast, Sunshine Coast. Prices exclude GST.</p>
	</div>
</footer>

<div class="dock">
	<a class="btn d" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo eg_icon( 'phone' ); // phpcs:ignore ?> Call</a>
	<a class="btn g" href="<?php echo esc_url( home_url( '/#quote' ) ); ?>">Free quote <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></a>
</div>
<?php wp_footer(); ?>
</body>
</html>

</main>

<footer>
	<div class="wrap">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo eg_mark(); // phpcs:ignore ?><div><b>Evolution Group</b><span>QLD</span></div></a>
		<span>Tiling, epoxy flooring and painting. Brisbane, Gold Coast, Sunshine Coast.</span>
		<a href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
		<a href="<?php echo esc_url( eg_detail( 'instagram' ) ); ?>">Instagram</a>
		<a href="<?php echo esc_url( eg_detail( 'facebook' ) ); ?>">Facebook</a>
	</div>
</footer>

<div class="callbar"><a href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>">Call Martin</a><a href="<?php echo esc_url( home_url( '/#quote' ) ); ?>">Free quote</a></div>
<?php wp_footer(); ?>
</body>
</html>

</main>

<footer>
	<div class="foot-word" aria-hidden="true">Evolution</div>
	<div class="wrap">
		<div class="foot-row">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Evolution Group QLD. Tiling, epoxy flooring and painting.</span>
			<span>Brisbane, Gold Coast, Sunshine Coast</span>
			<span>
				<a href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo esc_html( eg_detail( 'phone' ) ); ?></a> &nbsp;
				<a href="<?php echo esc_url( eg_detail( 'instagram' ) ); ?>">Instagram</a> &nbsp;
				<a href="<?php echo esc_url( eg_detail( 'facebook' ) ); ?>">Facebook</a>
			</span>
		</div>
	</div>
</footer>

<div class="callbar"><a href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>">Call Martin</a><a href="<?php echo esc_url( home_url( '/#quote' ) ); ?>">Free quote</a></div>
<?php wp_footer(); ?>
</body>
</html>

<section class="sec wrap" id="quote">
	<div class="q">
		<div class="q-text">
			<h2>Get a free quote</h2>
			<p>Tell us about the job and Martin will call you back. Photos or plans help us price it faster.</p>
			<a class="q-phone" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo eg_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
		</div>
		<?php echo eg_quote_form(); // phpcs:ignore ?>
	</div>
</section>

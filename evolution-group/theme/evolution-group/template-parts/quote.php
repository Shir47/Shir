<section class="quote" id="quote">
	<div class="wrap quote-grid">
		<div>
			<h2 data-lines><span class="line"><span>Got a job</span></span><span class="line"><span>in mind?</span></span></h2>
			<p class="lead" data-fade>Tell us what you need and we will come back to you with a quote. Or call Martin and talk it through.</p>
			<a class="big-phone" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
			<dl class="hours">
				<dt>Mon to Fri</dt><dd>6:30am to 4:00pm</dd>
				<dt>Saturday</dt><dd>6:30am to 4:00pm</dd>
				<dt>Sunday</dt><dd>Closed</dd>
			</dl>
			<p class="socials"><a href="<?php echo esc_url( eg_detail( 'instagram' ) ); ?>">Instagram</a><a href="<?php echo esc_url( eg_detail( 'facebook' ) ); ?>">Facebook</a></p>
		</div>
		<?php echo eg_quote_form(); // phpcs:ignore ?>
	</div>
</section>

<section class="band band-paper" id="quote">
	<div class="wrap quote">
		<div>
			<h2>Tell us about your job.</h2>
			<p style="margin-top:18px;color:var(--mute);max-width:28em">Fill in the form and we will come back to you with a quote. Or call Martin and talk it through.</p>
			<a class="big-phone" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
			<p><a href="<?php echo esc_url( eg_detail( 'instagram' ) ); ?>">Instagram</a> &nbsp; <a href="<?php echo esc_url( eg_detail( 'facebook' ) ); ?>">Facebook</a></p>
			<dl class="hours">
				<dt>Mon to Fri</dt><dd>6:30am to 4:00pm</dd>
				<dt>Saturday</dt><dd>6:30am to 4:00pm</dd>
				<dt>Sunday</dt><dd>Closed</dd>
			</dl>
		</div>
		<?php echo eg_quote_form(); // phpcs:ignore ?>
	</div>
</section>

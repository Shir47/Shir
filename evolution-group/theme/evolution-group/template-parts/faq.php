<section class="sec wrap" id="faq">
	<div class="h"><h2>Questions, answered</h2></div>
	<div class="faq">
		<?php foreach ( eg_faqs() as $faq ) : ?>
			<details>
				<summary><?php echo esc_html( $faq[0] ); ?></summary>
				<p><?php echo esc_html( $faq[1] ); ?></p>
			</details>
		<?php endforeach; ?>
	</div>
</section>

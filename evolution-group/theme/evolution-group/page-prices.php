<?php
get_header();
$items = array();
foreach ( eg_prices() as $group => $rows ) {
	foreach ( $rows as $row ) {
		$items[] = array( 'g' => $group, 'n' => $row[0], 'u' => $row[2], 'p' => (float) $row[3], 'l' => eg_price_label( $row ) );
	}
}
?>
<section class="wrap hero-wrap">
	<div class="hero page-hero plain">
		<div class="hero-in">
			<h1>Prices</h1>
			<p>Our tiling rates, published. Rates cover labour, adhesive and standard grout and exclude GST. Minimum charge $<?php echo esc_html( eg_min_charge() ); ?>.</p>
			<div class="cta">
				<a class="btn g" href="#estimate">Instant estimate <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></a>
				<a class="btn glass" href="#quote">Get a free quote</a>
			</div>
		</div>
	</div>
</section>

<section class="sec wrap">
	<div class="h"><h2>Price list</h2></div>
	<div class="card prices"><?php echo eg_price_tables(); // phpcs:ignore ?></div>
	<p class="fine">Rates apply to prepared, flat surfaces with reasonable access. The final price is confirmed after a free site visit or from your plans, and any changes are agreed in writing before work starts. Epoxy flooring and painting are quoted per job.</p>
</section>

<section class="sec wrap" id="estimate">
	<div class="h"><h2>Instant estimate</h2></div>
	<p class="lead">Add the areas you need done and any extras. Measure length × width for floors, and wall length × tile height for walls.</p>
	<div class="card est" data-est data-min="<?php echo esc_attr( eg_min_charge() ); ?>" data-items="<?php echo esc_attr( wp_json_encode( $items ) ); ?>">
		<div class="est-rows"></div>
		<button class="btn o" type="button" data-add>+ Add an area or extra</button>
		<div class="est-total"><span>Rough estimate, ex GST</span><b data-total>$0</b></div>
		<p class="fine" data-note></p>
		<a class="btn g" href="#quote">Send it for a firm quote <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></a>
		<noscript><p>The estimate tool needs JavaScript. Call us and we will price it for you.</p></noscript>
	</div>
</section>

<?php
get_template_part( 'template-parts/faq' );
get_template_part( 'template-parts/quote' );
get_footer();

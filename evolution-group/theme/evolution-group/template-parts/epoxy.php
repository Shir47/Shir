<?php
/**
 * Epoxy page: the two flake systems and the colour visualiser.
 */
$blends = eg_flake_blends();
?>
<section class="sec wrap" id="epoxy-prices">
	<div class="h"><h2>Two flake systems</h2></div>
	<p class="lead">Both start with the same preparation and the same flake colours. The difference is the top coat and how much wear and sun the floor is built to take.</p>
	<div class="plans">
		<?php foreach ( eg_epoxy_plans() as $i => $plan ) : ?>
			<article class="plan<?php echo $i ? ' top' : ''; ?>">
				<?php if ( $i ) : ?><span class="tag">Most durable</span><?php endif; ?>
				<h3><?php echo esc_html( $plan['name'] ); ?> epoxy flake system</h3>
				<p class="rate"><b>$<?php echo esc_html( number_format( $plan['price'] ) ); ?></b> per m² + GST</p>
				<p><?php echo esc_html( $plan['sum'] ); ?></p>
				<ul>
					<?php foreach ( $plan['list'] as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?>
				</ul>
				<p class="best"><span>Best for</span><?php echo esc_html( $plan['for'] ); ?></p>
				<a class="btn <?php echo $i ? 'g' : ''; ?>" href="#quote" data-quote-note="<?php echo esc_attr( $plan['name'] . ' epoxy flake system' ); ?>">Quote the <?php echo esc_html( $plan['name'] ); ?> system <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></a>
			</article>
		<?php endforeach; ?>
	</div>
	<p class="fine">Rates are per square metre plus GST for sound concrete. Removing old coatings, major crack repair and moisture treatment are priced after we see the floor.</p>
</section>

<section class="sec wrap" id="visualiser">
	<div class="h"><h2>Epoxy visualiser</h2></div>
	<p class="lead">Pick a flake colour and see it on a garage floor. Then send it with your quote request.</p>
	<div class="card viz" data-viz data-blends="<?php echo esc_attr( wp_json_encode( $blends ) ); ?>">
		<div class="viz-stage">
			<canvas width="1200" height="750" role="img" aria-label="Garage floor preview in the chosen flake colour"></canvas>
			<canvas class="viz-close" width="220" height="220" aria-hidden="true"></canvas>
		</div>
		<div class="viz-side">
			<p class="viz-name">Colour: <b data-viz-name><?php echo esc_html( $blends[0][0] ); ?></b></p>
			<div class="viz-picks" role="group" aria-label="Flake colour">
				<?php foreach ( $blends as $i => $blend ) : ?>
					<button type="button" data-blend="<?php echo esc_attr( $i ); ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>">
						<i style="background:<?php echo esc_attr( $blend[1] ); ?>"><?php foreach ( $blend[2] as $chip ) : ?><u style="background:<?php echo esc_attr( $chip ); ?>"></u><?php endforeach; ?></i>
						<span><?php echo esc_html( $blend[0] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<a class="btn g" href="#quote" data-viz-quote>Quote this colour <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></a>
			<p class="fine">Screen colours are a guide only. We bring real flake samples to your free site visit.</p>
		</div>
		<noscript><p>The visualiser needs JavaScript. Ask us for flake samples and we will bring them to you.</p></noscript>
	</div>
</section>

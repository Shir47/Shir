<?php
get_header();
$arrow = eg_icon( 'arrow' );
$services = array(
	array( 'tiling', 'Tiling', 'hero_tile_wide', 'Careful set-out, flat floors and even joints, in new work and renovations.', array( 'Bathrooms', 'Floors', 'Splashbacks', 'Outdoor and pools' ) ),
	array( 'epoxy-flooring', 'Epoxy flooring', 'hero_epoxy', 'Concrete ground and prepared first, then coated for a seamless floor that lasts.', array( 'Garages', 'Flake finish', 'Workshops', 'Non-slip' ) ),
	array( 'painting', 'Painting', 'hero_paint', 'Filled, sanded and primed properly, with clean lines and a tidy site.', array( 'Interior', 'Exterior', 'New builds', 'Repaints' ) ),
);
?>
<section class="wrap hero-wrap" id="top">
	<div class="hero">
		<?php
		$eg_photos = get_option( 'eg_photos', array() );
		$eg_wide   = empty( $eg_photos['tile_floor'] ) ? '' : wp_get_attachment_image_url( (int) $eg_photos['tile_floor'], 'full' );
		?>
		<picture>
			<?php if ( $eg_wide ) : ?><source media="(min-width:1000px)" srcset="<?php echo esc_url( $eg_wide ); ?>"><?php endif; ?>
			<?php echo eg_photo( 'hero_tile', 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '' ) ); // phpcs:ignore ?>
		</picture>
		<span class="pill"><i></i>Free quotes, Monday to Saturday</span>
		<div class="hero-in">
			<h1>Tiles, epoxy floors and paint, <span>done right.</span></h1>
			<p>One crew for homes and commercial spaces across South East Queensland.</p>
			<div class="cta">
				<a class="btn g" href="#quote">Get a free quote <?php echo $arrow; // phpcs:ignore ?></a>
				<a class="btn glass" href="<?php echo esc_url( eg_page_url( 'prices' ) ); ?>">See our prices</a>
			</div>
		</div>
	</div>
	<ul class="stats">
		<li><b>7+ yrs</b>in the trade</li>
		<li><b>3 trades</b>one crew</li>
		<li><b>Mon–Sat</b>6:30am to 4pm</li>
		<li class="wide"><b>Published rates</b>clear prices before you call</li>
	</ul>
</section>

<section class="sec wrap" id="services">
	<div class="h"><h2>What we do</h2></div>
	<div class="svc-grid">
		<?php foreach ( $services as $s ) : ?>
			<a class="svc" id="<?php echo esc_attr( strtok( $s[0], '-' ) ); ?>" href="<?php echo esc_url( eg_page_url( $s[0], strtok( $s[0], '-' ) ) ); ?>">
				<figure><?php echo eg_photo( $s[2], 'large', array( 'alt' => '' ) ); // phpcs:ignore ?><span class="go"><?php echo $arrow; // phpcs:ignore ?></span></figure>
				<div>
					<h3><?php echo esc_html( $s[1] ); ?></h3>
					<p><?php echo esc_html( $s[3] ); ?></p>
					<span class="chips"><?php foreach ( $s[4] as $chip ) : ?><span><?php echo esc_html( $chip ); ?></span><?php endforeach; ?></span>
				</div>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<section class="sec wrap" id="regrouting">
	<div class="re">
		<div>
			<small>Regrouting and tile repairs</small>
			<h2>Regrout, <span>don't retile.</span></h2>
			<p>We remove stained or cracked grout, regrout and replace the silicone, so the room looks fresh again without pulling up a single tile.</p>
			<span class="chips"><span>Showers</span><span>Bathrooms</span><span>Kitchen floors</span><span>New silicone</span><span>Cracked tiles</span></span>
			<p class="re-price">Regrouting from <b>$41 per m²</b>, new silicone from <b>$16 per metre</b>.</p>
			<a class="btn g" href="<?php echo esc_url( eg_page_url( 'regrouting' ) ); ?>">More about regrouting <?php echo $arrow; // phpcs:ignore ?></a>
		</div>
		<figure><?php echo eg_photo( 'tile_shower', 'large', array( 'alt' => 'Freshly tiled and grouted shower with a niche' ) ); // phpcs:ignore ?></figure>
	</div>
</section>

<section class="sec" id="projects">
	<div class="wrap h"><h2>Recent work</h2><a href="<?php echo esc_url( eg_page_url( 'projects' ) ); ?>">See all</a></div>
	<div class="rail">
		<?php
		foreach ( (array) get_option( 'eg_projects', array() ) as $project ) {
			$img = wp_get_attachment_image( (int) $project[0], 'large', false, array( 'loading' => 'lazy', 'alt' => $project[1] ) );
			if ( $img ) {
				printf( '<figure class="w">%s<figcaption>%s<span>%s</span></figcaption></figure>', $img, esc_html( $project[1] ), esc_html( $project[2] ) ); // phpcs:ignore
			}
		}
		?>
	</div>
</section>

<?php $eg_videos = eg_video_rail(); ?>
<?php if ( $eg_videos ) : ?>
<section class="sec" id="videos">
	<div class="wrap h"><h2>On the job</h2></div>
	<?php echo $eg_videos; // phpcs:ignore ?>
</section>
<?php endif; ?>

<section class="sec wrap" id="prices">
	<div class="h"><h2>Clear prices</h2><a href="<?php echo esc_url( eg_page_url( 'prices' ) ); ?>">Full price list</a></div>
	<p class="lead">Tiling rates cover labour, adhesive and standard grout, and exclude GST. Painting is quoted per job.</p>
	<div class="card prices"><?php echo eg_price_tables( 6 ); // phpcs:ignore ?></div>
	<div class="est-cta">
		<div><b>Want a rough total?</b><span>Add your areas and get an estimate in a minute.</span></div>
		<a class="btn" href="<?php echo esc_url( eg_page_url( 'prices' ) ); ?>#estimate">Instant estimate <?php echo $arrow; // phpcs:ignore ?></a>
	</div>
</section>

<section class="sec wrap" id="process">
	<div class="h"><h2>How it works</h2></div>
	<ol class="steps card">
		<li><i>1</i><div><h3>Send photos or plans</h3><p>Text or email a few photos of the area, or your plans.</p></div></li>
		<li><i>2</i><div><h3>Get a clear quote</h3><p>A written quote, itemised so you know what is included.</p></div></li>
		<li><i>3</i><div><h3>We prepare, then finish</h3><p>Surfaces are prepared properly before any tile or coat.</p></div></li>
		<li><i>4</i><div><h3>Clean handover</h3><p>We walk the job with you and leave the site clean.</p></div></li>
	</ol>
</section>

<section class="sec wrap" id="who">
	<div class="h"><h2>Who we work with</h2></div>
	<ul class="who-grid">
		<li><b>Homeowners</b>Bathrooms, floors, garages, repaints and outdoor areas.</li>
		<li><b>Builders</b>Tiling, coatings and painting on new builds and fit-outs.</li>
		<li><b>Renovators</b>Bathroom, kitchen and laundry renovations.</li>
		<li><b>Property managers</b>Repairs, regrouting and end-of-lease repaints.</li>
	</ul>
</section>

<section class="sec wrap" id="about">
	<div class="about card">
		<figure><?php echo eg_photo( 'about', 'large', array( 'alt' => 'Evolution Group applying an epoxy floor coating on site' ) ); // phpcs:ignore ?></figure>
		<div>
			<blockquote>We don't follow evolution. <span>We drive it.</span></blockquote>
			<p>Founded in Brisbane City more than seven years ago. We work on luxury homes, investment properties and commercial spaces.</p>
			<p class="who"><i>M+A</i><span>Martin and Ali<small>Founders, Evolution Group QLD</small></span></p>
			<a class="btn o" href="<?php echo esc_url( eg_page_url( 'about' ) ); ?>">About us</a>
		</div>
	</div>
</section>

<section class="sec wrap" id="areas">
	<div class="h"><h2>Where we work</h2></div>
	<ul class="areas">
		<?php foreach ( array( 'Brisbane', 'Gold Coast', 'Sunshine Coast' ) as $area ) : ?>
			<li><?php echo eg_icon( 'pin' ); // phpcs:ignore ?><?php echo esc_html( $area ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>

<?php
get_template_part( 'template-parts/faq' );
get_template_part( 'template-parts/quote' );
get_footer();

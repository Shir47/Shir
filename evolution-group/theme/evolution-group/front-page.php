<?php
get_header();
$page_url = function ( $slug, $anchor ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : '#' . $anchor;
};
$tiling_url   = $page_url( 'tiling', 'tiling' );
$epoxy_url    = $page_url( 'epoxy-flooring', 'epoxy' );
$painting_url = $page_url( 'painting', 'painting' );
$projects_url = $page_url( 'projects', 'projects' );
?>
<section class="hero" id="top">
	<div class="wrap hero-grid">
		<div>
			<h1>Tiles, epoxy floors and paint, finished properly.</h1>
			<p class="lead">One Brisbane crew for the surfaces that make a room: tiling and regrouting, epoxy flooring, and interior and exterior painting. Homes, new builds and commercial sites.</p>
			<div class="cta">
				<a class="btn" href="#quote">Get a free quote</a>
				<a class="btn btn-line" href="#projects">See our work</a>
			</div>
			<dl class="facts">
				<div><dt>In the trade</dt><dd>7+ years</dd></div>
				<div><dt>Working across</dt><dd>Brisbane, Gold Coast, Sunshine Coast</dd></div>
				<div><dt>On site</dt><dd>Mon to Sat, 6:30am to 4pm</dd></div>
			</dl>
		</div>

		<div class="surfaces" aria-label="Our three trades">
			<a class="surface s-tile" href="<?php echo esc_url( $tiling_url ); ?>">
				<?php echo eg_photo( 'hero_tile', 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => 'Marble-look wall tiling behind a vanity with backlit mirrors' ) ); // phpcs:ignore ?>
				<span class="tag">Tiling &amp; regrouting<small>Bathrooms, floors, splashbacks, outdoor</small></span>
			</a>
			<a class="surface s-epoxy" href="<?php echo esc_url( $epoxy_url ); ?>">
				<?php echo eg_photo( 'hero_epoxy', 'large', array( 'loading' => 'eager', 'alt' => 'Grey flake epoxy floor in a living area' ) ); // phpcs:ignore ?>
				<span class="tag">Epoxy flooring<small>Garages, workshops, commercial floors</small></span>
			</a>
			<a class="surface s-paint" href="<?php echo esc_url( $painting_url ); ?>">
				<?php echo eg_photo( 'hero_paint', 'large', array( 'loading' => 'eager', 'alt' => 'Freshly painted two-storey home exterior' ) ); // phpcs:ignore ?>
				<span class="tag">Painting<small>Interior, exterior, new builds, repaints</small></span>
			</a>
		</div>
	</div>
</section>

<section class="band band-paper" id="services">
	<div class="wrap">
		<div class="intro">
			<h2>Three trades, one crew, one standard.</h2>
			<p>You deal with Martin or Ali from the first look to the final clean. No handing your job between subcontractors, and no gaps between the tiler, the floor coater and the painter.</p>
		</div>

		<article class="course" id="tiling">
			<div>
				<span class="chip" style="background:#C4CBC3;outline:2px solid var(--slate)"></span>
				<h3>Tiling and regrouting</h3>
				<figure><?php echo eg_photo( 'tile_shower', 'medium_large', array( 'alt' => 'Finished shower with large-format wall tiles and a tiled niche' ) ); // phpcs:ignore ?></figure>
			</div>
			<div>
				<p>Careful set-out, flat floors, straight lines and even joints. We tile new work and bring tired bathrooms back with fresh grout and silicone.</p>
				<ul>
					<li>Bathrooms, ensuites and laundries</li>
					<li>Floor tiling, including large format</li>
					<li>Kitchen splashbacks</li>
					<li>Outdoor, patio and pool areas</li>
					<li>Regrouting and re-siliconing</li>
					<li>Cracked tile repairs</li>
				</ul>
				<a class="more" href="<?php echo esc_url( $tiling_url ); ?>">More about our tiling</a>
			</div>
		</article>

		<article class="course" id="epoxy">
			<div>
				<span class="chip" style="background:var(--teal)"></span>
				<h3>Epoxy flooring</h3>
				<figure><?php echo eg_photo( 'epoxy_work', 'medium_large', array( 'alt' => 'Flake epoxy floor being laid in a garage' ) ); // phpcs:ignore ?></figure>
			</div>
			<div>
				<p>A seamless, hard-wearing floor that is easy to clean. The concrete is ground and prepared first, because a coating only lasts as long as the surface under it.</p>
				<ul>
					<li>Garage floors</li>
					<li>Flake and solid colour systems</li>
					<li>Workshops and warehouses</li>
					<li>Shops, offices and commercial fit-outs</li>
					<li>Concrete grinding and preparation</li>
					<li>Non-slip finishes</li>
				</ul>
				<a class="more" href="<?php echo esc_url( $epoxy_url ); ?>">More about epoxy floors</a>
			</div>
		</article>

		<article class="course" id="painting">
			<div>
				<span class="chip" style="background:var(--brass)"></span>
				<h3>Painting</h3>
				<figure><?php echo eg_photo( 'paint_wall', 'medium_large', array( 'alt' => 'Curved feature wall with a textured decorative finish' ) ); // phpcs:ignore ?></figure>
			</div>
			<div>
				<p>Preparation does most of the work in a good paint job. We fill, sand and prime properly, then leave clean lines and a site that is tidy when we go.</p>
				<ul>
					<li>Interior painting</li>
					<li>Exterior painting</li>
					<li>New builds</li>
					<li>Repaints and renovations</li>
					<li>Investment and rental properties</li>
					<li>Commercial and industrial</li>
				</ul>
				<a class="more" href="<?php echo esc_url( $painting_url ); ?>">More about our painting</a>
			</div>
		</article>
	</div>
</section>

<section class="band" id="projects">
	<div class="wrap">
		<div class="intro">
			<h2>Recent work.</h2>
			<p>Jobs from homes and commercial sites around South East Queensland. Every photo here is our own work.</p>
		</div>
		<div class="wall">
			<?php
			$wall   = (array) get_option( 'eg_wall', array() );
			$shapes = array( 'w2 h2', 'w2', '', '', 'h2', '', 'w2', '', '', '' );
			foreach ( $wall as $i => $id ) {
				$img = wp_get_attachment_image( (int) $id, 'large', false, array( 'loading' => 'lazy' ) );
				if ( $img ) {
					printf( '<figure class="%s">%s</figure>', esc_attr( isset( $shapes[ $i ] ) ? $shapes[ $i ] : '' ), $img ); // phpcs:ignore
				}
			}
			?>
		</div>
		<div class="wall-foot">
			<a class="btn btn-line" href="<?php echo esc_url( $projects_url ); ?>">See all projects</a>
			<a href="<?php echo esc_url( eg_detail( 'instagram' ) ); ?>">More on Instagram: @evolution_group.qld</a>
		</div>
	</div>
</section>

<section class="band band-paper">
	<div class="wrap">
		<div class="intro">
			<h2>From first photo to clean handover.</h2>
			<p>Four steps, and you know where the job stands at each one.</p>
		</div>
		<ol class="steps">
			<li><h3>Send photos or plans</h3><p>Text or email a few photos of the area, or your plans for a new build.</p></li>
			<li><h3>Get a clear quote</h3><p>We visit if needed and give you a written quote that says what is included.</p></li>
			<li><h3>We prepare, then finish</h3><p>Surfaces are prepared properly before a tile is laid or a coat goes on.</p></li>
			<li><h3>Clean handover</h3><p>We walk the job with you, fix anything you spot, and leave the site clean.</p></li>
		</ol>
	</div>
</section>

<section class="band" id="about">
	<div class="wrap about">
		<figure><?php echo eg_photo( 'about', 'large', array( 'alt' => 'Evolution Group applying an epoxy floor coating on site' ) ); // phpcs:ignore ?></figure>
		<div>
			<h2>Run by Martin and Ali.</h2>
			<p>Evolution Group was founded by Martin and Ali more than seven years ago. We are a painting and surface finishing company based in Brisbane City, working on luxury homes, investment properties, and commercial and industrial spaces.</p>
			<p>Our approach is simple: quality without compromise, whatever the size of the job.</p>
			<blockquote>We don't follow evolution. We drive it.</blockquote>
			<ul class="values">
				<li>Quality without compromise</li>
				<li>Precision in every detail</li>
				<li>Honest communication</li>
				<li>Reliable project delivery</li>
			</ul>
		</div>
	</div>
</section>

<section class="band band-dark on-dark" id="areas">
	<div class="wrap">
		<div class="intro">
			<h2>Based in Brisbane City. On site across the south-east.</h2>
			<p>Most of our work is in Brisbane, with regular projects on both coasts.</p>
		</div>
		<div class="areas">
			<div><h3>Brisbane</h3><p>Our home base. Homes, apartments, new builds and commercial fit-outs across the city and suburbs.</p></div>
			<div><h3>Gold Coast</h3><p>Residential and commercial tiling, epoxy floors and painting.</p></div>
			<div><h3>Sunshine Coast</h3><p>Renovations, new builds and investment properties.</p></div>
		</div>
	</div>
</section>

<?php
get_template_part( 'template-parts/quote' );
get_footer();

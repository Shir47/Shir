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
$about_url    = $page_url( 'about', 'about' );
?>
<section class="hero" id="top">
	<div class="hero-bg" aria-hidden="true">
		<figure class="is-active"><?php echo eg_photo( 'hero_tile_wide', 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '' ) ); // phpcs:ignore ?></figure>
		<figure><?php echo eg_photo( 'hero_epoxy', 'full', array( 'loading' => 'eager', 'alt' => '' ) ); // phpcs:ignore ?></figure>
		<figure><?php echo eg_photo( 'hero_paint', 'full', array( 'loading' => 'eager', 'alt' => '' ) ); // phpcs:ignore ?></figure>
	</div>
	<div class="wrap hero-in">
		<h1 class="sr">Evolution Group QLD: tiling, epoxy flooring and painting in Brisbane</h1>
		<p class="hero-kicker" data-fade><span class="dot"></span>Evolution Group QLD, Brisbane</p>
		<ul class="hero-words" aria-label="Our three trades">
			<li><a class="is-active" href="<?php echo esc_url( $tiling_url ); ?>">Tiles <small>and regrouting</small></a></li>
			<li><a href="<?php echo esc_url( $epoxy_url ); ?>">Epoxy <small>flooring</small></a></li>
			<li><a href="<?php echo esc_url( $painting_url ); ?>">Paint <small>inside and out</small></a></li>
		</ul>
		<div class="hero-foot">
			<p data-fade>One Brisbane crew for the surfaces that make a room. Homes, new builds and commercial sites across South East Queensland.</p>
			<div class="cta" data-fade>
				<a class="btn btn-gold" href="#quote">Get a free quote</a>
				<a class="btn" href="#projects">See our work</a>
			</div>
		</div>
	</div>
</section>

<div class="marquee" aria-hidden="true">
	<div>
		<?php
		$strip = '<span>Tiling</span><span>Regrouting</span><span>Epoxy flooring</span><span>Painting</span><span>Bathrooms</span><span>Garage floors</span><span>New builds</span><span>Commercial</span>';
		echo $strip . $strip; // phpcs:ignore
		?>
	</div>
</div>

<section class="statement">
	<div class="wrap">
		<p data-scrub>We finish the surfaces people look at and walk on every day. Tiles set straight, floors coated to last, paint cut in clean. Founded by Martin and Ali, and trusted on homes and commercial sites for more than seven years.</p>
		<dl class="facts">
			<div data-fade><dt>In the trade</dt><dd>7+ years</dd></div>
			<div data-fade><dt>Trades under one crew</dt><dd>Three</dd></div>
			<div data-fade><dt>On site</dt><dd>Mon to Sat</dd></div>
		</dl>
	</div>
</section>

<div class="trades" id="services">
	<article class="trade trade--coal" id="tiling">
		<div class="wrap trade-grid">
			<div>
				<span class="trade-count">Trade one of three</span>
				<h2 data-lines><span class="line"><span>Tiling</span></span><span class="line"><span class="serif gold">and regrouting</span></span></h2>
				<p class="trade-lead">Careful set-out, flat floors, straight lines and even joints. We tile new work and bring tired bathrooms back with fresh grout and silicone.</p>
				<ul>
					<li>Bathrooms and ensuites</li>
					<li>Large-format floors</li>
					<li>Kitchen splashbacks</li>
					<li>Outdoor and pool areas</li>
					<li>Regrouting and silicone</li>
					<li>Cracked tile repairs</li>
				</ul>
				<a class="btn" href="<?php echo esc_url( $tiling_url ); ?>">More about tiling</a>
			</div>
			<figure data-parallax><?php echo eg_photo( 'hero_tile', 'large', array( 'alt' => 'Powder room with tiled walls, stone vanity and backlit mirrors' ) ); // phpcs:ignore ?></figure>
		</div>
	</article>

	<article class="trade trade--gold on-light" id="epoxy">
		<div class="wrap trade-grid">
			<div>
				<span class="trade-count">Trade two of three</span>
				<h2 data-lines><span class="line"><span>Epoxy</span></span><span class="line"><span class="serif">flooring</span></span></h2>
				<p class="trade-lead">A seamless, hard-wearing floor that is easy to clean. The concrete is ground and prepared first, because a coating only lasts as long as the surface under it.</p>
				<ul>
					<li>Garage floors</li>
					<li>Flake and solid colour</li>
					<li>Workshops and warehouses</li>
					<li>Shops and offices</li>
					<li>Concrete preparation</li>
					<li>Non-slip finishes</li>
				</ul>
				<a class="btn" href="<?php echo esc_url( $epoxy_url ); ?>">More about epoxy floors</a>
			</div>
			<figure data-parallax><?php echo eg_photo( 'hero_epoxy', 'large', array( 'alt' => 'Grey flake epoxy floor in a living area' ) ); // phpcs:ignore ?></figure>
		</div>
	</article>

	<article class="trade trade--bone on-light" id="painting">
		<div class="wrap trade-grid">
			<div>
				<span class="trade-count">Trade three of three</span>
				<h2 data-lines><span class="line"><span>Painting</span></span><span class="line"><span class="serif">inside and out</span></span></h2>
				<p class="trade-lead">Preparation does most of the work in a good paint job. We fill, sand and prime properly, then leave clean lines and a site that is tidy when we go.</p>
				<ul>
					<li>Interior painting</li>
					<li>Exterior painting</li>
					<li>New builds</li>
					<li>Repaints and renovations</li>
					<li>Rental properties</li>
					<li>Commercial spaces</li>
				</ul>
				<a class="btn" href="<?php echo esc_url( $painting_url ); ?>">More about painting</a>
			</div>
			<figure data-parallax><?php echo eg_photo( 'hero_paint', 'large', array( 'alt' => 'Freshly painted two-storey home exterior' ) ); // phpcs:ignore ?></figure>
		</div>
	</article>
</div>

<section class="reel" id="projects">
	<div class="wrap reel-head">
		<h2 data-lines><span class="line"><span>Selected</span></span><span class="line"><span class="serif gold">work</span></span></h2>
		<p data-fade>Homes and commercial sites around South East Queensland. Every photo is our own work.</p>
	</div>
	<div class="reel-scroll">
		<div class="reel-track">
			<?php
			foreach ( (array) get_option( 'eg_projects', array() ) as $project ) {
				$img = wp_get_attachment_image( (int) $project[0], 'large', false, array( 'loading' => 'lazy', 'alt' => $project[1] ) );
				if ( ! $img ) {
					continue;
				}
				printf(
					'<figure class="shot" data-cursor="Drag"><div>%s</div><figcaption>%s <span>%s</span></figcaption></figure>',
					$img, // phpcs:ignore
					esc_html( $project[1] ),
					esc_html( $project[2] )
				);
			}
			?>
			<div class="reel-end"><a class="btn btn-gold" href="<?php echo esc_url( $projects_url ); ?>">See all projects</a></div>
		</div>
	</div>
</section>

<section class="process">
	<div class="wrap">
		<h2 data-lines><span class="line"><span>First photo to</span></span><span class="line"><span>clean handover</span></span></h2>
		<ol class="steps">
			<li><h3>Send photos or plans</h3><p>Text or email a few photos of the area, or your plans for a new build.</p></li>
			<li><h3>Get a clear quote</h3><p>We visit if needed and give you a written quote that says what is included.</p></li>
			<li><h3>We prepare, then finish</h3><p>Surfaces are prepared properly before a tile is laid or a coat goes on.</p></li>
			<li><h3>Clean handover</h3><p>We walk the job with you, fix anything you spot, and leave the site clean.</p></li>
		</ol>
	</div>
</section>

<section class="about" id="about">
	<div class="wrap about-grid">
		<figure data-parallax><?php echo eg_photo( 'about', 'large', array( 'alt' => 'Evolution Group applying an epoxy floor coating on site' ) ); // phpcs:ignore ?></figure>
		<div>
			<blockquote data-lines><span class="line"><span>We don't follow</span></span><span class="line"><span>evolution.</span></span><span class="line"><span><em>We drive it.</em></span></span></blockquote>
			<p data-fade>Evolution Group was founded by Martin and Ali more than seven years ago. We are a painting and surface finishing company based in Brisbane City, working on luxury homes, investment properties, and commercial and industrial spaces.</p>
			<p class="sig" data-fade>Quality without compromise, whatever the size of the job.</p>
			<a class="btn" href="<?php echo esc_url( $about_url ); ?>">About us</a>
		</div>
	</div>
</section>

<section class="areas" id="areas" aria-label="Where we work">
	<div><strong>Brisbane</strong><span>Our home base. Homes, apartments, new builds and commercial fit-outs.</span></div>
	<div><strong>Gold Coast</strong><span>Residential and commercial tiling, epoxy floors and painting.</span></div>
	<div><strong>Sunshine Coast</strong><span>Renovations, new builds and investment properties.</span></div>
</section>

<?php
get_template_part( 'template-parts/quote' );
get_footer();

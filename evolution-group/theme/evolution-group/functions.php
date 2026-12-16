<?php
/**
 * Evolution Group theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Business details. Change them in one place: Settings are stored in the `eg_details` option. */
function eg_detail( $key ) {
	$defaults = array(
		'phone'         => '0455 176 987',
		'phone_link'    => '+61455176987',
		'instagram'     => 'https://www.instagram.com/evolution_group.qld/',
		'facebook'      => 'https://www.facebook.com/profile.php?id=61589238526084',
		'quote_email'   => '',
	);
	$saved = get_option( 'eg_details', array() );
	$all   = array_merge( $defaults, is_array( $saved ) ? $saved : array() );
	return isset( $all[ $key ] ) ? $all[ $key ] : '';
}

/** Photo slots. Each slot holds a Media Library attachment ID (option `eg_photos`). */
function eg_photo( $slot, $size = 'large', $attrs = array() ) {
	$photos = get_option( 'eg_photos', array() );
	if ( empty( $photos[ $slot ] ) ) {
		return '';
	}
	return wp_get_attachment_image( (int) $photos[ $slot ], $size, false, $attrs );
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
} );

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'evolution-group', get_stylesheet_uri(), array(), (string) filemtime( $dir . '/style.css' ) );
	wp_enqueue_script( 'evolution-group', $uri . '/assets/js/main.js', array(), (string) filemtime( $dir . '/assets/js/main.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

add_action( 'wp_head', function () {
	$base = get_stylesheet_directory_uri() . '/assets/fonts/';
	foreach ( array( 'bricolage.woff2', 'figtree.woff2', 'russo.woff2' ) as $font ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $base . $font ) );
	}
	if ( is_front_page() ) {
		$schema = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'HomeAndConstructionBusiness',
			'name'         => 'Evolution Group QLD',
			'url'          => home_url( '/' ),
			'telephone'    => eg_detail( 'phone_link' ),
			'description'  => 'Tiling, regrouting and epoxy flooring across Brisbane, the Gold Coast and the Sunshine Coast.',
			'areaServed'   => array( 'Brisbane', 'Gold Coast', 'Sunshine Coast' ),
			'address'      => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => 'Brisbane City',
				'addressRegion'   => 'QLD',
				'addressCountry'  => 'AU',
			),
			'openingHours' => 'Mo-Sa 06:30-16:00',
			'sameAs'       => array( eg_detail( 'instagram' ), eg_detail( 'facebook' ) ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
		echo '<meta name="description" content="Tiling, regrouting and epoxy flooring for homes and commercial spaces across Brisbane, the Gold Coast and the Sunshine Coast. Free quotes. Call Martin on ' . esc_attr( eg_detail( 'phone' ) ) . '.">' . "\n";
	}
}, 2 );

/** The logo mark: tiles over two stacked layers. */
function eg_mark() {
	return '<svg viewBox="0 0 400 420" aria-hidden="true"><path fill="#D9A441" d="M200 20 285 62.500 195 107.500 110 65ZM295 67.500 380 110 290 155 205 112.500ZM100 70 185 112.500 110 150 20 110ZM195 117.500 280 160 200 200 120 155Z"/><g stroke-linejoin="round" stroke-width="8"><path d="M22 142L200 231L378 142V176L200 265L22 176Z" fill="#FBF6EA" stroke="#FBF6EA"/><path d="M22 216L200 305L378 216V262L250 326V392a11 11 0 0 1-22 0V337L200 351L22 262Z M262 320h18v30a9 9 0 0 1-18 0Z" fill="#D9A441" stroke="#D9A441"/></g></svg>';
}

function eg_logo() {
	return sprintf( '<a class="logo" href="%s" aria-label="Evolution Group QLD home">%s<span><b>EVOLUTION</b><b>GROUP</b></span></a>', esc_url( home_url( '/' ) ), eg_mark() );
}

function eg_icon( $name ) {
	$icons = array(
		'arrow' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>',
		'instagram' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>',
		'phone' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 10.800a15 15 0 006.600 6.600l2.200-2.200a1 1 0 011-.250 11.400 11.400 0 003.600.580 1 1 0 011 1V20a1 1 0 01-1 1A17 17 0 013 4a1 1 0 011-1h3.500a1 1 0 011 1c0 1.250.200 2.450.570 3.570a1 1 0 01-.250 1z"/></svg>',
		'pin'   => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 00-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 00-7-7zm0 9.500A2.500 2.500 0 1112 6.500a2.500 2.500 0 010 5z"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/** Main navigation. Links to a page when it exists, otherwise to the homepage section. */
function eg_nav_items() {
	$items = array(
		'tiling'         => 'Tiling',
		'regrouting'     => 'Regrouting',
		'epoxy-flooring' => 'Epoxy floors',
		'prices'         => 'Prices',
		'projects'       => 'Projects',
		'about'          => 'About',
	);
	$out = '';
	foreach ( $items as $slug => $label ) {
		$page    = get_page_by_path( $slug );
		$url     = $page ? get_permalink( $page ) : home_url( '/#' . strtok( $slug, '-' ) );
		$current = ( $page && is_page( $page->ID ) ) ? ' aria-current="page"' : '';
		$out    .= sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $current, esc_html( $label ) );
	}
	return $out;
}

function eg_page_url( $slug, $anchor = '' ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/#' . ( $anchor ? $anchor : $slug ) );
}

/**
 * Price list. Each row: name, note, unit, price, prefix ('' | 'from' | '+').
 * Saved rates in the `eg_prices` option replace these defaults.
 */
function eg_prices() {
	$saved = get_option( 'eg_prices' );
	if ( is_array( $saved ) && $saved ) {
		return $saved;
	}
	return array(
		'Floor tiling' => array(
			array( 'Floor tiles 600 x 600 or 300 x 600', 'Straight lay on a prepared, flat surface', 'm²', 100, '' ),
			array( '300 x 300 tiles', '', 'm²', 115, '' ),
			array( '200 x 200 tiles', '', 'm²', 130, '' ),
			array( '100 x 100 tiles', '', 'm²', 160, '' ),
			array( 'Large-format 600 x 1200 or 900 x 900', 'Laid with a levelling clip system', 'm²', 92, '' ),
			array( 'Slab tiles 1200 x 1200 and above', 'Two-person lift and set', 'm²', 112, '' ),
			array( 'Outdoor, patio and paving tiles', 'External porcelain or stone-look', 'm²', 70, 'from' ),
			array( 'Pool surrounds and paving', 'Falls set to drains where needed', 'm²', 92, '' ),
			array( 'Pool coping or bullnose edge', '', 'lm', 60, '' ),
			array( 'Herringbone', 'Floors and walls', 'm²', 300, '' ),
			array( 'Diagonal or French pattern', 'Extra set-out and cutting', 'm²', 96, 'from' ),
			array( 'Stair treads and risers', 'Cut to fit with aligned joints', 'lm', 70, '' ),
		),
		'Wall tiling' => array(
			array( 'Wall tiles 300 x 600 or 600 x 600', '', 'm²', 100, '' ),
			array( '300 x 300 tiles', '', 'm²', 115, '' ),
			array( '200 x 200 tiles', '', 'm²', 130, '' ),
			array( '100 x 100 tiles', '', 'm²', 160, '' ),
			array( 'Finger tiles 45 x 250', '', 'm²', 160, '' ),
			array( '150 x 150 tiles', '', 'm²', 85, '' ),
			array( '150 x 75 tiles', 'Small format with more joints', 'm²', 98, '' ),
			array( 'Subway tiles 75 x 300', 'Brick bond, stacked or vertical', 'm²', 160, '' ),
			array( 'Herringbone or chevron', 'Including subway tiles', 'm²', 300, '' ),
			array( 'Large-format wall tiles 600 x 1200 and above', '', 'm²', 96, '' ),
			array( 'Mosaic sheets', 'Penny round, hexagon, fish-scale, 50 x 50', 'm²', 200, '' ),
			array( 'Feature walls', 'Fluted, 3D, patterned or handmade tiles', 'm²', 122, 'from' ),
			array( 'Kitchen and laundry splashbacks', 'Minimum charge applies', 'm²', 96, '' ),
		),
		'Details and extras' => array(
			array( 'Tiled niche, up to 600 x 300', '', 'each', 250, '' ),
			array( 'Large or feature niche', '', 'each', 255, '' ),
			array( 'Tiled shower hob or step', '', 'each', 170, '' ),
			array( 'Window sills and reveals', '', 'lm', 43, '' ),
			array( 'Tile skirting', 'Cut from the floor tile', 'lm', 70, '' ),
			array( 'External corner with trim', '', 'lm', 100, '' ),
			array( 'Mitred edge', '45 degree mitred corners, no trim', 'lm', 180, '' ),
			array( 'Floor waste, supplied and installed', '', 'each', 100, '' ),
			array( 'Tiling around a built-in bath', '', 'each', 250, '' ),
			array( 'Tiled half wall or ledge', '', 'each', 350, '' ),
			array( 'Strip drain, supplied and installed', '', 'lm', 300, '' ),
			array( 'Strip drain, install only', 'You supply the drain', 'lm', 100, '' ),
		),
		'Preparation' => array(
			array( 'Sand and cement screed, up to 40 mm', 'Materials included', 'm²', 100, '' ),
			array( 'Fall screed to a shower or wet area', 'Materials included', 'each', 400, 'from' ),
			array( 'Self-levelling compound, up to 5 mm', 'Compound supplied', 'm²', 26, '' ),
			array( 'Surface preparation and grinding', '', 'm²', 19, '' ),
			array( 'Remove existing floor tiles', '', 'm²', 45, '' ),
			array( 'Remove existing wall tiles', '', 'm²', 41, '' ),
			array( 'Remove tiles and screed bed', 'Skip bin and disposal charged at cost', 'm²', 70, '' ),
		),
		'Regrouting and repairs' => array(
			array( 'Regrout', 'Old grout raked out and replaced', 'm²', 41, '' ),
			array( 'Remove and replace silicone', '', 'lm', 16, '' ),
			array( 'New silicone, supplied and applied', 'Colour-matched', 'lm', 10, '' ),
			array( 'Epoxy grout upgrade', 'Added to the tiling rate', 'm²', 41, '+' ),
			array( 'Sealing natural stone or porous tiles', '', 'm²', 13, '' ),
			array( 'Acid wash and clean-down after tiling', '', 'm²', 8, '' ),
		),
		'Epoxy flooring' => array(
			array( 'Standard epoxy flake system', 'Grind, epoxy base, full flake, clear top coat', 'm²', 80, '' ),
			array( 'Premium epoxy flake system', 'Extra build and a UV-stable top coat', 'm²', 85, '' ),
		),
	);
}

function eg_min_charge() {
	return 480;
}

function eg_price_label( $row ) {
	$prefix = 'from' === $row[4] ? 'from ' : ( '+' === $row[4] ? '+' : '' );
	return $prefix . '$' . number_format( (float) $row[3] );
}

/** Price tables. $limit shortens each group (0 shows everything). */
function eg_price_tables( $limit = 0 ) {
	$out  = '<div class="tabs" data-tabs><div class="tablist" role="tablist">';
	$i    = 0;
	$body = '';
	foreach ( eg_prices() as $group => $rows ) {
		$out .= sprintf( '<button type="button" role="tab" aria-selected="%s" data-tab="%d">%s</button>', 0 === $i ? 'true' : 'false', $i, esc_html( $group ) );
		$body .= sprintf( '<div class="price-group" data-panel="%d"><h3>%s</h3><ul class="price-list">', $i, esc_html( $group ) );
		foreach ( $limit ? array_slice( $rows, 0, $limit ) : $rows as $row ) {
			$body .= sprintf(
				'<li><div><b>%s</b>%s</div><span>per %s</span><strong>%s</strong></li>',
				esc_html( $row[0] ),
				$row[1] ? '<small>' . esc_html( $row[1] ) . '</small>' : '',
				esc_html( $row[2] ),
				esc_html( eg_price_label( $row ) )
			);
		}
		$body .= '</ul></div>';
		++$i;
	}
	return $out . '</div>' . $body . '</div>';
}

function eg_faqs() {
	$min = eg_min_charge();
	return array(
		array( 'How much does tiling cost per square metre?', 'Labour starts at $100 per m² for standard 600 x 600 or 300 x 600 wall and floor tiles, plus GST. Small tiles, mosaics, patterns and feature walls cost more because of the extra cutting and set-out. A minimum charge of $' . $min . ' plus GST applies to small jobs. The full price list is on our prices page.' ),
		array( 'Should I regrout or retile?', 'If the tiles are sound and it is the grout that looks tired, stained or cracked, regrouting is far cheaper and quicker than retiling. If tiles are loose, drummy or cracked across the room, replacing them is the better fix. Send us a few photos and we will tell you which one you need.' ),
		array( 'Do you supply the tiles?', 'We can supply the tiles for your job, or install tiles that you or your builder have bought. Our rates cover labour, adhesive and standard grout. Tile supply is quoted separately.' ),
		array( 'How are epoxy floors priced?', 'Flake epoxy floors are priced per square metre, plus GST, on sound concrete. We offer a Standard and a Premium system, and both are on our epoxy flooring page with what each includes. Old coatings, major crack repair and moisture treatment are priced after we see the floor.' ),
		array( 'Which areas do you cover?', 'We are based in Brisbane City and work across Brisbane, the Gold Coast and the Sunshine Coast.' ),
		array( 'Do you work with builders and property managers?', 'Yes. We take on tiling and epoxy flooring for new builds, fit-outs and renovations, and we handle tile repairs and regrouting for rental properties.' ),
		array( 'How do I get a quote?', 'Fill in the quote form, or call or text ' . eg_detail( 'phone' ) . ' with a few photos of the area or your plans. Quotes are free.' ),
	);
}

/* ---------- Quote requests ---------- */

add_action( 'init', function () {
	register_post_type( 'eg_enquiry', array(
		'labels'       => array(
			'name'          => 'Quote requests',
			'singular_name' => 'Quote request',
			'menu_name'     => 'Quote requests',
		),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-email-alt',
		'supports'     => array( 'title', 'editor' ),
		'capabilities' => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap' => true,
	) );
} );

function eg_quote_form() {
	$state = isset( $_GET['quote'] ) ? sanitize_key( wp_unslash( $_GET['quote'] ) ) : '';
	ob_start();
	?>
	<form class="qform" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" id="quote-form">
		<?php if ( 'sent' === $state ) : ?>
			<p class="notice" role="status">Quote request sent. We will be in touch shortly.</p>
		<?php elseif ( 'error' === $state ) : ?>
			<p class="notice err" role="alert">That did not send. Add your first name and a phone number, then send it again, or call <?php echo esc_html( eg_detail( 'phone' ) ); ?>.</p>
		<?php endif; ?>
		<input type="hidden" name="action" value="eg_quote">
		<input type="hidden" name="back" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>">
		<p class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="company_site" tabindex="-1" autocomplete="off"></label></p>
		<div class="two">
			<div><label for="fn">First name</label><input id="fn" name="first" autocomplete="given-name" required></div>
			<div><label for="ph">Phone</label><input id="ph" name="phone" type="tel" autocomplete="tel" required></div>
		</div>
		<fieldset>
			<legend>What do you need?</legend>
			<div class="picks">
				<?php foreach ( array( 'Tiling', 'Regrouting', 'Epoxy flooring' ) as $i => $service ) : ?>
					<label><input type="radio" name="service" value="<?php echo esc_attr( $service ); ?>" <?php checked( 0, $i ); ?>><span><?php echo esc_html( $service ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<div><label for="sb">Suburb</label><input id="sb" name="suburb" autocomplete="address-level2"></div>
		<div><label for="ms">About the job</label><textarea id="ms" name="message" placeholder="Room or area, rough size, and when you'd like it done"></textarea></div>
		<button class="btn" type="submit">Send quote request <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></button>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'eg_quote_form', 'eg_quote_form' );

function eg_handle_quote() {
	$back = isset( $_POST['back'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['back'] ) ), home_url( '/' ) ) : home_url( '/' );
	$back = remove_query_arg( 'quote', $back );

	// Honeypot: bots fill it, people never see it.
	if ( ! empty( $_POST['company_site'] ) ) {
		wp_safe_redirect( add_query_arg( 'quote', 'sent', $back ) . '#quote-form' );
		exit;
	}

	$field = function ( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	};
	$first   = $field( 'first' );
	$last    = $field( 'last' );
	$phone   = $field( 'phone' );
	$service = $field( 'service' );
	$suburb  = $field( 'suburb' );
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

	if ( '' === $first || '' === $phone ) {
		wp_safe_redirect( add_query_arg( 'quote', 'error', $back ) . '#quote-form' );
		exit;
	}

	$body = "Name: $first $last\nPhone: $phone\nService: $service\nSuburb: $suburb\n\n$message";

	wp_insert_post( array(
		'post_type'    => 'eg_enquiry',
		'post_status'  => 'private',
		'post_title'   => trim( "$first $last" ) . " ($service)",
		'post_content' => $body,
	) );

	$to = eg_detail( 'quote_email' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}
	wp_mail( $to, 'Quote request from ' . trim( "$first $last" ), $body );

	wp_safe_redirect( add_query_arg( 'quote', 'sent', $back ) . '#quote-form' );
	exit;
}
add_action( 'admin_post_nopriv_eg_quote', 'eg_handle_quote' );
add_action( 'admin_post_eg_quote', 'eg_handle_quote' );

/** The two epoxy flake systems, priced from the price list. */
function eg_epoxy_plans() {
	$rates = array( 80, 85 );
	$all   = eg_prices();
	if ( ! empty( $all['Epoxy flooring'] ) ) {
		foreach ( array_values( $all['Epoxy flooring'] ) as $i => $row ) {
			if ( $i < 2 ) {
				$rates[ $i ] = (float) $row[3];
			}
		}
	}
	return array(
		array(
			'name'  => 'Standard',
			'price' => $rates[0],
			'for'   => 'Garages, sheds and storerooms',
			'sum'   => 'A tough, good-looking flake floor for everyday use under cover.',
			'list'  => array( 'Concrete diamond ground and cracks repaired', 'Epoxy base coat', 'Full flake broadcast in your colour', 'One clear protective top coat', 'Light non-slip texture' ),
		),
		array(
			'name'  => 'Premium',
			'price' => $rates[1],
			'for'   => 'Patios, driveways, workshops and busy floors',
			'sum'   => 'Everything in Standard, built up for sun, hot tyres and heavy traffic.',
			'list'  => array( 'Everything in the Standard system', 'Two clear top coats instead of one', 'UV-stable finish that resists yellowing in sunlight', 'Higher gloss and easier to clean', 'Better resistance to hot tyres, oil and chemicals' ),
		),
	);
}

/** Flake blends for the visualiser: name, base colour, chip colours. */
function eg_flake_blends() {
	return array(
		array( 'Charcoal', '#3a3b3d', array( '#17181a', '#5c5e62', '#8e9196', '#e9e9e6' ) ),
		array( 'Silver grey', '#9a9c9f', array( '#f1f1ee', '#c3c5c7', '#6f7276', '#2b2c2e' ) ),
		array( 'Salt and pepper', '#77797c', array( '#f4f4f1', '#f4f4f1', '#1b1c1e', '#9b9da0' ) ),
		array( 'Midnight', '#1d1e21', array( '#0c0c0d', '#2f3135', '#4a4d52', '#d8d8d5' ) ),
		array( 'Sandstone', '#b9a283', array( '#efe6d6', '#cdb48f', '#8e7350', '#5a4630' ) ),
		array( 'Mocha', '#6e5846', array( '#3a2c22', '#8d745e', '#c9b49b', '#f0e8dc' ) ),
		array( 'Coastal blue', '#6f8597', array( '#2f4a63', '#8ea6b8', '#c9d3da', '#f2f3f1' ) ),
		array( 'Terracotta', '#96624a', array( '#6b3a27', '#b5775a', '#d9b9a2', '#2e2a28' ) ),
	);
}

/** Rail of short job videos saved in the `eg_videos` option: id, caption, trade. */
function eg_video_rail() {
	$out = '';
	foreach ( (array) get_option( 'eg_videos', array() ) as $video ) {
		$src = wp_get_attachment_url( (int) $video[0] );
		if ( ! $src ) {
			continue;
		}
		$poster = get_template_directory_uri() . '/assets/posters/' . (int) $video[0] . '.jpg';
		$out   .= sprintf(
			'<figure class="w v"><video src="%s" poster="%s" preload="none" controls muted playsinline loop aria-label="%s"></video><figcaption>%s<span>%s</span></figcaption></figure>',
			esc_url( $src ),
			esc_url( $poster ),
			esc_attr( $video[1] ),
			esc_html( $video[1] ),
			esc_html( $video[2] )
		);
	}
	return $out ? '<div class="rail">' . $out . '</div>' : '';
}

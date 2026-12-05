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
	$file = get_stylesheet_directory() . '/style.css';
	wp_enqueue_style( 'evolution-group', get_stylesheet_uri(), array(), (string) filemtime( $file ) );
	$js  = get_stylesheet_directory() . '/assets/js/';
	$uri = get_stylesheet_directory_uri() . '/assets/js/';
	$arg = array( 'in_footer' => true, 'strategy' => 'defer' );
	wp_enqueue_script( 'gsap', $uri . 'gsap.min.js', array(), '3', $arg );
	wp_enqueue_script( 'gsap-scrolltrigger', $uri . 'ScrollTrigger.min.js', array( 'gsap' ), '3', $arg );
	wp_enqueue_script( 'lenis', $uri . 'lenis.min.js', array(), '1', $arg );
	wp_enqueue_script( 'evolution-group', $uri . 'main.js', array( 'gsap', 'gsap-scrolltrigger', 'lenis' ), (string) filemtime( $js . 'main.js' ), $arg );
} );

add_action( 'wp_head', function () {
	$base = get_stylesheet_directory_uri() . '/assets/fonts/';
	foreach ( array( 'bricolage.woff2', 'figtree.woff2', 'instrument-serif-italic.woff2' ) as $font ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $base . $font ) );
	}
	if ( is_front_page() ) {
		$schema = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'HomeAndConstructionBusiness',
			'name'         => 'Evolution Group QLD',
			'url'          => home_url( '/' ),
			'telephone'    => eg_detail( 'phone_link' ),
			'description'  => 'Tiling and regrouting, epoxy flooring and painting across Brisbane, the Gold Coast and the Sunshine Coast.',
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
		echo '<meta name="description" content="Tiling and regrouting, epoxy flooring and painting for homes and commercial spaces across Brisbane, the Gold Coast and the Sunshine Coast. Free quotes. Call Martin on ' . esc_attr( eg_detail( 'phone' ) ) . '.">' . "\n";
	}
}, 2 );

/** The logo mark: a set tile whose joints form an E. */
function eg_mark() {
	return '<svg viewBox="0 0 96 96" aria-hidden="true"><rect width="96" height="96" fill="#16272B"/><rect x="14" y="14" width="18" height="68" fill="#EEF1EC"/><rect x="37" y="14" width="45" height="18" fill="#EEF1EC"/><rect x="37" y="39" width="31" height="18" fill="#C39A4B"/><rect x="37" y="64" width="45" height="18" fill="#3E8C84"/></svg>';
}

/** Main navigation. Links to a page when it exists, otherwise to the homepage section. */
function eg_nav_items() {
	$items = array(
		'tiling'         => 'Tiling',
		'epoxy-flooring' => 'Epoxy floors',
		'painting'       => 'Painting',
		'projects'       => 'Projects',
		'about'          => 'About',
	);
	$out = '';
	foreach ( $items as $slug => $label ) {
		$page    = get_page_by_path( $slug );
		$anchor  = strtok( $slug, '-' );
		$url     = $page ? get_permalink( $page ) : home_url( '/#' . $anchor );
		$current = ( $page && is_page( $page->ID ) ) ? ' aria-current="page"' : '';
		$out    .= sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $current, esc_html( $label ) );
	}
	return $out;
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
	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" id="quote-form">
		<?php if ( 'sent' === $state ) : ?>
			<p class="notice" role="status">Quote request sent. We will be in touch shortly.</p>
		<?php elseif ( 'error' === $state ) : ?>
			<p class="notice err" role="alert">That did not send. Add your first name and a phone number, then send it again, or call <?php echo esc_html( eg_detail( 'phone' ) ); ?>.</p>
		<?php endif; ?>
		<input type="hidden" name="action" value="eg_quote">
		<input type="hidden" name="back" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>">
		<p class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="company_site" tabindex="-1" autocomplete="off"></label></p>
		<div><label for="fn">First name</label><input id="fn" name="first" autocomplete="given-name" required></div>
		<div><label for="ln">Last name</label><input id="ln" name="last" autocomplete="family-name"></div>
		<div><label for="ph">Phone</label><input id="ph" name="phone" type="tel" autocomplete="tel" required></div>
		<div><label for="sv">What do you need?</label>
			<select id="sv" name="service">
				<option>Tiling</option>
				<option>Regrouting or tile repairs</option>
				<option>Epoxy flooring</option>
				<option>Painting</option>
				<option>More than one</option>
			</select></div>
		<div class="full"><label for="sb">Suburb</label><input id="sb" name="suburb" autocomplete="address-level2"></div>
		<div class="full"><label for="ms">About the job</label><textarea id="ms" name="message" placeholder="Room or area, rough size, and when you'd like it done"></textarea></div>
		<div class="full"><button class="btn btn-brass" type="submit">Send quote request</button></div>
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

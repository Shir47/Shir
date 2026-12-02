<?php
/**
 * MDI Homes theme.
 *
 * Page layouts are plain HTML files in /pages, listed in /data/pages.json with their
 * search titles, descriptions and structured data. This file wires them into WordPress:
 * it picks the layout for the current address, prints the SEO tags, loads the theme's
 * one stylesheet and one script, and emails enquiries from the forms.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MDI_VER', '1.0.4' );
define( 'MDI_TO', 'info@mdihomes.com.au' );

/** All page definitions, keyed by address ("" is the home page, "services/new-homes/" and so on). */
function mdi_pages() {
	static $pages = null;
	if ( null === $pages ) {
		$raw   = file_get_contents( get_theme_file_path( 'data/pages.json' ) );
		$pages = $raw ? json_decode( $raw, true ) : array();
		if ( ! is_array( $pages ) ) {
			$pages = array();
		}
	}
	return $pages;
}

/** The address of this request, without the domain, ending in a slash ("" for the home page). */
function mdi_request_key() {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH );
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $base && 0 === strpos( $path, $base ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	$path = trim( $path, '/' );
	return '' === $path ? '' : $path . '/';
}

/** The page definition for this request, or null when the address is not one of the theme's pages. */
function mdi_page() {
	static $done = false, $page = null;
	if ( ! $done ) {
		$done  = true;
		$pages = mdi_pages();
		$key   = mdi_request_key();
		if ( isset( $pages[ $key ] ) && ! is_admin() && ! is_feed() && ! is_search() ) {
			$page        = $pages[ $key ];
			$page['key'] = $key;
		}
	}
	return $page;
}

/** Reads a layout file and fills in the site and theme addresses. */
function mdi_render( $file ) {
	$path = get_theme_file_path( 'pages/' . $file . '.html' );
	if ( ! is_readable( $path ) ) {
		return '';
	}
	return strtr(
		file_get_contents( $path ),
		array(
			'{{HOME}}'  => untrailingslashit( home_url() ),
			'{{THEME}}' => get_theme_file_uri(),
		)
	);
}

/** The header, with the current section highlighted. */
function mdi_nav() {
	$html = mdi_render( '_nav' );
	$page = mdi_page();
	$cur  = $page ? $page['nav'] : null;
	if ( null !== $cur ) {
		$html = str_replace( 'data-k="' . $cur . '"', 'data-k="' . $cur . '" class="on" aria-current="page"', $html );
	}
	return $html;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'html5', array( 'script', 'style' ) );
		// Nothing on this site uses emoji images or the block editor's front-end styles.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'wp_generator' );
	}
);

/* A theme page that has no WordPress page behind it yet still answers normally instead of "not found". */
add_filter(
	'pre_handle_404',
	function ( $handled ) {
		if ( mdi_page() ) {
			global $wp_query;
			$wp_query->is_404 = false;
			status_header( 200 );
			return true;
		}
		return $handled;
	}
);
add_filter(
	'redirect_canonical',
	function ( $redirect ) {
		return ( mdi_page() && is_404() ) ? false : $redirect;
	}
);

/* Search title for the theme's pages. */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$page = mdi_page();
		return $page ? $page['title'] : $title;
	}
);

/* Description, canonical address, sharing tags and structured data. */
add_action(
	'wp_head',
	function () {
		$page = mdi_page();
		echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'assets/fonts/pjs-latin.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		echo '<meta name="theme-color" content="#0F1720">' . "\n";
		if ( ! $page ) {
			return;
		}
		$url   = home_url( '/' . $page['key'] );
		$image = get_theme_file_uri( 'assets/img/share.jpg' );
		echo '<meta name="description" content="' . esc_attr( $page['desc'] ) . '">' . "\n";
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n";
		echo '<meta property="og:site_name" content="MDI Homes">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $page['title'] ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $page['desc'] ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		echo '<meta property="og:locale" content="en_AU">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		foreach ( (array) $page['ld'] as $ld ) {
			$json = wp_json_encode( $ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			// Structured data is written for the launch domain; keep it in step with wherever the site runs.
			$json = str_replace( 'https://mdihomes.com.au/assets/', trailingslashit( get_theme_file_uri( 'assets' ) ), $json );
			$json = str_replace( 'https://mdihomes.com.au', untrailingslashit( home_url() ), $json );
			echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
		}
	},
	1
);
add_action(
	'template_redirect',
	function () {
		if ( mdi_page() ) {
			remove_action( 'wp_head', 'rel_canonical' );
		}
	}
);

/* One stylesheet, one script. Leftovers from the previous page builder are not loaded on the theme's pages. */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'mdi-site', get_theme_file_uri( 'assets/site.css' ), array(), MDI_VER );
		wp_enqueue_script( 'mdi-site', get_theme_file_uri( 'assets/site.js' ), array(), MDI_VER, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'mdi-site', 'window.MDI=' . wp_json_encode( array( 'api' => esc_url_raw( rest_url( 'mdi/v1/enquiry' ) ) ) ) . ';', 'before' );
	}
);
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! mdi_page() ) {
			return;
		}
		$keep = array( 'mdi-site', 'admin-bar', 'dashicons' );
		foreach ( wp_styles()->queue as $handle ) {
			if ( ! in_array( $handle, $keep, true ) ) {
				wp_dequeue_style( $handle );
			}
		}
		foreach ( wp_scripts()->queue as $handle ) {
			if ( ! in_array( $handle, $keep, true ) ) {
				wp_dequeue_script( $handle );
			}
		}
	},
	9999
);

/* The page builder also adds fonts and icon files late, in the footer. Drop those tags on the theme's pages too. */
function mdi_only_theme_assets( $tag, $handle ) {
	if ( ! mdi_page() || in_array( $handle, array( 'mdi-site', 'admin-bar', 'dashicons' ), true ) ) {
		return $tag;
	}
	return '';
}
add_filter( 'style_loader_tag', 'mdi_only_theme_assets', 10, 2 );
add_filter( 'script_loader_tag', 'mdi_only_theme_assets', 10, 2 );

/* Create the six service pages under "Services" so they appear in the admin and the sitemap. Safe to run again. */
function mdi_ensure_service_pages() {
	$parent = get_page_by_path( 'services' );
	if ( ! $parent ) {
		return array( 'error' => 'No "services" page found' );
	}
	$raw  = file_get_contents( get_theme_file_path( 'data/services.json' ) );
	$list = $raw ? json_decode( $raw, true ) : array();
	$made = array();
	foreach ( (array) $list as $svc ) {
		if ( get_page_by_path( 'services/' . $svc['slug'] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_parent'  => $parent->ID,
				'post_name'    => $svc['slug'],
				'post_title'   => $svc['name'],
				'post_content' => '',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$made[] = $svc['slug'];
		}
	}
	return array( 'created' => $made );
}
add_action( 'after_switch_theme', 'mdi_ensure_service_pages' );

/* Enquiry forms: emails the message to MDI Homes. */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'mdi/v1',
			'/enquiry',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'mdi_enquiry',
			)
		);
	}
);
function mdi_enquiry( WP_REST_Request $req ) {
	// A hidden field people never see; anything in it means a bot filled the form.
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	$name    = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$phone   = sanitize_text_field( (string) $req->get_param( 'phone' ) );
	$email   = sanitize_email( (string) $req->get_param( 'email' ) );
	$message = sanitize_textarea_field( (string) $req->get_param( 'message' ) );
	$type    = 'inspection' === $req->get_param( 'type' ) ? 'Inspection request' : 'Free quote request';
	if ( '' === $name || ( '' === $phone && '' === $email ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'Please add your name and a phone number or email.' ), 400 );
	}
	if ( mb_strlen( $name ) > 120 || mb_strlen( $phone ) > 40 || mb_strlen( $message ) > 4000 ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'That message is too long.' ), 400 );
	}
	// At most five messages an hour from one address.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'mdi_enq_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'Too many messages. Please call us instead.' ), 429 );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$lines = array( 'Name: ' . $name );
	if ( '' !== $phone ) {
		$lines[] = 'Phone: ' . $phone;
	}
	if ( '' !== $email ) {
		$lines[] = 'Email: ' . $email;
	}
	if ( '' !== $message ) {
		$lines[] = '';
		$lines[] = $message;
	}
	$lines[]  = '';
	$lines[]  = 'Sent from ' . home_url( '/' );
	$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( '' !== $email ) {
		$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
	}
	$sent = wp_mail( MDI_TO, $type . ' from ' . $name, implode( "\n", $lines ), $headers );
	if ( ! $sent ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'We could not send that. Please call or email us.' ), 500 );
	}
	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

/* Keep thin pages out of Google: site search results, author archives and "not found" pages. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( is_search() || is_author() || is_404() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);

/* The sitemap lists pages and posts only; user and category listings have nothing for visitors. */
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider;
	},
	10,
	2
);

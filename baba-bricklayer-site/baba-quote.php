<?php
/**
 * Baba Bricklayer: quote form endpoint.
 * Saves each request as a private "Quote request" post and emails it to the site admin address
 * (or to the address in the `baba_quote_recipient` option, if set).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	register_post_type( 'baba_quote', array(
		'labels'              => array( 'name' => 'Quote requests', 'singular_name' => 'Quote request' ),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_icon'           => 'dashicons-email-alt',
		'supports'            => array( 'title', 'editor' ),
		'capability_type'     => 'page',
		'map_meta_cap'        => true,
		'exclude_from_search' => true,
	) );
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'baba/v1', '/quote', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'baba_quote_handle',
	) );
} );

/**
 * True when a message reads like a sales pitch or spam rather than a customer.
 * These are kept in wp-admin as "[Filtered]" drafts and are not emailed.
 */
function baba_quote_is_junk( $name, $email, $message ) {
	$text = strtolower( $name . ' ' . $message );
	$phrases = array(
		'seo', 'backlink*', 'guest post', 'google ranking', 'rank your', 'ranking on google', 'first page of google', 'page one of google',
		'web design', 'website design', 'redesign your website', 'your website', 'web development', 'app development', 'digital marketing',
		'marketing agency', 'social media marketing', 'lead generation', 'more leads', 'qualified leads', 'generate leads', 'google ads', 'facebook ads',
		'we help', 'we offer', 'we provide', 'we specialise', 'we specialize', 'our services', 'our agency', 'our company', 'our team can',
		'tender pricing', 'estimating service*', 'estimation service*', 'takeoff*', 'take-off service', 'outsourc*', 'offshore', 'virtual assistant',
		'book a call', 'schedule a call', 'quick call', 'free trial', 'free audit', 'free consultation', 'white label', 'partnership opportunity',
		'business loan', 'funding', 'crypto', 'bitcoin', 'investment opportunity', 'casino', 'viagra', 'unsubscribe', 'click here',
	);
	foreach ( $phrases as $ph ) {
		// Whole words only, so "seo" does not match a name like "Seona". A trailing * allows any ending.
		$open = '*' === substr( $ph, -1 );
		$re   = '/(?<![a-z])' . preg_quote( rtrim( $ph, '*' ), '/' ) . ( $open ? '' : '(?![a-z])' ) . '/';
		if ( preg_match( $re, $text ) ) { return true; }
	}
	// Mostly non-Latin text (Cyrillic, CJK, Arabic script and so on).
	$letters = preg_match_all( '/\p{L}/u', $message );
	$latin   = preg_match_all( '/[a-zA-Z]/', $message );
	if ( $letters > 20 && $latin < $letters * 0.5 ) { return true; }
	return false;
}

/** True for an Australian mobile or landline number. */
function baba_quote_is_au_phone( $phone ) {
	$d = preg_replace( '/[^0-9+]/', '', $phone );
	return (bool) preg_match( '/^(?:\+?61|0)[2-478][0-9]{8}$/', $d );
}

function baba_quote_handle( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	if ( ! is_array( $p ) ) { $p = $req->get_body_params(); }

	// Honeypot: bots fill the hidden field. Pretend it worked.
	if ( ! empty( $p['website'] ) ) { return array( 'ok' => true ); }

	// The form sets these in the browser. Scripts that post straight to this address do not.
	if ( empty( $p['js'] ) || (int) ( $p['elapsed'] ?? 0 ) < 2500 ) {
		return new WP_Error( 'retry', 'That did not go through. Please refresh the page and try again, or call 0449 824 153.', array( 'status' => 400 ) );
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'baba_q_' . md5( $ip );
	$hit = (int) get_transient( $key );
	if ( $hit >= 5 ) { return new WP_Error( 'too_many', 'Too many requests. Please call us instead.', array( 'status' => 429 ) ); }

	$name    = sanitize_text_field( $p['name'] ?? '' );
	$phone   = sanitize_text_field( $p['phone'] ?? '' );
	$email   = sanitize_email( $p['email'] ?? '' );
	$suburb  = sanitize_text_field( $p['suburb'] ?? '' );
	$job     = sanitize_text_field( $p['job'] ?? '' );
	$message = sanitize_textarea_field( $p['message'] ?? '' );

	if ( '' === $name || '' === $phone || '' === $message || ! is_email( $email ) ) {
		return new WP_Error( 'invalid', 'Name, phone, a valid email and a message are required.', array( 'status' => 400 ) );
	}
	if ( strlen( $message ) > 5000 || strlen( $name ) > 200 ) {
		return new WP_Error( 'invalid', 'That message is too long.', array( 'status' => 400 ) );
	}
	if ( ! baba_quote_is_au_phone( $phone ) ) {
		return new WP_Error( 'phone', 'Enter an Australian phone number, for example 0412 345 678.', array( 'status' => 400 ) );
	}
	if ( preg_match( '#https?://|www\.|\[url|<a\s#i', $name . ' ' . $suburb . ' ' . $message ) ) {
		return new WP_Error( 'links', 'Please remove web links from your message and send it again.', array( 'status' => 400 ) );
	}
	set_transient( $key, $hit + 1, HOUR_IN_SECONDS );

	$body = "Name: $name\nPhone: $phone\nEmail: $email\nSuburb: $suburb\nType of job: $job\n\n$message";
	$junk = baba_quote_is_junk( $name, $email, $message );

	$id = wp_insert_post( array(
		'post_type'    => 'baba_quote',
		'post_status'  => $junk ? 'draft' : 'private',
		'post_title'   => ( $junk ? '[Filtered] ' : '' ) . $name . ( $job ? ' - ' . $job : '' ),
		'post_content' => $body,
	), true );
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'save_failed', 'Could not save the request.', array( 'status' => 500 ) );
	}

	// Sales pitches are kept in wp-admin but not emailed.
	if ( ! $junk ) {
		$to = get_option( 'baba_quote_recipient' ) ?: get_option( 'admin_email' );
		wp_mail( $to, 'Quote request from ' . $name, $body, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );
	}

	return array( 'ok' => true );
}

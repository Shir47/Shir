<?php
/**
 * Lets someone look at the MDI Homes theme before it is switched on:
 * add ?mdi_preview=1 to any address. Everyone else keeps seeing the current theme.
 * Preview pages are never stored in the page cache.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( isset( $_GET['mdi_preview'] ) && wp_get_theme( 'mdi-homes' )->exists() ) {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	add_action( 'send_headers', function () { nocache_headers(); header( 'X-LiteSpeed-Cache-Control: no-cache' ); } );
	add_filter( 'template', function () { return 'mdi-homes'; } );
	add_filter( 'stylesheet', function () { return 'mdi-homes'; } );
	// Keep the preview going when links inside the page are followed.
	add_action( 'wp_footer', function () {
		echo "<script>document.querySelectorAll('a[href]').forEach(function(a){try{var u=new URL(a.href);if(u.origin===location.origin&&!u.pathname.match(/\\.(webp|jpg|png)$/)){u.searchParams.set('mdi_preview','1');a.href=u.toString()}}catch(e){}});</script>";
	}, 99 );
}

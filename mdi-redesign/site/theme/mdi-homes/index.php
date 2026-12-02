<?php
/**
 * The one template. Theme pages come from /pages; anything else WordPress holds
 * (a blog post, a page added later) is shown in the same frame.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mdi_page = mdi_page();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<?php echo mdi_nav(); // phpcs:ignore WordPress.Security.EscapeOutput -- theme-owned markup ?>
<div class="w">
<main id="main">
<?php
if ( $mdi_page ) {
	echo mdi_render( $mdi_page['file'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- theme-owned markup
} elseif ( is_404() ) {
	?>
	<header class="ph"><span class="pill"><i></i>Page not found</span><h1>We can’t find that page</h1>
	<p class="lede">The address may have changed. Head back to the home page or get in touch.</p>
	<div class="cta"><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Go to the home page</a><a class="btn o" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact us</a></div></header>
	<?php
} else {
	while ( have_posts() ) {
		the_post();
		?>
		<header class="ph"><h1><?php the_title(); ?></h1></header>
		<section class="first"><div class="prose wide"><?php the_content(); ?></div></section>
		<?php
	}
}
?>
</main>
<?php echo mdi_render( '_footer' ); // phpcs:ignore WordPress.Security.EscapeOutput -- theme-owned markup ?>
<?php wp_footer(); ?>
</body>
</html>

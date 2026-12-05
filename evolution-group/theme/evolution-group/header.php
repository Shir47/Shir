<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#070707">
<script>document.documentElement.classList.add('js');</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>

<?php if ( is_front_page() ) : ?>
<div class="loader" aria-hidden="true">
	<?php echo str_repeat( '<i></i>', 24 ); // phpcs:ignore ?>
	<b><?php echo eg_mark(); // phpcs:ignore ?></b>
</div>
<?php endif; ?>
<div class="cursor" aria-hidden="true"></div>

<header class="top">
	<div class="wrap">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Evolution Group QLD home">
			<?php echo eg_mark(); // phpcs:ignore ?>
			<b>Evolution Group</b>
		</a>
		<nav class="nav" aria-label="Main"><?php echo eg_nav_items(); // phpcs:ignore ?></nav>
		<a class="btn btn-gold" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
		<button class="burger" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
	</div>
</header>

<nav class="menu" id="menu" aria-label="Mobile">
	<?php echo eg_nav_items(); // phpcs:ignore ?>
	<a href="<?php echo esc_url( home_url( '/#quote' ) ); ?>">Get a quote</a>
	<p>Call Martin on <a style="font:inherit;border:0;text-transform:none;color:var(--gold)" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo esc_html( eg_detail( 'phone' ) ); ?></a></p>
</nav>

<main id="main">

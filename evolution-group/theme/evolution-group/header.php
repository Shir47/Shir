<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>

<header class="top">
	<div class="wrap">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Evolution Group QLD home">
			<?php echo eg_mark(); // phpcs:ignore ?>
			<div><b>Evolution Group</b><span>Tiling, epoxy floors &amp; painting</span></div>
		</a>
		<nav class="nav" aria-label="Main"><?php echo eg_nav_items(); // phpcs:ignore ?></nav>
		<a class="btn btn-brass" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><span>Call</span> <?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
	</div>
</header>

<main id="main">

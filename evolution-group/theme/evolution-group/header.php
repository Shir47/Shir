<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#FFFFFF">
<script>document.documentElement.classList.add('js');</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>

<header class="top">
	<div class="wrap">
		<?php echo eg_logo(); // phpcs:ignore ?>
		<nav class="nav" aria-label="Main"><?php echo eg_nav_items(); // phpcs:ignore ?></nav>
		<div class="top-act">
			<a class="ic" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>" aria-label="Call <?php echo esc_attr( eg_detail( 'phone' ) ); ?>"><?php echo eg_icon( 'phone' ); // phpcs:ignore ?></a>
			<a class="ic ig-ic" href="<?php echo esc_url( eg_detail( 'instagram' ) ); ?>" target="_blank" rel="noopener" aria-label="Evolution Group on Instagram"><?php echo eg_icon( 'instagram' ); // phpcs:ignore ?></a>
			<a class="btn g top-quote" href="<?php echo esc_url( home_url( '/#quote' ) ); ?>">Get a free quote</a>
			<button class="ic k burger" type="button" aria-expanded="false" aria-controls="menu" aria-label="Menu"><i></i></button>
		</div>
	</div>
</header>

<nav class="menu" id="menu" aria-label="Mobile" hidden>
	<?php echo eg_nav_items(); // phpcs:ignore ?>
	<a class="btn g" href="<?php echo esc_url( home_url( '/#quote' ) ); ?>">Get a free quote <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></a>
	<a class="btn o" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>"><?php echo eg_icon( 'phone' ); // phpcs:ignore ?> Call <?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
</nav>

<main id="main">

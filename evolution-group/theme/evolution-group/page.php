<?php
get_header();
while ( have_posts() ) :
	the_post();
	$slots = array(
		'tiling'         => array( 'tile_shower', 'tile_floor' ),
		'epoxy-flooring' => array( 'epoxy', 'epoxy_work' ),
		'painting'       => array( 'paint', 'paint_wall' ),
		'about'          => array( 'about' ),
	);
	$slug   = get_post_field( 'post_name' );
	$photos = isset( $slots[ $slug ] ) ? $slots[ $slug ] : array();
	?>
	<section class="page-head">
		<div class="wrap">
			<h1><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
			<div class="cta on-dark">
				<a class="btn btn-brass" href="#quote">Get a free quote</a>
				<a class="btn btn-line" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>">Call <?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
			</div>
		</div>
	</section>

	<section class="band">
		<div class="wrap <?php echo $photos ? 'split' : ''; ?>">
			<div class="prose <?php echo $photos ? '' : 'wide'; ?>"><?php the_content(); ?></div>
			<?php if ( $photos ) : ?>
				<div>
					<?php foreach ( $photos as $slot ) : ?>
						<?php $img = eg_photo( $slot, 'large' ); ?>
						<?php if ( $img ) : ?><figure><?php echo $img; // phpcs:ignore ?></figure><?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
endwhile;
get_template_part( 'template-parts/quote' );
get_footer();

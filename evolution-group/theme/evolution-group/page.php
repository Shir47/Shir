<?php
get_header();
while ( have_posts() ) :
	the_post();
	$slots = array(
		'tiling'         => array( 'head' => 'hero_tile_wide', 'side' => array( 'tile_shower', 'tile_floor' ) ),
		'epoxy-flooring' => array( 'head' => 'epoxy', 'side' => array( 'epoxy_work', 'about' ) ),
		'painting'       => array( 'head' => 'paint', 'side' => array( 'paint_wall', 'paint_prep' ) ),
		'about'          => array( 'head' => 'tile_floor', 'side' => array( 'about' ) ),
		'projects'       => array( 'head' => 'bar', 'side' => array() ),
	);
	$slug = get_post_field( 'post_name' );
	$set  = isset( $slots[ $slug ] ) ? $slots[ $slug ] : array( 'head' => '', 'side' => array() );
	$head = $set['head'] ? eg_photo( $set['head'], 'full', array( 'loading' => 'eager', 'alt' => '' ) ) : '';
	?>
	<section class="page-head">
		<?php if ( $head ) : ?><figure><?php echo $head; // phpcs:ignore ?></figure><?php endif; ?>
		<div class="wrap">
			<h1><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
			<div class="cta">
				<a class="btn btn-gold" href="#quote">Get a free quote</a>
				<a class="btn" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>">Call <?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
			</div>
		</div>
	</section>

	<section class="page-body">
		<div class="wrap <?php echo $set['side'] ? 'split' : ''; ?>">
			<div class="prose <?php echo $set['side'] ? '' : 'wide'; ?>"><?php the_content(); ?></div>
			<?php if ( $set['side'] ) : ?>
				<aside>
					<?php foreach ( $set['side'] as $slot ) : ?>
						<?php $img = eg_photo( $slot, 'large' ); ?>
						<?php if ( $img ) : ?><figure><?php echo $img; // phpcs:ignore ?></figure><?php endif; ?>
					<?php endforeach; ?>
				</aside>
			<?php endif; ?>
		</div>
	</section>
	<?php
endwhile;
get_template_part( 'template-parts/quote' );
get_footer();

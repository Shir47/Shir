<?php
get_header();
while ( have_posts() ) :
	the_post();
	$slots = array(
		'tiling'         => array( 'head' => 'hero_tile_wide', 'side' => array( 'tile_shower', 'tile_floor' ) ),
		'regrouting'     => array( 'head' => 'tile_shower', 'side' => array( 'hero_tile' ) ),
		'epoxy-flooring' => array( 'head' => 'epoxy', 'side' => array( 'epoxy_work', 'about' ) ),
		'painting'       => array( 'head' => 'paint', 'side' => array( 'paint_wall', 'paint_prep' ) ),
		'about'          => array( 'head' => 'tile_floor', 'side' => array( 'about' ) ),
		'projects'       => array( 'head' => 'bar', 'side' => array() ),
	);
	$slug = get_post_field( 'post_name' );
	$set  = isset( $slots[ $slug ] ) ? $slots[ $slug ] : array( 'head' => '', 'side' => array() );
	$head = $set['head'] ? eg_photo( $set['head'], 'full', array( 'loading' => 'eager', 'alt' => '' ) ) : '';
	?>
	<section class="wrap hero-wrap">
		<div class="hero page-hero<?php echo $head ? '' : ' plain'; ?>">
			<?php echo $head; // phpcs:ignore ?>
			<div class="hero-in">
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<div class="cta">
					<a class="btn g" href="#quote">Get a free quote <?php echo eg_icon( 'arrow' ); // phpcs:ignore ?></a>
					<a class="btn glass" href="tel:<?php echo esc_attr( eg_detail( 'phone_link' ) ); ?>">Call <?php echo esc_html( eg_detail( 'phone' ) ); ?></a>
				</div>
			</div>
		</div>
	</section>

	<?php if ( 'epoxy-flooring' === $slug ) { get_template_part( 'template-parts/epoxy' ); } ?>

	<section class="sec wrap <?php echo $set['side'] ? 'split' : ''; ?>">
		<div class="card prose"><?php the_content(); ?></div>
		<?php if ( $set['side'] ) : ?>
			<aside>
				<?php foreach ( $set['side'] as $slot ) : ?>
					<?php $img = eg_photo( $slot, 'large' ); ?>
					<?php if ( $img ) : ?><figure><?php echo $img; // phpcs:ignore ?></figure><?php endif; ?>
				<?php endforeach; ?>
			</aside>
		<?php endif; ?>
	</section>
	<?php if ( 'projects' === $slug && eg_video_rail() ) : ?>
		<section class="sec" id="videos">
			<div class="wrap h"><h2>On the job</h2></div>
			<?php echo eg_video_rail(); // phpcs:ignore ?>
		</section>
	<?php endif; ?>
	<?php
endwhile;
get_template_part( 'template-parts/quote' );
get_footer();

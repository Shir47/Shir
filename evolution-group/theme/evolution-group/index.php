<?php
get_header();
?>
<section class="wrap hero-wrap">
	<div class="hero page-hero plain">
		<div class="hero-in">
			<h1><?php echo is_404() ? 'Page not found' : esc_html( wp_get_document_title() ); ?></h1>
			<?php if ( is_404() ) : ?>
				<p>That page does not exist. Head back to the homepage or call us.</p>
				<div class="cta"><a class="btn g" href="<?php echo esc_url( home_url( '/' ) ); ?>">Go to the homepage</a></div>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php if ( have_posts() ) : ?>
<section class="sec wrap">
	<div class="card prose">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article>
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php is_singular() ? the_content() : the_excerpt(); ?>
			</article>
		<?php endwhile; ?>
	</div>
</section>
<?php endif; ?>
<?php
get_template_part( 'template-parts/quote' );
get_footer();

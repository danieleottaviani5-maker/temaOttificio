<?php get_header();
if ( is_singular() && iride_render_elementor_main() ) {
	get_footer();
	return;
} ?>
<main id="main" class="site-main"><div class="wrap">
<?php if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( is_singular() ? 'single' : 'archive' ) ) {
	if ( have_posts() ) {
		if ( ! is_singular() ) echo '<h1 class="page-title">' . wp_kses_post( get_the_archive_title() ?: get_bloginfo( 'name' ) ) . '</h1>';
		while ( have_posts() ) { the_post(); ?>
			<article <?php post_class(); ?>>
				<?php if ( is_singular() ) { the_title( '<h1 class="page-title">', '</h1>' ); the_content(); }
				else { the_title( '<h2><a href="' . esc_url( get_permalink() ) . '">', '</a></h2>' ); the_excerpt(); } ?>
			</article>
		<?php }
		the_posts_pagination();
	} else {
		echo '<p>' . esc_html__( 'Nessun contenuto trovato.', 'iride' ) . '</p>';
	}
} ?>
</div></main>
<?php get_footer();

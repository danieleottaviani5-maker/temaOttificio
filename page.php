<?php get_header();
if ( iride_render_elementor_main() ) {
	get_footer();
	return;
} ?>
<main id="main" class="site-main"><div class="wrap">
<?php if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'single' ) ) {
	while ( have_posts() ) { the_post();
		if ( ! function_exists( "is_cart" ) || ! ( is_cart() || is_checkout() || is_account_page() ) ) the_title( '<h1 class="page-title">', '</h1>' );
		the_content();
	}
} ?>
</div></main>
<?php get_footer();

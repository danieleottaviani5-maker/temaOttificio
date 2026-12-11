<?php get_header();
// Homepage statica costruita con Elementor: solo il suo contenuto, a tutta larghezza
if ( is_page() && iride_render_elementor_main() ) {
	get_footer();
	return;
}
echo iride_hero_html();
if ( class_exists( 'WooCommerce' ) ) { ?>
<section class="section"><div class="wrap">
	<div class="section-head">
		<h2><?php esc_html_e( 'Le montature', 'iride' ); ?></h2>
		<a class="btn-line" href="<?php echo esc_url( iride_shop_url() ); ?>"><?php esc_html_e( 'Vedi tutto lo shop', 'iride' ); ?></a>
	</div>
	<?php $per = (int) iride_opt( 'iride_per_page' ); echo iride_collection_filters( '', $per, 4 ); echo '<div class="iride-grid"' . iride_grid_attr( $per, 4 ) . '>' . do_shortcode( '[products limit="' . $per . '" columns="4" orderby="date"]' ) . '</div>'; ?>
</div></section>
<?php }
while ( have_posts() ) {
	the_post();
	ob_start();
	the_content();
	$extra = ob_get_clean();
	if ( '' !== trim( $extra ) ) echo '<div class="wrap section">' . $extra . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
get_footer();

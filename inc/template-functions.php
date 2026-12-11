<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function iride_shop_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

/** Hero ottotipo: usato in home e disponibile come shortcode [iride_hero] (anche in Elementor) */
function iride_hero_chart() {
	$rows = array( 'E', 'F P', 'T O Z', 'L P E D', 'P E C F D', 'E D F C Z P', 'F E L O P Z D' );
	$html = '';
	foreach ( $rows as $i => $r ) {
		$html .= '<span style="font-size:' . max( 1.2, 9 - $i * 1.25 ) . 'rem">' . esc_html( $r ) . '</span>';
	}
	return $html;
}

function iride_hero_html( $args = array() ) {
	$args  = array_merge( array( 'title' => '', 'text' => '', 'button' => '', 'url' => '', 'image' => '' ), array_filter( is_array( $args ) ? $args : array() ) );
	$title = $args['title'] ?: iride_opt( 'iride_hero_title' );
	$text  = $args['text'] ?: iride_opt( 'iride_hero_text' );
	$btn   = $args['button'] ?: iride_opt( 'iride_hero_button' );
	$url   = $args['url'] ?: iride_shop_url();
	$photo = $args['image'] ?: ( iride_opt( 'iride_hero_image' ) ? wp_get_attachment_image_url( (int) iride_opt( 'iride_hero_image' ), 'full' ) : '' );
	$chart = $photo ? '' : iride_hero_chart();
	$attr  = $photo ? ' class="iride-hero has-img" style="' . esc_attr( '--hero-img:url("' . esc_url_raw( $photo ) . '")' ) . '"' : ' class="iride-hero"';
	ob_start(); ?>
	<section<?php echo $attr; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="chart blur" aria-hidden="true"><?php echo $chart; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="chart sharp" aria-hidden="true"><?php echo $chart; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<svg class="frame" viewBox="0 0 560 220" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="10"><rect x="20" y="20" width="220" height="180" rx="80"/><rect x="320" y="20" width="220" height="180" rx="80"/><path d="M240 90q40-28 80 0"/></g></svg>
		<div class="cap">
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $text ); ?></p>
			<a class="btn" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $btn ); ?></a>
		</div>
	</section>
	<?php return ob_get_clean();
}
add_shortcode( 'iride_hero', 'iride_hero_html' );

/** Logo scelto nelle impostazioni; in alternativa logo del tema o nome del sito. Anche shortcode [iride_logo] */
function iride_logo_html() {
	$id   = (int) iride_opt( 'iride_logo' );
	$home = esc_url( home_url( '/' ) );
	if ( $id && wp_attachment_is_image( $id ) ) {
		return '<a class="site-logo" href="' . $home . '">' . wp_get_attachment_image( $id, 'full', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager', 'decoding' => 'async' ) ) . '</a>';
	}
	if ( has_custom_logo() ) return get_custom_logo();
	return '<a class="site-logo" href="' . $home . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
}
add_shortcode( 'iride_logo', 'iride_logo_html' );

/** Filtri per collezione (categorie principali) da mettere sopra una griglia prodotti; $slugs = elenco facoltativo separato da virgole */
function iride_collection_filters( $slugs = '' ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) return '';
	$args  = array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => get_option( 'default_product_cat' ) );
	$slugs = array_filter( array_map( 'sanitize_title', explode( ',', (string) $slugs ) ) );
	if ( $slugs ) $args['slug'] = $slugs;
	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) || count( $terms ) < 1 ) return '';
	$html = '<ul class="chips iride-collection-filter"><li><button type="button" class="on" data-filter="*">' . esc_html__( 'Tutti', 'iride' ) . '</button></li>';
	foreach ( $terms as $t ) {
		$html .= '<li><button type="button" data-filter="' . esc_attr( $t->slug ) . '">' . esc_html( $t->name ) . '</button></li>';
	}
	return $html . '</ul>';
}

function iride_cart_count() {
	return ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
}

/** Shortcode [iride_cart_button]: icona carrello con contatore; si nasconde da Iride > Impostazioni */
add_shortcode( 'iride_cart_button', function () {
	if ( ! iride_opt( 'iride_show_cart' ) ) return '';
	$n = iride_cart_count();
	return '<a href="' . esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '#' ) . '" class="cart-btn js-open-cart" aria-label="' . esc_attr__( 'Carrello', 'iride' ) . '">'
		. '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2.2l2.1 10.2a1 1 0 0 0 1 .8h8.4a1 1 0 0 0 1-.8L19.5 8H6.1"/><circle cx="9.5" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/></svg>'
		. '<span class="iride-cart-count" data-n="' . (int) $n . '">' . (int) $n . '</span></a>';
} );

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
	$args  = array_merge( array( 'title' => '', 'text' => '', 'button' => '', 'url' => '' ), array_filter( is_array( $args ) ? $args : array() ) );
	$title = $args['title'] ?: iride_opt( 'iride_hero_title' );
	$text  = $args['text'] ?: iride_opt( 'iride_hero_text' );
	$btn   = $args['button'] ?: iride_opt( 'iride_hero_button' );
	$url   = $args['url'] ?: iride_shop_url();
	$chart = iride_hero_chart();
	ob_start(); ?>
	<section class="iride-hero">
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

function iride_cart_count() {
	return ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
}

/** Shortcode [iride_cart_button] per inserire il pulsante carrello in un header fatto con Elementor */
add_shortcode( 'iride_cart_button', function () {
	return '<a href="' . esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '#' ) . '" class="btn-line js-open-cart">' . esc_html__( 'Carrello', 'iride' ) . ' (<span class="iride-cart-count">' . iride_cart_count() . '</span>)</a>';
} );

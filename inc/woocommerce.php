<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Wrapper del tema al posto di quelli standard
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_action( 'woocommerce_before_main_content', function () { echo '<main id="main" class="site-main"><div class="wrap">'; }, 10 );
add_action( 'woocommerce_after_main_content', function () { echo '</div></main>'; }, 10 );

// Colonne e prodotti per pagina dalle impostazioni Iride
add_filter( 'loop_shop_columns', function () { return (int) iride_opt( 'iride_columns' ); } );
add_filter( 'loop_shop_per_page', function () { return (int) iride_opt( 'iride_per_page' ); } );

// Vantaggi sotto il pulsante "Aggiungi al carrello"
add_action( 'woocommerce_single_product_summary', function () {
	$lines = array_filter( array_map( 'trim', explode( "\n", iride_opt( 'iride_perks' ) ) ) );
	if ( ! $lines ) return;
	echo '<ul class="iride-perks">';
	foreach ( $lines as $l ) echo '<li>' . esc_html( $l ) . '</li>';
	echo '</ul>';
}, 35 );

// Aggiorna contatore carrello via AJAX
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$f['span.iride-cart-count'] = '<span class="iride-cart-count" data-n="' . (int) iride_cart_count() . '">' . (int) iride_cart_count() . '</span>';
	return $f;
} );

// Barra "Aggiungi al carrello" fissa su mobile
add_action( 'wp_footer', function () {
	if ( ! is_product() ) return;
	$p = wc_get_product( get_the_ID() );
	if ( ! $p || ! $p->is_purchasable() ) return;
	echo '<div class="iride-buybar" aria-hidden="true"><div class="t"><strong>' . esc_html( $p->get_name() ) . '</strong><span>' . wp_kses_post( $p->get_price_html() ) . '</span></div><button type="button" class="btn js-buybar">' . esc_html__( 'Aggiungi al carrello', 'iride' ) . '</button></div>';
} );

// Carrello laterale (mini cart WooCommerce, aggiornato automaticamente)
add_action( 'wp_footer', function () {
	if ( is_cart() || is_checkout() ) return; ?>
	<div class="cart-overlay"></div>
	<aside class="side-cart" aria-label="<?php esc_attr_e( 'Carrello', 'iride' ); ?>">
		<div class="side-cart-head"><h2><?php esc_html_e( 'Carrello', 'iride' ); ?></h2><button class="side-cart-close" aria-label="<?php esc_attr_e( 'Chiudi carrello', 'iride' ); ?>">×</button></div>
		<div class="widget_shopping_cart_content"><?php woocommerce_mini_cart(); ?></div>
	</aside>
<?php } );

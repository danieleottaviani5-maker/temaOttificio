<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Occhietto sulle schede prodotto: apre l'anteprima rapida
add_action( 'woocommerce_after_shop_loop_item', function () {
	global $product;
	if ( ! $product ) return;
	echo '<button type="button" class="iride-qv-btn" data-id="' . (int) $product->get_id() . '" aria-label="' . esc_attr( sprintf( /* translators: %s: nome prodotto */ __( 'Anteprima rapida: %s', 'iride' ), $product->get_name() ) ) . '"><span class="iride-ic ic-eye" aria-hidden="true"></span></button>';
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	wp_add_inline_script( 'iride', 'window.irideAjax=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';', 'before' );
} );

add_action( 'wp_ajax_iride_quickview', 'iride_quickview' );
add_action( 'wp_ajax_nopriv_iride_quickview', 'iride_quickview' );

function iride_quickview() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$p  = $id ? wc_get_product( $id ) : false;
	if ( ! $p || 'publish' !== $p->get_status() || ! $p->is_visible() ) {
		wp_send_json_error( null, 404 );
	}
	global $product;
	$product = $p;

	$ids = array_slice( array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) ), 0, 8 );
	ob_start();
	echo '<div class="iride-qv-grid"><div class="iride-qv-gallery">';
	if ( $ids ) {
		echo wp_get_attachment_image( $ids[0], 'woocommerce_single', false, array( 'class' => 'iride-qv-main', 'alt' => $p->get_name() ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( count( $ids ) > 1 ) {
			echo '<div class="iride-qv-thumbs">';
			foreach ( $ids as $i => $aid ) {
				echo '<button type="button" class="iride-qv-thumb' . ( 0 === $i ? ' on' : '' ) . '" data-src="' . esc_url( wp_get_attachment_image_url( $aid, 'woocommerce_single' ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Foto %d', 'iride' ), $i + 1 ) ) . '">' . wp_get_attachment_image( $aid, 'woocommerce_gallery_thumbnail' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}
	} else {
		echo wc_placeholder_img( 'woocommerce_single', array( 'class' => 'iride-qv-main' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div><div class="iride-qv-info"><h2>' . esc_html( $p->get_name() ) . '</h2>';
	echo '<div class="price">' . wp_kses_post( $p->get_price_html() ) . '</div>';
	$desc = $p->get_short_description() ?: wp_trim_words( wp_strip_all_tags( $p->get_description() ), 45 );
	if ( $desc ) echo '<div class="iride-qv-desc">' . wp_kses_post( wpautop( $desc ) ) . '</div>';
	echo '<div class="iride-qv-actions">';
	woocommerce_template_loop_add_to_cart();
	echo '<a class="btn-line" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html__( 'Scheda completa', 'iride' ) . '</a></div></div></div>';
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}

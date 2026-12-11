<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** True se la pagina è stata costruita con Elementor */
function iride_is_elementor_page( $id = 0 ) {
	return 'builder' === get_post_meta( $id ?: get_the_ID(), '_elementor_edit_mode', true );
}

/** Stampa la pagina Elementor a tutta larghezza; false se Elementor non è attivo o il contenuto è vuoto */
function iride_render_elementor_main() {
	$preview = isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! class_exists( '\Elementor\Plugin' ) || ! have_posts() || ( ! $preview && ! iride_is_elementor_page( get_queried_object_id() ) ) ) return false;
	the_post();
	ob_start();
	the_content();
	$html = ob_get_clean();
	rewind_posts();
	if ( ! $preview && '' === trim( wp_strip_all_tags( $html, true ) ) && false === strpos( $html, '<img' ) ) return false;
	echo '<main id="main" class="iride-elementor">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput
	return true;
}

add_action( 'elementor/elements/categories_registered', function ( $m ) {
	$m->add_category( 'iride', array( 'title' => __( 'Iride Eyewear', 'iride' ), 'icon' => 'eicon-eye' ) );
} );

add_action( 'elementor/widgets/register', function ( $widgets ) {
	require_once get_template_directory() . '/inc/elementor-widgets.php';
	$widgets->register( new Iride_Widget_Hero() );
	$widgets->register( new Iride_Widget_Menu() );
	$widgets->register( new Iride_Widget_Cart() );
	$widgets->register( new Iride_Widget_Logo() );
	if ( class_exists( 'WooCommerce' ) ) {
		$widgets->register( new Iride_Widget_Products() );
	}
} );

/** Scrive in una pagina il layout originale della home (hero + montature) come blocchi Elementor */
function iride_seed_home_layout( $id ) {
	$el = function ( $type, $settings = array(), $children = array(), $widget = '' ) {
		$e = array( 'id' => substr( md5( uniqid( '', true ) ), 0, 7 ), 'elType' => $type, 'settings' => $settings, 'elements' => $children );
		if ( $widget ) $e['widgetType'] = $widget;
		return $e;
	};
	$section = function ( $widget, $settings = array() ) use ( $el ) {
		$zero = array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
		return $el( 'container', array( 'content_width' => 'full', 'padding' => $zero ), array( $el( 'widget', $settings, array(), $widget ) ) );
	};
	$data = array( $section( 'iride_hero' ) );
	if ( class_exists( 'WooCommerce' ) ) {
		$data[] = $section( 'iride_products', array( 'heading' => 'Le montature', 'limit' => 12, 'columns' => 4, 'show_link' => 'yes', 'filters' => 'yes' ) );
	}
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
}

/** True se il layout Elementor non contiene nulla di utile (solo contenitori o testi vuoti) */
function iride_elementor_is_blank( $data ) {
	$arr = is_string( $data ) ? json_decode( $data, true ) : $data;
	if ( ! is_array( $arr ) || ! $arr ) return true;
	$walk = function ( $els ) use ( &$walk ) {
		foreach ( $els as $e ) {
			if ( 'widget' === ( $e['elType'] ?? '' ) && ( 'text-editor' !== ( $e['widgetType'] ?? '' ) || array_filter( (array) ( $e['settings'] ?? array() ) ) ) ) return false;
			if ( ! empty( $e['elements'] ) && ! $walk( $e['elements'] ) ) return false;
		}
		return true;
	};
	return $walk( $arr );
}

// Aprendo la homepage (o la "Pagina di esempio" se non c'è una homepage) vuota in Elementor trovi già hero e montature
add_action( 'admin_action_elementor', function () {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $id || 'page' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) return;
	$front  = (int) get_option( 'page_on_front' );
	$sample = ! $front && in_array( get_post_field( 'post_name', $id ), array( 'sample-page', 'pagina-di-esempio' ), true );
	if ( $front !== $id && ! $sample ) return;
	$data = get_post_meta( $id, '_elementor_data', true );
	if ( iride_elementor_is_blank( $data ) ) {
		iride_seed_home_layout( $id );
		if ( $sample ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}
	}
}, 1 );

/** Riporta la homepage al design originale, modificabile con Elementor (usa la "Pagina di esempio" o crea "Home") */
function iride_create_demo_home() {
	$front = (int) get_option( 'page_on_front' );
	if ( ! $front ) {
		$sample = get_page_by_path( 'sample-page' ) ?: get_page_by_path( 'pagina-di-esempio' );
		if ( $sample ) {
			$front = (int) $sample->ID;
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front );
		}
	}
	if ( $front && 'page' === get_post_type( $front ) ) {
		iride_seed_home_layout( $front );
		return $front;
	}
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home' ) );
	if ( is_wp_error( $id ) ) return 0;
	iride_seed_home_layout( $id );
	update_post_meta( $id, '_iride_demo_home', 1 );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $id );
	return (int) $id;
}

function iride_remove_demo_home() {
	$ids = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_iride_demo_home', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		if ( (int) get_option( 'page_on_front' ) === $id ) {
			update_option( 'show_on_front', 'posts' );
			update_option( 'page_on_front', 0 );
		}
		wp_delete_post( $id, true );
	}
	return count( $ids );
}

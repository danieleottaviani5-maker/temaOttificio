<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Modelli header/footer modificabili con Elementor
add_action( 'init', function () {
	register_post_type( 'iride_template', array(
		'labels'              => array(
			'name'          => __( 'Header e Footer', 'iride' ),
			'singular_name' => __( 'Modello header/footer', 'iride' ),
			'add_new_item'  => __( 'Nuovo header/footer', 'iride' ),
			'edit_item'     => __( 'Modifica modello', 'iride' ),
			'all_items'     => __( 'Header e Footer', 'iride' ),
		),
		'public'              => true,
		'publicly_queryable'  => true,
		'exclude_from_search' => true,
		'show_in_nav_menus'   => false,
		'show_in_menu'        => 'iride-settings',
		'show_in_rest'        => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'supports'            => array( 'title', 'editor', 'elementor' ),
	) );
} );

// Anteprima/editor Elementor: pagina vuota con solo il contenuto del modello
add_filter( 'template_include', function ( $t ) {
	if ( is_singular( 'iride_template' ) ) {
		return get_template_directory() . '/single-iride_template.php';
	}
	return $t;
} );

// I modelli non sono pagine pubbliche
add_action( 'template_redirect', function () {
	if ( is_singular( 'iride_template' ) && ! current_user_can( 'edit_posts' ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
} );

/** Stampa header o footer scelto nelle impostazioni, con il suo wrapper */
function iride_render_part( $type ) {
	ob_start();
	$ok   = iride_render_template( iride_opt( "iride_{$type}_id" ) );
	$html = ob_get_clean();
	if ( ! $ok ) return false;
	$tag = 'header' === $type ? 'header' : 'footer';
	echo '<' . $tag . ' class="site-' . $tag . ' iride-custom">' . $html . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	return true;
}

/** Stampa un modello Elementor; restituisce false se non disponibile */
function iride_render_template( $id ) {
	$id = (int) $id;
	if ( ! $id || 'publish' !== get_post_status( $id ) || ! class_exists( '\Elementor\Plugin' ) ) return false;
	$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
	if ( '' === trim( (string) $html ) ) return false;
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
	return true;
}

<?php
/**
 * Iride Eyewear - funzioni del tema
 */
if ( ! defined( 'ABSPATH' ) ) exit;
define( 'IRIDE_VER', '1.0.0' );

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'iride', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 88, 'width' => 260, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array( 'thumbnail_image_width' => 600, 'single_image_width' => 900 ) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	// Elementor Header & Footer Builder (plugin gratuito)
	add_theme_support( 'header-footer-elementor' );
	register_nav_menus( array(
		'primary' => __( 'Menu principale', 'iride' ),
		'footer'  => __( 'Menu footer', 'iride' ),
	) );
} );

// Elementor Pro Theme Builder: header, footer, single, archive
add_action( 'elementor/theme/register_locations', function ( $manager ) {
	$manager->register_all_core_location();
} );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	$dir = get_template_directory();
	// La versione cambia a ogni modifica dei file, così browser e cache caricano sempre l'ultima
	$vcss = IRIDE_VER . '.' . (int) @filemtime( $dir . '/assets/css/iride.css' );
	$vjs  = IRIDE_VER . '.' . (int) @filemtime( $dir . '/assets/js/iride.js' );
	wp_enqueue_style( 'iride', $uri . '/assets/css/iride.css', array(), $vcss );
	wp_enqueue_script( 'iride', $uri . '/assets/js/iride.js', array(), $vjs, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$css = iride_theme_css();
	if ( ! iride_opt( 'iride_sticky_header' ) ) $css .= '.site-header{position:static}';
	if ( $g = iride_google_font() ) {
		wp_enqueue_style( 'iride-gfont', 'https://fonts.googleapis.com/css2?family=' . str_replace( ' ', '+', $g ) . ':wght@400;700&display=swap', array(), null );
	}
	wp_add_inline_style( 'iride', $css );
} );

// Lato di apertura del menu mobile
add_filter( 'body_class', function ( $c ) {
	$c[] = 'left' === iride_opt( 'iride_menu_side' ) ? 'iride-menu-left' : 'iride-menu-right';
	return $c;
} );

// Precarica il font principale se presente
add_action( 'wp_head', function () {
	if ( file_exists( get_template_directory() . '/assets/fonts/bricolage-600.woff2' ) ) {
		echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/bricolage-600.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}, 1 );

// Meno peso al caricamento: emoji non necessarie
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

require get_template_directory() . '/inc/settings.php';
require get_template_directory() . '/inc/header-footer.php';
require get_template_directory() . '/inc/elementor.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/template-functions.php';
if ( class_exists( 'WooCommerce' ) ) {
	require get_template_directory() . '/inc/woocommerce.php';
	require get_template_directory() . '/inc/filters.php';
	require get_template_directory() . '/inc/quickview.php';
}
if ( is_admin() ) {
	require get_template_directory() . '/inc/demo-import.php';
}

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open();
// 1) Elementor Pro Theme Builder  2) Elementor Header & Footer Builder  3) header del tema
if ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'header' ) ) {
	// header Elementor Pro
} elseif ( iride_render_part( 'header' ) ) {
	// header scelto in Iride > Header e Footer
} elseif ( function_exists( 'hfe_header_enabled' ) && hfe_header_enabled() ) {
	hfe_render_header();
} else { ?>
<header class="site-header">
	<div class="wrap">
		<?php if ( has_custom_logo() ) { the_custom_logo(); } else { ?>
			<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
		<?php } ?>
		<nav class="main-nav" aria-label="<?php esc_attr_e( 'Menu principale', 'iride' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'fallback_cb' => false, 'depth' => 1 ) ); ?>
		</nav>
		<div class="header-actions">
			<?php if ( class_exists( 'WooCommerce' ) ) {
				echo do_shortcode( '[iride_cart_button]' );
			} ?>
			<button class="menu-toggle" aria-expanded="false" aria-label="<?php esc_attr_e( 'Apri menu', 'iride' ); ?>"><span></span><span></span><span></span></button>
		</div>
	</div>
</header>
<?php }

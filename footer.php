<?php
if ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'footer' ) ) {
	// footer Elementor Pro
} elseif ( iride_render_part( 'footer' ) ) {
	// footer scelto in Iride > Header e Footer
} elseif ( function_exists( 'hfe_footer_enabled' ) && hfe_footer_enabled() ) {
	hfe_render_footer();
} else { ?>
<footer class="site-footer">
	<div class="wrap">
		<div><?php echo wp_kses_post( iride_opt( 'iride_footer_text' ) ); ?></div>
		<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => 'nav', 'fallback_cb' => false, 'depth' => 1 ) ); ?>
	</div>
</footer>
<?php }
wp_footer(); ?>
</body>
</html>

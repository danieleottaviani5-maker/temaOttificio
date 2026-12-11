<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Valori predefiniti delle opzioni del tema */
function iride_defaults() {
	return array(
		'iride_accent'        => '#2340E8',
		'iride_hero_title'    => 'Vedi meglio. Fatti vedere di più.',
		'iride_hero_text'     => 'Montature in acetato fatte a mano, con lenti graduate incluse e spedizione in 7 giorni.',
		'iride_hero_button'   => 'Scopri le montature',
		'iride_footer_text'   => '© Iride Occhiali. Prova a casa gratuita, reso entro 30 giorni.',
		'iride_perks'         => "Lenti graduate antiriflesso incluse\nSpedizione gratuita in 7 giorni\nReso entro 30 giorni",
		'iride_per_page'      => 12,
		'iride_infinite'      => 1,
		'iride_columns'       => 4,
		'iride_header_id'     => 0,
		'iride_footer_id'     => 0,
		'iride_sticky_header' => 1,
		'iride_menu_side'     => 'right',
		'iride_show_cart'     => 1,
		'iride_logo'          => 0,
		'iride_hero_image'    => 0,
		'iride_logo_height'   => 44,
		'iride_c_bg'          => '#F3F4F7',
		'iride_c_ink'         => '#15131C',
		'iride_c_mute'        => '#6B6878',
		'iride_c_line'        => '#D9DCE6',
		'iride_c_card'        => '#FFFFFF',
		'iride_font'          => 'bricolage',
		'iride_font_google'   => '',
		'iride_filters_on'    => 1,
		'iride_f_cats'        => 1,
		'iride_f_price'       => 1,
		'iride_f_sale'        => 1,
		'iride_f_stock'       => 1,
		'iride_f_attrs'       => array(),
		'iride_filter_groups' => "Cosa cerchi: occhiali-da-vista, occhiali-da-sole, accessori, buono-regalo\nPer chi: donna, uomo, unisex, bambino\nSelezione per nazione: @selezione-per-nazione",
		'iride_loop_images'   => 'hover',
		'iride_loop_max'      => 4,
	);
}

/** Legge un'opzione: pagina Iride > Personalizzatore (compatibilità) > predefinito */
function iride_opt( $key ) {
	static $o = null;
	if ( null === $o ) $o = (array) get_option( 'iride_options', array() );
	$d = iride_defaults();
	if ( array_key_exists( $key, $o ) ) return $o[ $key ];
	return get_theme_mod( $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

function iride_sanitize_options( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$out = array();
	foreach ( array( 'iride_hero_title', 'iride_hero_button' ) as $k ) $out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
	foreach ( array( 'iride_hero_text', 'iride_perks' ) as $k ) $out[ $k ] = sanitize_textarea_field( $in[ $k ] ?? '' );
	$out['iride_footer_text'] = wp_kses_post( $in['iride_footer_text'] ?? '' );
	$out['iride_accent']      = sanitize_hex_color( $in['iride_accent'] ?? '' ) ?: '#2340E8';
	$out['iride_per_page']    = max( 1, min( 60, (int) ( $in['iride_per_page'] ?? 12 ) ) );
	$out['iride_columns']     = max( 2, min( 5, (int) ( $in['iride_columns'] ?? 4 ) ) );
	$out['iride_loop_max']    = max( 2, min( 8, (int) ( $in['iride_loop_max'] ?? 4 ) ) );
	$out['iride_header_id']   = absint( $in['iride_header_id'] ?? 0 );
	$out['iride_footer_id']   = absint( $in['iride_footer_id'] ?? 0 );
	foreach ( array( 'iride_sticky_header', 'iride_show_cart', 'iride_infinite', 'iride_filters_on', 'iride_f_cats', 'iride_f_price', 'iride_f_sale', 'iride_f_stock' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}
	$mode = $in['iride_loop_images'] ?? 'hover';
	$out['iride_loop_images'] = in_array( $mode, array( 'none', 'hover', 'slider' ), true ) ? $mode : 'hover';
	$out['iride_menu_side']   = ( $in['iride_menu_side'] ?? '' ) === 'left' ? 'left' : 'right';
	$out['iride_filter_groups'] = sanitize_textarea_field( $in['iride_filter_groups'] ?? '' );
	$logo = absint( $in['iride_logo'] ?? 0 );
	$out['iride_logo']        = ( $logo && wp_attachment_is_image( $logo ) ) ? $logo : 0;
	$hero = absint( $in['iride_hero_image'] ?? 0 );
	$out['iride_hero_image']  = ( $hero && wp_attachment_is_image( $hero ) ) ? $hero : 0;
	$out['iride_logo_height'] = max( 20, min( 140, (int) ( $in['iride_logo_height'] ?? 44 ) ) );
	$def = iride_defaults();
	foreach ( array( 'iride_c_bg', 'iride_c_ink', 'iride_c_mute', 'iride_c_line', 'iride_c_card' ) as $k ) {
		$out[ $k ] = sanitize_hex_color( $in[ $k ] ?? '' ) ?: $def[ $k ];
	}
	$font = $in['iride_font'] ?? 'bricolage';
	$out['iride_font']        = in_array( $font, array( 'bricolage', 'system', 'serif', 'modern' ), true ) ? $font : 'bricolage';
	$out['iride_font_google'] = trim( preg_replace( '/[^A-Za-z0-9 ]/', '', (string) ( $in['iride_font_google'] ?? '' ) ) );
	$out['iride_f_attrs'] = array();
	foreach ( (array) ( $in['iride_f_attrs'] ?? array() ) as $t ) {
		$t = sanitize_key( $t );
		if ( 0 === strpos( $t, 'pa_' ) ) $out['iride_f_attrs'][] = $t;
	}
	return $out;
}

/** Nome del font Google scelto (vuoto se non usato) */
function iride_google_font() {
	return trim( preg_replace( '/[^A-Za-z0-9 ]/', '', (string) iride_opt( 'iride_font_google' ) ) );
}

/** CSS dinamico: colori, altezza logo e font scelti nelle impostazioni */
function iride_theme_css() {
	$def  = iride_defaults();
	$vars = array( 'acc' => 'iride_accent', 'bg' => 'iride_c_bg', 'ink' => 'iride_c_ink', 'mute' => 'iride_c_mute', 'line' => 'iride_c_line', 'card' => 'iride_c_card' );
	$css  = ':root{';
	foreach ( $vars as $v => $k ) {
		$css .= '--' . $v . ':' . ( sanitize_hex_color( iride_opt( $k ) ) ?: $def[ $k ] ) . ';';
	}
	$css .= '--logo-h:' . (int) iride_opt( 'iride_logo_height' ) . 'px}';
	$stacks = array(
		'bricolage' => '"Bricolage",system-ui,sans-serif',
		'system'    => 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif',
		'serif'     => 'Georgia,"Times New Roman",serif',
		'modern'    => '"Helvetica Neue",Helvetica,Arial,sans-serif',
	);
	$g     = iride_google_font();
	$stack = $g ? '"' . $g . '",system-ui,sans-serif' : ( $stacks[ iride_opt( 'iride_font' ) ] ?? $stacks['bricolage'] );
	return $css . 'body{font-family:' . $stack . '}';
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_iride-settings' === $hook ) wp_enqueue_media();
} );

add_action( 'admin_init', function () {
	register_setting( 'iride_group', 'iride_options', array( 'sanitize_callback' => 'iride_sanitize_options' ) );
} );

add_action( 'admin_menu', function () {
	add_menu_page( __( 'Iride', 'iride' ), __( 'Iride', 'iride' ), 'manage_options', 'iride-settings', 'iride_settings_page', 'dashicons-visibility', 58 );
	add_submenu_page( 'iride-settings', __( 'Impostazioni', 'iride' ), __( 'Impostazioni', 'iride' ), 'manage_options', 'iride-settings', 'iride_settings_page' );
}, 9 );

function iride_template_select( $name, $current ) {
	$posts = get_posts( array( 'post_type' => 'iride_template', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ) );
	echo '<select name="iride_options[' . esc_attr( $name ) . ']"><option value="0">' . esc_html__( '— Predefinito del tema —', 'iride' ) . '</option>';
	foreach ( $posts as $p ) {
		echo '<option value="' . (int) $p->ID . '"' . selected( (int) $current, $p->ID, false ) . '>' . esc_html( $p->post_title ?: '#' . $p->ID ) . '</option>';
	}
	echo '</select>';
	if ( $current && class_exists( '\Elementor\Plugin' ) ) {
		echo ' <a class="button" href="' . esc_url( admin_url( 'post.php?post=' . (int) $current . '&action=elementor' ) ) . '">' . esc_html__( 'Modifica con Elementor', 'iride' ) . '</a>';
	}
}

function iride_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$o   = function ( $k ) { return iride_opt( $k ); };
	$chk = function ( $k ) use ( $o ) { return checked( (int) $o( $k ), 1, false ); };
	$tabs = array( 'gen' => __( 'Generale', 'iride' ), 'asp' => __( 'Aspetto', 'iride' ), 'hf' => __( 'Header e Footer', 'iride' ), 'flt' => __( 'Filtri', 'iride' ), 'prd' => __( 'Prodotti', 'iride' ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Impostazioni Iride', 'iride' ); ?></h1>
		<?php settings_errors(); ?>
		<h2 class="nav-tab-wrapper">
			<?php foreach ( $tabs as $id => $label ) echo '<a href="#' . esc_attr( $id ) . '" class="nav-tab" data-tab="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</a>'; ?>
		</h2>
		<form method="post" action="options.php">
			<?php settings_fields( 'iride_group' ); ?>

			<table class="form-table" data-pane="gen">
				<tr><th><?php esc_html_e( 'Colore accento', 'iride' ); ?></th><td><input type="color" name="iride_options[iride_accent]" value="<?php echo esc_attr( $o( 'iride_accent' ) ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Titolo hero', 'iride' ); ?></th><td><input class="large-text" name="iride_options[iride_hero_title]" value="<?php echo esc_attr( $o( 'iride_hero_title' ) ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Testo hero', 'iride' ); ?></th><td><textarea class="large-text" rows="3" name="iride_options[iride_hero_text]"><?php echo esc_textarea( $o( 'iride_hero_text' ) ); ?></textarea></td></tr>
				<tr><th><?php esc_html_e( 'Pulsante hero', 'iride' ); ?></th><td><input class="regular-text" name="iride_options[iride_hero_button]" value="<?php echo esc_attr( $o( 'iride_hero_button' ) ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Testo footer predefinito', 'iride' ); ?></th><td><textarea class="large-text" rows="3" name="iride_options[iride_footer_text]"><?php echo esc_textarea( $o( 'iride_footer_text' ) ); ?></textarea></td></tr>
				<tr><th><?php esc_html_e( 'Vantaggi in scheda prodotto', 'iride' ); ?></th><td><textarea class="large-text" rows="4" name="iride_options[iride_perks]"><?php echo esc_textarea( $o( 'iride_perks' ) ); ?></textarea><p class="description"><?php esc_html_e( 'Uno per riga.', 'iride' ); ?></p></td></tr>
			</table>

			<table class="form-table" data-pane="asp">
				<tr><th><?php esc_html_e( 'Logo', 'iride' ); ?></th><td>
					<?php $logo_id = (int) $o( 'iride_logo' ); $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : ''; ?>
					<input type="hidden" id="iride-logo-id" name="iride_options[iride_logo]" value="<?php echo $logo_id; ?>">
					<img id="iride-logo-prev" src="<?php echo esc_url( $logo_url ); ?>" alt="" style="max-height:60px;display:<?php echo $logo_url ? 'block' : 'none'; ?>;margin-bottom:8px;background:#fff;padding:6px;border:1px solid #ccd0d4">
					<button type="button" class="button" id="iride-logo-pick"><?php esc_html_e( 'Scegli logo', 'iride' ); ?></button>
					<button type="button" class="button" id="iride-logo-clear"><?php esc_html_e( 'Rimuovi', 'iride' ); ?></button>
					<p class="description"><?php esc_html_e( 'Se vuoto, viene mostrato il nome del sito.', 'iride' ); ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Foto sotto gli occhiali (hero)', 'iride' ); ?></th><td>
					<?php $hero_id = (int) $o( 'iride_hero_image' ); $hero_url = $hero_id ? wp_get_attachment_image_url( $hero_id, 'medium' ) : ''; ?>
					<input type="hidden" id="iride-hero-id" name="iride_options[iride_hero_image]" value="<?php echo $hero_id; ?>">
					<img id="iride-hero-prev" src="<?php echo esc_url( $hero_url ); ?>" alt="" style="max-height:120px;display:<?php echo $hero_url ? 'block' : 'none'; ?>;margin-bottom:8px">
					<button type="button" class="button" id="iride-hero-pick"><?php esc_html_e( 'Scegli foto', 'iride' ); ?></button>
					<button type="button" class="button" id="iride-hero-clear"><?php esc_html_e( 'Rimuovi', 'iride' ); ?></button>
					<p class="description"><?php esc_html_e( 'Appare sfocata sotto gli occhiali che si muovono, e nitida attraverso le lenti. Se vuoto, si usa l\'ottotipo (lettere). Usa una foto larga, almeno 1600 px.', 'iride' ); ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Altezza logo (px)', 'iride' ); ?></th><td><input type="number" min="20" max="140" name="iride_options[iride_logo_height]" value="<?php echo (int) $o( 'iride_logo_height' ); ?>"></td></tr>
				<?php foreach ( array( 'iride_accent' => __( 'Colore principale (pulsanti, link)', 'iride' ), 'iride_c_bg' => __( 'Sfondo del sito', 'iride' ), 'iride_c_card' => __( 'Sfondo schede e pannelli', 'iride' ), 'iride_c_ink' => __( 'Colore del testo', 'iride' ), 'iride_c_mute' => __( 'Testo secondario', 'iride' ), 'iride_c_line' => __( 'Bordi e linee', 'iride' ) ) as $ck => $cl ) : ?>
				<tr><th><?php echo esc_html( $cl ); ?></th><td><input type="color" name="iride_options[<?php echo esc_attr( $ck ); ?>]" value="<?php echo esc_attr( $o( $ck ) ); ?>"></td></tr>
				<?php endforeach; ?>
				<tr><th><?php esc_html_e( 'Font', 'iride' ); ?></th><td>
					<select name="iride_options[iride_font]">
						<?php foreach ( array( 'bricolage' => __( 'Bricolage (predefinito del tema)', 'iride' ), 'system' => __( 'Di sistema (il più veloce)', 'iride' ), 'serif' => __( 'Serif elegante (Georgia)', 'iride' ), 'modern' => __( 'Moderno (Helvetica/Arial)', 'iride' ) ) as $v => $l ) echo '<option value="' . esc_attr( $v ) . '"' . selected( $o( 'iride_font' ), $v, false ) . '>' . esc_html( $l ) . '</option>'; ?>
					</select>
				</td></tr>
				<tr><th><?php esc_html_e( 'Font Google (facoltativo)', 'iride' ); ?></th><td><input class="regular-text" name="iride_options[iride_font_google]" value="<?php echo esc_attr( $o( 'iride_font_google' ) ); ?>" placeholder="Es. Montserrat, Poppins, Playfair Display"><p class="description"><?php esc_html_e( 'Se compilato, ha la precedenza sul font scelto sopra. Viene caricato da Google Fonts (pesi 400 e 700): verifica che il nome sia esatto.', 'iride' ); ?></p></td></tr>
			</table>

			<table class="form-table" data-pane="hf">
				<tr><th colspan="2">
					<?php if ( ! class_exists( '\Elementor\Plugin' ) ) : ?>
						<p class="notice notice-warning inline" style="padding:10px"><?php esc_html_e( 'Per modificare header e footer serve il plugin Elementor (gratuito). Senza Elementor viene usato il header/footer predefinito.', 'iride' ); ?></p>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Crea uno o più modelli, modificali con Elementor e scegli quale usare come header e come footer.', 'iride' ); ?></p>
					<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=iride_template' ) ); ?>"><?php esc_html_e( 'Crea nuovo header/footer', 'iride' ); ?></a>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=iride_template' ) ); ?>"><?php esc_html_e( 'Tutti i modelli', 'iride' ); ?></a></p>
				</th></tr>
				<tr><th><?php esc_html_e( 'Header', 'iride' ); ?></th><td><?php iride_template_select( 'iride_header_id', $o( 'iride_header_id' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Footer', 'iride' ); ?></th><td><?php iride_template_select( 'iride_footer_id', $o( 'iride_footer_id' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Menu mobile', 'iride' ); ?></th><td><select name="iride_options[iride_menu_side]"><option value="right"<?php selected( $o( 'iride_menu_side' ), 'right' ); ?>><?php esc_html_e( 'Si apre da destra', 'iride' ); ?></option><option value="left"<?php selected( $o( 'iride_menu_side' ), 'left' ); ?>><?php esc_html_e( 'Si apre da sinistra', 'iride' ); ?></option></select></td></tr>
				<tr><th><?php esc_html_e( 'Icona carrello', 'iride' ); ?></th><td><label><input type="checkbox" name="iride_options[iride_show_cart]" value="1" <?php echo $chk( 'iride_show_cart' ); ?>> <?php esc_html_e( 'Mostra l\'icona del carrello nell\'header', 'iride' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Header fisso in alto', 'iride' ); ?></th><td><label><input type="checkbox" name="iride_options[iride_sticky_header]" value="1" <?php echo $chk( 'iride_sticky_header' ); ?>> <?php esc_html_e( 'Resta visibile durante lo scroll', 'iride' ); ?></label></td></tr>
			</table>

			<table class="form-table" data-pane="flt">
				<tr><th><?php esc_html_e( 'Filtri nello shop', 'iride' ); ?></th><td><label><input type="checkbox" name="iride_options[iride_filters_on]" value="1" <?php echo $chk( 'iride_filters_on' ); ?>> <?php esc_html_e( 'Mostra il pannello filtri', 'iride' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Filtri attivi', 'iride' ); ?></th><td>
					<label><input type="checkbox" name="iride_options[iride_f_cats]" value="1" <?php echo $chk( 'iride_f_cats' ); ?>> <?php esc_html_e( 'Categorie', 'iride' ); ?></label><br>
					<label><input type="checkbox" name="iride_options[iride_f_price]" value="1" <?php echo $chk( 'iride_f_price' ); ?>> <?php esc_html_e( 'Prezzo (min/max)', 'iride' ); ?></label><br>
					<label><input type="checkbox" name="iride_options[iride_f_sale]" value="1" <?php echo $chk( 'iride_f_sale' ); ?>> <?php esc_html_e( 'Solo in offerta', 'iride' ); ?></label><br>
					<label><input type="checkbox" name="iride_options[iride_f_stock]" value="1" <?php echo $chk( 'iride_f_stock' ); ?>> <?php esc_html_e( 'Solo disponibili', 'iride' ); ?></label>
				</td></tr>
				<tr><th><?php esc_html_e( 'Raggruppa le categorie', 'iride' ); ?></th><td>
					<textarea class="large-text code" rows="5" name="iride_options[iride_filter_groups]"><?php echo esc_textarea( $o( 'iride_filter_groups' ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Un gruppo per riga: "Titolo: slug-categoria, altra-categoria". Con @slug si inseriscono tutte le sottocategorie di una categoria (es. @selezione-per-nazione). Gli slug sono in Prodotti > Categorie. Lascia vuoto per il raggruppamento automatico (categorie principali + una riga per ogni categoria con sottocategorie).', 'iride' ); ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Attributi (colore, forma, materiale…)', 'iride' ); ?></th><td>
					<?php
					$attrs = function_exists( 'wc_get_attribute_taxonomies' ) ? wc_get_attribute_taxonomies() : array();
					$sel   = (array) $o( 'iride_f_attrs' );
					if ( $attrs ) {
						foreach ( $attrs as $a ) {
							$tax = 'pa_' . $a->attribute_name;
							echo '<label><input type="checkbox" name="iride_options[iride_f_attrs][]" value="' . esc_attr( $tax ) . '"' . checked( in_array( $tax, $sel, true ), true, false ) . '> ' . esc_html( $a->attribute_label ) . '</label><br>';
						}
					} else {
						echo '<p class="description">' . esc_html__( 'Nessun attributo. Creali in Prodotti > Attributi, poi assegnali ai prodotti.', 'iride' ) . '</p>';
					}
					?>
				</td></tr>
			</table>

			<table class="form-table" data-pane="prd">
				<tr><th><?php esc_html_e( 'Collezioni', 'iride' ); ?></th><td><a class="button" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ); ?>"><?php esc_html_e( 'Gestisci collezioni (categorie)', 'iride' ); ?></a><p class="description"><?php esc_html_e( 'Crea qui le collezioni (es. Sole, Vista) come categorie principali e assegnale ai prodotti. Compaiono come filtri nello shop e, con il blocco Iride Prodotti, anche in homepage.', 'iride' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Caricamento automatico', 'iride' ); ?></th><td><label><input type="checkbox" name="iride_options[iride_infinite]" value="1" <?php echo $chk( 'iride_infinite' ); ?>> <?php esc_html_e( 'Carica altri prodotti scorrendo la pagina (shop, categorie e homepage)', 'iride' ); ?></label><p class="description"><?php esc_html_e( 'Se disattivato, compaiono i numeri di pagina.', 'iride' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Prodotti per pagina', 'iride' ); ?></th><td><input type="number" min="1" max="60" name="iride_options[iride_per_page]" value="<?php echo (int) $o( 'iride_per_page' ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Colonne', 'iride' ); ?></th><td><input type="number" min="2" max="5" name="iride_options[iride_columns]" value="<?php echo (int) $o( 'iride_columns' ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Più foto negli elenchi', 'iride' ); ?></th><td>
					<select name="iride_options[iride_loop_images]">
						<?php foreach ( array( 'none' => __( 'Solo foto principale', 'iride' ), 'hover' => __( 'Seconda foto al passaggio del mouse', 'iride' ), 'slider' => __( 'Scorrimento con swipe di tutte le foto', 'iride' ) ) as $v => $l ) echo '<option value="' . esc_attr( $v ) . '"' . selected( $o( 'iride_loop_images' ), $v, false ) . '>' . esc_html( $l ) . '</option>'; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Le foto extra si caricano dalla "Galleria prodotto" nella scheda del prodotto.', 'iride' ); ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Numero massimo di foto negli elenchi', 'iride' ); ?></th><td><input type="number" min="2" max="8" name="iride_options[iride_loop_max]" value="<?php echo (int) $o( 'iride_loop_max' ); ?>"></td></tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<script>
	(function(){
		var tabs=document.querySelectorAll('.nav-tab'),panes=document.querySelectorAll('[data-pane]');
		function show(id){tabs.forEach(function(t){t.classList.toggle('nav-tab-active',t.dataset.tab===id);});panes.forEach(function(p){p.style.display=p.dataset.pane===id?'':'none';});}
		tabs.forEach(function(t){t.addEventListener('click',function(e){e.preventDefault();history.replaceState(null,'','#'+t.dataset.tab);show(t.dataset.tab);});});
		var h=location.hash.slice(1);show(document.querySelector('[data-tab="'+h+'"]')?h:'gen');
		function picker(p){
			var pick=document.getElementById(p+'-pick'),inp=document.getElementById(p+'-id'),prev=document.getElementById(p+'-prev'),clr=document.getElementById(p+'-clear'),fr;
			if(!pick||!window.wp||!wp.media)return;
			pick.addEventListener('click',function(e){e.preventDefault();fr=fr||wp.media({title:'Immagine',multiple:false,library:{type:'image'}});fr.off('select').on('select',function(){var a=fr.state().get('selection').first().toJSON();inp.value=a.id;prev.src=a.url;prev.style.display='block';});fr.open();});
			clr.addEventListener('click',function(){inp.value=0;prev.style.display='none';});
		}
		picker('iride-logo');picker('iride-hero');
	})();
	</script>
	<?php
}

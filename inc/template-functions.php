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

/** Gruppi di filtri per categoria: [ [titolo, [termini]], ... ]. Da impostazioni ("Titolo: slug, @slug-genitore"), altrimenti automatici */
function iride_filter_groups( $only = '' ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) return array();
	$exclude = (int) get_option( 'default_product_cat' );
	$get     = function ( $args ) use ( $exclude ) {
		$t = get_terms( array_merge( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => $exclude ), $args ) );
		return is_wp_error( $t ) ? array() : $t;
	};
	$only = array_filter( array_map( 'sanitize_title', explode( ',', (string) $only ) ) );
	if ( $only ) {
		$t = $get( array( 'slug' => $only ) );
		return $t ? array( array( '', $t ) ) : array();
	}
	$groups = array();
	$cfg    = trim( (string) iride_opt( 'iride_filter_groups' ) );
	if ( '' !== $cfg ) {
		foreach ( preg_split( '/\r?\n/', $cfg ) as $line ) {
			if ( false === strpos( $line, ':' ) ) continue;
			list( $title, $list ) = array_map( 'trim', explode( ':', $line, 2 ) );
			$terms = array();
			foreach ( array_filter( array_map( 'trim', explode( ',', $list ) ) ) as $s ) {
				$parent = '@' === $s[0];
				$term   = get_term_by( 'slug', sanitize_title( $parent ? substr( $s, 1 ) : $s ), 'product_cat' );
				if ( ! $term ) continue;
				if ( $parent ) $terms = array_merge( $terms, $get( array( 'parent' => $term->term_id ) ) );
				elseif ( $term->count || $get( array( 'parent' => $term->term_id ) ) ) $terms[] = $term;
			}
			if ( $terms ) $groups[] = array( $title, $terms );
		}
		return $groups;
	}
	$top = $get( array( 'parent' => 0 ) );
	if ( $top ) $groups[] = array( __( 'Categorie', 'iride' ), $top );
	foreach ( $top as $t ) {
		$kids = $get( array( 'parent' => $t->term_id ) );
		if ( $kids ) $groups[] = array( $t->name, $kids );
	}
	return $groups;
}

/** Barra filtri a tendine: 'links' (negozio, categorie: vai alla pagina) o 'buttons' (homepage: ricarica la griglia via AJAX) */
function iride_filters_ui( $groups, $mode = 'links', $current = 0, $data = '' ) {
	if ( ! $groups ) return '';
	$links  = 'links' === $mode;
	$active = $links && function_exists( 'iride_active_filters' ) ? iride_active_filters()['cats'] : array();
	$html   = '<div class="iride-fgroups' . ( $links ? '' : ' iride-collection-filter' ) . '" data-mode="' . esc_attr( $mode ) . '"' . ( $links ? ' data-base="' . esc_url( iride_shop_url() ) . '"' : '' ) . $data . '>';
	foreach ( $groups as $g ) {
		$any  = false;
		$opts = '';
		foreach ( $g[1] as $t ) {
			$on   = $links && ( in_array( $t->slug, $active, true ) || ( (int) $current && (int) $current === (int) $t->term_id ) );
			$any  = $any || $on;
			$opts .= '<option value="' . esc_attr( $t->slug ) . '"' . selected( $on, true, false ) . '>' . esc_html( $t->name ) . '</option>';
		}
		if ( '' === $opts ) continue;
		$label = $g[0] ?: __( 'Categoria', 'iride' );
		$html .= '<label class="iride-fselect' . ( $any ? ' on' : '' ) . '"><span class="iride-fgroup-title">' . esc_html( $label ) . '</span><select aria-label="' . esc_attr( $label ) . '"><option value="">' . esc_html__( 'Tutti', 'iride' ) . '</option>' . $opts . '</select></label>';
	}
	return $html . '</div>';
}

/** Attributi del contenitore griglia: abilitano il caricamento automatico in scroll */
function iride_grid_attr( $limit = 12, $cols = 4 ) {
	return ( iride_opt( 'iride_infinite' ) ? ' data-infinite="1"' : '' ) . ' data-limit="' . (int) $limit . '" data-cols="' . (int) $cols . '"';
}

/** Filtri per categoria sopra una griglia prodotti (homepage e blocco Elementor); $slugs = elenco facoltativo separato da virgole */
function iride_collection_filters( $slugs = '', $limit = 12, $cols = 4 ) {
	return iride_filters_ui( iride_filter_groups( $slugs ), 'buttons', 0, ' data-limit="' . (int) $limit . '" data-cols="' . (int) $cols . '"' );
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

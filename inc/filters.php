<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Filtri attivi letti dall'URL (solo lettura, tutto sanitizzato) */
function iride_active_filters() {
	static $f = null;
	if ( null !== $f ) return $f;
	$f = array( 'attrs' => array(), 'cats' => array(), 'min' => '', 'max' => '', 'sale' => 0, 'stock' => 0 ); // phpcs:disable WordPress.Security.NonceVerification
	if ( ! empty( $_GET['fa'] ) && is_array( $_GET['fa'] ) ) {
		foreach ( $_GET['fa'] as $tax => $slugs ) {
			$tax = sanitize_key( $tax );
			if ( 0 === strpos( $tax, 'pa_' ) && taxonomy_exists( $tax ) ) {
				$f['attrs'][ $tax ] = array_filter( array_map( 'sanitize_title', array_filter( (array) wp_unslash( $slugs ), 'is_scalar' ) ) );
			}
		}
	}
	foreach ( array( 'min' => 'fmin', 'max' => 'fmax' ) as $k => $p ) {
		if ( isset( $_GET[ $p ] ) && is_numeric( $_GET[ $p ] ) ) $f[ $k ] = (float) $_GET[ $p ];
	}
	if ( ! empty( $_GET['fcat'] ) && is_array( $_GET['fcat'] ) ) {
		$f['cats'] = array_values( array_filter( array_map( 'sanitize_title', array_filter( wp_unslash( $_GET['fcat'] ), 'is_scalar' ) ) ) );
	}
	$f['sale']  = empty( $_GET['fsale'] ) ? 0 : 1;
	$f['stock'] = empty( $_GET['fstock'] ) ? 0 : 1;
	return $f;
}

add_action( 'woocommerce_product_query', function ( $q ) {
	$f   = iride_active_filters();
	$tax = (array) $q->get( 'tax_query' );
	foreach ( $f['attrs'] as $t => $slugs ) {
		if ( $slugs ) $tax[] = array( 'taxonomy' => $t, 'field' => 'slug', 'terms' => $slugs, 'operator' => 'IN' );
	}
	// Una condizione per ogni categoria scelta: i filtri si combinano (E)
	foreach ( $f['cats'] as $slug ) {
		$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( $slug ), 'operator' => 'IN', 'include_children' => true );
	}
	$q->set( 'tax_query', $tax );
	$meta = (array) $q->get( 'meta_query' );
	if ( '' !== $f['min'] ) $meta[] = array( 'key' => '_price', 'value' => $f['min'], 'compare' => '>=', 'type' => 'NUMERIC' );
	if ( '' !== $f['max'] ) $meta[] = array( 'key' => '_price', 'value' => $f['max'], 'compare' => '<=', 'type' => 'NUMERIC' );
	if ( $f['stock'] ) $meta[] = array( 'key' => '_stock_status', 'value' => 'instock' );
	$q->set( 'meta_query', $meta );
	if ( $f['sale'] ) {
		$ids = wc_get_product_ids_on_sale();
		$q->set( 'post__in', $ids ? $ids : array( 0 ) );
	}
} );

function iride_price_range() {
	$r = get_transient( 'iride_price_range' );
	if ( false === $r ) {
		global $wpdb;
		$row = $wpdb->get_row( "SELECT MIN(CAST(meta_value AS DECIMAL(10,2))) mn, MAX(CAST(meta_value AS DECIMAL(10,2))) mx FROM {$wpdb->postmeta} WHERE meta_key='_price' AND meta_value<>''" );
		$r   = array( floor( (float) ( $row->mn ?? 0 ) ), ceil( (float) ( $row->mx ?? 0 ) ) );
		set_transient( 'iride_price_range', $r, HOUR_IN_SECONDS );
	}
	return $r;
}

add_action( 'woocommerce_before_shop_loop', function () {
	if ( ! iride_opt( 'iride_filters_on' ) ) return;
	$f      = iride_active_filters();
	$action = ( is_product_category() || is_product_tag() ) ? get_term_link( get_queried_object() ) : iride_shop_url();
	$count  = count( array_filter( $f['attrs'] ) ) + ( '' !== $f['min'] ) + ( '' !== $f['max'] ) + $f['sale'] + $f['stock'];

	if ( iride_opt( 'iride_f_cats' ) ) {
		$cur    = is_product_category() ? get_queried_object() : null;
		$groups = iride_filter_groups();
		if ( $cur ) {
			$kids = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $cur->term_id ) );
			if ( $kids && ! is_wp_error( $kids ) ) $groups[] = array( $cur->name, $kids );
		}
		echo iride_filters_ui( $groups, 'links', $cur ? (int) $cur->term_id : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	$attrs = array_filter( (array) iride_opt( 'iride_f_attrs' ), 'taxonomy_exists' );
	$price = iride_opt( 'iride_f_price' );
	$sale  = iride_opt( 'iride_f_sale' );
	$stock = iride_opt( 'iride_f_stock' );
	if ( ! $attrs && ! $price && ! $sale && ! $stock ) return;

	echo '<details class="iride-filters"' . ( $count ? ' open' : '' ) . '><summary class="btn-line">' . esc_html__( 'Filtri', 'iride' ) . ( $count ? ' (' . (int) $count . ')' : '' ) . '</summary>';
	echo '<form method="get" action="' . esc_url( $action ) . '">';
	if ( isset( $_GET['orderby'] ) ) echo '<input type="hidden" name="orderby" value="' . esc_attr( sanitize_key( wp_unslash( $_GET['orderby'] ) ) ) . '">'; // phpcs:ignore WordPress.Security.NonceVerification
	foreach ( $f['cats'] as $c ) echo '<input type="hidden" name="fcat[]" value="' . esc_attr( $c ) . '">';

	foreach ( $attrs as $tax ) {
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) );
		if ( ! $terms || is_wp_error( $terms ) ) continue;
		$sel = $f['attrs'][ $tax ] ?? array();
		echo '<fieldset><legend>' . esc_html( wc_attribute_label( $tax ) ) . '</legend>';
		foreach ( $terms as $t ) {
			echo '<label><input type="checkbox" name="fa[' . esc_attr( $tax ) . '][]" value="' . esc_attr( $t->slug ) . '"' . checked( in_array( $t->slug, $sel, true ), true, false ) . '> ' . esc_html( $t->name ) . '</label>';
		}
		echo '</fieldset>';
	}
	if ( $price ) {
		list( $mn, $mx ) = iride_price_range();
		echo '<fieldset><legend>' . esc_html__( 'Prezzo', 'iride' ) . '</legend><div class="iride-price">';
		echo '<input type="number" name="fmin" min="0" step="1" placeholder="' . esc_attr( $mn ) . '" value="' . esc_attr( $f['min'] ) . '" aria-label="' . esc_attr__( 'Prezzo minimo', 'iride' ) . '"><span>–</span>';
		echo '<input type="number" name="fmax" min="0" step="1" placeholder="' . esc_attr( $mx ) . '" value="' . esc_attr( $f['max'] ) . '" aria-label="' . esc_attr__( 'Prezzo massimo', 'iride' ) . '">';
		echo '</div></fieldset>';
	}
	if ( $sale || $stock ) {
		echo '<fieldset><legend>' . esc_html__( 'Disponibilità', 'iride' ) . '</legend>';
		if ( $sale ) echo '<label><input type="checkbox" name="fsale" value="1"' . checked( $f['sale'], 1, false ) . '> ' . esc_html__( 'In offerta', 'iride' ) . '</label>';
		if ( $stock ) echo '<label><input type="checkbox" name="fstock" value="1"' . checked( $f['stock'], 1, false ) . '> ' . esc_html__( 'Disponibili', 'iride' ) . '</label>';
		echo '</fieldset>';
	}
	echo '<div class="iride-filters-actions"><button class="btn" type="submit">' . esc_html__( 'Applica', 'iride' ) . '</button>';
	if ( $count ) echo '<a class="btn-line" href="' . esc_url( $action ) . '">' . esc_html__( 'Azzera', 'iride' ) . '</a>';
	echo '</div></form></details>';
}, 5 );

// Caricamento automatico dei prodotti su shop e categorie
add_action( 'wp_enqueue_scripts', function () {
	if ( ! iride_opt( 'iride_infinite' ) || ! ( is_shop() || is_product_taxonomy() ) ) return;
	global $wp_query;
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	if ( (int) $wp_query->max_num_pages <= $paged ) return;
	wp_add_inline_script( 'iride', 'window.irideShopInfinite=' . wp_json_encode( array( 'next' => get_pagenum_link( $paged + 1, false ) ) ) . ';', 'before' );
} );

// Griglia prodotti filtrata per categoria (homepage e blocco Elementor)
add_action( 'wp_ajax_iride_products', 'iride_ajax_products' );
add_action( 'wp_ajax_nopriv_iride_products', 'iride_ajax_products' );
function iride_ajax_products() {
	$cat   = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_GET['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$cats  = array_values( array_filter( array_map( 'sanitize_title', explode( ',', $cat ) ) ) );
	$limit = isset( $_GET['limit'] ) ? min( 48, max( 1, absint( $_GET['limit'] ) ) ) : 12; // phpcs:ignore WordPress.Security.NonceVerification
	$cols  = isset( $_GET['cols'] ) ? min( 6, max( 1, absint( $_GET['cols'] ) ) ) : 4; // phpcs:ignore WordPress.Security.NonceVerification
	$_GET['product-page'] = isset( $_GET['page'] ) ? max( 1, absint( $_GET['page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$sc    = sprintf( '[products limit="%d" columns="%d" orderby="date" paginate="true"]', $limit, $cols );
	add_filter( 'woocommerce_shortcode_products_query', function ( $args ) use ( $cats ) {
		foreach ( $cats as $slug ) {
			$args['tax_query'][] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( $slug ), 'operator' => 'IN', 'include_children' => true );
		}
		return $args;
	} );
	// Solo le schede: niente filtri, conteggio o ordinamento del negozio; carrello senza passare da admin-ajax
	remove_all_actions( 'woocommerce_before_shop_loop' );
	add_filter( 'woocommerce_product_add_to_cart_url', function ( $url, $p ) {
		return ( $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() ) ? add_query_arg( 'add-to-cart', $p->get_id(), iride_shop_url() ) : $url;
	}, 10, 2 );
	wp_send_json_success( array( 'html' => do_shortcode( $sc ) ) );
}

// Foto multiple negli elenchi prodotto
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
add_action( 'woocommerce_before_shop_loop_item_title', function () {
	global $product;
	$mode = iride_opt( 'iride_loop_images' );
	$main = woocommerce_get_product_thumbnail();
	$ids  = ( 'none' !== $mode && $product ) ? array_slice( $product->get_gallery_image_ids(), 0, max( 1, (int) iride_opt( 'iride_loop_max' ) - 1 ) ) : array();
	if ( ! $ids ) { echo $main; return; } // phpcs:ignore WordPress.Security.EscapeOutput
	$extra = '';
	foreach ( 'hover' === $mode ? array_slice( $ids, 0, 1 ) : $ids as $id ) {
		$extra .= wp_get_attachment_image( $id, 'woocommerce_thumbnail', false, array( 'loading' => 'lazy', 'class' => 'iride-alt' ) );
	}
	if ( 'slider' === $mode ) {
		echo '<div class="iride-slider">' . $main . $extra . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo '<div class="iride-hover">' . $main . $extra . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 10 );

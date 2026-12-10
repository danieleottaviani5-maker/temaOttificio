<?php
/**
 * Importatore prodotti demo: Aspetto > Demo Iride
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_theme_page( __( 'Demo Iride', 'iride' ), __( 'Demo Iride', 'iride' ), 'manage_options', 'iride-demo', 'iride_demo_page' );
} );

function iride_demo_products() {
	return array(
		array( 'Nora', 'nora', 'donna', 149, 'Avana miele', 'Cat-eye in acetato avana dalle linee decise, per un viso che si fa notare.' ),
		array( 'Tevere', 'tevere', 'unisex', 129, 'Nero lucido', 'Montatura tonda essenziale in acetato nero, leggera e senza tempo.' ),
		array( 'Aurelio', 'aurelio', 'uomo', 139, 'Blu notte', 'Squadrata in blu notte, struttura robusta e cerniere flex.' ),
		array( 'Vela', 'vela', 'unisex', 169, 'Oro chiaro', 'Pilota in metallo dorato con naselli regolabili.' ),
		array( 'Giulia', 'giulia', 'donna', 129, 'Rosa cipria', 'Tonda in acetato rosa cipria, delicata e luminosa.' ),
		array( 'Marco', 'marco', 'uomo', 149, 'Avana scuro', 'Squadrata in avana scuro, il classico da ufficio rivisto.' ),
		array( 'Livia', 'livia', 'donna', 159, 'Verde bottiglia', 'Cat-eye in verde bottiglia, per chi ama il colore.' ),
		array( 'Sole', 'sole', 'uomo', 169, 'Argento', 'Pilota in metallo argento, sottile e leggerissima.' ),
	);
}

function iride_demo_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$msg = '';
	if ( isset( $_POST['iride_action'] ) && check_admin_referer( 'iride_demo' ) ) {
		if ( 'home' === $_POST['iride_action'] ) {
			$msg = iride_create_demo_home() ? __( 'Homepage ripristinata: apri la pagina con Elementor per modificarla.', 'iride' ) : __( 'Impossibile creare la Home.', 'iride' );
		} elseif ( 'remove_home' === $_POST['iride_action'] ) {
			$msg = sprintf( __( 'Rimosse %d pagine Home di esempio.', 'iride' ), iride_remove_demo_home() );
		} elseif ( ! class_exists( 'WooCommerce' ) ) {
			$msg = __( 'Attiva WooCommerce prima di importare i prodotti demo.', 'iride' );
		} elseif ( 'import' === $_POST['iride_action'] ) {
			$msg = sprintf( __( 'Importati %d prodotti demo.', 'iride' ), iride_demo_import() );
		} elseif ( 'remove' === $_POST['iride_action'] ) {
			$msg = sprintf( __( 'Rimossi %d prodotti demo.', 'iride' ), iride_demo_remove() );
		}
	} ?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Demo Iride', 'iride' ); ?></h1>
		<?php if ( $msg ) echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>'; ?>
		<p><?php esc_html_e( 'Crea 8 montature di esempio con immagini, prezzi e categorie Donna, Uomo e Unisex. Puoi rimuoverle in qualsiasi momento: i tuoi prodotti reali non vengono toccati.', 'iride' ); ?></p>
		<form method="post" style="display:flex;gap:8px">
			<?php wp_nonce_field( 'iride_demo' ); ?>
			<button class="button button-primary" name="iride_action" value="import"><?php esc_html_e( 'Importa prodotti demo', 'iride' ); ?></button>
			<button class="button" name="iride_action" value="remove"><?php esc_html_e( 'Rimuovi prodotti demo', 'iride' ); ?></button>
		</form>
		<h2><?php esc_html_e( 'Pagina Home', 'iride' ); ?></h2>
		<p><?php esc_html_e( 'Riporta la homepage al design originale (hero e montature) come blocchi Elementor modificabili. Se non hai una homepage statica, la crea. Attenzione: sostituisce il contenuto Elementor attuale della homepage.', 'iride' ); ?></p>
		<form method="post" style="display:flex;gap:8px">
			<?php wp_nonce_field( 'iride_demo' ); ?>
			<button class="button button-primary" name="iride_action" value="home"><?php esc_html_e( 'Ripristina Home originale', 'iride' ); ?></button>
			<button class="button" name="iride_action" value="remove_home"><?php esc_html_e( 'Rimuovi Home di esempio', 'iride' ); ?></button>
		</form>
	</div>
<?php }

function iride_demo_import() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$count = 0;
	$cats  = array();
	foreach ( array( 'donna' => 'Donna', 'uomo' => 'Uomo', 'unisex' => 'Unisex' ) as $slug => $name ) {
		$t = term_exists( $slug, 'product_cat' );
		if ( ! $t ) $t = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
		if ( ! is_wp_error( $t ) ) $cats[ $slug ] = (int) $t['term_id'];
	}
	foreach ( iride_demo_products() as $p ) {
		list( $name, $slug, $cat, $price, $color, $desc ) = $p;
		if ( get_page_by_path( 'iride-' . $slug, OBJECT, 'product' ) ) continue;
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_slug( 'iride-' . $slug );
		$product->set_regular_price( (string) $price );
		$product->set_short_description( $desc );
		$product->set_description( $desc . ' Colore: ' . $color . '. Lenti graduate antiriflesso incluse nel prezzo.' );
		$product->set_category_ids( isset( $cats[ $cat ] ) ? array( $cats[ $cat ] ) : array() );
		$attr = new WC_Product_Attribute();
		$attr->set_name( 'Colore' );
		$attr->set_options( array( $color ) );
		$attr->set_visible( true );
		$product->set_attributes( array( $attr ) );
		$id = $product->save();
		$file = get_template_directory() . '/assets/demo/' . $slug . '.png';
		if ( file_exists( $file ) ) {
			$up = wp_upload_bits( 'iride-' . $slug . '.png', null, file_get_contents( $file ) );
			if ( empty( $up['error'] ) ) {
				$att = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $name, 'post_status' => 'inherit' ), $up['file'], $id );
				wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
				update_post_meta( $att, '_iride_demo', 1 );
				$product->set_image_id( $att );
				$product->save();
			}
		}
		update_post_meta( $id, '_iride_demo', 1 );
		$count++;
	}
	return $count;
}

function iride_demo_remove() {
	$count = 0;
	$ids = get_posts( array( 'post_type' => array( 'product', 'attachment' ), 'post_status' => 'any', 'meta_key' => '_iride_demo', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		if ( 'attachment' === get_post_type( $id ) ) { wp_delete_attachment( $id, true ); continue; }
		wp_delete_post( $id, true );
		$count++;
	}
	return $count;
}

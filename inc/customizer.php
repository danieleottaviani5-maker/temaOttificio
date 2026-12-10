<?php
if ( ! defined( 'ABSPATH' ) ) exit;
add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'iride_opts', array( 'title' => __( 'Opzioni Iride', 'iride' ), 'priority' => 30 ) );
	$fields = array(
		'iride_hero_title'  => array( __( 'Titolo hero', 'iride' ), 'Vedi meglio. Fatti vedere di più.', 'text' ),
		'iride_hero_text'   => array( __( 'Testo hero', 'iride' ), 'Montature in acetato fatte a mano, con lenti graduate incluse e spedizione in 7 giorni.', 'textarea' ),
		'iride_hero_button' => array( __( 'Pulsante hero', 'iride' ), 'Scopri le montature', 'text' ),
		'iride_footer_text' => array( __( 'Testo footer', 'iride' ), '© Iride Occhiali. Prova a casa gratuita, reso entro 30 giorni.', 'textarea' ),
		'iride_perks'       => array( __( 'Vantaggi in scheda prodotto (uno per riga)', 'iride' ), "Lenti graduate antiriflesso incluse\nSpedizione gratuita in 7 giorni\nReso entro 30 giorni", 'textarea' ),
	);
	foreach ( $fields as $id => $f ) {
		$c->add_setting( $id, array( 'default' => $f[1], 'sanitize_callback' => 'wp_kses_post' ) );
		$c->add_control( $id, array( 'label' => $f[0], 'section' => 'iride_opts', 'type' => $f[2] ) );
	}
	$c->add_setting( 'iride_accent', array( 'default' => '#2340E8', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$c->add_control( new WP_Customize_Color_Control( $c, 'iride_accent', array( 'label' => __( 'Colore accento', 'iride' ), 'section' => 'iride_opts' ) ) );
} );

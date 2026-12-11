<?php
if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

abstract class Iride_Widget_Base extends Widget_Base {
	public function get_categories() { return array( 'iride' ); }
}

class Iride_Widget_Hero extends Iride_Widget_Base {
	public function get_name() { return 'iride_hero'; }
	public function get_title() { return __( 'Iride Hero ottotipo', 'iride' ); }
	public function get_icon() { return 'eicon-banner'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Contenuto', 'iride' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Titolo', 'iride' ), 'type' => Controls_Manager::TEXT, 'placeholder' => iride_opt( 'iride_hero_title' ), 'label_block' => true ) );
		$this->add_control( 'text', array( 'label' => __( 'Testo', 'iride' ), 'type' => Controls_Manager::TEXTAREA, 'placeholder' => iride_opt( 'iride_hero_text' ) ) );
		$this->add_control( 'button', array( 'label' => __( 'Pulsante', 'iride' ), 'type' => Controls_Manager::TEXT, 'placeholder' => iride_opt( 'iride_hero_button' ) ) );
		$this->add_control( 'link', array( 'label' => __( 'Link pulsante', 'iride' ), 'type' => Controls_Manager::URL, 'placeholder' => iride_shop_url() ) );
		$this->add_control( 'image', array( 'label' => __( 'Foto sotto gli occhiali', 'iride' ), 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo iride_hero_html( array( 'title' => $s['title'], 'text' => $s['text'], 'button' => $s['button'], 'url' => $s['link']['url'] ?? '', 'image' => $s['image']['url'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class Iride_Widget_Products extends Iride_Widget_Base {
	public function get_name() { return 'iride_products'; }
	public function get_title() { return __( 'Iride Prodotti', 'iride' ); }
	public function get_icon() { return 'eicon-products'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Prodotti', 'iride' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Titolo sezione', 'iride' ), 'type' => Controls_Manager::TEXT, 'default' => 'Le montature', 'label_block' => true ) );
		$this->add_control( 'show_link', array( 'label' => __( 'Mostra "Vedi tutto lo shop"', 'iride' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'filters', array( 'label' => __( 'Filtri per collezione', 'iride' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'collections', array( 'label' => __( 'Collezioni da mostrare (slug separati da virgola, vuoto = tutte)', 'iride' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'filters' => 'yes' ) ) );
		$this->add_control( 'limit', array( 'label' => __( 'Numero prodotti per caricamento (vuoto = come in Impostazioni Iride)', 'iride' ), 'type' => Controls_Manager::NUMBER, 'default' => '', 'placeholder' => (string) iride_opt( 'iride_per_page' ), 'min' => 1, 'max' => 48 ) );
		$this->add_control( 'columns', array( 'label' => __( 'Colonne', 'iride' ), 'type' => Controls_Manager::NUMBER, 'default' => 4, 'min' => 1, 'max' => 6 ) );
		$this->add_control( 'category', array( 'label' => __( 'Categoria (slug, facoltativo)', 'iride' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control( 'orderby', array( 'label' => __( 'Ordine', 'iride' ), 'type' => Controls_Manager::SELECT, 'default' => 'date', 'options' => array( 'date' => __( 'Più recenti', 'iride' ), 'popularity' => __( 'Più venduti', 'iride' ), 'price' => __( 'Prezzo', 'iride' ), 'rand' => __( 'Casuale', 'iride' ) ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s  = $this->get_settings_for_display();
		$s['limit'] = (int) $s['limit'] ?: (int) iride_opt( 'iride_per_page' );
		$sc = sprintf( '[products limit="%d" columns="%d" orderby="%s"%s]', (int) $s['limit'], (int) $s['columns'], esc_attr( $s['orderby'] ), $s['category'] ? ' category="' . esc_attr( sanitize_title( $s['category'] ) ) . '"' : '' );
		echo '<div class="wrap section"><div class="section-head">';
		if ( $s['heading'] ) echo '<h2>' . esc_html( $s['heading'] ) . '</h2>';
		if ( 'yes' === $s['show_link'] ) echo '<a class="btn-line" href="' . esc_url( iride_shop_url() ) . '">' . esc_html__( 'Vedi tutto lo shop', 'iride' ) . '</a>';
		echo '</div>' . ( 'yes' === ( $s['filters'] ?? '' ) ? iride_collection_filters( $s['collections'] ?? '', (int) $s['limit'], (int) $s['columns'] ) : '' ) . '<div class="iride-grid"' . iride_grid_attr( (int) $s['limit'], (int) $s['columns'] ) . '>' . do_shortcode( $sc ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class Iride_Widget_Menu extends Iride_Widget_Base {
	public function get_name() { return 'iride_menu'; }
	public function get_title() { return __( 'Iride Menu', 'iride' ); }
	public function get_icon() { return 'eicon-nav-menu'; }

	protected function register_controls() {
		$menus = array( '' => __( 'Menu principale del tema', 'iride' ) );
		foreach ( wp_get_nav_menus() as $m ) $menus[ $m->term_id ] = $m->name;
		$this->start_controls_section( 'content', array( 'label' => __( 'Menu', 'iride' ) ) );
		$this->add_control( 'menu', array( 'label' => __( 'Menu', 'iride' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => $menus ) );
		$this->add_control( 'toggle', array( 'label' => __( 'Pulsante menu su mobile', 'iride' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$args = array( 'container' => false, 'fallback_cb' => false, 'depth' => 1 );
		if ( $s['menu'] ) $args['menu'] = (int) $s['menu']; else $args['theme_location'] = 'primary';
		echo '<nav class="main-nav" aria-label="' . esc_attr__( 'Menu principale', 'iride' ) . '">';
		wp_nav_menu( $args );
		echo '</nav>';
		if ( 'yes' === $s['toggle'] ) echo '<button class="menu-toggle" aria-expanded="false" aria-label="' . esc_attr__( 'Apri menu', 'iride' ) . '"><span></span><span></span><span></span></button>';
	}
}

class Iride_Widget_Logo extends Iride_Widget_Base {
	public function get_name() { return 'iride_logo'; }
	public function get_title() { return __( 'Iride Logo', 'iride' ); }
	public function get_icon() { return 'eicon-site-logo'; }

	protected function register_controls() {}

	protected function render() {
		echo iride_logo_html(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

class Iride_Widget_Cart extends Iride_Widget_Base {
	public function get_name() { return 'iride_cart'; }
	public function get_title() { return __( 'Iride Carrello', 'iride' ); }
	public function get_icon() { return 'eicon-cart'; }

	protected function register_controls() {}

	protected function render() {
		echo do_shortcode( '[iride_cart_button]' );
	}
}

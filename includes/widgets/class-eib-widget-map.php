<?php
/**
 * Widget „Einsatzkarte OÖ“.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bis 0.x ein Kartenbild des Altsystems. Seit 1.0 die Zahl der laufenden Einsätze mit Link zur Live-Karte auf
 * feuerwehr.autos (das Kartenbild gibt es nicht mehr); eingerichtete Widgets bleiben so erhalten.
 */
class eib_widget_map extends WP_Widget {
 // phpcs:ignore PEAR.NamingConventions.ValidClassName

	/** Widget anlegen. */
	public function __construct() {
		parent::__construct( 'eib_widget_map', 'Einsatzkarte OÖ', array( 'description' => 'Laufende Einsätze in Oberösterreich mit Link zur Live-Karte auf feuerwehr.autos.' ) );
	}

	/**
	 * Ausgabe.
	 *
	 * @param array $args     Rahmen des Themes.
	 * @param array $instance Einstellungen.
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args( $instance, array( 'title' => 'Laufende Einsätze in OÖ' ) );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		$title = apply_filters( 'widget_title', $instance['title'] );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		}
		$data  = EIB_Api::get( 'laufend', array(), 120 );
		$count = count( $data['daten'] ?? array() );
		$text  = null === $data ? 'Live-Karte der Einsätze' : ( 0 === $count ? 'Derzeit keine laufenden Einsätze' : ( 1 === $count ? 'Ein laufender Einsatz' : $count . ' laufende Einsätze' ) );
		echo '<p><a href="' . esc_url( EIB_SITE_BASE . 'karte' ) . '" target="_blank" rel="noopener"><strong>' . esc_html( $text ) . '</strong> – zur Karte auf feuerwehr.autos</a></p>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
	}

	/**
	 * Einstellungen im Backend.
	 *
	 * @param array $instance Einstellungen.
	 */
	public function form( $instance ) {
		$instance = wp_parse_args( $instance, array( 'title' => 'Laufende Einsätze in OÖ' ) );
		eib_widget_text_field( $this, 'title', 'Titel:', $instance['title'] );
		echo '<p class="description">Das Kartenbild gibt es seit Version 1.0 nicht mehr; das Widget verlinkt die Live-Karte.</p>';
	}

	/**
	 * Einstellungen speichern.
	 *
	 * @param array $new_instance Neue Werte.
	 * @param array $old_instance Alte Werte.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array( 'title' => sanitize_text_field( $new_instance['title'] ?? '' ) );
	}
}

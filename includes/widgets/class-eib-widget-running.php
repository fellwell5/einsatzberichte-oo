<?php
/**
 * Widget „Laufende Einsätze in OÖ“.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Laufende Einsätze in ganz Oberösterreich, optional mit Link zu feuerwehr.autos.
 */
class eib_widget_lfd extends WP_Widget { // phpcs:ignore PEAR.NamingConventions.ValidClassName,Generic.Classes.OpeningBraceSameLine

	/** Optionen mit Vorgaben. */
	const DEFAULTS = array(
		'title'                  => 'Laufende Einsätze',
		'anzahl'                 => 5,
		'zeigeDatum'             => 'on',
		'zeigeAnzahlFeuerwehren' => 'on',
		'linkEinsatzinfo'        => 'on',
		'zeigeMitFarben'         => 'on',
		'nurBezirk'              => '',
	);

	/** Widget anlegen. */
	public function __construct() {
		parent::__construct( 'eib_widget_lfd', __( 'Einsatzberichte Laufende Einsätze in OÖ', 'einsatzberichte-oo' ), array( 'description' => __( 'Laufende Einsätze in Oberösterreich von feuerwehr.autos.', 'einsatzberichte-oo' ) ) );
	}

	/**
	 * Ausgabe.
	 *
	 * @param array $args     Rahmen des Themes.
	 * @param array $instance Einstellungen.
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args( $instance, self::DEFAULTS );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		$title = apply_filters( 'widget_title', $instance['title'] );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		}

		$html = EIB_Render::running(
			array(
				'titel'            => '',
				'anzahl'           => $instance['anzahl'],
				'zeigeDatum'       => (bool) $instance['zeigeDatum'],
				'zeigeFeuerwehren' => (bool) $instance['zeigeAnzahlFeuerwehren'],
				'verlinken'        => (bool) $instance['linkEinsatzinfo'],
				'zeigeFarben'      => (bool) $instance['zeigeMitFarben'],
				'nurBezirk'        => (bool) $instance['nurBezirk'],
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in EIB_Render bzw. EIB_Map escaped
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
	}

	/**
	 * Einstellungen im Backend.
	 *
	 * @param array $instance Einstellungen.
	 */
	public function form( $instance ) {
		$instance = wp_parse_args( $instance, self::DEFAULTS );
		eib_widget_text_field( $this, 'title', __( 'Titel:', 'einsatzberichte-oo' ), $instance['title'] );
		eib_widget_number_field( $this, 'anzahl', __( 'Anzahl der Einsätze:', 'einsatzberichte-oo' ), $instance['anzahl'] );
		eib_widget_checkbox( $this, 'zeigeDatum', __( 'Datum und Uhrzeit zeigen', 'einsatzberichte-oo' ), $instance['zeigeDatum'] );
		eib_widget_checkbox( $this, 'zeigeAnzahlFeuerwehren', __( 'Anzahl der Feuerwehren zeigen', 'einsatzberichte-oo' ), $instance['zeigeAnzahlFeuerwehren'] );
		eib_widget_checkbox( $this, 'linkEinsatzinfo', __( 'Einsatz auf feuerwehr.autos verlinken', 'einsatzberichte-oo' ), $instance['linkEinsatzinfo'] );
		eib_widget_checkbox( $this, 'zeigeMitFarben', __( 'Einsatzart als Farbe zeigen', 'einsatzberichte-oo' ), $instance['zeigeMitFarben'] );
		eib_widget_checkbox( $this, 'nurBezirk', __( 'Nur Einsätze im Bezirk der eigenen Feuerwehr', 'einsatzberichte-oo' ), $instance['nurBezirk'] );
	}

	/**
	 * Einstellungen speichern.
	 *
	 * @param array $new_instance Neue Werte.
	 * @param array $old_instance Alte Werte.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$instance = array(
			'title'  => sanitize_text_field( $new_instance['title'] ?? '' ),
			'anzahl' => max( 1, min( 50, absint( $new_instance['anzahl'] ?? 5 ) ) ),
		);
		foreach ( array( 'zeigeDatum', 'zeigeAnzahlFeuerwehren', 'linkEinsatzinfo', 'zeigeMitFarben', 'nurBezirk' ) as $field ) {
			$instance[ $field ] = empty( $new_instance[ $field ] ) ? '' : 'on';
		}
		return $instance;
	}
}

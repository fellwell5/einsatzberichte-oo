<?php
/**
 * Widget „Letzte Einsätze“ der eigenen Feuerwehr.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Letzte Einsätze mit Link zum verknüpften Bericht. Klassenname wie in 0.x, damit eingerichtete Widgets bleiben.
 */
class eib_widget_last extends WP_Widget { // phpcs:ignore PEAR.NamingConventions.ValidClassName,Generic.Classes.OpeningBraceSameLine

	/** Optionen mit Vorgaben. */
	const DEFAULTS = array(
		'title'            => 'Letzte Einsätze',
		'anzahl'           => 3,
		'zeigeDatum'       => 'on',
		'zeigeOhneBericht' => 'on',
		'zeigeIcon'        => 'on',
		'zeigeMitFarben'   => 'on',
	);

	/** Widget anlegen. */
	public function __construct() {
		parent::__construct( 'eib_widget_last', __( 'Einsatzberichte OÖ', 'einsatzberichte-oo' ), array( 'description' => __( 'Letzte Einsätze der gewählten Feuerwehr mit verknüpften Berichten.', 'einsatzberichte-oo' ) ) );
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

		$html = EIB_Render::last(
			array(
				'titel'              => '',
				'anzahl'             => $instance['anzahl'],
				'zeigeDatum'         => (bool) $instance['zeigeDatum'],
				'zeigeOhneBericht'   => (bool) $instance['zeigeOhneBericht'],
				'zeigeBerichtSymbol' => (bool) $instance['zeigeIcon'],
				'zeigeFarben'        => (bool) $instance['zeigeMitFarben'],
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
		eib_widget_checkbox( $this, 'zeigeOhneBericht', __( 'Einsätze ohne Bericht zeigen', 'einsatzberichte-oo' ), $instance['zeigeOhneBericht'] );
		eib_widget_checkbox( $this, 'zeigeIcon', __( 'Symbol zeigen, wenn ein Bericht vorhanden ist', 'einsatzberichte-oo' ), $instance['zeigeIcon'] );
		eib_widget_checkbox( $this, 'zeigeMitFarben', __( 'Einsatzart als Farbe zeigen', 'einsatzberichte-oo' ), $instance['zeigeMitFarben'] );
	}

	/**
	 * Einstellungen speichern.
	 *
	 * @param array $new_instance Neue Werte.
	 * @param array $old_instance Alte Werte.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title'            => sanitize_text_field( $new_instance['title'] ?? '' ),
			'anzahl'           => max( 1, min( 50, absint( $new_instance['anzahl'] ?? 3 ) ) ),
			'zeigeDatum'       => empty( $new_instance['zeigeDatum'] ) ? '' : 'on',
			'zeigeOhneBericht' => empty( $new_instance['zeigeOhneBericht'] ) ? '' : 'on',
			'zeigeIcon'        => empty( $new_instance['zeigeIcon'] ) ? '' : 'on',
			'zeigeMitFarben'   => empty( $new_instance['zeigeMitFarben'] ) ? '' : 'on',
		);
	}
}

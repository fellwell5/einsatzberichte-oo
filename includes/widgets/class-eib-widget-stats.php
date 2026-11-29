<?php
/**
 * Widget „Statistiken“ der eigenen Feuerwehr.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Einsätze im laufenden Jahr nach Einsatzart.
 */
class eib_widget_stats extends WP_Widget { // phpcs:ignore PEAR.NamingConventions.ValidClassName,Generic.Classes.OpeningBraceSameLine

	/** Optionen mit Vorgaben. */
	const DEFAULTS = array(
		'title'       => 'Einsatzstatistik {year}',
		'zeigeMonate' => '',
	);

	/** Widget anlegen. */
	public function __construct() {
		parent::__construct( 'eib_widget_stats', __( 'Einsatzberichte Statistiken', 'einsatzberichte-oo' ), array( 'description' => __( 'Einsätze der gewählten Feuerwehr im laufenden Jahr nach Einsatzart.', 'einsatzberichte-oo' ) ) );
	}

	/**
	 * Ausgabe.
	 *
	 * @param array $args     Rahmen des Themes.
	 * @param array $instance Einstellungen.
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args( $instance, self::DEFAULTS );
		$year     = (int) wp_date( 'Y' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		$title = apply_filters( 'widget_title', str_replace( '{year}', (string) $year, $instance['title'] ) );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		}

		$html = EIB_Render::stats(
			array(
				'titel'       => '',
				'jahr'        => $year,
				'zeigeMonate' => (bool) $instance['zeigeMonate'],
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
		eib_widget_text_field( $this, 'title', __( 'Titel ({year} wird durch das aktuelle Jahr ersetzt):', 'einsatzberichte-oo' ), $instance['title'] );
		eib_widget_checkbox( $this, 'zeigeMonate', __( 'Einsätze je Monat zeigen', 'einsatzberichte-oo' ), $instance['zeigeMonate'] );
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
			'title'       => sanitize_text_field( $new_instance['title'] ?? '' ),
			'zeigeMonate' => empty( $new_instance['zeigeMonate'] ) ? '' : 'on',
		);
	}
}

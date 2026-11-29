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
class eib_widget_stats extends WP_Widget {
 // phpcs:ignore PEAR.NamingConventions.ValidClassName

	/** Widget anlegen. */
	public function __construct() {
		parent::__construct( 'eib_widget_stats', 'Einsatzberichte Statistiken', array( 'description' => 'Einsätze der gewählten Feuerwehr im laufenden Jahr nach Einsatzart.' ) );
	}

	/**
	 * Ausgabe.
	 *
	 * @param array $args     Rahmen des Themes.
	 * @param array $instance Einstellungen.
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args( $instance, array( 'title' => 'Einsatzstatistik {year}' ) );
		$year     = (int) wp_date( 'Y' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		$title = apply_filters( 'widget_title', str_replace( '{year}', (string) $year, $instance['title'] ) );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
		}

		$unit = EIB_Incidents::unit();
		$data = '' === $unit ? null : EIB_Api::get( 'feuerwehren/' . $unit . '/statistik', array( 'jahr' => $year ), 600 );
		if ( '' === $unit ) {
			echo EIB_Incidents::missing_unit_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bereits escaped
		} elseif ( null === $data ) {
			echo '<p>Die Statistik konnte gerade nicht geladen werden.</p>';
		} elseif ( 0 === (int) $data['daten']['gesamt'] ) {
			echo '<p>Dieses Jahr gab es noch keine Einsätze.</p>';
		} else {
			$total = (int) $data['daten']['gesamt'];
			echo '<p><strong>' . esc_html( 1 === $total ? 'Ein Einsatz' : $total . ' Einsätze' ) . '</strong>, davon:</p><ul class="eib-list">';
			foreach ( EIB_Incidents::CATEGORIES as $key => $category ) {
				$count = (int) ( $data['daten']['kategorien'][ $key ] ?? 0 );
				if ( 0 === $count ) {
					continue;
				}
				echo '<li style="border-left: 3px solid ' . esc_attr( $category[0] ) . '; padding-left: 4px;"><strong>' . esc_html( (string) $count ) . '</strong> '
					. esc_html( 1 === $count ? $category[1] : $category[2] ) . '</li>';
			}
			echo '</ul>';
		}
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vom Theme
	}

	/**
	 * Einstellungen im Backend.
	 *
	 * @param array $instance Einstellungen.
	 */
	public function form( $instance ) {
		$instance = wp_parse_args( $instance, array( 'title' => 'Einsatzstatistik {year}' ) );
		eib_widget_text_field( $this, 'title', 'Titel ({year} wird durch das aktuelle Jahr ersetzt):', $instance['title'] );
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

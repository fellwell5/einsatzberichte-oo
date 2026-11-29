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
class eib_widget_lfd extends WP_Widget {
 // phpcs:ignore PEAR.NamingConventions.ValidClassName

	/** Optionen mit Vorgaben. */
	const DEFAULTS = array(
		'title'                  => 'Laufende Einsätze',
		'anzahl'                 => 5,
		'zeigeDatum'             => 'on',
		'zeigeAnzahlFeuerwehren' => 'on',
		'linkEinsatzinfo'        => 'on',
		'zeigeMitFarben'         => 'on',
	);

	/** Widget anlegen. */
	public function __construct() {
		parent::__construct( 'eib_widget_lfd', 'Einsatzberichte Laufende Einsätze in OÖ', array( 'description' => 'Laufende Einsätze in Oberösterreich von feuerwehr.autos.' ) );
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

		$data      = EIB_Api::get( 'laufend', array(), 120 );
		$incidents = array_slice( $data['daten'] ?? array(), 0, max( 1, (int) $instance['anzahl'] ) );
		if ( null === $data ) {
			echo '<p>Die Einsätze konnten gerade nicht geladen werden.</p>';
		} elseif ( array() === $incidents ) {
			echo '<p>Keine laufenden Einsätze in Oberösterreich.</p>';
		} else {
			echo '<ul class="eib-list">';
			foreach ( $incidents as $incident ) {
				$style = $instance['zeigeMitFarben'] ? ' style="border-left: 3px solid ' . esc_attr( EIB_Incidents::color( $incident['kategorie'] ?? null ) ) . '; padding-left: 4px;"' : '';
				$text  = '<strong>' . esc_html( EIB_Incidents::title( $incident ) ) . '</strong>';
				if ( ! empty( $incident['ort'] ) ) {
					$text .= '<br>' . esc_html( $incident['ort'] );
				}
				if ( $instance['zeigeDatum'] ) {
					$text .= '<br>' . esc_html( EIB_Incidents::date( $incident['beginn'] ?? null ) );
				}
				if ( $instance['zeigeAnzahlFeuerwehren'] ) {
					$count = count( $incident['feuerwehren'] ?? array() );
					$text .= '<br>' . esc_html( 1 === $count ? 'eine Feuerwehr' : $count . ' Feuerwehren' );
				}
				if ( $instance['linkEinsatzinfo'] && ! empty( $incident['url'] ) ) {
					$text = '<a href="' . esc_url( $incident['url'] ) . '" target="_blank" rel="noopener">' . $text . '</a>';
				}
				echo '<li' . $style . '>' . $text . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben escaped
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
		$instance = wp_parse_args( $instance, self::DEFAULTS );
		eib_widget_text_field( $this, 'title', 'Titel:', $instance['title'] );
		eib_widget_number_field( $this, 'anzahl', 'Anzahl der Einsätze:', $instance['anzahl'] );
		eib_widget_checkbox( $this, 'zeigeDatum', 'Datum und Uhrzeit zeigen', $instance['zeigeDatum'] );
		eib_widget_checkbox( $this, 'zeigeAnzahlFeuerwehren', 'Anzahl der Feuerwehren zeigen', $instance['zeigeAnzahlFeuerwehren'] );
		eib_widget_checkbox( $this, 'linkEinsatzinfo', 'Einsatz auf feuerwehr.autos verlinken', $instance['linkEinsatzinfo'] );
		eib_widget_checkbox( $this, 'zeigeMitFarben', 'Einsatzart als Farbe zeigen', $instance['zeigeMitFarben'] );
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
		foreach ( array( 'zeigeDatum', 'zeigeAnzahlFeuerwehren', 'linkEinsatzinfo', 'zeigeMitFarben' ) as $field ) {
			$instance[ $field ] = empty( $new_instance[ $field ] ) ? '' : 'on';
		}
		return $instance;
	}
}

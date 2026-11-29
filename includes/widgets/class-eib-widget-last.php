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
		parent::__construct( 'eib_widget_last', 'Einsatzberichte OÖ', array( 'description' => 'Letzte Einsätze der gewählten Feuerwehr mit verknüpften Berichten.' ) );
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

		$unit = EIB_Incidents::unit();
		if ( '' === $unit ) {
			echo EIB_Incidents::missing_unit_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bereits escaped
		} else {
			$data   = EIB_Api::get(
				'einsaetze',
				array(
					'feuerwehr' => $unit,
					'pro_seite' => 50,
				)
			);
			$linked = EIB_Incidents::linked_posts();
			$limit  = max( 1, (int) $instance['anzahl'] );
			$shown  = 0;
			$items  = '';
			foreach ( ( $data['daten'] ?? array() ) as $incident ) {
				$post_id = $linked[ $incident['nummer'] ] ?? null;
				if ( ! $post_id && ! $instance['zeigeOhneBericht'] ) {
					continue;
				}
				$style = $instance['zeigeMitFarben'] ? ' style="border-left: 3px solid ' . esc_attr( EIB_Incidents::color( $incident['kategorie'] ?? null ) ) . '; padding-left: 4px;"' : '';
				$text  = '<strong>' . esc_html( EIB_Incidents::title( $incident ) ) . '</strong>';
				if ( $post_id && $instance['zeigeIcon'] ) {
					$text .= ' <span class="dashicons dashicons-media-text" aria-hidden="true"></span>';
				}
				if ( 'laufend' === ( $incident['status'] ?? '' ) ) {
					$text .= '<br><span class="eib-running">Laufender Einsatz</span>';
				}
				if ( $instance['zeigeDatum'] ) {
					$text .= '<br>' . esc_html( EIB_Incidents::date( $incident['beginn'] ?? null ) );
				}
				$items .= '<li' . $style . ( $post_id ? '' : ' title="Kein Bericht vorhanden"' ) . '>'
					. ( $post_id ? '<a href="' . esc_url( get_permalink( $post_id ) ) . '">' . $text . '</a>' : $text ) . '</li>';
				if ( ++$shown >= $limit ) {
					break;
				}
			}
			if ( null === $data ) {
				echo '<p>Die Einsätze konnten gerade nicht geladen werden.</p>';
			} else {
				echo '' === $items ? '<p>Keine Einsätze gefunden.</p>' : '<ul class="eib-list">' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben escaped
			}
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
		eib_widget_checkbox( $this, 'zeigeOhneBericht', 'Einsätze ohne Bericht zeigen', $instance['zeigeOhneBericht'] );
		eib_widget_checkbox( $this, 'zeigeIcon', 'Symbol zeigen, wenn ein Bericht vorhanden ist', $instance['zeigeIcon'] );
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

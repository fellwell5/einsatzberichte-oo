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
 * Kartenbild von feuerwehr.autos mit der Zahl der laufenden Einsätze und Link zur Live-Karte. Klassenname wie in
 * 0.x, damit eingerichtete Widgets bleiben.
 */
class eib_widget_map extends WP_Widget { // phpcs:ignore PEAR.NamingConventions.ValidClassName,Generic.Classes.OpeningBraceSameLine

	/** Optionen mit Vorgaben. */
	const DEFAULTS = array(
		'title'     => 'Laufende Einsätze in OÖ',
		'bereich'   => 'ooe',
		'zeigeBild' => 'on',
	);

	/** Widget anlegen. */
	public function __construct() {
		parent::__construct(
			'eib_widget_map',
			__( 'Einsatzkarte OÖ', 'einsatzberichte-oo' ),
			array( 'description' => __( 'Kartenbild der Einsätze in Oberösterreich oder einem Bezirk mit Link zur Live-Karte auf feuerwehr.autos.', 'einsatzberichte-oo' ) )
		);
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
		if ( $instance['zeigeBild'] ) {
			$html = EIB_Map::render(
				array(
					'titel'       => '',
					'bereich'     => $instance['bereich'],
					'format'      => 'quadrat',
					'zeigeAnzahl' => true,
				)
			);
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in EIB_Render bzw. EIB_Map escaped
		} else {
			$map  = EIB_Map::normalize( array( 'bereich' => $instance['bereich'] ) );
			$data = EIB_Api::get( 'laufend', array(), 120 );
			$list = $data['daten'] ?? array();
			if ( '' !== $map['district'] ) {
				$list = array_filter(
					$list,
					static function ( $incident ) use ( $map ) {
						return ( $incident['bezirk']['kuerzel'] ?? '' ) === $map['district'];
					}
				);
			}
			$count = count( $list );
			if ( null === $data ) {
				$text = __( 'Live-Karte der Einsätze', 'einsatzberichte-oo' );
			} elseif ( 0 === $count ) {
				$text = __( 'Gerade keine laufenden Einsätze', 'einsatzberichte-oo' );
			} else {
				/* translators: %d: Anzahl der laufenden Einsätze. */
				$text = sprintf( _n( '%d laufender Einsatz', '%d laufende Einsätze', $count, 'einsatzberichte-oo' ), $count );
			}
			$inner = '<p class="eib-map__text"><a href="' . esc_url( EIB_Map::live_url( $map ) ) . '" target="_blank" rel="noopener"><strong>' . esc_html( $text ) . '</strong> '
				. esc_html__( 'zur Karte auf feuerwehr.autos', 'einsatzberichte-oo' ) . EIB_Render::icon( 'arrow' ) . '</a></p>';
			echo EIB_Render::wrap( 'map', $inner, array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben escaped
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
		eib_widget_text_field( $this, 'title', __( 'Titel:', 'einsatzberichte-oo' ), $instance['title'] );
		$options = array(
			'ooe'     => __( 'Ganz Oberösterreich', 'einsatzberichte-oo' ),
			'eigener' => __( 'Bezirk der eigenen Feuerwehr', 'einsatzberichte-oo' ),
		);
		foreach ( EIB_Incidents::district_names() as $code => $name ) {
			/* translators: %s: Bezirk. */
			$options[ (string) $code ] = sprintf( __( 'Bezirk %s', 'einsatzberichte-oo' ), $name );
		}
		eib_widget_select( $this, 'bereich', __( 'Gebiet:', 'einsatzberichte-oo' ), $instance['bereich'], $options );
		eib_widget_checkbox( $this, 'zeigeBild', __( 'Kartenbild zeigen', 'einsatzberichte-oo' ), $instance['zeigeBild'] );
	}

	/**
	 * Einstellungen speichern.
	 *
	 * @param array $new_instance Neue Werte.
	 * @param array $old_instance Alte Werte.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$area = (string) ( $new_instance['bereich'] ?? 'ooe' );
		return array(
			'title'     => sanitize_text_field( $new_instance['title'] ?? '' ),
			'bereich'   => in_array( $area, array( 'ooe', 'eigener' ), true ) || isset( EIB_Incidents::DISTRICTS[ $area ] ) ? $area : 'ooe',
			'zeigeBild' => empty( $new_instance['zeigeBild'] ) ? '' : 'on',
		);
	}
}

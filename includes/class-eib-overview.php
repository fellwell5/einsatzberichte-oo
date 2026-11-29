<?php
/**
 * Jahresübersicht (Block und Shortcode [eib_jahresuebersicht]).
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabelle aller Einsätze eines Jahres mit Link zum Bericht, optional Ringdiagramm nach Einsatzart. Das erste Jahr
 * kommt mit der Seite, weitere lädt das Skript über die REST-Route eib/v1/jahresuebersicht nach.
 */
class EIB_Overview {

	const FIRST_YEAR = 2016;

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/** REST-Route für ein Jahr. */
	public static function routes() {
		register_rest_route(
			'eib/v1',
			'/jahresuebersicht',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'jahr'     => array(
						'required'          => true,
						'validate_callback' => static function ( $value ) {
							return is_numeric( $value ) && (int) $value >= self::FIRST_YEAR && (int) $value <= (int) wp_date( 'Y' );
						},
					),
					'diagramm' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					return rest_ensure_response( self::year( (int) $request['jahr'], (bool) $request['diagramm'] ) );
				},
			)
		);
	}

	/**
	 * Jahresauswahl, Diagramm und Tabelle.
	 *
	 * @param array  $options Siehe block.json von „jahresuebersicht“ (diagramm, titel, farbschema).
	 * @param string $wrapper Attribute des äußeren Elements.
	 * @return string
	 */
	public static function render( array $options, $wrapper = '' ) {
		if ( '' === EIB_Incidents::unit() ) {
			return EIB_Render::wrap( 'overview', EIB_Incidents::missing_unit_notice(), $options, $wrapper );
		}
		static $instance = 0;
		++$instance;
		$chart = ! empty( $options['diagramm'] );
		$year  = (int) wp_date( 'Y' );
		$data  = self::year( $year, $chart );

		wp_enqueue_script( 'eib-jahresuebersicht' );
		wp_localize_script(
			'eib-jahresuebersicht',
			'eibOverview',
			array(
				'url'   => esc_url_raw( rest_url( 'eib/v1/jahresuebersicht' ) ),
				'error' => __( 'Die Einsätze konnten nicht geladen werden.', 'einsatzberichte-oo' ),
			)
		);

		$id           = 'eib-overview-' . $instance;
		$options_html = '';
		for ( $option = $year; $option >= self::FIRST_YEAR; $option-- ) {
			$options_html .= '<option value="' . esc_attr( (string) $option ) . '">' . esc_html( (string) $option ) . '</option>';
		}
		$select = '<label class="eib-select" for="' . esc_attr( $id ) . '"><span>' . esc_html__( 'Jahr', 'einsatzberichte-oo' ) . '</span>'
			. '<select id="' . esc_attr( $id ) . '" class="eib-overview__year">' . $options_html . '</select></label>';

		$inner = '<div class="eib-overview__body" data-chart="' . ( $chart ? '1' : '0' ) . '"><div class="eib-overview__toolbar">' . $select . '</div>'
			. '<div class="eib-overview__content" aria-live="polite">' . $data['html'] . '</div></div>';
		return EIB_Render::wrap( 'overview', $inner, $options, $wrapper );
	}

	/**
	 * Diagramm, Tabelle und Zahlen eines Jahres.
	 *
	 * @param int  $year  Jahr.
	 * @param bool $chart Mit Diagramm.
	 * @return array{html: string, kategorien: array<string, int>, gesamt: int}
	 */
	public static function year( $year, $chart = true ) {
		$unit      = EIB_Incidents::unit();
		$ttl       = (int) wp_date( 'Y' ) === $year ? 300 : DAY_IN_SECONDS;
		$incidents = '' === $unit ? array() : EIB_Api::all_incidents(
			array(
				'feuerwehr' => $unit,
				'jahr'      => $year,
			),
			$ttl
		);
		$linked    = EIB_Incidents::linked_posts();
		$labels    = EIB_Incidents::labels();
		$counts    = array_fill_keys( array_keys( EIB_Incidents::CATEGORIES ), 0 );

		$rows = '';
		foreach ( $incidents as $incident ) {
			$category = EIB_Incidents::category( $incident['kategorie'] ?? null );
			++$counts[ $category ];
			$number = (string) ( $incident['nummer'] ?? '' );
			$level  = (int) ( $incident['alarmstufe'] ?? 0 );
			$report = isset( $linked[ $number ] )
				? '<a class="eib-chip eib-chip--report" href="' . esc_url( get_permalink( $linked[ $number ] ) ) . '">' . EIB_Render::icon( 'report' ) . esc_html__( 'Bericht lesen', 'einsatzberichte-oo' ) . '</a>'
				: '';
			/* translators: 1: Einsatzart, 2: Alarmstufe. */
			$badge = sprintf( __( '%1$s, Alarmstufe %2$d', 'einsatzberichte-oo' ), $labels[ $category ][0], $level );
			$rows .= '<tr class="eib-cat-' . esc_attr( strtolower( $category ) ) . '">'
				. '<td class="eib-table__badge"><span class="eib-badge" title="' . esc_attr( $badge ) . '"><span class="screen-reader-text">' . esc_html( $badge ) . '</span>'
				. ( $level > 0 ? '<span aria-hidden="true">' . esc_html( (string) $level ) . '</span>' : '' ) . '</span></td>'
				. '<td class="eib-table__date"><time datetime="' . esc_attr( (string) ( $incident['beginn'] ?? '' ) ) . '">' . esc_html( EIB_Incidents::date( $incident['beginn'] ?? null ) ) . '</time></td>'
				. '<td class="eib-table__title"><strong>' . esc_html( EIB_Incidents::title( $incident ) ) . '</strong></td>'
				. '<td class="eib-table__place">' . esc_html( (string) ( $incident['ort'] ?? '' ) ) . '</td>'
				. '<td class="eib-table__report">' . $report . '</td></tr>';
		}

		$total = count( $incidents );
		if ( 0 === $total ) {
			return array(
				'html'       => EIB_Render::notice( __( 'Keine Einsätze gefunden.', 'einsatzberichte-oo' ) ),
				'kategorien' => $counts,
				'gesamt'     => 0,
			);
		}

		$html = '';
		if ( $chart ) {
			$legend = '';
			$short  = EIB_Incidents::short_labels();
			foreach ( $counts as $key => $count ) {
				if ( $count > 0 ) {
					$legend .= '<li class="eib-cat-' . esc_attr( strtolower( $key ) ) . '"><span class="eib-dot" aria-hidden="true"></span><span>' . esc_html( $short[ $key ] ) . '</span><strong>' . esc_html( number_format_i18n( $count ) ) . '</strong></li>';
				}
			}
			$html .= '<div class="eib-donut"><div class="eib-donut__chart">' . EIB_Render::donut( $counts, $total ) . '<div class="eib-donut__total"><strong>' . esc_html( number_format_i18n( $total ) ) . '</strong><span>'
				. esc_html( _n( 'Einsatz', 'Einsätze', $total, 'einsatzberichte-oo' ) ) . '</span></div></div><ul class="eib-legend">' . $legend . '</ul></div>';
		}
		$html .= '<div class="eib-table-wrap"><table class="eib-table"><thead><tr><th class="eib-table__badge"><span class="screen-reader-text">' . esc_html__( 'Einsatzart', 'einsatzberichte-oo' ) . '</span></th>'
			. '<th>' . esc_html__( 'Datum', 'einsatzberichte-oo' ) . '</th><th>' . esc_html__( 'Einsatz', 'einsatzberichte-oo' ) . '</th><th>' . esc_html__( 'Ort', 'einsatzberichte-oo' ) . '</th>'
			. '<th><span class="screen-reader-text">' . esc_html__( 'Bericht', 'einsatzberichte-oo' ) . '</span></th></tr></thead><tbody>' . $rows . '</tbody></table></div>';

		return array(
			'html'       => $html,
			'kategorien' => $counts,
			'gesamt'     => $total,
		);
	}
}

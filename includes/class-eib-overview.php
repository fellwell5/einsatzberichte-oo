<?php
/**
 * Jahresübersicht per Shortcode [eib_jahresuebersicht].
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabelle aller Einsätze eines Jahres mit Link zum Bericht, optional Diagramm nach Einsatzart. Das Jahr lädt das
 * Skript über die REST-Route eib/v1/jahresuebersicht nach.
 */
class EIB_Overview {

	const FIRST_YEAR = 2016;

	/** Hooks registrieren. */
	public static function init() {
		add_shortcode( 'eib_jahresuebersicht', array( __CLASS__, 'shortcode' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'init', array( __CLASS__, 'assets' ) );
	}

	/** Skripte registrieren (geladen nur mit dem Shortcode). */
	public static function assets() {
		wp_register_style( 'eib-app', plugins_url( 'css/app.css', EIB_PLUGIN_FILE ), array(), EIB_PLUGIN_VERSION . '.' . filemtime( EIB_PLUGIN_DIR . 'css/app.css' ) );
		wp_register_script( 'eib-chartjs', plugins_url( 'js/Chart.min.js', EIB_PLUGIN_FILE ), array(), '2.7.2', true );
		wp_register_script( 'eib-chartjs-labels', plugins_url( 'js/Chart-plugin-labels.min.js', EIB_PLUGIN_FILE ), array( 'eib-chartjs' ), '1.0.1', true );
		wp_register_script( 'eib-jahresuebersicht', plugins_url( 'js/jahresuebersicht.js', EIB_PLUGIN_FILE ), array( 'eib-chartjs-labels' ), EIB_PLUGIN_VERSION . '.' . filemtime( EIB_PLUGIN_DIR . 'js/jahresuebersicht.js' ), true );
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
					'jahr' => array(
						'required'          => true,
						'validate_callback' => static function ( $value ) {
							return is_numeric( $value ) && (int) $value >= self::FIRST_YEAR && (int) $value <= (int) wp_date( 'Y' );
						},
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					return rest_ensure_response( self::year( (int) $request['jahr'] ) );
				},
			)
		);
	}

	/**
	 * Shortcode: Jahresauswahl und Container.
	 *
	 * @return string
	 */
	public static function shortcode() {
		if ( '' === EIB_Incidents::unit() ) {
			return EIB_Incidents::missing_unit_notice();
		}
		wp_enqueue_style( 'eib-app' );
		wp_enqueue_script( 'eib-jahresuebersicht' );
		wp_localize_script(
			'eib-jahresuebersicht',
			'eibOverview',
			array(
				'url'    => esc_url_raw( rest_url( 'eib/v1/jahresuebersicht' ) ),
				'chart'  => 1 === (int) get_option( 'eib_jahres_stats', 0 ),
				'colors' => array_map( static fn( $c ) => $c[0], EIB_Incidents::CATEGORIES ),
				'labels' => array_map( static fn( $c ) => ucfirst( $c[2] ), EIB_Incidents::CATEGORIES ),
			)
		);
		$options = '';
		for ( $year = (int) wp_date( 'Y' ); $year >= self::FIRST_YEAR; $year-- ) {
			$options .= '<option value="' . esc_attr( $year ) . '">' . esc_html( $year ) . '</option>';
		}
		return '<div class="eib-overview"><p><label for="eib_jahresuebersicht_select">Jahr: </label><select id="eib_jahresuebersicht_select">' . $options . '</select></p>'
			. '<div class="eib-chart" hidden><canvas id="eib_chart"></canvas><div class="eib-chart-total"><strong></strong><span>Einsätze</span></div></div><p class="eib-legend"></p>'
			. '<div id="eib_jahresuebersicht_container" aria-live="polite"></div></div>';
	}

	/**
	 * Tabelle und Zahlen eines Jahres.
	 *
	 * @param int $year Jahr.
	 * @return array{html: string, kategorien: array<string, int>, gesamt: int}
	 */
	public static function year( $year ) {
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
		$counts    = array_fill_keys( array_keys( EIB_Incidents::CATEGORIES ), 0 );

		$rows = '';
		foreach ( $incidents as $incident ) {
			$category = $incident['kategorie'] ?? 'SONSTIGE';
			if ( isset( $counts[ $category ] ) ) {
				++$counts[ $category ];
			}
			$number = (string) $incident['nummer'];
			$report = isset( $linked[ $number ] )
				? '<a href="' . esc_url( get_permalink( $linked[ $number ] ) ) . '">' . esc_html__( 'Bericht lesen', 'einsatzberichte-oo' ) . '</a>'
				: '';
			$rows  .= '<tr><td><span class="eib-level" style="background:' . esc_attr( EIB_Incidents::color( $category ) ) . '" title="'
				. esc_attr( 'Alarmstufe ' . ( $incident['alarmstufe'] ?? '' ) . ' / ' . ( $incident['kategorie_text'] ?? '' ) ) . '">'
				. esc_html( (string) ( $incident['alarmstufe'] ?? '' ) ) . '</span></td>'
				. '<td>' . esc_html( EIB_Incidents::date( $incident['beginn'] ?? null ) ) . '</td>'
				. '<td>' . esc_html( EIB_Incidents::title( $incident ) ) . '</td>'
				. '<td>' . esc_html( (string) ( $incident['ort'] ?? '' ) ) . '</td>'
				. '<td>' . $report . '</td></tr>';
		}
		if ( '' === $rows ) {
			$rows = '<tr><td colspan="5">' . esc_html__( 'Keine Einsätze gefunden.', 'einsatzberichte-oo' ) . '</td></tr>';
		}

		return array(
			'html'       => '<table class="eib-table responsive"><thead><tr><th></th><th>Datum</th><th>Einsatz</th><th>Ort</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table>',
			'kategorien' => $counts,
			'gesamt'     => count( $incidents ),
		);
	}
}

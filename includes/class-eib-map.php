<?php
/**
 * Kartenbild von feuerwehr.autos.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Zeigt das statische Kartenbild (ganz OÖ oder ein Bezirk) mit Link zur Live-Karte. Das Bild lädt der Server der
 * Website und legt es für ein paar Minuten unter wp-content/uploads/einsatzberichte-oo ab; Besucher verbinden sich
 * dadurch nicht mit feuerwehr.autos.
 */
class EIB_Map {

	/** Formate wie auf feuerwehr.autos: Breite, Höhe. */
	const SIZES = array(
		'og'         => array( 1200, 630 ),
		'quadrat'    => array( 1080, 1080 ),
		'story'      => array( 1080, 1920 ),
		'bildschirm' => array( 1920, 1080 ),
	);

	/** Sekunden, die ein Kartenbild gilt. */
	const TTL = 300;

	const DIR = 'einsatzberichte-oo';

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Optionen prüfen und vervollständigen.
	 *
	 * @param array $options Rohwerte.
	 * @return array{district: string, size: string, storm: bool, hours: int}
	 */
	public static function normalize( array $options ) {
		$area = (string) ( $options['bereich'] ?? 'ooe' );
		if ( 'eigener' === $area ) {
			$area = EIB_Incidents::unit_district();
		}
		return array(
			'district' => isset( EIB_Incidents::DISTRICTS[ $area ] ) ? $area : '',
			'size'     => isset( self::SIZES[ $options['format'] ?? '' ] ) ? (string) $options['format'] : 'og',
			'storm'    => ! empty( $options['unwetter'] ),
			'hours'    => max( 1, min( 24, (int) ( $options['stunden'] ?? 3 ) ) ),
		);
	}

	/**
	 * Adresse des Bilds auf feuerwehr.autos.
	 *
	 * @param array $map Ergebnis von normalize().
	 * @return string
	 */
	public static function remote_url( array $map ) {
		$path  = '' === $map['district'] ? 'karte.png' : 'bezirk/' . EIB_Incidents::DISTRICTS[ $map['district'] ] . '/karte.png';
		$query = array( 'size' => $map['size'] );
		if ( $map['storm'] ) {
			$query['unwetter'] = 1;
		}
		if ( 3 !== $map['hours'] ) {
			$query['stunden'] = $map['hours'];
		}
		return add_query_arg( $query, EIB_Incidents::site_url( $path ) );
	}

	/**
	 * Live-Karte auf feuerwehr.autos.
	 *
	 * @param array $map Ergebnis von normalize().
	 * @return string
	 */
	public static function live_url( array $map ) {
		return '' === $map['district'] ? EIB_Incidents::site_url( 'karte' ) : EIB_Incidents::site_url( 'bezirk/' . EIB_Incidents::DISTRICTS[ $map['district'] ] );
	}

	/** REST-Route, die das zwischengespeicherte Bild ausliefert. */
	public static function routes() {
		register_rest_route(
			'eib/v1',
			'/karte',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'bereich'  => array(
						'type'    => 'string',
						'default' => 'ooe',
					),
					'format'   => array(
						'type'    => 'string',
						'enum'    => array_keys( self::SIZES ),
						'default' => 'og',
					),
					'unwetter' => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'stunden'  => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 24,
						'default' => 3,
					),
				),
				'callback'            => array( __CLASS__, 'serve' ),
			)
		);
	}

	/**
	 * Leitet auf die zwischengespeicherte Datei weiter, lädt sie vorher bei Bedarf neu.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function serve( WP_REST_Request $request ) {
		$map  = self::normalize( $request->get_params() );
		$file = self::fetch( $map );
		if ( null === $file ) {
			return new WP_Error( 'eib_map_unavailable', __( 'Das Kartenbild ist gerade nicht verfügbar.', 'einsatzberichte-oo' ), array( 'status' => 503 ) );
		}
		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', add_query_arg( 'v', $file['time'], $file['url'] ) );
		$response->header( 'Cache-Control', 'public, max-age=60' );
		return $response;
	}

	/**
	 * Holt das Bild, wenn die gespeicherte Kopie fehlt oder älter als TTL ist.
	 *
	 * @param array $map Ergebnis von normalize().
	 * @return array{url: string, time: int}|null
	 */
	public static function fetch( array $map ) {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return null;
		}
		$name = 'karte-' . ( '' === $map['district'] ? 'ooe' : $map['district'] ) . '-' . $map['size'] . ( $map['storm'] ? '-unwetter' : '' ) . '-' . $map['hours'] . 'h-' . substr( md5( self::remote_url( $map ) ), 0, 8 ) . '.png';
		$dir  = trailingslashit( $uploads['basedir'] ) . self::DIR;
		$path = $dir . '/' . $name;
		$url  = trailingslashit( $uploads['baseurl'] ) . self::DIR . '/' . $name;
		$time = file_exists( $path ) ? (int) filemtime( $path ) : 0;

		if ( $time > time() - self::TTL ) {
			return array(
				'url'  => $url,
				'time' => $time,
			);
		}
		$lock = 'eib_map_lock_' . md5( $name );
		if ( $time > 0 && get_transient( $lock ) ) {
			return array(
				'url'  => $url,
				'time' => $time,
			); // wird gerade von einer anderen Anfrage erneuert.
		}
		set_transient( $lock, 1, 30 );

		$response = wp_remote_get(
			self::remote_url( $map ),
			array(
				'timeout' => 15,
				'headers' => array( 'User-Agent' => 'einsatzberichte-oo/' . EIB_PLUGIN_VERSION . '; ' . home_url( '/' ) ),
			)
		);
		$body     = wp_remote_retrieve_body( $response );
		$type     = (string) wp_remote_retrieve_header( $response, 'content-type' );
		$valid    = 200 === wp_remote_retrieve_response_code( $response ) && 0 === strpos( $type, 'image/png' ) && "\x89PNG" === substr( $body, 0, 4 );
		if ( $valid && self::write( $dir, $path, $body ) ) {
			delete_transient( $lock );
			return array(
				'url'  => $url,
				'time' => time(),
			);
		}
		delete_transient( $lock );
		return $time > 0 ? array(
			'url'  => $url,
			'time' => $time,
		) : null;
	}

	/**
	 * Schreibt eine Datei über die Dateisystem-API von WordPress.
	 *
	 * @param string $dir  Verzeichnis.
	 * @param string $path Datei.
	 * @param string $body Inhalt.
	 * @return bool
	 */
	private static function write( $dir, $path, $body ) {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem( false, false, true ) || ! $wp_filesystem ) {
			return false;
		}
		if ( ! $wp_filesystem->is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		return (bool) $wp_filesystem->put_contents( $path, $body, FS_CHMOD_FILE );
	}

	/** Entfernt alle zwischengespeicherten Kartenbilder (beim Löschen des Plugins). */
	public static function delete_files() {
		$uploads = wp_upload_dir( null, false );
		if ( empty( $uploads['basedir'] ) ) {
			return;
		}
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( WP_Filesystem( false, false, true ) && $wp_filesystem ) {
			$wp_filesystem->rmdir( trailingslashit( $uploads['basedir'] ) . self::DIR, true );
		}
	}

	/**
	 * Kartenbild mit Link zur Live-Karte.
	 *
	 * @param array  $options Siehe block.json von „karte“.
	 * @param string $wrapper Attribute des äußeren Elements.
	 * @return string
	 */
	public static function render( array $options, $wrapper = '' ) {
		$map   = self::normalize( $options );
		$names = EIB_Incidents::district_names();
		$label = '' === $map['district']
			? __( 'Einsatzkarte Oberösterreich', 'einsatzberichte-oo' )
			/* translators: %s: Bezirk. */
			: sprintf( __( 'Einsatzkarte Bezirk %s', 'einsatzberichte-oo' ), $names[ $map['district'] ] );
		$src                    = add_query_arg(
			array(
				'bereich'  => '' === $map['district'] ? 'ooe' : $map['district'],
				'format'   => $map['size'],
				'unwetter' => $map['storm'] ? 1 : 0,
				'stunden'  => $map['hours'],
			),
			rest_url( 'eib/v1/karte' )
		);
		list( $width, $height ) = self::SIZES[ $map['size'] ];

		$caption = '';
		if ( ! empty( $options['zeigeAnzahl'] ) ) {
			$data = EIB_Api::get( 'laufend', array(), 120 );
			if ( null !== $data ) {
				$incidents = $data['daten'] ?? array();
				if ( '' !== $map['district'] ) {
					$district  = $map['district'];
					$incidents = array_filter(
						$incidents,
						static function ( $incident ) use ( $district ) {
							return ( $incident['bezirk']['kuerzel'] ?? '' ) === $district;
						}
					);
				}
				$count = count( $incidents );
				$text  = 0 === $count
					? __( 'Gerade keine laufenden Einsätze', 'einsatzberichte-oo' )
					/* translators: %d: Anzahl der laufenden Einsätze. */
					: sprintf( _n( '%d laufender Einsatz', '%d laufende Einsätze', $count, 'einsatzberichte-oo' ), $count );
				$caption = '<span class="eib-map__count' . ( $count > 0 ? ' eib-map__count--running' : '' ) . '">' . ( $count > 0 ? '<span class="eib-pulse" aria-hidden="true"></span>' : '' ) . esc_html( $text ) . '</span>';
			}
		}

		$inner = '<a class="eib-map__link" href="' . esc_url( self::live_url( $map ) ) . '" target="_blank" rel="noopener">'
			. '<img class="eib-map__img" src="' . esc_url( $src ) . '" width="' . esc_attr( (string) $width ) . '" height="' . esc_attr( (string) $height ) . '" alt="' . esc_attr( $label ) . '" loading="lazy" decoding="async">'
			. '</a><div class="eib-map__foot">' . $caption . '<a class="eib-map__live" href="' . esc_url( self::live_url( $map ) ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Live-Karte auf feuerwehr.autos', 'einsatzberichte-oo' ) . EIB_Render::icon( 'external' ) . '</a></div>';
		return EIB_Render::wrap( 'map map--' . $map['size'], $inner, $options, $wrapper );
	}
}

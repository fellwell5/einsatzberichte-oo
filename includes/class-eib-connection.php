<?php
/**
 * Verbindung der Website mit feuerwehr.autos (Recht „berichte“).
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verbinden über das Portal von feuerwehr.autos (Authorization Code mit PKCE S256, ohne Client-Secret) oder mit einem
 * im Portal erzeugten Schlüssel. Der Schlüssel liegt in der Option eib_connection (nicht autoload) und wird nie
 * ausgegeben. Verbinden darf auf feuerwehr.autos nur die Verwaltung einer bestätigten Feuerwehr.
 */
class EIB_Connection {

	const OPTION = 'eib_connection';

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'admin_post_eib_connect', array( __CLASS__, 'start' ) );
		add_action( 'admin_post_eib_save_key', array( __CLASS__, 'save_key' ) );
		add_action( 'admin_post_eib_disconnect', array( __CLASS__, 'disconnect' ) );
		add_action( 'admin_init', array( __CLASS__, 'callback' ) );
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allowed_hosts' ) );
	}

	/**
	 * Gespeicherte Verbindung.
	 *
	 * @return array{schluessel?: string, website?: string, ffid?: string, feuerwehr?: string, verbunden_am?: int, getrennt?: string}
	 */
	public static function get() {
		$connection = get_option( self::OPTION, array() );
		return is_array( $connection ) ? $connection : array();
	}

	/**
	 * Schlüssel mit Recht „berichte“ oder leer.
	 *
	 * @return string
	 */
	public static function key() {
		$connection = self::get();
		return empty( $connection['getrennt'] ) && ! empty( $connection['schluessel'] ) ? (string) $connection['schluessel'] : '';
	}

	/**
	 * Ob Berichte gemeldet werden können.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		return '' !== self::key();
	}

	/**
	 * Schlüssel wurde abgelehnt (401): als getrennt merken, Angaben für die Anzeige behalten.
	 *
	 * @param string $reason Grund für die Anzeige.
	 */
	public static function mark_disconnected( $reason ) {
		$connection = self::get();
		if ( array() === $connection ) {
			return;
		}
		unset( $connection['schluessel'] );
		$connection['getrennt'] = $reason;
		update_option( self::OPTION, $connection, false );
		delete_metadata( 'user', 0, EIB_Upgrade::DISMISSED, '', true ); // Hinweis „neu verbinden“ wieder zeigen.
	}

	/**
	 * Adresse des Portals (Zustimmungsseite).
	 *
	 * @return string Ohne abschließenden Schrägstrich.
	 */
	public static function portal_url() {
		$url = defined( 'EIB_PORTAL_URL' ) ? (string) EIB_PORTAL_URL : '';
		if ( '' === $url ) {
			$index = EIB_Api::get( '', array(), DAY_IN_SECONDS );
			if ( ! empty( $index['verbinden'] ) ) {
				$url = preg_replace( '#/verbinden/?$#', '', (string) $index['verbinden'] );
			}
		}
		if ( '' === $url ) {
			$url = 'https://portal.feuerwehr.autos';
		}
		/**
		 * Adresse des Portals von feuerwehr.autos, auf dem die Verwaltung der Feuerwehr die Verbindung bestätigt.
		 *
		 * @param string $url Adresse ohne abschließenden Schrägstrich.
		 */
		return untrailingslashit( (string) apply_filters( 'eib_portal_url', $url ) );
	}

	/**
	 * Rückkehradresse im WordPress-Admin (muss exakt gleich bleiben).
	 *
	 * @return string
	 */
	public static function redirect_uri() {
		return admin_url( 'admin.php?page=' . EIB_Settings::PAGE . '&eib_verbinden=1' );
	}

	/**
	 * Das Portal als Ziel von wp_safe_redirect() erlauben.
	 *
	 * @param array $hosts Erlaubte Hosts.
	 * @return array
	 */
	public static function allowed_hosts( $hosts ) {
		$host = wp_parse_url( self::portal_url(), PHP_URL_HOST );
		if ( is_string( $host ) && '' !== $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}

	/**
	 * Schritt 1: code_verifier und state erzeugen und ins Portal weiterleiten. Standard ist die Seite „Feuerwehr-Zugang
	 * beantragen“ (/feuerwehr/registrieren?ffid=…) mit der Zustimmungsseite als „weiter“: Wer noch keinen Zugang hat,
	 * beantragt ihn dort, wer schon einen hat, meldet sich an; danach geht es zur Zustimmung (/verbinden) und mit dem
	 * Code zurück. „direkt“ führt gleich zur Zustimmung (Anmeldung ohne Registrierung).
	 */
	public static function start() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlen die Rechte.', 'einsatzberichte-oo' ), 403 );
		}
		check_admin_referer( 'eib_connect' );
		$verifier = self::random( 64 );
		$state    = self::random( 32 );
		set_transient(
			'eib_connect_' . get_current_user_id(),
			array(
				'verifier' => $verifier,
				'state'    => $state,
			),
			2 * HOUR_IN_SECONDS // Zeit für Registrierung bzw. Anmeldung; danach einfach neu verbinden.
		);
		$ffid    = EIB_Incidents::unit();
		$connect = add_query_arg(
			array_filter(
				array(
					'client'                => 'wordpress',
					'redirect_uri'          => rawurlencode( self::redirect_uri() ),
					'state'                 => $state,
					'code_challenge'        => self::challenge( $verifier ),
					'code_challenge_method' => 'S256',
					'name'                  => rawurlencode( wp_strip_all_tags( get_bloginfo( 'name' ) ) ),
					'ffid'                  => $ffid,
				)
			),
			self::portal_url() . '/verbinden'
		);
		$url     = $connect;
		if ( empty( $_POST['direkt'] ) ) {
			$url = add_query_arg(
				array_filter(
					array(
						'ffid'   => $ffid,
						'weiter' => rawurlencode( $connect ),
					)
				),
				self::portal_url() . '/feuerwehr/registrieren'
			);
		}
		wp_safe_redirect( $url );
		exit;
	}

	/** Schritt 2: Rückkehr aus dem Portal, Code gegen den Schlüssel tauschen. */
	public static function callback() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- geprüft über state (an den Benutzer gebunden)
		if ( ! isset( $_GET['page'], $_GET['eib_verbinden'] ) || EIB_Settings::PAGE !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$saved = get_transient( 'eib_connect_' . get_current_user_id() );
		delete_transient( 'eib_connect_' . get_current_user_id() );
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! is_array( $saved ) || '' === $state || ! hash_equals( (string) $saved['state'], $state ) ) {
			self::finish( 'state' );
		}
		if ( '' !== $error || '' === $code ) {
			self::finish( 'access_denied' === $error ? 'abgebrochen' : 'fehler' );
		}
		$response = wp_remote_post(
			EIB_API_BASE . 'token',
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'     => 'application/json',
					'User-Agent' => EIB_Api::user_agent(),
				),
				'body'    => array(
					'grant_type'    => 'authorization_code',
					'code'          => $code,
					'code_verifier' => $saved['verifier'],
					'redirect_uri'  => self::redirect_uri(),
					'version'       => EIB_PLUGIN_VERSION,
				),
			)
		);
		$data     = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 201 !== wp_remote_retrieve_response_code( $response ) || empty( $data['schluessel'] ) ) {
			self::finish( 'token' );
		}
		self::store( (string) $data['schluessel'], $data );
		self::finish( 'verbunden' );
	}

	/** Alternative: Schlüssel aus dem Portal einfügen und mit GET /berichte prüfen. */
	public static function save_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlen die Rechte.', 'einsatzberichte-oo' ), 403 );
		}
		check_admin_referer( 'eib_save_key' );
		$key = isset( $_POST['eib_schluessel'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['eib_schluessel'] ) ) ) : '';
		if ( ! preg_match( '/^[A-Za-z0-9_.-]{20,200}$/', $key ) ) {
			self::finish( 'schluessel' );
		}
		$result = self::request( 'GET', 'berichte', null, $key );
		if ( 200 !== $result['code'] || ! isset( $result['data']['website'] ) ) {
			self::finish( 403 === $result['code'] ? 'ohne_recht' : 'schluessel' );
		}
		self::store( $key, $result['data'] );
		self::finish( 'verbunden' );
	}

	/** Verbindung in WordPress vergessen (Widerruf im Portal unter „Feuerwehr-Zugang“). */
	public static function disconnect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlen die Rechte.', 'einsatzberichte-oo' ), 403 );
		}
		check_admin_referer( 'eib_disconnect' );
		delete_option( self::OPTION );
		update_user_meta( get_current_user_id(), EIB_Upgrade::DISMISSED, 1 ); // bewusst getrennt: nicht erinnern.
		EIB_Reports::clear_queue();
		self::finish( 'getrennt' );
	}

	/**
	 * Verbindung speichern und den Abgleich anstoßen.
	 *
	 * @param string $key  Schlüssel.
	 * @param array  $data Antwort von /token bzw. /berichte.
	 */
	private static function store( $key, array $data ) {
		update_option(
			self::OPTION,
			array(
				'schluessel'   => sanitize_text_field( $key ),
				'website'      => esc_url_raw( (string) ( $data['website'] ?? '' ) ),
				'ffid'         => sanitize_text_field( (string) ( $data['feuerwehr']['ffid'] ?? '' ) ),
				'feuerwehr'    => sanitize_text_field( (string) ( $data['feuerwehr']['name'] ?? '' ) ),
				'verbunden_am' => time(),
			),
			false
		);
		EIB_Api::flush();
		EIB_Reports::queue_all();
	}

	/**
	 * Zurück zur Einstellungsseite mit Hinweis.
	 *
	 * @param string $status Kennung des Hinweises.
	 */
	private static function finish( $status ) {
		wp_safe_redirect( add_query_arg( 'eib_status', $status, admin_url( 'admin.php?page=' . EIB_Settings::PAGE ) ) );
		exit;
	}

	/**
	 * Anfrage mit dem Schlüssel der Verbindung.
	 *
	 * @param string     $method GET, PUT oder DELETE.
	 * @param string     $path   Pfad relativ zu EIB_API_BASE.
	 * @param array|null $body   JSON-Inhalt.
	 * @param string     $key    Schlüssel, sonst der gespeicherte.
	 * @return array{code: int, data: mixed, retry: int}
	 */
	public static function request( $method, $path, $body = null, $key = '' ) {
		$key = '' !== $key ? $key : self::key();
		if ( '' === $key ) {
			return array(
				'code'  => 0,
				'data'  => null,
				'retry' => 0,
			);
		}
		$args = array(
			'method'  => $method,
			'timeout' => 10,
			'headers' => array(
				'Accept'        => 'application/json',
				'Authorization' => 'Bearer ' . $key,
				'User-Agent'    => EIB_Api::user_agent(),
			),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$response = wp_remote_request( EIB_API_BASE . ltrim( $path, '/' ), $args );
		$code     = (int) wp_remote_retrieve_response_code( $response );
		if ( 401 === $code && self::key() === $key ) {
			self::mark_disconnected( __( 'Der Schlüssel wurde auf feuerwehr.autos widerrufen. Bitte neu verbinden.', 'einsatzberichte-oo' ) );
		}
		return array(
			'code'  => $code,
			'data'  => json_decode( wp_remote_retrieve_body( $response ), true ),
			'retry' => (int) wp_remote_retrieve_header( $response, 'retry-after' ),
		);
	}

	/**
	 * Hinweise nach der Rückkehr.
	 *
	 * @return array<string, array{0: string, 1: string}> Kennung => Art (success, error, warning), Text.
	 */
	public static function messages() {
		return array(
			'verbunden'   => array( 'success', __( 'Die Website ist mit feuerwehr.autos verbunden. Verknüpfte Berichte werden jetzt gemeldet.', 'einsatzberichte-oo' ) ),
			'getrennt'    => array( 'success', __( 'Die Verbindung wurde in WordPress entfernt. Den Schlüssel kannst du im Portal unter „Feuerwehr-Zugang“ widerrufen.', 'einsatzberichte-oo' ) ),
			'abgebrochen' => array( 'warning', __( 'Das Verbinden wurde abgebrochen.', 'einsatzberichte-oo' ) ),
			'state'       => array( 'error', __( 'Die Rückmeldung passte nicht zur Anfrage (abgelaufen oder in einem anderen Browser). Bitte erneut verbinden.', 'einsatzberichte-oo' ) ),
			'token'       => array( 'error', __( 'feuerwehr.autos hat die Verbindung nicht bestätigt. Bitte erneut versuchen.', 'einsatzberichte-oo' ) ),
			'fehler'      => array( 'error', __( 'Das Verbinden ist fehlgeschlagen.', 'einsatzberichte-oo' ) ),
			'schluessel'  => array( 'error', __( 'Der Schlüssel ist ungültig oder wurde widerrufen.', 'einsatzberichte-oo' ) ),
			'ohne_recht'  => array( 'error', __( 'Dieser Schlüssel darf keine Berichte melden. Bitte einen Schlüssel aus dem Portal („Feuerwehr-Zugang“ → „Verbundene Websites“) verwenden.', 'einsatzberichte-oo' ) ),
			'abgleich'    => array( 'success', __( 'Der Abgleich wurde gestartet.', 'einsatzberichte-oo' ) ),
		);
	}

	/**
	 * Zufallszeichen aus [A-Za-z0-9-._~].
	 *
	 * @param int $length Länge.
	 * @return string
	 */
	private static function random( $length ) {
		$chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-._~';
		$out   = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$out .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
		}
		return $out;
	}

	/**
	 * PKCE S256: base64url(sha256(verifier)) ohne „=“.
	 *
	 * @param string $verifier code_verifier.
	 * @return string
	 */
	public static function challenge( $verifier ) {
		return rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE
	}
}

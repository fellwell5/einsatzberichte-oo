<?php
/**
 * Zugriff auf die API von feuerwehr.autos (v1).
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holt öffentliche Einsatzdaten mit Zwischenspeicher (Transients). Fehler werden nicht zwischengespeichert, damit
 * die Seite nach einem Ausfall gleich wieder Daten zeigt; bis dahin gilt der letzte gute Stand (24 h).
 */
class EIB_Api {

	/**
	 * GET-Anfrage an die API.
	 *
	 * @param string $path   Pfad relativ zu EIB_API_BASE, z. B. "laufend".
	 * @param array  $query  Query-Parameter.
	 * @param int    $ttl    Sekunden im Zwischenspeicher.
	 * @return array|null Antwort als Array oder null bei Fehlern.
	 */
	public static function get( $path, array $query = array(), $ttl = 180 ) {
		ksort( $query );
		$url   = add_query_arg( array_map( 'rawurlencode', $query ), EIB_API_BASE . ltrim( $path, '/' ) );
		$cache = 'eib_' . get_option( 'eib_cache_generation', 1 ) . '_' . md5( $url );
		$stale = 'eib_stale_' . md5( $url );

		$cached = get_transient( $cache );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 8,
				'headers' => self::headers(),
			)
		);
		$code     = wp_remote_retrieve_response_code( $response );
		$data     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === $code && is_array( $data ) ) {
			set_transient( $cache, $data, $ttl );
			set_transient( $stale, $data, DAY_IN_SECONDS );
			return $data;
		}
		if ( 401 === $code ) {
			if ( EIB_Connection::is_connected() ) {
				EIB_Connection::mark_disconnected( __( 'Der Schlüssel wurde auf feuerwehr.autos widerrufen. Bitte neu verbinden.', 'einsatzberichte-oo' ) );
			} else {
				delete_option( 'eib_api_key' ); // widerrufen: ohne Schlüssel weiter, beim nächsten Speichern neu anfordern.
			}
		}

		$fallback = get_transient( $stale );
		return is_array( $fallback ) ? $fallback : null;
	}

	/**
	 * Alle Seiten einer Einsatzliste (höchstens $max_pages × 200 Einsätze).
	 *
	 * @param array $query     Filter wie bei GET /einsaetze.
	 * @param int   $ttl       Sekunden im Zwischenspeicher.
	 * @param int   $max_pages Obergrenze der Seiten.
	 * @return array Liste der Einsätze.
	 */
	public static function all_incidents( array $query, $ttl = 180, $max_pages = 15 ) {
		$all = array();
		for ( $page = 1; $page <= $max_pages; $page++ ) {
			$data = self::get(
				'einsaetze',
				$query + array(
					'pro_seite' => 200,
					'seite'     => $page,
				),
				$ttl
			);
			if ( ! is_array( $data ) || empty( $data['daten'] ) ) {
				break;
			}
			$all = array_merge( $all, $data['daten'] );
			if ( empty( $data['seiten'] ) || $page >= (int) $data['seiten'] ) {
				break;
			}
		}
		return $all;
	}

	/**
	 * Fordert einen Schlüssel an, falls noch keiner gespeichert ist. Übertragen werden Name und Adresse der Website,
	 * die gewählte Feuerwehr und die Plugin-Version.
	 */
	public static function ensure_key() {
		if ( get_option( 'eib_api_key' ) || EIB_Connection::is_connected() ) {
			return;
		}
		$response = wp_remote_post(
			EIB_API_BASE . 'schluessel',
			array(
				'timeout' => 8,
				'headers' => array( 'Accept' => 'application/json' ),
				'body'    => array(
					'name'    => wp_strip_all_tags( get_bloginfo( 'name' ) ),
					'website' => home_url( '/' ),
					'ffid'    => get_option( 'eib_feuerwehr', '' ),
					'version' => EIB_PLUGIN_VERSION,
				),
			)
		);
		if ( 201 === wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! empty( $data['schluessel'] ) ) {
				update_option( 'eib_api_key', sanitize_text_field( $data['schluessel'] ), false );
			}
		}
	}

	/** Leert den Zwischenspeicher, z. B. nach einer neuen Auswahl der Feuerwehr. */
	public static function flush() {
		update_option( 'eib_cache_generation', (int) get_option( 'eib_cache_generation', 1 ) + 1, false );
	}

	/**
	 * Header für jede Anfrage.
	 *
	 * @return array
	 */
	private static function headers() {
		$headers = array(
			'Accept'     => 'application/json',
			'User-Agent' => self::user_agent(),
		);
		$key     = EIB_Connection::key();
		$key     = '' !== $key ? $key : get_option( 'eib_api_key' );
		if ( $key ) {
			$headers['Authorization'] = 'Bearer ' . $key;
		}
		return $headers;
	}

	/**
	 * User-Agent für alle Anfragen an feuerwehr.autos.
	 *
	 * @return string
	 */
	public static function user_agent() {
		return 'einsatzberichte-oo/' . EIB_PLUGIN_VERSION . '; ' . home_url( '/' );
	}
}

<?php
/**
 * Gemeinsame Hilfen für Einsätze: Feuerwehr, verknüpfte Beiträge, Kategorien, Datum.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hilfsfunktionen ohne Zustand.
 */
class EIB_Incidents {

	/** Kategorien mit Farbe und Bezeichnung (wie auf feuerwehr.autos). */
	const CATEGORIES = array(
		'BRAND'    => array( '#dc2626', 'Brandeinsatz', 'Brandeinsätze' ),
		'TEE'      => array( '#2563eb', 'technischer Einsatz', 'technische Einsätze' ),
		'PERSON'   => array( '#eab308', 'Personenrettung', 'Personenrettungen' ),
		'UNWETTER' => array( '#16a34a', 'Unwettereinsatz', 'Unwettereinsätze' ),
		'SONSTIGE' => array( '#44403c', 'sonstiger Einsatz', 'sonstige Einsätze' ),
		'SELBST'   => array( '#78716c', 'selbstständiger Einsatz', 'selbstständige Einsätze' ),
	);

	/**
	 * FFID der gewählten Feuerwehr (z. B. "412303") oder leer.
	 *
	 * @return string
	 */
	public static function unit() {
		$ffid = (string) get_option( 'eib_feuerwehr', '' );
		return preg_match( '/^\d{5,8}$/', $ffid ) ? $ffid : '';
	}

	/** Hinweis, solange keine Feuerwehr gewählt ist. */
	public static function missing_unit_notice() {
		return '<p>' . esc_html__( 'Keine Feuerwehr gewählt. Ein Administrator kann sie unter „EIB-Konfig“ einstellen.', 'einsatzberichte-oo' ) . '</p>';
	}

	/**
	 * Verknüpfte Beiträge: Einsatznummer => Beitrags-ID (nur veröffentlichte Beiträge).
	 *
	 * @return array
	 */
	public static function linked_posts() {
		static $map = null;
		if ( null !== $map ) {
			return $map;
		}
		$map   = array();
		$posts = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'publish',
				'meta_key'       => 'eib_enum', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post_id ) {
			$number = (string) get_post_meta( $post_id, 'eib_enum', true );
			if ( '' !== $number ) {
				$map[ $number ] = (int) $post_id;
			}
		}
		return $map;
	}

	/**
	 * Farbe einer Kategorie.
	 *
	 * @param string|null $category Kategorie aus der API.
	 * @return string
	 */
	public static function color( $category ) {
		return isset( self::CATEGORIES[ $category ] ) ? self::CATEGORIES[ $category ][0] : '#44403c';
	}

	/**
	 * Datum im Format der Website-Zeitzone.
	 *
	 * @param string|null $iso    Zeit aus der API (ISO 8601).
	 * @param string      $format Format für wp_date().
	 * @return string
	 */
	public static function date( $iso, $format = 'd.m.Y H:i' ) {
		$timestamp = $iso ? strtotime( $iso ) : false;
		return $timestamp ? wp_date( $format, $timestamp ) : '';
	}

	/**
	 * Stichwort oder Kategorie als Titel.
	 *
	 * @param array $incident Einsatz aus der API.
	 * @return string
	 */
	public static function title( array $incident ) {
		if ( ! empty( $incident['stichwort'] ) ) {
			return (string) $incident['stichwort'];
		}
		return ! empty( $incident['kategorie_text'] ) ? (string) $incident['kategorie_text'] : 'Einsatz';
	}
}

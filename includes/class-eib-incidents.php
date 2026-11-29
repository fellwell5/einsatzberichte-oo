<?php
/**
 * Gemeinsame Hilfen für Einsätze: Feuerwehr, verknüpfte Beiträge, Kategorien, Bezirke, Datum.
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

	/**
	 * Kategorien mit Farbe (wie auf feuerwehr.autos) und Bezeichnung in Einzahl und Mehrzahl. Die Texte hier sind
	 * Rückfallwerte, übersetzbar sind sie über labels().
	 */
	const CATEGORIES = array(
		'BRAND'    => array( '#dc2626', 'Brandeinsatz', 'Brandeinsätze' ),
		'TEE'      => array( '#2563eb', 'technischer Einsatz', 'technische Einsätze' ),
		'PERSON'   => array( '#facc15', 'Personenrettung', 'Personenrettungen' ),
		'UNWETTER' => array( '#16a34a', 'Unwettereinsatz', 'Unwettereinsätze' ),
		'SONSTIGE' => array( '#292524', 'sonstiger Einsatz', 'sonstige Einsätze' ),
		'SELBST'   => array( '#292524', 'selbstständiger Einsatz', 'selbstständige Einsätze' ),
	);

	/** Bezirke in Oberösterreich: Kennzahl (Stellen 2–3 der FFID) => Adresse auf feuerwehr.autos. */
	const DISTRICTS = array(
		'00' => 'braunau',
		'01' => 'eferding',
		'02' => 'freistadt',
		'03' => 'gmunden',
		'04' => 'grieskirchen',
		'05' => 'kirchdorf',
		'06' => 'linz-land',
		'07' => 'perg',
		'08' => 'ried-im-innkreis',
		'09' => 'rohrbach',
		'10' => 'scharding',
		'11' => 'steyr-land',
		'12' => 'urfahr-umgebung',
		'13' => 'vocklabruck',
		'14' => 'wels-land',
		'15' => 'steyr-stadt',
		'16' => 'wels-stadt',
		'17' => 'linz-stadt',
	);

	/**
	 * Namen der Bezirke, Schlüssel wie DISTRICTS.
	 *
	 * @return array<string, string>
	 */
	public static function district_names() {
		return array(
			'00' => 'Braunau',
			'01' => 'Eferding',
			'02' => 'Freistadt',
			'03' => 'Gmunden',
			'04' => 'Grieskirchen',
			'05' => 'Kirchdorf',
			'06' => 'Linz-Land',
			'07' => 'Perg',
			'08' => 'Ried im Innkreis',
			'09' => 'Rohrbach',
			'10' => 'Schärding',
			'11' => 'Steyr-Land',
			'12' => 'Urfahr-Umgebung',
			'13' => 'Vöcklabruck',
			'14' => 'Wels-Land',
			'15' => 'Steyr-Stadt',
			'16' => 'Wels-Stadt',
			'17' => 'Linz-Stadt',
		);
	}

	/**
	 * Bezeichnungen der Kategorien, übersetzbar.
	 *
	 * @return array<string, array{0: string, 1: string}> Einzahl, Mehrzahl.
	 */
	public static function labels() {
		return array(
			'BRAND'    => array( __( 'Brandeinsatz', 'einsatzberichte-oo' ), __( 'Brandeinsätze', 'einsatzberichte-oo' ) ),
			'TEE'      => array( __( 'technischer Einsatz', 'einsatzberichte-oo' ), __( 'technische Einsätze', 'einsatzberichte-oo' ) ),
			'PERSON'   => array( __( 'Personenrettung', 'einsatzberichte-oo' ), __( 'Personenrettungen', 'einsatzberichte-oo' ) ),
			'UNWETTER' => array( __( 'Unwettereinsatz', 'einsatzberichte-oo' ), __( 'Unwettereinsätze', 'einsatzberichte-oo' ) ),
			'SONSTIGE' => array( __( 'sonstiger Einsatz', 'einsatzberichte-oo' ), __( 'sonstige Einsätze', 'einsatzberichte-oo' ) ),
			'SELBST'   => array( __( 'selbstständiger Einsatz', 'einsatzberichte-oo' ), __( 'selbstständige Einsätze', 'einsatzberichte-oo' ) ),
		);
	}

	/**
	 * Kurze Bezeichnung für Kacheln und Legenden.
	 *
	 * @return array<string, string>
	 */
	public static function short_labels() {
		return array(
			'BRAND'    => __( 'Brand', 'einsatzberichte-oo' ),
			'TEE'      => __( 'Technisch', 'einsatzberichte-oo' ),
			'PERSON'   => __( 'Personenrettung', 'einsatzberichte-oo' ),
			'UNWETTER' => __( 'Unwetter', 'einsatzberichte-oo' ),
			'SONSTIGE' => __( 'Sonstige', 'einsatzberichte-oo' ),
			'SELBST'   => __( 'Selbstständig', 'einsatzberichte-oo' ),
		);
	}

	/**
	 * FFID der gewählten Feuerwehr (z. B. "412303") oder leer.
	 *
	 * @return string
	 */
	public static function unit() {
		$ffid = (string) get_option( 'eib_feuerwehr', '' );
		return preg_match( '/^\d{5,8}$/', $ffid ) ? $ffid : '';
	}

	/**
	 * Bezirkskennzahl der gewählten Feuerwehr (Stellen 2–3 der FFID) oder leer.
	 *
	 * @return string
	 */
	public static function unit_district() {
		$district = substr( self::unit(), 1, 2 );
		return isset( self::DISTRICTS[ $district ] ) ? $district : '';
	}

	/**
	 * Adresse auf feuerwehr.autos.
	 *
	 * @param string $path Pfad ohne führenden Schrägstrich.
	 * @return string
	 */
	public static function site_url( $path = '' ) {
		/**
		 * Basisadresse von feuerwehr.autos (Live-Karte, Kartenbilder), z. B. für eine Vorschau-Umgebung.
		 *
		 * @param string $base Adresse mit abschließendem Schrägstrich.
		 */
		$base = (string) apply_filters( 'eib_site_base', EIB_SITE_BASE );
		return trailingslashit( $base ) . ltrim( $path, '/' );
	}

	/** Hinweis, solange keine Feuerwehr gewählt ist. */
	public static function missing_unit_notice() {
		return '<p class="eib-empty">' . esc_html__( 'Keine Feuerwehr gewählt. Ein Administrator kann sie unter „EIB-Konfig“ einstellen.', 'einsatzberichte-oo' ) . '</p>';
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
				'meta_key'       => 'eib_enum', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- einmal je Seitenaufruf, nur IDs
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
		return isset( self::CATEGORIES[ $category ] ) ? self::CATEGORIES[ $category ][0] : self::CATEGORIES['SONSTIGE'][0];
	}

	/**
	 * Kategorie aus der API, unbekannte als SONSTIGE.
	 *
	 * @param string|null $category Kategorie aus der API.
	 * @return string
	 */
	public static function category( $category ) {
		return isset( self::CATEGORIES[ $category ] ) ? (string) $category : 'SONSTIGE';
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
		return ! empty( $incident['kategorie_text'] ) ? (string) $incident['kategorie_text'] : __( 'Einsatz', 'einsatzberichte-oo' );
	}
}

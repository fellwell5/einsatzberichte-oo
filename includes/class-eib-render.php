<?php
/**
 * Gemeinsame Ausgabe für Blöcke, Widgets und Shortcodes.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Erzeugt das HTML der Einsatzlisten, der Statistik und der Rahmen. Alle Ausgaben sind escaped; das CSS greift nur
 * innerhalb der Klasse „eib“.
 */
class EIB_Render {

	const STYLE = 'eib-app';

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	/** Stil und Skript registrieren; geladen werden sie erst, wenn ein Block, Widget oder Shortcode ausgegeben wird. */
	public static function register_assets() {
		wp_register_style( self::STYLE, plugins_url( 'css/app.css', EIB_PLUGIN_FILE ), array(), self::version( 'css/app.css' ) );
		wp_register_script( 'eib-jahresuebersicht', plugins_url( 'js/jahresuebersicht.js', EIB_PLUGIN_FILE ), array(), self::version( 'js/jahresuebersicht.js' ), true );
	}

	/**
	 * Versionsnummer einer Datei für den Browser-Cache.
	 *
	 * @param string $file Pfad relativ zum Plugin.
	 * @return string
	 */
	public static function version( $file ) {
		$time = file_exists( EIB_PLUGIN_DIR . $file ) ? filemtime( EIB_PLUGIN_DIR . $file ) : 0;
		return EIB_PLUGIN_VERSION . '.' . $time;
	}

	/**
	 * Lädt den Stil schon im Kopf der Seite, wenn absehbar ist, dass er gebraucht wird (sonst erst beim Ausgeben).
	 */
	public static function maybe_enqueue() {
		// Block-Themes zeigen klassische Seitenleisten nicht an; Widgets aus einem früheren Theme bleiben dort aber
		// „aktiv“. Wird ein Widget doch ausgegeben (Block „Legacy-Widget“), lädt wrap() den Stil beim Rendern.
		$widgets = wp_is_block_theme() ? array() : array( 'eib_widget_last', 'eib_widget_lfd', 'eib_widget_stats', 'eib_widget_map' );
		foreach ( $widgets as $widget ) {
			if ( is_active_widget( false, false, $widget ) ) {
				wp_enqueue_style( self::STYLE );
				return;
			}
		}
		$post = get_post();
		if ( is_singular() && $post instanceof WP_Post ) {
			if ( false !== strpos( $post->post_content, '<!-- wp:einsatzberichte-oo/' ) || false !== strpos( $post->post_content, '[eib_' ) ) {
				wp_enqueue_style( self::STYLE );
			}
		}
	}

	/**
	 * Rahmen um jede Ausgabe: Wrapper-Klasse, Farbschema und optional eine Überschrift.
	 *
	 * @param string $type    Art, z. B. "last" (wird zur Klasse eib-last); mehrere durch Leerzeichen getrennt.
	 * @param string $inner   Inhalt (bereits escaped).
	 * @param array  $options Mit „titel“ und „farbschema“ (auto, hell, dunkel).
	 * @param string $wrapper Attribute des äußeren Elements (z. B. von get_block_wrapper_attributes()), sonst leer.
	 * @param string $action  Link rechts in der Kopfzeile (bereits escaped), optional.
	 * @return string
	 */
	public static function wrap( $type, $inner, array $options, $wrapper = '', $action = '' ) {
		wp_enqueue_style( self::STYLE );
		$classes = array( 'eib' );
		foreach ( explode( ' ', $type ) as $part ) {
			$classes[] = 'eib-' . sanitize_html_class( $part );
		}
		$scheme = $options['farbschema'] ?? 'auto';
		if ( 'hell' === $scheme ) {
			$classes[] = 'eib--light';
		} elseif ( 'dunkel' === $scheme ) {
			$classes[] = 'eib--dark';
		}
		$title = trim( (string) ( $options['titel'] ?? '' ) );
		$head  = '';
		if ( '' !== $title || '' !== $action ) {
			$head = '<div class="eib-card__head">' . ( '' !== $title ? '<h2 class="eib-card__title">' . esc_html( $title ) . '</h2>' : '<span></span>' ) . $action . '</div>';
		}
		$open = '' !== $wrapper ? '<div ' . $wrapper . '>' : '<div>';
		return $open . '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"><div class="eib-card">' . $head . $inner . '</div></div></div>';
	}

	/**
	 * Kleines Symbol als Inline-SVG (Strichstärke und Farbe vom Text).
	 *
	 * @param string $name Name des Symbols.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'pin'      => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
			'units'    => '<path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="8" r="3.5"/><path d="M20 20v-1.5a3.5 3.5 0 0 0-2.5-3.35M15.5 4.6a3.5 3.5 0 0 1 0 6.8"/>',
			'report'   => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
			'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
			'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="eib-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Link rechts in der Kopfzeile.
	 *
	 * @param string $url  Ziel.
	 * @param string $text Text.
	 * @return string
	 */
	public static function head_link( $url, $text ) {
		return '<a class="eib-card__more" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>';
	}

	/**
	 * Hinweistext in der Karte.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function notice( $text ) {
		return '<p class="eib-empty">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Ein Einsatz als Zeile.
	 *
	 * @param array  $incident Einsatz aus der API.
	 * @param array  $options  Schalter: zeigeDatum, zeigeFarben, zeigeOrt, zeigeFeuerwehren, zeigeBerichtSymbol.
	 * @param string $url      Ziel des Links oder leer.
	 * @param bool   $report   Ob das Ziel ein Bericht auf dieser Website ist.
	 * @return string
	 */
	public static function item( array $incident, array $options, $url = '', $report = false ) {
		$category = EIB_Incidents::category( $incident['kategorie'] ?? null );
		$labels   = EIB_Incidents::labels();
		$level    = (int) ( $incident['alarmstufe'] ?? 0 );
		$running  = 'laufend' === ( $incident['status'] ?? '' );
		$classes  = 'eib-item eib-cat-' . strtolower( $category ) . ( empty( $options['zeigeFarben'] ) ? ' eib-item--plain' : '' ) . ( $running ? ' eib-item--running' : '' );

		/* translators: 1: Einsatzart, 2: Alarmstufe. */
		$badge_title = sprintf( __( '%1$s, Alarmstufe %2$d', 'einsatzberichte-oo' ), $labels[ $category ][0], $level );
		$badge       = '<span class="eib-badge" title="' . esc_attr( $badge_title ) . '"><span class="screen-reader-text">' . esc_html( $badge_title ) . '</span>'
			. ( $level > 0 ? '<span aria-hidden="true">' . esc_html( (string) $level ) . '</span>' : '' ) . '</span>';

		$title = esc_html( EIB_Incidents::title( $incident ) );
		if ( '' !== $url ) {
			$title = '<a href="' . esc_url( $url ) . '"' . ( $report ? '' : ' target="_blank" rel="noopener"' ) . '>' . $title . '</a>';
		}
		$chips = '';
		if ( $running ) {
			$chips .= '<span class="eib-chip eib-chip--running"><span class="eib-pulse" aria-hidden="true"></span>' . esc_html__( 'laufend', 'einsatzberichte-oo' ) . '</span>';
		}
		if ( $report && ! empty( $options['zeigeBerichtSymbol'] ) ) {
			$chips .= '<span class="eib-chip eib-chip--report" title="' . esc_attr__( 'Bericht vorhanden', 'einsatzberichte-oo' ) . '">' . self::icon( 'report' ) . esc_html__( 'Bericht', 'einsatzberichte-oo' ) . '</span>';
		}

		$meta = array();
		if ( ! empty( $options['zeigeOrt'] ) && ! empty( $incident['ort'] ) ) {
			$meta[] = self::icon( 'pin' ) . esc_html( (string) $incident['ort'] );
		}
		if ( ! empty( $options['zeigeFeuerwehren'] ) ) {
			$count = count( $incident['feuerwehren'] ?? array() );
			if ( $count > 0 ) {
				/* translators: %d: Anzahl der Feuerwehren. */
				$meta[] = self::icon( 'units' ) . esc_html( sprintf( _n( '%d Feuerwehr', '%d Feuerwehren', $count, 'einsatzberichte-oo' ), $count ) );
			}
		}
		$time = '';
		if ( ! empty( $options['zeigeDatum'] ) && ! empty( $incident['beginn'] ) ) {
			$time = '<time class="eib-item__time" datetime="' . esc_attr( (string) $incident['beginn'] ) . '"><span>' . esc_html( EIB_Incidents::date( $incident['beginn'], 'd.m.Y' ) ) . '</span><span>'
				. esc_html( EIB_Incidents::date( $incident['beginn'], 'H:i' ) ) . '</span></time>';
		}

		return '<li class="' . esc_attr( $classes ) . '">' . $badge . '<div class="eib-item__body"><div class="eib-item__title">' . $title . $chips . '</div>'
			. ( array() === $meta ? '' : '<div class="eib-item__meta"><span>' . implode( '</span><span>', $meta ) . '</span></div>' ) . '</div>' . $time . '</li>';
	}

	/**
	 * Letzte Einsätze der eigenen Feuerwehr.
	 *
	 * @param array  $options Siehe block.json von „letzte-einsaetze“.
	 * @param string $wrapper Attribute des äußeren Elements.
	 * @return string
	 */
	public static function last( array $options, $wrapper = '' ) {
		$unit = EIB_Incidents::unit();
		if ( '' === $unit ) {
			return self::wrap( 'last', EIB_Incidents::missing_unit_notice(), $options, $wrapper );
		}
		$data   = EIB_Api::get(
			'einsaetze',
			array(
				'feuerwehr' => $unit,
				'pro_seite' => 50,
			)
		);
		$linked = EIB_Incidents::linked_posts();
		$limit  = max( 1, min( 50, (int) ( $options['anzahl'] ?? 3 ) ) );
		$items  = '';
		$shown  = 0;
		foreach ( ( $data['daten'] ?? array() ) as $incident ) {
			$post_id = $linked[ (string) ( $incident['nummer'] ?? '' ) ] ?? null;
			if ( ! $post_id && empty( $options['zeigeOhneBericht'] ) ) {
				continue;
			}
			$items .= self::item( $incident, $options + array( 'zeigeOrt' => true ), $post_id ? get_permalink( $post_id ) : '', (bool) $post_id );
			if ( ++$shown >= $limit ) {
				break;
			}
		}
		if ( null === $data ) {
			$inner = self::notice( __( 'Die Einsätze konnten gerade nicht geladen werden.', 'einsatzberichte-oo' ) );
		} elseif ( '' === $items ) {
			$inner = self::notice( __( 'Keine Einsätze gefunden.', 'einsatzberichte-oo' ) );
		} else {
			$inner = '<ul class="eib-items">' . $items . '</ul>';
		}
		return self::wrap( 'last', $inner, $options, $wrapper );
	}

	/**
	 * Laufende Einsätze in Oberösterreich oder im Bezirk der eigenen Feuerwehr.
	 *
	 * @param array  $options Siehe block.json von „laufende-einsaetze“.
	 * @param string $wrapper Attribute des äußeren Elements.
	 * @return string
	 */
	public static function running( array $options, $wrapper = '' ) {
		$data      = EIB_Api::get( 'laufend', array(), 120 );
		$incidents = $data['daten'] ?? array();
		$district  = ! empty( $options['nurBezirk'] ) ? EIB_Incidents::unit_district() : '';
		if ( '' !== $district ) {
			$incidents = array_filter(
				$incidents,
				static function ( $incident ) use ( $district ) {
					return ( $incident['bezirk']['kuerzel'] ?? '' ) === $district;
				}
			);
		}
		$incidents = array_slice( $incidents, 0, max( 1, min( 50, (int) ( $options['anzahl'] ?? 5 ) ) ) );
		if ( null === $data ) {
			$inner = self::notice( __( 'Die Einsätze konnten gerade nicht geladen werden.', 'einsatzberichte-oo' ) );
		} elseif ( array() === $incidents ) {
			$inner = self::notice( '' !== $district ? __( 'Gerade keine laufenden Einsätze im Bezirk.', 'einsatzberichte-oo' ) : __( 'Gerade keine laufenden Einsätze in Oberösterreich.', 'einsatzberichte-oo' ) );
		} else {
			$inner = '<ul class="eib-items">';
			foreach ( $incidents as $incident ) {
				$url    = ! empty( $options['verlinken'] ) && ! empty( $incident['url'] ) ? (string) $incident['url'] : '';
				$inner .= self::item( $incident, $options + array( 'zeigeOrt' => true ), $url );
			}
			$inner .= '</ul>';
		}
		$action = self::head_link( EIB_Incidents::site_url( 'karte' ), __( 'Karte', 'einsatzberichte-oo' ) );
		return self::wrap( 'running', $inner, $options, $wrapper, $action );
	}

	/**
	 * Statistik eines Jahres der eigenen Feuerwehr.
	 *
	 * @param array  $options Siehe block.json von „statistik“.
	 * @param string $wrapper Attribute des äußeren Elements.
	 * @return string
	 */
	public static function stats( array $options, $wrapper = '' ) {
		$current          = (int) wp_date( 'Y' );
		$year             = (int) ( $options['jahr'] ?? 0 );
		$year             = $year >= EIB_Overview::FIRST_YEAR && $year <= $current ? $year : $current;
		$options['titel'] = str_replace( '{year}', (string) $year, (string) ( $options['titel'] ?? '' ) );

		$unit = EIB_Incidents::unit();
		if ( '' === $unit ) {
			return self::wrap( 'stats', EIB_Incidents::missing_unit_notice(), $options, $wrapper );
		}
		$data = EIB_Api::get( 'feuerwehren/' . $unit . '/statistik', array( 'jahr' => $year ), $year === $current ? 600 : DAY_IN_SECONDS );
		if ( null === $data || ! isset( $data['daten']['gesamt'] ) ) {
			return self::wrap( 'stats', self::notice( __( 'Die Statistik konnte gerade nicht geladen werden.', 'einsatzberichte-oo' ) ), $options, $wrapper );
		}
		$total = (int) $data['daten']['gesamt'];
		if ( 0 === $total ) {
			$text = $year === $current ? __( 'Dieses Jahr gab es noch keine Einsätze.', 'einsatzberichte-oo' ) : __( 'In diesem Jahr gab es keine Einsätze.', 'einsatzberichte-oo' );
			return self::wrap( 'stats', self::notice( $text ), $options, $wrapper );
		}

		$counts = array();
		foreach ( array_keys( EIB_Incidents::CATEGORIES ) as $key ) {
			$counts[ $key ] = (int) ( $data['daten']['kategorien'][ $key ] ?? 0 );
		}
		$inner = '<div class="eib-total"><strong>' . esc_html( number_format_i18n( $total ) ) . '</strong><span>'
			/* translators: %d: Jahr. */
			. esc_html( sprintf( _n( 'Einsatz im Jahr %d', 'Einsätze im Jahr %d', $total, 'einsatzberichte-oo' ), $year ) ) . '</span></div>';
		$inner .= self::bar( $counts, $total );
		$inner .= self::tiles( $counts );

		if ( ! empty( $options['zeigeMonate'] ) && ! empty( $data['daten']['monate'] ) && is_array( $data['daten']['monate'] ) ) {
			$inner .= self::months( $data['daten']['monate'], $year );
		}
		return self::wrap( 'stats', $inner, $options, $wrapper );
	}

	/**
	 * Gestapelter Balken nach Einsatzart.
	 *
	 * @param array<string, int> $counts Anzahl je Kategorie.
	 * @param int                $total  Summe.
	 * @return string
	 */
	public static function bar( array $counts, $total ) {
		$html = '<div class="eib-bar" aria-hidden="true">';
		foreach ( $counts as $key => $count ) {
			if ( $count > 0 ) {
				$html .= '<span class="eib-cat-' . esc_attr( strtolower( $key ) ) . '" style="width:' . esc_attr( (string) round( 100 * $count / max( 1, $total ), 2 ) ) . '%"></span>';
			}
		}
		return $html . '</div>';
	}

	/**
	 * Kacheln mit Zahl je Einsatzart (nur Arten mit Einsätzen).
	 *
	 * @param array<string, int> $counts Anzahl je Kategorie.
	 * @return string
	 */
	public static function tiles( array $counts ) {
		$labels = EIB_Incidents::labels();
		$html   = '<ul class="eib-tiles">';
		foreach ( $counts as $key => $count ) {
			if ( 0 === $count ) {
				continue;
			}
			$html .= '<li class="eib-tile eib-cat-' . esc_attr( strtolower( $key ) ) . '"><span class="eib-dot" aria-hidden="true"></span><strong>' . esc_html( number_format_i18n( $count ) ) . '</strong><span>'
				. esc_html( 1 === $count ? $labels[ $key ][0] : $labels[ $key ][1] ) . '</span></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Säulen je Monat.
	 *
	 * @param array $months Monat (1–12) => Anzahl.
	 * @param int   $year   Jahr.
	 * @return string
	 */
	public static function months( array $months, $year ) {
		$max  = max( 1, max( array_map( 'intval', $months ) ) );
		$html = '<div class="eib-months" role="img" aria-label="' . esc_attr__( 'Einsätze je Monat', 'einsatzberichte-oo' ) . '">';
		for ( $month = 1; $month <= 12; $month++ ) {
			$count = (int) ( $months[ $month ] ?? $months[ (string) $month ] ?? 0 );
			$name  = wp_date( 'M', (int) gmmktime( 12, 0, 0, $month, 15, (int) $year ) );
			$html .= '<div class="eib-month" title="' . esc_attr( $name . ': ' . $count ) . '"><span class="eib-month__track"><span class="eib-month__value">' . ( $count > 0 ? esc_html( (string) $count ) : '' ) . '</span>'
				. '<span class="eib-month__bar" style="height:' . esc_attr( (string) round( 80 * $count / $max, 1 ) ) . '%"></span></span><span class="eib-month__label">' . esc_html( mb_substr( $name, 0, 3 ) ) . '</span></div>';
		}
		return $html . '</div>';
	}

	/**
	 * Ringdiagramm als SVG.
	 *
	 * @param array<string, int> $counts Anzahl je Kategorie.
	 * @param int                $total  Summe.
	 * @return string
	 */
	public static function donut( array $counts, $total ) {
		$radius = 15.9155; // Umfang 100.
		$offset = 25.0;    // Beginn oben.
		$html   = '<svg class="eib-donut__svg" viewBox="0 0 42 42" aria-hidden="true" focusable="false"><circle class="eib-donut__track" cx="21" cy="21" r="' . $radius . '" fill="none" stroke-width="6"/>';
		foreach ( $counts as $key => $count ) {
			if ( $count <= 0 || $total <= 0 ) {
				continue;
			}
			$share   = 100 * $count / $total;
			$html   .= '<circle class="eib-cat-' . esc_attr( strtolower( $key ) ) . '" cx="21" cy="21" r="' . $radius . '" fill="none" stroke-width="6" stroke-dasharray="'
				. esc_attr( round( $share, 3 ) . ' ' . round( 100 - $share, 3 ) ) . '" stroke-dashoffset="' . esc_attr( (string) round( $offset, 3 ) ) . '"/>';
			$offset -= $share;
		}
		return $html . '</svg>';
	}
}

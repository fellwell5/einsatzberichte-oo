<?php
/**
 * Bericht-Links an feuerwehr.autos melden.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meldet veröffentlichte Beiträge mit Einsatznummer (eib_enum) über PUT /v1/berichte/{guid} und entfernt sie mit
 * DELETE, sobald sie nicht mehr öffentlich sind oder die Nummer fehlt. Kennung (guid) ist die Beitrags-ID. Der Stand
 * je Beitrag liegt im Feld eib_bericht. Was nicht sofort klappt (Limit, Netz), erledigt ein Abgleich in Stapeln über
 * WP-Cron.
 */
class EIB_Reports {

	const META  = 'eib_bericht';
	const QUEUE = 'eib_reports_queue';
	const CRON  = 'eib_reports_batch';

	/** Anfragen je Stapel (die API erlaubt 30 je Minute). */
	const BATCH = 20;

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'wp_after_insert_post', array( __CLASS__, 'after_save' ), 20, 1 );
		add_action( 'before_delete_post', array( __CLASS__, 'before_delete' ) );
		add_action( self::CRON, array( __CLASS__, 'run_batch' ) );
		add_action( 'admin_post_eib_sync', array( __CLASS__, 'sync_now' ) );
	}

	/**
	 * Nach dem Speichern eines Beitrags (auch nach dem Speichern der Metabox).
	 *
	 * @param int $post_id Beitrag.
	 */
	public static function after_save( $post_id ) {
		if ( ! EIB_Connection::is_connected() || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$number = (string) get_post_meta( $post_id, 'eib_enum', true );
		if ( '' === $number && ! get_post_meta( $post_id, self::META, true ) ) {
			return; // nie gemeldet, keine Nummer: nichts zu tun.
		}
		self::sync_post( $post_id );
	}

	/**
	 * Vor dem endgültigen Löschen.
	 *
	 * @param int $post_id Beitrag.
	 */
	public static function before_delete( $post_id ) {
		if ( EIB_Connection::is_connected() && get_post_meta( $post_id, self::META, true ) ) {
			$result = EIB_Connection::request( 'DELETE', 'berichte/' . rawurlencode( (string) $post_id ) );
			if ( ! in_array( $result['code'], array( 204, 404 ), true ) ) {
				self::enqueue( 'd:' . $post_id );
			}
		}
	}

	/**
	 * Ob ein Beitrag gemeldet werden soll.
	 *
	 * @param WP_Post $post Beitrag.
	 * @return bool
	 */
	public static function should_report( $post ) {
		return 'publish' === $post->post_status && '' === $post->post_password && is_post_type_viewable( $post->post_type )
			&& (bool) preg_match( '/^E\d{6,12}$/', (string) get_post_meta( $post->ID, 'eib_enum', true ) );
	}

	/**
	 * Inhalt der Meldung.
	 *
	 * @param WP_Post $post Beitrag.
	 * @return array
	 */
	public static function payload( $post ) {
		$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( excerpt_remove_blocks( strip_shortcodes( $post->post_content ) ), 55, '…' );
		$body    = array(
			'nummer'          => (string) get_post_meta( $post->ID, 'eib_enum', true ),
			'url'             => (string) get_permalink( $post ),
			'titel'           => mb_substr( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ), 0, 255 ),
			'auszug'          => mb_substr( html_entity_decode( wp_strip_all_tags( $excerpt ), ENT_QUOTES, 'UTF-8' ), 0, 2000 ),
			'veroeffentlicht' => (string) get_post_time( 'c', true, $post ),
		);
		$image   = (string) get_the_post_thumbnail_url( $post, 'large' );
		if ( '' !== $image && self::same_host( $image, $body['url'] ) ) {
			$body['bild'] = $image;
		}
		/**
		 * Meldung eines Berichts an feuerwehr.autos vor dem Senden anpassen.
		 *
		 * @param array   $body Felder nummer, url, titel, auszug, veroeffentlicht und optional bild.
		 * @param WP_Post $post Beitrag.
		 */
		return (array) apply_filters( 'eib_report_payload', $body, $post );
	}

	/**
	 * Beitrag melden oder entfernen.
	 *
	 * @param int  $post_id Beitrag.
	 * @param bool $force   Auch melden, wenn sich nichts geändert hat.
	 * @return string Ergebnis: ok, entfernt, fehler, ausstehend, unveraendert, getrennt.
	 */
	public static function sync_post( $post_id, $force = false ) {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return 'fehler';
		}
		if ( ! EIB_Connection::is_connected() ) {
			return 'getrennt';
		}
		$state = get_post_meta( $post_id, self::META, true );
		$state = is_array( $state ) ? $state : array();

		if ( ! self::should_report( $post ) ) {
			if ( array() === $state ) {
				return 'unveraendert';
			}
			$result = EIB_Connection::request( 'DELETE', 'berichte/' . rawurlencode( (string) $post_id ) );
			if ( in_array( $result['code'], array( 204, 404 ), true ) ) {
				delete_post_meta( $post_id, self::META );
				return 'entfernt';
			}
			return self::failed( $post_id, $state, $result );
		}

		$body = self::payload( $post );
		$hash = md5( (string) wp_json_encode( $body ) );
		if ( ! $force && ( $state['status'] ?? '' ) === 'ok' && ( $state['hash'] ?? '' ) === $hash ) {
			return 'unveraendert';
		}
		$result = EIB_Connection::request( 'PUT', 'berichte/' . rawurlencode( (string) $post_id ), $body );
		if ( 422 === $result['code'] && isset( $body['bild'], $result['data']['errors']['bild'] ) ) {
			unset( $body['bild'] ); // z. B. Bild auf einem CDN: ohne Bild melden.
			$result = EIB_Connection::request( 'PUT', 'berichte/' . rawurlencode( (string) $post_id ), $body );
		}
		if ( in_array( $result['code'], array( 200, 201 ), true ) ) {
			update_post_meta(
				$post_id,
				self::META,
				array(
					'status'  => 'ok',
					'nummer'  => $body['nummer'],
					'hash'    => $hash,
					'einsatz' => esc_url_raw( (string) ( $result['data']['daten']['einsatz'] ?? '' ) ),
					'zeit'    => time(),
				)
			);
			return 'ok';
		}
		return self::failed( $post_id, $state + array( 'nummer' => $body['nummer'] ), $result );
	}

	/**
	 * Fehlschlag merken; vorübergehende Fehler kommen in die Warteschlange.
	 *
	 * @param int   $post_id Beitrag.
	 * @param array $state   Bisheriger Stand.
	 * @param array $result  Ergebnis von EIB_Connection::request().
	 * @return string
	 */
	private static function failed( $post_id, array $state, array $result ) {
		$code      = $result['code'];
		$temporary = 0 === $code || 429 === $code || $code >= 500;
		if ( 422 === $code && ! empty( $result['data']['errors'] ) && is_array( $result['data']['errors'] ) ) {
			$first   = reset( $result['data']['errors'] );
			$message = is_array( $first ) ? (string) reset( $first ) : (string) $first;
		} elseif ( ! empty( $result['data']['fehler'] ) ) {
			$message = (string) $result['data']['fehler'];
		} elseif ( $temporary ) {
			$message = __( 'feuerwehr.autos ist gerade nicht erreichbar, es wird später erneut versucht.', 'einsatzberichte-oo' );
		} else {
			/* translators: %d: HTTP-Status. */
			$message = sprintf( __( 'Fehler %d beim Melden.', 'einsatzberichte-oo' ), $code );
		}
		$state['status']  = $temporary ? 'ausstehend' : 'fehler';
		$state['meldung'] = sanitize_text_field( $message );
		$state['zeit']    = time();
		unset( $state['hash'] );
		update_post_meta( $post_id, self::META, $state );
		if ( $temporary ) {
			self::enqueue( (string) $post_id, $result['retry'] );
		}
		return $state['status'];
	}

	/** Abgleich starten: erst GET /berichte, dann fehlende melden und verwaiste entfernen. */
	public static function queue_all() {
		update_option( self::QUEUE, array( 'abgleich' ), false );
		self::schedule( 0 );
	}

	/** Warteschlange leeren (beim Trennen). */
	public static function clear_queue() {
		delete_option( self::QUEUE );
		wp_clear_scheduled_hook( self::CRON );
	}

	/**
	 * Eintrag in die Warteschlange.
	 *
	 * @param string $item  Beitrags-ID oder „d:{guid}“ zum Entfernen.
	 * @param int    $delay Sekunden bis zum nächsten Versuch.
	 */
	private static function enqueue( $item, $delay = 0 ) {
		$queue = self::queue();
		if ( ! in_array( $item, $queue, true ) ) {
			$queue[] = $item;
			update_option( self::QUEUE, $queue, false );
		}
		self::schedule( max( 60, (int) $delay ) );
	}

	/**
	 * Warteschlange.
	 *
	 * @return string[]
	 */
	public static function queue() {
		$queue = get_option( self::QUEUE, array() );
		return is_array( $queue ) ? array_values( array_map( 'strval', $queue ) ) : array();
	}

	/**
	 * Nächsten Stapel einplanen.
	 *
	 * @param int $delay Sekunden.
	 */
	private static function schedule( $delay ) {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + $delay, self::CRON );
		}
	}

	/** Knopf „Jetzt abgleichen“: Abgleich starten und den ersten Stapel gleich ausführen. */
	public static function sync_now() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlen die Rechte.', 'einsatzberichte-oo' ), 403 );
		}
		check_admin_referer( 'eib_sync' );
		self::queue_all();
		wp_clear_scheduled_hook( self::CRON );
		self::run_batch();
		wp_safe_redirect( add_query_arg( 'eib_status', 'abgleich', admin_url( 'admin.php?page=' . EIB_Settings::PAGE ) ) );
		exit;
	}

	/** Einen Stapel der Warteschlange abarbeiten. */
	public static function run_batch() {
		if ( ! EIB_Connection::is_connected() ) {
			return;
		}
		$requests = 0;
		while ( $requests < self::BATCH ) {
			$queue = self::queue();
			if ( array() === $queue ) {
				return;
			}
			$item = array_shift( $queue );
			update_option( self::QUEUE, $queue, false );
			++$requests;

			if ( 'abgleich' === $item ) {
				if ( ! self::plan_sync() ) {
					array_unshift( $queue, 'abgleich' );
					update_option( self::QUEUE, $queue, false );
					break;
				}
				continue;
			}
			if ( 0 === strpos( $item, 'd:' ) ) {
				$result = EIB_Connection::request( 'DELETE', 'berichte/' . rawurlencode( substr( $item, 2 ) ) );
				if ( ! in_array( $result['code'], array( 204, 404, 401, 403 ), true ) ) {
					$queue[] = $item;
					update_option( self::QUEUE, $queue, false );
					break;
				}
				continue;
			}
			$status = self::sync_post( (int) $item );
			if ( 'unveraendert' === $status ) {
				--$requests; // ohne Anfrage.
			} elseif ( 'ausstehend' === $status || 'getrennt' === $status ) {
				break;
			}
		}
		if ( array() !== self::queue() ) {
			self::schedule( 65 );
		}
	}

	/**
	 * Abgleich planen: Stand auf feuerwehr.autos holen, Unterschiede in die Warteschlange.
	 *
	 * @return bool Erfolg.
	 */
	private static function plan_sync() {
		$result = EIB_Connection::request( 'GET', 'berichte' );
		if ( 200 !== $result['code'] || ! isset( $result['data']['daten'] ) ) {
			return false;
		}
		$remote = array();
		foreach ( (array) $result['data']['daten'] as $report ) {
			if ( isset( $report['guid'] ) ) {
				$remote[ (string) $report['guid'] ] = $report;
			}
		}
		$posts = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'meta_key'       => 'eib_enum', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- nur beim Abgleich
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$queue = self::queue();
		$local = array();
		foreach ( $posts as $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$guid = (string) $post_id;
			if ( ! self::should_report( $post ) ) {
				if ( isset( $remote[ $guid ] ) ) {
					$queue[] = 'd:' . $guid;
				}
				delete_post_meta( $post_id, self::META );
				$local[ $guid ] = true;
				continue;
			}
			$local[ $guid ] = true;
			$body           = self::payload( $post );
			$same           = isset( $remote[ $guid ] ) && ( $remote[ $guid ]['nummer'] ?? '' ) === $body['nummer'] && ( $remote[ $guid ]['url'] ?? '' ) === $body['url']
				&& ( $remote[ $guid ]['titel'] ?? '' ) === $body['titel'];
			if ( $same ) {
				update_post_meta(
					$post_id,
					self::META,
					array(
						'status'  => 'ok',
						'nummer'  => $body['nummer'],
						'hash'    => md5( (string) wp_json_encode( $body ) ),
						'einsatz' => esc_url_raw( (string) ( $remote[ $guid ]['einsatz'] ?? '' ) ),
						'zeit'    => time(),
					)
				);
			} else {
				delete_post_meta( $post_id, self::META );
				$queue[] = $guid;
			}
		}
		foreach ( array_keys( $remote ) as $guid ) {
			if ( ! isset( $local[ (string) $guid ] ) ) {
				$queue[] = 'd:' . $guid; // Beitrag gibt es hier nicht mehr.
			}
		}
		update_option( self::QUEUE, array_values( array_unique( $queue ) ), false );
		update_option( 'eib_reports_last_sync', time(), false );
		return true;
	}

	/**
	 * Zahlen für die Einstellungsseite.
	 *
	 * @return array{ok: int, fehler: int, ausstehend: int, fehlerliste: array<int, string>}
	 */
	public static function stats() {
		$stats = array(
			'ok'          => 0,
			'fehler'      => 0,
			'ausstehend'  => count( array_diff( self::queue(), array( 'abgleich' ) ) ),
			'fehlerliste' => array(),
		);
		$posts = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- nur auf der Einstellungsseite
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post_id ) {
			$state = get_post_meta( $post_id, self::META, true );
			if ( ! is_array( $state ) ) {
				continue;
			}
			if ( 'ok' === ( $state['status'] ?? '' ) ) {
				++$stats['ok'];
			} elseif ( 'fehler' === ( $state['status'] ?? '' ) ) {
				++$stats['fehler'];
				$stats['fehlerliste'][ (int) $post_id ] = (string) ( $state['meldung'] ?? '' );
			}
		}
		return $stats;
	}

	/**
	 * Gleicher Host („www.“ egal).
	 *
	 * @param string $a Adresse.
	 * @param string $b Adresse.
	 * @return bool
	 */
	private static function same_host( $a, $b ) {
		$host_a = wp_parse_url( $a, PHP_URL_HOST );
		$host_b = wp_parse_url( $b, PHP_URL_HOST );
		if ( ! is_string( $host_a ) || ! is_string( $host_b ) ) {
			return false;
		}
		return preg_replace( '/^www\./', '', strtolower( $host_a ) ) === preg_replace( '/^www\./', '', strtolower( $host_b ) );
	}
}

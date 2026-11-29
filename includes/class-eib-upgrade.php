<?php
/**
 * Schritte nach einem Update und Hinweis zum Verbinden.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nach einem (auch automatischen) Update: API-Schlüssel anfordern, falls eine Feuerwehr gewählt ist und noch keiner
 * da ist (bisher erst beim Speichern der Einstellungen). Dazu ein ausblendbarer Hinweis auf dem Dashboard und der
 * Plugin-Seite, die Website mit feuerwehr.autos zu verbinden.
 */
class EIB_Upgrade {

	const VERSION_OPTION = 'eib_version';
	const CRON           = 'eib_after_update';
	const DISMISSED      = 'eib_notice_verbinden_ausgeblendet';

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( self::CRON, array( __CLASS__, 'after_update' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_eib_dismiss_notice', array( __CLASS__, 'dismiss' ) );
	}

	/**
	 * Gespeicherte Version mit der installierten vergleichen; bei einem Wechsel die Schritte im Hintergrund einplanen,
	 * damit kein Seitenaufruf auf die API warten muss.
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::VERSION_OPTION ) === EIB_PLUGIN_VERSION ) {
			return;
		}
		update_option( self::VERSION_OPTION, EIB_PLUGIN_VERSION );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time(), self::CRON );
		}
	}

	/** Schritte nach dem Update. */
	public static function after_update() {
		if ( '' !== EIB_Incidents::unit() ) {
			EIB_Api::ensure_key(); // tut nichts, wenn schon ein Schlüssel oder eine Verbindung da ist.
		}
	}

	/**
	 * Ob der Hinweis zum Verbinden gezeigt wird: nur für Administratoren, mit gewählter Feuerwehr, ohne Verbindung,
	 * nicht ausgeblendet, und nur auf dem Dashboard und der Plugin-Seite.
	 *
	 * @return bool
	 */
	private static function show_notice() {
		if ( ! current_user_can( 'manage_options' ) || '' === EIB_Incidents::unit() || EIB_Connection::is_connected() ) {
			return false;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return false;
		}
		return ! get_user_meta( get_current_user_id(), self::DISMISSED, true );
	}

	/** Hinweis „Jetzt mit feuerwehr.autos verbinden“. */
	public static function notice() {
		if ( ! self::show_notice() ) {
			return;
		}
		$connection = EIB_Connection::get();
		$revoked    = ! empty( $connection['getrennt'] );
		$settings   = admin_url( 'admin.php?page=' . EIB_Settings::PAGE . '#eib-verbindung' );
		$dismiss    = wp_nonce_url( admin_url( 'admin-post.php?action=eib_dismiss_notice' ), 'eib_dismiss_notice' );
		?>
		<div class="notice <?php echo esc_attr( $revoked ? 'notice-warning' : 'notice-info' ); ?>">
			<p>
				<strong><?php esc_html_e( 'Einsatzberichte OÖ', 'einsatzberichte-oo' ); ?>:</strong>
				<?php
				if ( $revoked ) {
					esc_html_e( 'Die Verbindung mit feuerwehr.autos wurde getrennt. Verbindet die Website neu, damit eure Berichte weiter bei den Einsätzen erscheinen.', 'einsatzberichte-oo' );
				} else {
					esc_html_e( 'Verbindet eure Website mit feuerwehr.autos, damit eure Einsatzberichte direkt bei den Einsätzen auf feuerwehr.autos erscheinen. Das macht einmalig die Verwaltung eurer Feuerwehr.', 'einsatzberichte-oo' );
				}
				?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $settings ); ?>"><?php esc_html_e( 'Jetzt verbinden', 'einsatzberichte-oo' ); ?></a>
				<a class="button button-secondary" href="<?php echo esc_url( EIB_Incidents::site_url( 'fuer-feuerwehren' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Mehr erfahren', 'einsatzberichte-oo' ); ?></a>
				<a href="<?php echo esc_url( $dismiss ); ?>" style="margin-left: 8px;"><?php esc_html_e( 'Ausblenden', 'einsatzberichte-oo' ); ?></a>
			</p>
		</div>
		<?php
	}

	/** Hinweis für den angemeldeten Administrator dauerhaft ausblenden. */
	public static function dismiss() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Dafür fehlen die Rechte.', 'einsatzberichte-oo' ), 403 );
		}
		check_admin_referer( 'eib_dismiss_notice' );
		update_user_meta( get_current_user_id(), self::DISMISSED, 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}

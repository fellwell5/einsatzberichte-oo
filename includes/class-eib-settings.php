<?php
/**
 * Einstellungsseite „EIB-Konfig“.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feuerwehr wählen, Statistik in der Jahresübersicht, Link zur EKM.
 */
class EIB_Settings {

	const PAGE = 'eib-konfig';

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'update_option_eib_feuerwehr', array( __CLASS__, 'unit_changed' ) );
		add_action( 'add_option_eib_feuerwehr', array( __CLASS__, 'unit_changed' ) );
	}

	/** Menüeintrag. */
	public static function menu() {
		add_menu_page( 'Einsatzberichte Einstellungen', 'EIB-Konfig', 'manage_options', self::PAGE, array( __CLASS__, 'render' ), 'dashicons-sos' );
	}

	/** Einstellungen mit Prüfung der Werte. */
	public static function register() {
		register_setting(
			'eib-settings-group',
			'eib_feuerwehr',
			array(
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					$value = sanitize_text_field( (string) $value );
					return preg_match( '/^\d{5,8}$/', $value ) ? $value : '';
				},
			)
		);
		register_setting(
			'eib-settings-group',
			'eib_jahres_stats',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			)
		);
		register_setting(
			'eib-settings-group',
			'eib_ekm_link',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			)
		);
	}

	/** Neue Feuerwehr: Zwischenspeicher leeren und, falls nötig, einen API-Schlüssel anfordern. */
	public static function unit_changed() {
		EIB_Api::flush();
		EIB_Api::ensure_key();
	}

	/**
	 * Select2 nur auf den eigenen Seiten laden.
	 *
	 * @param string $hook Aktuelle Admin-Seite.
	 */
	public static function assets( $hook ) {
		$ours = 'toplevel_page_' . self::PAGE === $hook || in_array( $hook, array( 'post.php', 'post-new.php' ), true );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( 'eib-select2', plugins_url( 'css/select2.min.css', EIB_PLUGIN_FILE ), array(), '4.0.6' );
		wp_enqueue_script( 'eib-select2', plugins_url( 'js/select2.min.js', EIB_PLUGIN_FILE ), array( 'jquery' ), '4.0.6', true );
	}

	/** Einstellungsseite. */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$units    = EIB_Api::get( 'feuerwehren', array(), DAY_IN_SECONDS );
		$selected = EIB_Incidents::unit();
		?>
		<div class="wrap">
			<h1>Einsatzberichte Einstellungen</h1>
			<?php if ( null === $units ) : ?>
				<div class="notice notice-error"><p>Die Liste der Feuerwehren konnte nicht geladen werden. Bitte später erneut versuchen.</p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'eib-settings-group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="eib_feuerwehr">Feuerwehr</label></th>
						<td>
							<select id="eib_feuerwehr" name="eib_feuerwehr" style="width: 100%; max-width: 30rem;">
								<option value=""></option>
								<?php foreach ( ( $units['daten'] ?? array() ) as $unit ) : ?>
									<option value="<?php echo esc_attr( $unit['ffid'] ); ?>" <?php selected( $selected, $unit['ffid'] ); ?>>
										<?php echo esc_html( $unit['name'] . ( ! empty( $unit['bezirk']['name'] ) ? ' (' . $unit['bezirk']['name'] . ')' : '' ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">Jahresübersicht</th>
						<td><label><input type="checkbox" name="eib_jahres_stats" value="1" <?php checked( 1, (int) get_option( 'eib_jahres_stats', 0 ) ); ?>> Diagramm mit Einsatzarten anzeigen</label></td>
					</tr>
					<tr>
						<th scope="row">EKM</th>
						<td><label><input type="checkbox" name="eib_ekm_link" value="1" <?php checked( 1, (int) get_option( 'eib_ekm_link', 1 ) ); ?>> Link „EKM für diesen Einsatz erstellen“ beim Beitrag anzeigen</label></td>
					</tr>
				</table>
				<p class="description">
					Die Einsatzdaten kommen von der API von <a href="<?php echo esc_url( EIB_SITE_BASE ); ?>" target="_blank" rel="noopener">feuerwehr.autos</a>
					(öffentlicher Einsatzfeed des OÖ Landesfeuerwehrverbandes, kein Angebot des Landesfeuerwehrverbandes).
					Beim Speichern werden Name und Adresse dieser Website, die gewählte Feuerwehr und die Plugin-Version übertragen, um einen API-Schlüssel zu erhalten.
					<?php echo get_option( 'eib_api_key' ) ? 'Ein Schlüssel ist hinterlegt.' : 'Noch kein Schlüssel hinterlegt (es gilt ein kleineres Abfragelimit).'; ?>
				</p>
				<?php submit_button(); ?>
			</form>
		</div>
		<script>
			jQuery( function () { jQuery( '#eib_feuerwehr' ).select2( { placeholder: 'Feuerwehr auswählen', allowClear: true } ); } );
		</script>
		<?php
	}
}

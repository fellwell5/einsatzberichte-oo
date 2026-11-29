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
		add_menu_page( __( 'Einsatzberichte Einstellungen', 'einsatzberichte-oo' ), __( 'EIB-Konfig', 'einsatzberichte-oo' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ), 'dashicons-sos' );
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
			<h1><?php esc_html_e( 'Einsatzberichte Einstellungen', 'einsatzberichte-oo' ); ?></h1>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige eines festen Hinweises
			$status   = isset( $_GET['eib_status'] ) ? sanitize_key( wp_unslash( $_GET['eib_status'] ) ) : '';
			$messages = EIB_Connection::messages();
			if ( isset( $messages[ $status ] ) ) {
				printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $status ][0] ), esc_html( $messages[ $status ][1] ) );
			}
			?>
			<?php if ( null === $units ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'Die Liste der Feuerwehren konnte nicht geladen werden. Bitte später erneut versuchen.', 'einsatzberichte-oo' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'eib-settings-group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="eib_feuerwehr"><?php esc_html_e( 'Feuerwehr', 'einsatzberichte-oo' ); ?></label></th>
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
						<th scope="row"><?php esc_html_e( 'Jahresübersicht', 'einsatzberichte-oo' ); ?></th>
						<td><label><input type="checkbox" name="eib_jahres_stats" value="1" <?php checked( 1, (int) get_option( 'eib_jahres_stats', 0 ) ); ?>> <?php esc_html_e( 'Diagramm mit Einsatzarten im Shortcode [eib_jahresuebersicht] anzeigen (im Block einzeln einstellbar)', 'einsatzberichte-oo' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'EKM', 'einsatzberichte-oo' ); ?></th>
						<td><label><input type="checkbox" name="eib_ekm_link" value="1" <?php checked( 1, (int) get_option( 'eib_ekm_link', 1 ) ); ?>> <?php esc_html_e( 'Link „EKM für diesen Einsatz erstellen“ beim Beitrag anzeigen', 'einsatzberichte-oo' ); ?></label></td>
					</tr>
				</table>
				<p class="description">
					<?php
					printf(
						/* translators: %s: Link zu feuerwehr.autos. */
						esc_html__( 'Die Einsatzdaten kommen von der API von %s (öffentlicher Einsatzfeed des OÖ Landesfeuerwehrverbandes, kein Angebot des Landesfeuerwehrverbandes).', 'einsatzberichte-oo' ),
						'<a href="' . esc_url( EIB_Incidents::site_url() ) . '" target="_blank" rel="noopener">feuerwehr.autos</a>'
					);
					echo ' ';
					esc_html_e( 'Beim Speichern werden Name und Adresse dieser Website, die gewählte Feuerwehr und die Plugin-Version übertragen, um einen API-Schlüssel zu erhalten.', 'einsatzberichte-oo' );
					echo ' ';
					echo get_option( 'eib_api_key' ) || EIB_Connection::is_connected() ? esc_html__( 'Ein Schlüssel ist hinterlegt.', 'einsatzberichte-oo' ) : esc_html__( 'Noch kein Schlüssel hinterlegt (es gilt ein kleineres Abfragelimit).', 'einsatzberichte-oo' );
					?>
				</p>
				<?php submit_button(); ?>
			</form>
			<?php self::connection_section(); ?>
			<h2><?php esc_html_e( 'Einbinden', 'einsatzberichte-oo' ); ?></h2>
			<p><?php esc_html_e( 'Im Block-Editor gibt es in der Kategorie „Widgets“ die Blöcke Letzte Einsätze, Laufende Einsätze, Einsatzstatistik, Jahresübersicht und Einsatzkarte. Für Page-Builder und klassische Editoren gibt es dieselben Inhalte als Shortcodes:', 'einsatzberichte-oo' ); ?></p>
			<ul class="ul-disc">
				<li><code>[eib_letzte_einsaetze anzahl="5"]</code></li>
				<li><code>[eib_laufende_einsaetze nurBezirk="ja"]</code></li>
				<li><code>[eib_statistik jahr="2025"]</code></li>
				<li><code>[eib_jahresuebersicht diagramm="ja"]</code></li>
				<li><code>[eib_karte bereich="eigener" format="quadrat" unwetter="ja"]</code></li>
			</ul>
			<p><?php esc_html_e( 'Die klassischen Widgets (Design → Widgets) gibt es weiterhin.', 'einsatzberichte-oo' ); ?></p>
		</div>
		<script>
			jQuery( function () { jQuery( '#eib_feuerwehr' ).select2( { placeholder: <?php echo wp_json_encode( __( 'Feuerwehr auswählen', 'einsatzberichte-oo' ) ); ?>, allowClear: true } ); } );
		</script>
		<?php
	}

	/** Abschnitt „Berichte auf feuerwehr.autos“: verbinden, Stand, abgleichen, trennen. */
	private static function connection_section() {
		$connection = EIB_Connection::get();
		$connected  = EIB_Connection::is_connected();
		?>
		<h2 id="eib-verbindung"><?php esc_html_e( 'Berichte auf feuerwehr.autos', 'einsatzberichte-oo' ); ?></h2>
		<p><?php esc_html_e( 'Verbindet diese Website mit feuerwehr.autos. Danach werden veröffentlichte Beiträge mit verknüpftem Einsatz automatisch beim Einsatz auf feuerwehr.autos verlinkt (Titel, Link, Auszug und Beitragsbild) und wieder entfernt, wenn der Beitrag nicht mehr öffentlich ist. Verbinden kann die Verwaltung einer bestätigten Feuerwehr im Portal von feuerwehr.autos.', 'einsatzberichte-oo' ); ?></p>
		<?php if ( $connected ) : ?>
			<?php $stats = EIB_Reports::stats(); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Verbunden als', 'einsatzberichte-oo' ); ?></th>
					<td>
						<strong><?php echo esc_html( $connection['feuerwehr'] ?? '' ); ?></strong>
						<?php if ( ! empty( $connection['website'] ) ) : ?>
							<br><span class="description"><?php echo esc_html( $connection['website'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $connection['ffid'] ) && EIB_Incidents::unit() !== $connection['ffid'] ) : ?>
							<p class="notice notice-warning inline" style="padding: 6px 10px;"><?php esc_html_e( 'Die oben gewählte Feuerwehr ist eine andere als die verbundene. Gemeldet werden können nur Einsätze der verbundenen Feuerwehr.', 'einsatzberichte-oo' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Gemeldete Berichte', 'einsatzberichte-oo' ); ?></th>
					<td>
						<?php
						/* translators: 1: gemeldet, 2: fehlerhaft, 3: ausstehend. */
						echo esc_html( sprintf( __( '%1$d gemeldet · %2$d mit Fehler · %3$d ausstehend', 'einsatzberichte-oo' ), $stats['ok'], $stats['fehler'], $stats['ausstehend'] ) );
						$last = (int) get_option( 'eib_reports_last_sync', 0 );
						if ( $last > 0 ) {
							/* translators: %s: Datum und Uhrzeit. */
							echo '<br><span class="description">' . esc_html( sprintf( __( 'Letzter Abgleich: %s', 'einsatzberichte-oo' ), wp_date( 'd.m.Y H:i', $last ) ) ) . '</span>';
						}
						if ( array() !== $stats['fehlerliste'] ) {
							echo '<ul class="ul-disc">';
							foreach ( array_slice( $stats['fehlerliste'], 0, 10, true ) as $post_id => $message ) {
								printf( '<li><a href="%1$s">%2$s</a>: %3$s</li>', esc_url( (string) get_edit_post_link( $post_id ) ), esc_html( get_the_title( $post_id ) ), esc_html( $message ) );
							}
							echo '</ul>';
						}
						?>
					</td>
				</tr>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline-block; margin-right: 8px;">
				<input type="hidden" name="action" value="eib_sync">
				<?php wp_nonce_field( 'eib_sync' ); ?>
				<?php submit_button( __( 'Jetzt abgleichen', 'einsatzberichte-oo' ), 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline-block;">
				<input type="hidden" name="action" value="eib_disconnect">
				<?php wp_nonce_field( 'eib_disconnect' ); ?>
				<?php submit_button( __( 'Verbindung trennen', 'einsatzberichte-oo' ), 'delete', 'submit', false ); ?>
			</form>
		<?php else : ?>
			<?php if ( ! empty( $connection['getrennt'] ) ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $connection['getrennt'] ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="eib_connect">
				<?php wp_nonce_field( 'eib_connect' ); ?>
				<p class="eib-connect-actions" style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0;">
					<?php submit_button( __( 'Mit feuerwehr.autos verbinden', 'einsatzberichte-oo' ), 'primary', 'submit', false ); ?>
					<a class="button button-secondary" href="<?php echo esc_url( EIB_Incidents::site_url( 'fuer-feuerwehren' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Mehr erfahren', 'einsatzberichte-oo' ); ?></a>
				</p>
				<p class="description">
					<?php esc_html_e( 'Noch kein Feuerwehr-Zugang? Ihr beantragt ihn beim Verbinden mit der Dienstadresse der Feuerwehr und kehrt danach hierher zurück.', 'einsatzberichte-oo' ); ?>
					<button type="submit" name="direkt" value="1" class="button-link"><?php esc_html_e( 'Schon einen Zugang? Direkt anmelden und verbinden', 'einsatzberichte-oo' ); ?></button>
				</p>
			</form>
			<details style="margin-top: 1em;">
				<summary><?php esc_html_e( 'Schlüssel von Hand einfügen', 'einsatzberichte-oo' ); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="eib_save_key">
					<?php wp_nonce_field( 'eib_save_key' ); ?>
					<p class="description"><?php esc_html_e( 'Im Portal unter „Feuerwehr-Zugang“ → „Verbundene Websites“ einen Schlüssel für die Adresse dieser Website erzeugen und hier einfügen.', 'einsatzberichte-oo' ); ?></p>
					<p>
						<label class="screen-reader-text" for="eib_schluessel"><?php esc_html_e( 'Schlüssel', 'einsatzberichte-oo' ); ?></label>
						<input type="password" id="eib_schluessel" name="eib_schluessel" class="regular-text" autocomplete="off" spellcheck="false">
						<?php submit_button( __( 'Schlüssel prüfen und speichern', 'einsatzberichte-oo' ), 'secondary', 'submit', false ); ?>
					</p>
				</form>
			</details>
		<?php endif; ?>
		<?php
	}
}

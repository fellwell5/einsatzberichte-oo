<?php
/**
 * Plugin Name:       Einsatzberichte OÖ
 * Plugin URI:        https://github.com/fellwell5/einsatzberichte-oo
 * Description:       Verknüpft Beiträge mit Einsätzen der Feuerwehren in Oberösterreich und zeigt letzte und laufende Einsätze, Statistik, Jahresübersicht und Einsatzkarte als Blöcke, Widgets und Shortcodes. Daten: API von feuerwehr.autos (öffentlicher Einsatzfeed des OÖ Landesfeuerwehrverbandes).
 * Version:           1.2.3
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            mount IT GmbH
 * Author URI:        https://feuerwehr.autos/impressum
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       einsatzberichte-oo
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EIB_PLUGIN_VERSION', '1.2.3' );
define( 'EIB_PLUGIN_FILE', __FILE__ );
define( 'EIB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

// Kann in wp-config.php überschrieben werden, z. B. für Tests gegen eine Staging-API.
if ( ! defined( 'EIB_API_BASE' ) ) {
	define( 'EIB_API_BASE', 'https://api.feuerwehr.autos/v1/' );
}
// Website mit Live-Karte und Kartenbildern; zusätzlich über den Filter „eib_site_base“ änderbar.
if ( ! defined( 'EIB_SITE_BASE' ) ) {
	define( 'EIB_SITE_BASE', 'https://feuerwehr.autos/' );
}
if ( ! defined( 'EIB_EKM_URL' ) ) {
	define( 'EIB_EKM_URL', 'https://ekm.matthiasschaffer.com/' );
}
// Portal für „Mit feuerwehr.autos verbinden“; leer = aus GET /v1/ (Feld „verbinden“), Filter „eib_portal_url“.
if ( ! defined( 'EIB_PORTAL_URL' ) ) {
	define( 'EIB_PORTAL_URL', '' );
}

require_once EIB_PLUGIN_DIR . 'includes/class-eib-api.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-connection.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-reports.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-incidents.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-render.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-map.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-settings.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-metabox.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-overview.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-blocks.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-upgrade.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/fields.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-last.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-running.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-stats.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-map.php';

EIB_Render::init();
EIB_Connection::init();
EIB_Reports::init();
EIB_Map::init();
EIB_Settings::init();
EIB_Metabox::init();
EIB_Overview::init();
EIB_Blocks::init();
EIB_Upgrade::init();

add_action(
	'widgets_init',
	static function () {
		register_widget( 'eib_widget_last' );
		register_widget( 'eib_widget_lfd' );
		register_widget( 'eib_widget_stats' );
		register_widget( 'eib_widget_map' );
	}
);

register_uninstall_hook( __FILE__, 'eib_uninstall' );

/**
 * Entfernt Einstellungen, Schlüssel, Meldestand und Zwischenspeicher. Verknüpfungen an Beiträgen (eib_enum) bleiben
 * erhalten, ebenso die gemeldeten Berichte auf feuerwehr.autos (Widerruf im Portal).
 */
function eib_uninstall() {
	foreach ( array( 'eib_feuerwehr', 'eib_jahres_stats', 'eib_ekm_link', 'eib_api_key', 'eib_cache_generation', 'eib_connection', 'eib_reports_queue', 'eib_reports_last_sync', 'eib_version' ) as $option ) {
		delete_option( $option );
	}
	wp_clear_scheduled_hook( 'eib_reports_batch' );
	wp_clear_scheduled_hook( 'eib_after_update' );
	delete_metadata( 'user', 0, 'eib_notice_verbinden_ausgeblendet', '', true );
	delete_post_meta_by_key( 'eib_bericht' );
	EIB_Map::delete_files();
}

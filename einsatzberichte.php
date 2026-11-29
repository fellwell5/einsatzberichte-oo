<?php
/**
 * Plugin Name:       Einsatzberichte OÖ
 * Description:       Verknüpft Beiträge mit Einsätzen der Feuerwehren in Oberösterreich und zeigt Einsätze, Statistiken und eine Jahresübersicht ([eib_jahresuebersicht]). Daten: API von feuerwehr.autos (öffentlicher Einsatzfeed des OÖ Landesfeuerwehrverbandes).
 * Version:           1.0.0
 * Requires at least: 5.8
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

define( 'EIB_PLUGIN_VERSION', '1.0.0' );
define( 'EIB_PLUGIN_FILE', __FILE__ );
define( 'EIB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

// Kann in wp-config.php überschrieben werden, z. B. für Tests gegen eine Staging-API.
if ( ! defined( 'EIB_API_BASE' ) ) {
	define( 'EIB_API_BASE', 'https://api.feuerwehr.autos/v1/' );
}
if ( ! defined( 'EIB_SITE_BASE' ) ) {
	define( 'EIB_SITE_BASE', 'https://feuerwehr.autos/' );
}
if ( ! defined( 'EIB_EKM_URL' ) ) {
	define( 'EIB_EKM_URL', 'https://ekm.matthiasschaffer.com/' );
}

require_once EIB_PLUGIN_DIR . 'includes/class-eib-api.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-incidents.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-settings.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-metabox.php';
require_once EIB_PLUGIN_DIR . 'includes/class-eib-overview.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/fields.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-last.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-running.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-stats.php';
require_once EIB_PLUGIN_DIR . 'includes/widgets/class-eib-widget-map.php';

EIB_Settings::init();
EIB_Metabox::init();
EIB_Overview::init();

add_action(
	'widgets_init',
	static function () {
		register_widget( 'eib_widget_last' );
		register_widget( 'eib_widget_lfd' );
		register_widget( 'eib_widget_stats' );
		register_widget( 'eib_widget_map' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_register_style( 'eib-app', plugins_url( 'css/app.css', EIB_PLUGIN_FILE ), array(), EIB_PLUGIN_VERSION . '.' . filemtime( EIB_PLUGIN_DIR . 'css/app.css' ) );
		if ( is_active_widget( false, false, 'eib_widget_last' ) || is_active_widget( false, false, 'eib_widget_lfd' ) ) {
			wp_enqueue_style( 'eib-app' );
		}
	}
);

register_uninstall_hook( __FILE__, 'eib_uninstall' );

/**
 * Entfernt Einstellungen, Schlüssel und Zwischenspeicher. Verknüpfungen an Beiträgen (eib_enum) bleiben erhalten.
 */
function eib_uninstall() {
	foreach ( array( 'eib_feuerwehr', 'eib_jahres_stats', 'eib_ekm_link', 'eib_api_key', 'eib_cache_generation' ) as $option ) {
		delete_option( $option );
	}
}

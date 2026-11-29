<?php
/**
 * Gutenberg-Blöcke und Shortcodes.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registriert die dynamischen Blöcke aus blocks/{name}/block.json und gleichnamige Shortcodes für Page-Builder
 * (z. B. [eib_letzte_einsaetze anzahl="5"]). Die Attribute der Shortcodes entsprechen denen der Blöcke.
 */
class EIB_Blocks {

	const EDITOR_SCRIPT = 'eib-blocks-editor';

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Blöcke: Verzeichnis => Ausgabe.
	 *
	 * @return array<string, callable>
	 */
	public static function blocks() {
		return array(
			'letzte-einsaetze'   => array( 'EIB_Render', 'last' ),
			'laufende-einsaetze' => array( 'EIB_Render', 'running' ),
			'statistik'          => array( 'EIB_Render', 'stats' ),
			'jahresuebersicht'   => array( 'EIB_Overview', 'render' ),
			'karte'              => array( 'EIB_Map', 'render' ),
		);
	}

	/**
	 * Überschriften, wenn im Block keine eigene gesetzt ist.
	 *
	 * @return array<string, string>
	 */
	public static function default_titles() {
		return array(
			'letzte-einsaetze'   => __( 'Letzte Einsätze', 'einsatzberichte-oo' ),
			'laufende-einsaetze' => __( 'Laufende Einsätze', 'einsatzberichte-oo' ),
			/* translators: {year} bleibt stehen und wird durch das Jahr ersetzt. */
			'statistik'          => __( 'Einsatzstatistik {year}', 'einsatzberichte-oo' ),
			'jahresuebersicht'   => __( 'Jahresübersicht', 'einsatzberichte-oo' ),
			'karte'              => __( 'Einsatzkarte', 'einsatzberichte-oo' ),
		);
	}

	/** Editor-Skript, Blöcke und Shortcodes registrieren. */
	public static function register() {
		wp_register_script(
			self::EDITOR_SCRIPT,
			plugins_url( 'blocks/editor.js', EIB_PLUGIN_FILE ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			EIB_Render::version( 'blocks/editor.js' ),
			true
		);
		wp_set_script_translations( self::EDITOR_SCRIPT, 'einsatzberichte-oo' );

		foreach ( self::blocks() as $name => $callback ) {
			$block = register_block_type(
				EIB_PLUGIN_DIR . 'blocks/' . $name,
				array(
					'render_callback' => static function ( $attributes ) use ( $name, $callback ) {
						return call_user_func( $callback, self::prepare( $name, (array) $attributes ), get_block_wrapper_attributes() );
					},
				)
			);
			if ( $block instanceof WP_Block_Type ) {
				$attributes = $block->attributes;
				add_shortcode(
					'eib_' . str_replace( '-', '_', $name ),
					static function ( $atts ) use ( $name, $callback, $attributes ) {
						return call_user_func( $callback, self::prepare( $name, self::shortcode_attributes( $name, (array) $atts, $attributes ) ) );
					}
				);
			}
		}
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	/**
	 * Vorgaben ergänzen, die block.json nicht kennt (übersetzte Überschrift).
	 *
	 * @param string $name       Block.
	 * @param array  $attributes Attribute.
	 * @return array
	 */
	public static function prepare( $name, array $attributes ) {
		if ( ! isset( $attributes['titel'] ) ) {
			$titles              = self::default_titles();
			$attributes['titel'] = $titles[ $name ] ?? '';
		}
		return $attributes;
	}

	/**
	 * Shortcode-Attribute in Block-Attribute umwandeln. Groß- und Kleinschreibung ist egal (zeigeDatum = zeigedatum),
	 * Schalter verstehen ja/nein, true/false, 1/0.
	 *
	 * @param string $name       Block.
	 * @param array  $atts       Attribute des Shortcodes.
	 * @param array  $attributes Attribute aus block.json.
	 * @return array
	 */
	public static function shortcode_attributes( $name, array $atts, array $attributes ) {
		$result = array();
		$lower  = array_change_key_case( $atts, CASE_LOWER );
		foreach ( $attributes as $key => $schema ) {
			$given = $lower[ strtolower( $key ) ] ?? null;
			if ( null === $given ) {
				if ( array_key_exists( 'default', $schema ) ) {
					$result[ $key ] = $schema['default'];
				}
				continue;
			}
			$type = $schema['type'] ?? 'string';
			if ( 'boolean' === $type ) {
				$result[ $key ] = in_array( strtolower( (string) $given ), array( '1', 'true', 'ja', 'yes', 'on' ), true );
			} elseif ( 'integer' === $type || 'number' === $type ) {
				$result[ $key ] = (int) $given;
			} else {
				$result[ $key ] = sanitize_text_field( (string) $given );
			}
		}
		// Bis 1.0 richtete sich das Diagramm der Jahresübersicht nach der Einstellung „EIB-Konfig“.
		if ( 'jahresuebersicht' === $name && ! isset( $lower['diagramm'] ) ) {
			$result['diagramm'] = 1 === (int) get_option( 'eib_jahres_stats', 0 );
		}
		return $result;
	}

	/** Daten für die Einstellungen im Editor. */
	public static function editor_data() {
		$districts = array();
		foreach ( EIB_Incidents::district_names() as $code => $label ) {
			$districts[] = array(
				'value' => (string) $code,
				'label' => $label,
			);
		}
		$data = array(
			'districts'    => $districts,
			'unitDistrict' => EIB_Incidents::unit_district(),
			'hasUnit'      => '' !== EIB_Incidents::unit(),
			'titles'       => self::default_titles(),
			'firstYear'    => EIB_Overview::FIRST_YEAR,
			'currentYear'  => (int) wp_date( 'Y' ),
			'settingsUrl'  => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=' . EIB_Settings::PAGE ) : '',
		);
		wp_add_inline_script( self::EDITOR_SCRIPT, 'window.eibBlocks = ' . wp_json_encode( $data ) . ';', 'before' );
	}
}

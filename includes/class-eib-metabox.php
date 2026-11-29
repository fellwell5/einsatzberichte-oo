<?php
/**
 * Auswahl des Einsatzes beim Bearbeiten eines Beitrags.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Speichert die Einsatznummer im Feld eib_enum des Beitrags.
 */
class EIB_Metabox {

	/** Hooks registrieren. */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ) );
	}

	/** Box beim Beitrag. */
	public static function add() {
		add_meta_box( 'eib_enum_div', __( 'Einsatz verknüpfen', 'einsatzberichte-oo' ), array( __CLASS__, 'render' ), 'post', 'normal', 'default' );
	}

	/**
	 * Auswahl der Einsätze der eigenen Feuerwehr (laufendes und letztes Jahr).
	 *
	 * @param WP_Post $post Beitrag.
	 */
	public static function render( $post ) {
		$unit = EIB_Incidents::unit();
		if ( '' === $unit ) {
			echo EIB_Incidents::missing_unit_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bereits escaped
			return;
		}
		$saved  = (string) get_post_meta( $post->ID, 'eib_enum', true );
		$linked = EIB_Incidents::linked_posts();
		$year   = (int) wp_date( 'Y' );
		$list   = array_merge(
			EIB_Api::all_incidents(
				array(
					'feuerwehr' => $unit,
					'jahr'      => $year,
				),
				300,
				5
			),
			EIB_Api::all_incidents(
				array(
					'feuerwehr' => $unit,
					'jahr'      => $year - 1,
				),
				DAY_IN_SECONDS,
				5
			)
		);
		if ( '' !== $saved && ! in_array( $saved, wp_list_pluck( $list, 'nummer' ), true ) ) {
			$single = EIB_Api::get( 'einsaetze/' . $saved, array(), DAY_IN_SECONDS );
			if ( ! empty( $single['daten'] ) ) {
				array_unshift( $list, $single['daten'] );
			}
		}
		wp_nonce_field( 'eib_save_enum', 'eib_enum_nonce' );
		?>
		<p><label for="eib_enum"><?php esc_html_e( 'Einsatz, über den dieser Beitrag berichtet:', 'einsatzberichte-oo' ); ?></label></p>
		<select id="eib_enum" name="eib_enum" style="width: 100%;">
			<option value=""></option>
			<?php
			foreach ( $list as $incident ) :
				$number = (string) $incident['nummer'];
				if ( $number !== $saved && isset( $linked[ $number ] ) ) {
					continue; // schon mit einem anderen Beitrag verknüpft.
				}
				?>
				<option value="<?php echo esc_attr( $number ); ?>" data-color="<?php echo esc_attr( EIB_Incidents::color( $incident['kategorie'] ?? null ) ); ?>"
					data-datetime="<?php echo esc_attr( EIB_Incidents::date( $incident['beginn'] ?? null ) ); ?>" <?php selected( $saved, $number ); ?>>
					<?php echo esc_html( EIB_Incidents::title( $incident ) . ( ! empty( $incident['ort'] ) ? ' – ' . $incident['ort'] : '' ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Einsätze der gewählten Feuerwehr aus diesem und dem letzten Jahr. Ändern unter „EIB-Konfig“.', 'einsatzberichte-oo' ); ?></p>
		<?php self::report_status( $post ); ?>
		<?php if ( 1 === (int) get_option( 'eib_ekm_link', 1 ) ) : ?>
			<p><a class="button" id="eib_ekm" target="_blank" rel="noopener" href="#" aria-disabled="true"><?php esc_html_e( 'EKM für diesen Einsatz erstellen', 'einsatzberichte-oo' ); ?> <span class="dashicons dashicons-external" style="vertical-align: middle;"></span></a></p>
		<?php endif; ?>
		<script>
			jQuery( function ( $ ) {
				var ekm = <?php echo wp_json_encode( add_query_arg( 'ffid', rawurlencode( $unit ), EIB_EKM_URL ) ); ?>;
				function item( option ) {
					if ( ! option.id ) { return option.text; }
					var $el = $( '<span>' ).css( { borderLeft: '3px solid ' + $( option.element ).data( 'color' ), paddingLeft: '4px' } ).text( option.text + ' ' );
					return $el.append( $( '<small>' ).css( 'color', '#555' ).text( $( option.element ).data( 'datetime' ) ) );
				}
				function link() {
					var value = $( '#eib_enum' ).val();
					$( '#eib_ekm' ).attr( 'href', value ? ekm + '&enum=' + encodeURIComponent( value ) : '#' ).attr( 'aria-disabled', value ? 'false' : 'true' ).toggleClass( 'disabled', ! value );
				}
				$( '#eib_enum' ).select2( { placeholder: <?php echo wp_json_encode( __( 'Einsatz auswählen', 'einsatzberichte-oo' ) ); ?>, allowClear: true, templateResult: item } ).on( 'change', link );
				link();
			} );
		</script>
		<?php
	}

	/**
	 * Einsatznummer speichern.
	 *
	 * @param int $post_id Beitrag.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['eib_enum_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eib_enum_nonce'] ) ), 'eib_save_enum' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$number = isset( $_POST['eib_enum'] ) ? sanitize_text_field( wp_unslash( $_POST['eib_enum'] ) ) : '';
		if ( preg_match( '/^E\d{6,12}$/', $number ) ) {
			update_post_meta( $post_id, 'eib_enum', $number );
		} else {
			delete_post_meta( $post_id, 'eib_enum' );
		}
	}

	/**
	 * Stand der Meldung an feuerwehr.autos.
	 *
	 * @param WP_Post $post Beitrag.
	 */
	private static function report_status( $post ) {
		if ( ! EIB_Connection::is_connected() ) {
			if ( current_user_can( 'manage_options' ) ) {
				printf(
					'<p class="description">%s <a href="%s">%s</a></p>',
					esc_html__( 'Berichte werden nicht an feuerwehr.autos gemeldet.', 'einsatzberichte-oo' ),
					esc_url( admin_url( 'admin.php?page=' . EIB_Settings::PAGE . '#eib-verbindung' ) ),
					esc_html__( 'Website verbinden', 'einsatzberichte-oo' )
				);
			}
			return;
		}
		$state = get_post_meta( $post->ID, EIB_Reports::META, true );
		$state = is_array( $state ) ? $state : array();
		$text  = '';
		$class = 'description';
		if ( 'ok' === ( $state['status'] ?? '' ) ) {
			$text = __( 'Auf feuerwehr.autos beim Einsatz verlinkt.', 'einsatzberichte-oo' );
		} elseif ( 'fehler' === ( $state['status'] ?? '' ) ) {
			/* translators: %s: Fehlermeldung von feuerwehr.autos. */
			$text  = sprintf( __( 'Nicht auf feuerwehr.autos gemeldet: %s', 'einsatzberichte-oo' ), (string) ( $state['meldung'] ?? '' ) );
			$class = 'description eib-report-error';
		} elseif ( 'ausstehend' === ( $state['status'] ?? '' ) ) {
			$text = __( 'Meldung an feuerwehr.autos ausstehend, wird erneut versucht.', 'einsatzberichte-oo' );
		} else {
			$text = __( 'Wird beim Veröffentlichen auf feuerwehr.autos beim Einsatz verlinkt.', 'einsatzberichte-oo' );
		}
		echo '<p class="' . esc_attr( $class ) . '"' . ( false !== strpos( $class, 'error' ) ? ' style="color: #b32d2e;"' : '' ) . '>' . esc_html( $text );
		if ( ! empty( $state['einsatz'] ) && 'ok' === $state['status'] ) {
			echo ' <a href="' . esc_url( $state['einsatz'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Ansehen', 'einsatzberichte-oo' ) . '</a>';
		}
		echo '</p>';
	}
}

<?php
/**
 * Felder für die Widget-Formulare.
 *
 * @package Einsatzberichte_OOE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Textfeld im Widget-Formular.
 *
 * @param WP_Widget $widget Widget.
 * @param string    $field  Feld.
 * @param string    $label  Beschriftung.
 * @param string    $value  Wert.
 */
function eib_widget_text_field( $widget, $field, $label, $value ) {
	printf(
		'<p><label for="%1$s">%3$s</label><input class="widefat" id="%1$s" name="%2$s" type="text" value="%4$s"></p>',
		esc_attr( $widget->get_field_id( $field ) ),
		esc_attr( $widget->get_field_name( $field ) ),
		esc_html( $label ),
		esc_attr( $value )
	);
}

/**
 * Zahlenfeld im Widget-Formular.
 *
 * @param WP_Widget $widget Widget.
 * @param string    $field  Feld.
 * @param string    $label  Beschriftung.
 * @param int       $value  Wert.
 */
function eib_widget_number_field( $widget, $field, $label, $value ) {
	printf(
		'<p><label for="%1$s">%3$s</label><input class="widefat" id="%1$s" name="%2$s" type="number" min="1" step="1" value="%4$s"></p>',
		esc_attr( $widget->get_field_id( $field ) ),
		esc_attr( $widget->get_field_name( $field ) ),
		esc_html( $label ),
		esc_attr( $value )
	);
}

/**
 * Kontrollkästchen im Widget-Formular.
 *
 * @param WP_Widget $widget Widget.
 * @param string    $field  Feld.
 * @param string    $label  Beschriftung.
 * @param string    $value  Wert ("on" oder leer).
 */
function eib_widget_checkbox( $widget, $field, $label, $value ) {
	printf(
		'<p><input class="checkbox" id="%1$s" name="%2$s" type="checkbox" %4$s> <label for="%1$s">%3$s</label></p>',
		esc_attr( $widget->get_field_id( $field ) ),
		esc_attr( $widget->get_field_name( $field ) ),
		esc_html( $label ),
		checked( (bool) $value, true, false )
	);
}

/**
 * Auswahlliste im Widget-Formular.
 *
 * @param WP_Widget $widget  Widget.
 * @param string    $field   Feld.
 * @param string    $label   Beschriftung.
 * @param string    $value   Wert.
 * @param array     $options Wert => Beschriftung.
 */
function eib_widget_select( $widget, $field, $label, $value, array $options ) {
	printf( '<p><label for="%1$s">%3$s</label><select class="widefat" id="%1$s" name="%2$s">', esc_attr( $widget->get_field_id( $field ) ), esc_attr( $widget->get_field_name( $field ) ), esc_html( $label ) );
	foreach ( $options as $key => $text ) {
		printf( '<option value="%1$s" %3$s>%2$s</option>', esc_attr( (string) $key ), esc_html( $text ), selected( (string) $value, (string) $key, false ) );
	}
	echo '</select></p>';
}

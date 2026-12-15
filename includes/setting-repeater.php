<?php
/**
 * Instelling acfe_repeater_stylised_button voor repeaters (zoals ACFE):
 * de knop "Rij toevoegen" wordt een opvallende knop over de volle breedte.
 * Puur cosmetisch; de opmaak staat in assets/acfe-vervanger.css.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'acf/render_field_settings/type=repeater', function ( $field ) {
	acf_render_field_setting( $field, array(
		'label'        => __( 'Gestileerde knop', 'acfe-vervanger' ),
		'instructions' => __( 'Toon de knop "Rij toevoegen" als brede knop onder de rijen.', 'acfe-vervanger' ),
		'type'         => 'true_false',
		'name'         => 'acfe_repeater_stylised_button',
		'ui'           => 1,
	) );
}, 20 );

add_filter( 'acf/field_wrapper_attributes', function ( $wrapper, $field ) {
	if ( 'repeater' === $field['type'] && ! empty( $field['acfe_repeater_stylised_button'] ) ) {
		$wrapper['class'] = trim( ( $wrapper['class'] ?? '' ) . ' acfev-repeater-stylised-button' );
	}
	return $wrapper;
}, 10, 2 );

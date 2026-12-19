<?php
/**
 * Flexible content-instellingen van ACFE die alleen de editor opmaken:
 * - acfe_flexible_stylised_button: knop "Layout toevoegen" als brede knop onder de layouts.
 * - acfe_flexible_layouts_state: "collapse" klapt bestaande layouts dicht bij het openen van de editor.
 * Puur cosmetisch; opgeslagen waarden veranderen niet. Opmaak in assets/acfe-vervanger.css/js.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'acf/render_field_settings/type=flexible_content', function ( $field ) {
	acf_render_field_setting( $field, array(
		'label'        => __( 'Gestileerde knop', 'acfe-vervanger' ),
		'instructions' => __( 'Toon de knop "Layout toevoegen" als brede knop onder de layouts.', 'acfe-vervanger' ),
		'type'         => 'true_false',
		'name'         => 'acfe_flexible_stylised_button',
		'ui'           => 1,
	) );
	acf_render_field_setting( $field, array(
		'label'        => __( 'Layouts bij openen', 'acfe-vervanger' ),
		'instructions' => __( 'Bestaande layouts open of dichtgeklapt tonen.', 'acfe-vervanger' ),
		'type'         => 'select',
		'name'         => 'acfe_flexible_layouts_state',
		'choices'      => array(
			''         => __( 'Open (standaard)', 'acfe-vervanger' ),
			'collapse' => __( 'Dichtgeklapt', 'acfe-vervanger' ),
		),
	) );
}, 20 );

add_filter( 'acf/field_wrapper_attributes', function ( $wrapper, $field ) {
	if ( 'flexible_content' !== $field['type'] ) {
		return $wrapper;
	}
	$classes = array();
	if ( ! empty( $field['acfe_flexible_stylised_button'] ) ) {
		$classes[] = 'acfev-fc-stylised-button';
	}
	if ( isset( $field['acfe_flexible_layouts_state'] ) && 'collapse' === $field['acfe_flexible_layouts_state'] ) {
		$classes[] = 'acfev-fc-collapse';
	}
	if ( $classes ) {
		$wrapper['class'] = trim( ( $wrapper['class'] ?? '' ) . ' ' . implode( ' ', $classes ) );
	}
	return $wrapper;
}, 10, 2 );

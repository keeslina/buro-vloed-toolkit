<?php
/**
 * Gedeelde hulpfuncties en de basisklasse voor keuzevelden (post types, taxonomy terms).
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'acfev_unarray' ) ) {
	/**
	 * Single-element array uitpakken (vervangt acfe_unarray).
	 */
	function acfev_unarray( $value ) {
		if ( is_array( $value ) && 1 === count( $value ) ) {
			return reset( $value );
		}
		return $value;
	}
}

/**
 * Admin-CSS en -JS van de vervanger inladen op schermen waar ACF velden toont.
 */
add_action( 'acf/input/admin_enqueue_scripts', function () {
	wp_enqueue_style( 'acfe-vervanger', ACFEV_URL . 'assets/acfe-vervanger.css', array(), ACFEV_VERSION );
	wp_enqueue_script( 'acfe-vervanger', ACFEV_URL . 'assets/acfe-vervanger.js', array( 'acf-input' ), ACFEV_VERSION, true );
	wp_localize_script( 'acfe-vervanger', 'acfevData', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'acfev' ),
	) );
} );

/**
 * Basisklasse voor velden die als select, radio of checkbox getoond worden,
 * net als in ACFE ("Appearance" / field_type). Het renderen gebeurt door ACF's eigen veldtypes.
 */
if ( ! class_exists( 'ACFEV_Choice_Field' ) ) {

	abstract class ACFEV_Choice_Field extends acf_field {

		/** Keuzes (value => label of groep => [value => label]) voor dit veld. */
		abstract protected function get_choices( $field );

		protected function choice_defaults() {
			return array(
				'field_type'         => 'select',
				'default_value'      => array(),
				'return_format'      => 'name',
				'allow_null'         => 0,
				'multiple'           => 0,
				'ui'                 => 0,
				'ajax'               => 0,
				'placeholder'        => '',
				'search_placeholder' => '',
				'layout'             => '',
				'toggle'             => 0,
				'allow_custom'       => 0,
				'other_choice'       => 0,
				'min'                => '',
				'max'                => '',
			);
		}

		/**
		 * Gedeelde instellingen voor de weergave (zelfde namen als ACFE, zodat bestaande veldgroepen blijven kloppen).
		 */
		protected function render_appearance_settings( $field ) {

			acf_render_field_setting( $field, array(
				'label'   => __( 'Appearance', 'acf' ),
				'type'    => 'select',
				'name'    => 'field_type',
				'choices' => array(
					'checkbox' => __( 'Checkbox', 'acf' ),
					'radio'    => __( 'Radio Buttons', 'acf' ),
					'select'   => _x( 'Select', 'noun', 'acf' ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Allow Null?', 'acf' ),
				'type'       => 'true_false',
				'name'       => 'allow_null',
				'ui'         => 1,
				'conditions' => array(
					array( array( 'field' => 'field_type', 'operator' => '!=', 'value' => 'checkbox' ) ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Select multiple values?', 'acf' ),
				'type'       => 'true_false',
				'name'       => 'multiple',
				'ui'         => 1,
				'conditions' => array(
					array( array( 'field' => 'field_type', 'operator' => '==', 'value' => 'select' ) ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Stylised UI', 'acf' ),
				'type'       => 'true_false',
				'name'       => 'ui',
				'ui'         => 1,
				'conditions' => array(
					array( array( 'field' => 'field_type', 'operator' => '==', 'value' => 'select' ) ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Placeholder Text', 'acf' ),
				'type'       => 'text',
				'name'       => 'placeholder',
				'conditions' => array(
					array( array( 'field' => 'field_type', 'operator' => '==', 'value' => 'select' ) ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Layout', 'acf' ),
				'type'       => 'radio',
				'name'       => 'layout',
				'layout'     => 'horizontal',
				'choices'    => array(
					'vertical'   => __( 'Vertical', 'acf' ),
					'horizontal' => __( 'Horizontal', 'acf' ),
				),
				'conditions' => array(
					array( array( 'field' => 'field_type', 'operator' => '!=', 'value' => 'select' ) ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Toggle', 'acf' ),
				'type'       => 'true_false',
				'name'       => 'toggle',
				'ui'         => 1,
				'conditions' => array(
					array( array( 'field' => 'field_type', 'operator' => '==', 'value' => 'checkbox' ) ),
				),
			) );
		}

		/**
		 * Renderen via ACF's eigen select / radio / checkbox.
		 */
		public function render_field( $field ) {

			$type = in_array( $field['field_type'], array( 'select', 'radio', 'checkbox' ), true ) ? $field['field_type'] : 'select';

			$field['type']         = $type;
			$field['choices']      = $this->get_choices( $field );
			$field['ajax']         = 0; // Keuzes worden direct meegegeven.
			$field['allow_custom'] = 0;
			$field['other_choice'] = 0;

			if ( 'radio' === $type ) {
				$field['multiple'] = 0;
				$field['value']    = acfev_unarray( $field['value'] );
			} elseif ( 'checkbox' === $type ) {
				$field['multiple'] = 1;
				$field['value']    = $field['value'] ? (array) $field['value'] : array();
			} elseif ( ! $field['multiple'] ) {
				$field['value'] = acfev_unarray( $field['value'] );
			}

			// Waarden altijd als string vergelijken (term-ID's komen als int of string binnen).
			if ( is_array( $field['value'] ) ) {
				$field['value'] = array_map( 'strval', $field['value'] );
			} elseif ( null !== $field['value'] && '' !== $field['value'] && false !== $field['value'] ) {
				$field['value'] = (string) $field['value'];
			}

			if ( 'select' === $type && empty( $field['placeholder'] ) ) {
				$field['placeholder'] = _x( 'Select', 'verb', 'acf' );
			}

			printf( '<div class="acfev-choice" data-field_type="%s">', esc_attr( $type ) );
			acf_render_field( $field );
			echo '</div>';
		}

		/**
		 * Lege waarden netjes opslaan (checkbox zonder vinkjes geeft geen POST-waarde).
		 */
		public function update_value( $value, $post_id, $field ) {
			if ( is_array( $value ) ) {
				$value = array_values( array_filter( $value, 'strlen' ) );
			}
			return $value;
		}

		/**
		 * Waarde in de vorm van ACF's eigen veld (string of array), afhankelijk van de weergave.
		 */
		protected function normalize_value( $value, $field ) {
			$single = ( 'radio' === $field['field_type'] ) || ( 'select' === $field['field_type'] && ! $field['multiple'] );
			if ( $single ) {
				return acfev_unarray( $value );
			}
			return $value;
		}
	}
}

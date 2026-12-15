<?php
/**
 * Veldtype acfe_post_types: kies één of meer post types.
 *
 * Opslag (gelijk aan ACFE): de naam van het post type, of een array met namen.
 * Return format: "name" (naam) of "object" (WP_Post_Type).
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACFEV_Field_Post_Types' ) ) {

	class ACFEV_Field_Post_Types extends ACFEV_Choice_Field {

		public function __construct() {
			$this->name     = 'acfe_post_types';
			$this->label    = __( 'Post Types', 'acf' );
			$this->category = 'relational';
			$this->defaults = array_merge( $this->choice_defaults(), array(
				'post_type'     => array(),
				'return_format' => 'name',
			) );
			parent::__construct();
		}

		public function render_field_settings( $field ) {

			$field['default_value'] = implode( "\n", (array) $field['default_value'] );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Allow Post Type', 'acf' ),
				'instructions' => __( 'Leeg laten om alle post types toe te staan.', 'acfe-vervanger' ),
				'type'         => 'select',
				'name'         => 'post_type',
				'choices'      => acf_get_pretty_post_types(),
				'multiple'     => 1,
				'ui'           => 1,
				'allow_null'   => 1,
				'placeholder'  => __( 'All post types', 'acf' ),
			) );

			$this->render_appearance_settings( $field );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Default Value', 'acf' ),
				'instructions' => __( 'Eén post type-naam per regel.', 'acfe-vervanger' ),
				'type'         => 'textarea',
				'name'         => 'default_value',
				'rows'         => 2,
			) );

			acf_render_field_setting( $field, array(
				'label'   => __( 'Return Value', 'acf' ),
				'type'    => 'radio',
				'name'    => 'return_format',
				'layout'  => 'horizontal',
				'choices' => array(
					'object' => __( 'Post type object', 'acf' ),
					'name'   => __( 'Post type name', 'acf' ),
				),
			) );
		}

		public function update_field( $field ) {
			if ( is_string( $field['default_value'] ) ) {
				$field['default_value'] = acf_decode_choices( $field['default_value'], true );
			}
			return $field;
		}

		protected function get_choices( $field ) {
			$allowed = array_filter( (array) $field['post_type'] );
			$choices = acf_get_pretty_post_types( $allowed ? $allowed : array() );

			if ( $allowed ) {
				// Volgorde van de instelling aanhouden.
				$sorted = array();
				foreach ( $allowed as $name ) {
					if ( isset( $choices[ $name ] ) ) {
						$sorted[ $name ] = $choices[ $name ];
					}
				}
				$choices = $sorted;
			}

			return $choices;
		}

		public function format_value( $value, $post_id, $field ) {
			if ( empty( $value ) ) {
				return $value;
			}

			$value = $this->normalize_value( $value, $field );

			if ( 'object' === $field['return_format'] ) {
				if ( is_array( $value ) ) {
					return array_values( array_filter( array_map( 'get_post_type_object', $value ) ) );
				}
				return get_post_type_object( $value );
			}

			return $value;
		}
	}

	add_action( 'acf/include_field_types', function () {
		acf_register_field_type( 'ACFEV_Field_Post_Types' );
	} );
}

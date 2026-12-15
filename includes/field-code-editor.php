<?php
/**
 * Veldtype acfe_code_editor: tekstveld met code-editor (CodeMirror uit WordPress zelf).
 *
 * Opslag (gelijk aan ACFE): gewone string.
 * Return format: lege array = ruwe code; "htmlentities" en/of "nl2br" passen die functies toe.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACFEV_Field_Code_Editor' ) ) {

	class ACFEV_Field_Code_Editor extends acf_field {

		public function __construct() {
			$this->name     = 'acfe_code_editor';
			$this->label    = __( 'Code Editor', 'acf' );
			$this->category = 'content';
			$this->defaults = array(
				'default_value' => '',
				'placeholder'   => '',
				'mode'          => 'text/html',
				'lines'         => 1,
				'indent_unit'   => 4,
				'maxlength'     => '',
				'rows'          => 4,
				'max_rows'      => '',
				'return_format' => array(),
			);
			parent::__construct();

			add_action( 'acf/input/admin_enqueue_scripts', array( $this, 'enqueue' ) );
		}

		private function modes() {
			return array(
				'text/html'               => 'HTML',
				'javascript'              => 'JavaScript',
				'css'                     => 'CSS',
				'application/x-httpd-php' => 'PHP (mixed)',
				'text/x-php'              => 'PHP (plain)',
				'application/json'        => 'JSON',
				'text/plain'              => 'Tekst',
			);
		}

		public function enqueue() {
			if ( function_exists( 'wp_enqueue_code_editor' ) ) {
				// Laadt CodeMirror + wp.codeEditor. Respecteert de gebruikersinstelling "syntax highlighting uit".
				wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
			}
		}

		public function render_field_settings( $field ) {

			acf_render_field_setting( $field, array(
				'label' => __( 'Default Value', 'acf' ),
				'type'  => 'textarea',
				'name'  => 'default_value',
				'rows'  => 4,
			) );

			acf_render_field_setting( $field, array(
				'label' => __( 'Placeholder Text', 'acf' ),
				'type'  => 'textarea',
				'name'  => 'placeholder',
				'rows'  => 2,
			) );

			acf_render_field_setting( $field, array(
				'label'   => __( 'Editor mode', 'acf' ),
				'type'    => 'select',
				'name'    => 'mode',
				'choices' => $this->modes(),
			) );

			acf_render_field_setting( $field, array(
				'label' => __( 'Show line numbers', 'acf' ),
				'type'  => 'true_false',
				'name'  => 'lines',
				'ui'    => 1,
			) );

			acf_render_field_setting( $field, array(
				'label' => __( 'Indent unit', 'acf' ),
				'type'  => 'number',
				'name'  => 'indent_unit',
				'min'   => 0,
			) );

			acf_render_field_setting( $field, array(
				'label' => __( 'Character Limit', 'acf' ),
				'type'  => 'number',
				'name'  => 'maxlength',
			) );

			acf_render_field_setting( $field, array(
				'label' => __( 'Rows', 'acf' ),
				'type'  => 'number',
				'name'  => 'rows',
			) );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Max rows', 'acf' ),
				'instructions' => __( 'Leeg laten om de editor mee te laten groeien.', 'acfe-vervanger' ),
				'type'         => 'number',
				'name'         => 'max_rows',
			) );

			acf_render_field_setting( $field, array(
				'label'   => __( 'Return Value', 'acf' ),
				'type'    => 'checkbox',
				'name'    => 'return_format',
				'layout'  => 'horizontal',
				'choices' => array(
					'htmlentities' => __( 'HTML Entities', 'acf' ),
					'nl2br'        => __( 'New Lines to &lt;br&gt;', 'acf' ),
				),
			) );
		}

		public function render_field( $field ) {
			$rows = (int) $field['rows'] ? (int) $field['rows'] : 4;

			$attrs = array(
				'id'          => $field['id'],
				'class'       => 'acfev-code-editor-input ' . $field['class'],
				'name'        => $field['name'],
				'rows'        => $rows,
				'placeholder' => $field['placeholder'],
			);
			if ( $field['maxlength'] ) {
				$attrs['maxlength'] = (int) $field['maxlength'];
			}

			printf(
				'<div class="acfev-code-editor" data-mode="%s" data-lines="%s" data-indent_unit="%s" data-rows="%s" data-max_rows="%s">',
				esc_attr( $field['mode'] ),
				esc_attr( $field['lines'] ? 1 : 0 ),
				esc_attr( (int) $field['indent_unit'] ),
				esc_attr( $rows ),
				esc_attr( (int) $field['max_rows'] )
			);
			echo '<textarea ' . acf_esc_attrs( $attrs ) . '>' . esc_textarea( (string) $field['value'] ) . '</textarea>';
			echo '</div>';
		}

		public function validate_value( $valid, $value, $field, $input ) {
			if ( $field['maxlength'] && is_string( $value ) && mb_strlen( wp_unslash( $value ) ) > (int) $field['maxlength'] ) {
				/* translators: %d: max characters */
				return sprintf( __( 'Value must not exceed %d characters', 'acf' ), (int) $field['maxlength'] );
			}
			return $valid;
		}

		public function format_value( $value, $post_id, $field ) {
			if ( ! is_string( $value ) || '' === $value ) {
				return $value;
			}

			$formats = array_filter( (array) $field['return_format'] );

			if ( in_array( 'htmlentities', $formats, true ) ) {
				$value = htmlentities( $value );
			}
			if ( in_array( 'nl2br', $formats, true ) ) {
				$value = nl2br( $value );
			}

			return $value;
		}
	}

	add_action( 'acf/include_field_types', function () {
		acf_register_field_type( 'ACFEV_Field_Code_Editor' );
	} );
}

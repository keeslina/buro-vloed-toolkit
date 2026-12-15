<?php
/**
 * Extra instellingen voor het standaard ACF wysiwyg-veld (zoals ACFE):
 *  - acfe_wysiwyg_height        Hoogte van de editor (px)
 *  - acfe_wysiwyg_min_height    Minimale hoogte (px)
 *  - acfe_wysiwyg_max_height    Maximale hoogte (px), bij autoresize
 *  - acfe_wysiwyg_autoresize    Editor groeit mee met de inhoud
 *  - acfe_wysiwyg_custom_toolbar + acfe_wysiwyg_toolbar_buttons   Eigen knoppenbalk
 *
 * De opslag van de toolbar blijft gelijk aan ACFE:
 *   array( 'acfe_wysiwyg_toolbar_1' => array( array( 'acfe_wysiwyg_toolbar_row' => 'bold' ), ... ), ... )
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACFEV_Wysiwyg_Settings' ) ) {

	class ACFEV_Wysiwyg_Settings {

		public function __construct() {
			add_action( 'acf/render_field_settings/type=wysiwyg', array( $this, 'render_field_settings' ), 20 );
			add_filter( 'acf/update_field/type=wysiwyg', array( $this, 'update_field' ), 20 );
			add_filter( 'acf/field_wrapper_attributes', array( $this, 'wrapper_attributes' ), 10, 2 );
		}

		public function render_field_settings( $field ) {

			acf_render_field_setting( $field, array(
				'label'        => __( 'Hoogte', 'acfe-vervanger' ),
				'instructions' => __( 'Hoogte van de editor in pixels.', 'acfe-vervanger' ),
				'type'         => 'number',
				'name'         => 'acfe_wysiwyg_height',
				'append'       => 'px',
				'placeholder'  => 300,
			) );

			acf_render_field_setting( $field, array(
				'label'       => __( 'Minimale hoogte', 'acfe-vervanger' ),
				'type'        => 'number',
				'name'        => 'acfe_wysiwyg_min_height',
				'append'      => 'px',
				'placeholder' => 100,
			) );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Automatisch meegroeien', 'acfe-vervanger' ),
				'instructions' => __( 'De editor wordt groter naarmate er meer tekst in staat.', 'acfe-vervanger' ),
				'type'         => 'true_false',
				'name'         => 'acfe_wysiwyg_autoresize',
				'ui'           => 1,
			) );

			acf_render_field_setting( $field, array(
				'label'       => __( 'Maximale hoogte', 'acfe-vervanger' ),
				'type'        => 'number',
				'name'        => 'acfe_wysiwyg_max_height',
				'append'      => 'px',
				'conditions'  => array(
					array( array( 'field' => 'acfe_wysiwyg_autoresize', 'operator' => '==', 'value' => '1' ) ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Eigen knoppenbalk', 'acfe-vervanger' ),
				'type'         => 'true_false',
				'name'         => 'acfe_wysiwyg_custom_toolbar',
				'ui'           => 1,
			) );

			// De ACFE-structuur tonen als één regel per toolbar-rij, knoppen gescheiden door komma's.
			$rows = $this->get_rows( $field );
			for ( $i = 1; $i <= 4; $i++ ) {
				$setting                                 = $field;
				$setting[ 'acfev_toolbar_row_' . $i ] = isset( $rows[ $i ] ) ? implode( ', ', $rows[ $i ] ) : '';

				acf_render_field_setting( $setting, array(
					/* translators: %d: row number */
					'label'        => sprintf( __( 'Knoppenbalk rij %d', 'acfe-vervanger' ), $i ),
					'instructions' => 1 === $i ? __( 'TinyMCE-knoppen, gescheiden door komma\'s. Bijvoorbeeld: formatselect, bold, italic, bullist, numlist, link, unlink, |, undo, redo', 'acfe-vervanger' ) : '',
					'type'         => 'text',
					'name'         => 'acfev_toolbar_row_' . $i,
					'conditions'   => array(
						array( array( 'field' => 'acfe_wysiwyg_custom_toolbar', 'operator' => '==', 'value' => '1' ) ),
					),
				) );
			}
		}

		/**
		 * Komma-regels terugzetten naar de ACFE-structuur, zodat de JSON/export gelijk blijft.
		 */
		public function update_field( $field ) {
			$has_rows = false;
			$buttons  = array();

			for ( $i = 1; $i <= 4; $i++ ) {
				$key = 'acfev_toolbar_row_' . $i;
				if ( ! array_key_exists( $key, $field ) ) {
					continue;
				}
				$has_rows = true;
				$items    = array_filter( array_map( 'trim', explode( ',', (string) $field[ $key ] ) ), 'strlen' );
				unset( $field[ $key ] );

				if ( $items ) {
					$buttons[ 'acfe_wysiwyg_toolbar_' . $i ] = array_map( function ( $button ) {
						return array( 'acfe_wysiwyg_toolbar_row' => sanitize_text_field( $button ) );
					}, array_values( $items ) );
				}
			}

			if ( $has_rows ) {
				$field['acfe_wysiwyg_toolbar_buttons'] = $buttons;
			}

			return $field;
		}

		/**
		 * Toolbar-rijen uit de ACFE-structuur halen: [1 => ['bold', ...], 2 => [...]].
		 */
		private function get_rows( $field ) {
			$rows = array();
			$data = isset( $field['acfe_wysiwyg_toolbar_buttons'] ) ? $field['acfe_wysiwyg_toolbar_buttons'] : array();

			if ( ! is_array( $data ) ) {
				return $rows;
			}

			for ( $i = 1; $i <= 4; $i++ ) {
				$key = 'acfe_wysiwyg_toolbar_' . $i;
				if ( empty( $data[ $key ] ) || ! is_array( $data[ $key ] ) ) {
					continue;
				}
				$buttons = array();
				// Zowel lijst-vorm als "repeater"-vorm met willekeurige sleutels.
				foreach ( $data[ $key ] as $item ) {
					if ( is_array( $item ) && ! empty( $item['acfe_wysiwyg_toolbar_row'] ) ) {
						$buttons[] = $item['acfe_wysiwyg_toolbar_row'];
					} elseif ( is_string( $item ) && '' !== $item ) {
						$buttons[] = $item;
					}
				}
				if ( $buttons ) {
					$rows[ $i ] = $buttons;
				}
			}

			return $rows;
		}

		/**
		 * Hoogte- en toolbar-instellingen doorgeven aan de JS (assets/acfe-vervanger.js).
		 * Via data-attributen werkt het ook in ACF-blokken die via AJAX geladen worden.
		 */
		public function wrapper_attributes( $wrapper, $field ) {
			if ( 'wysiwyg' !== $field['type'] ) {
				return $wrapper;
			}

			$height     = isset( $field['acfe_wysiwyg_height'] ) ? (int) $field['acfe_wysiwyg_height'] : 0;
			$min_height = isset( $field['acfe_wysiwyg_min_height'] ) ? (int) $field['acfe_wysiwyg_min_height'] : 0;
			$max_height = isset( $field['acfe_wysiwyg_max_height'] ) ? (int) $field['acfe_wysiwyg_max_height'] : 0;
			$autoresize = ! empty( $field['acfe_wysiwyg_autoresize'] );

			if ( $height ) {
				$wrapper['data-acfev-height'] = $height;
			}
			if ( $min_height ) {
				$wrapper['data-acfev-min-height'] = $min_height;
			}
			if ( $max_height ) {
				$wrapper['data-acfev-max-height'] = $max_height;
			}
			if ( $autoresize ) {
				$wrapper['data-acfev-autoresize'] = 1;
			}

			if ( ! empty( $field['acfe_wysiwyg_custom_toolbar'] ) ) {
				$rows = $this->get_rows( $field );
				if ( $rows ) {
					$toolbar = array();
					foreach ( $rows as $i => $buttons ) {
						$toolbar[ 'toolbar' . $i ] = implode( ',', $buttons );
					}
					$wrapper['data-acfev-toolbar'] = wp_json_encode( $toolbar );
				}
			}

			return $wrapper;
		}
	}

	new ACFEV_Wysiwyg_Settings();
}

<?php
/**
 * ACFE-instelling "multiple" voor het standaard ACF-bestandsveld: meerdere bestanden in één veld.
 *
 * Opslag (gelijk aan ACFE): array met bijlage-ID's.
 * get_field() geeft een array terug met per bestand het ACF-formaat (array / url / id, volgens return_format).
 * Ook min / max (aantal bestanden) en button_label worden ondersteund.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACFEV_File_Multiple' ) ) {

	class ACFEV_File_Multiple {

		private $acf_renderer = null;
		private $pending      = array();

		public function __construct() {
			add_action( 'acf/render_field_settings/type=file', array( $this, 'render_field_settings' ), 20 );
			add_action( 'acf/render_field/type=file', array( $this, 'render_field' ), 5 );
			add_action( 'acf/render_field/type=file', array( $this, 'restore_renderer' ), 99 );
			add_filter( 'acf/pre_format_value', array( $this, 'pre_format_value' ), 10, 4 );
			add_filter( 'acf/update_value/type=file', array( $this, 'before_update' ), 5, 3 );
			add_filter( 'acf/update_value/type=file', array( $this, 'after_update' ), 99, 3 );
			add_filter( 'acf/validate_value/type=file', array( $this, 'validate_value' ), 20, 4 );
		}

		private function is_multiple( $field ) {
			return is_array( $field ) && isset( $field['type'] ) && 'file' === $field['type'] && ! empty( $field['multiple'] );
		}

		/** Opgeslagen waarde als lijst met ID's. */
		private function ids( $value ) {
			if ( empty( $value ) ) {
				return array();
			}
			$value = maybe_unserialize( $value );
			if ( ! is_array( $value ) ) {
				$value = array( $value );
			}
			$ids = array();
			foreach ( $value as $item ) {
				if ( is_array( $item ) && isset( $item['ID'] ) ) {
					$item = $item['ID'];
				}
				if ( is_numeric( $item ) && (int) $item > 0 ) {
					$ids[] = (int) $item;
				}
			}
			return $ids;
		}

		public function render_field_settings( $field ) {
			acf_render_field_setting( $field, array(
				'label'        => __( 'Meerdere bestanden', 'acfe-vervanger' ),
				'instructions' => __( 'Meer dan één bestand toestaan. get_field() geeft dan een lijst terug.', 'acfe-vervanger' ),
				'type'         => 'true_false',
				'name'         => 'multiple',
				'ui'           => 1,
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Minimum aantal', 'acfe-vervanger' ),
				'type'       => 'number',
				'name'       => 'min',
				'conditions' => array( array( array( 'field' => 'multiple', 'operator' => '==', 'value' => '1' ) ) ),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Maximum aantal', 'acfe-vervanger' ),
				'type'       => 'number',
				'name'       => 'max',
				'conditions' => array( array( array( 'field' => 'multiple', 'operator' => '==', 'value' => '1' ) ) ),
			) );

			acf_render_field_setting( $field, array(
				'label'      => __( 'Knoptekst', 'acfe-vervanger' ),
				'type'       => 'text',
				'name'       => 'button_label',
				'placeholder' => __( 'Add File', 'acf' ),
				'conditions' => array( array( array( 'field' => 'multiple', 'operator' => '==', 'value' => '1' ) ) ),
			) );
		}

		public function render_field( $field ) {
			if ( ! $this->is_multiple( $field ) ) {
				return;
			}

			if ( function_exists( 'acf_enqueue_uploader' ) ) {
				acf_enqueue_uploader();
			}

			$ids   = $this->ids( $field['value'] );
			$label = ! empty( $field['button_label'] ) ? $field['button_label'] : __( 'Add File', 'acf' );
			?>
			<div class="acfev-files" data-name="<?php echo esc_attr( $field['name'] ); ?>" data-library="<?php echo esc_attr( $field['library'] ?? 'all' ); ?>" data-mime_types="<?php echo esc_attr( $field['mime_types'] ?? '' ); ?>" data-max="<?php echo esc_attr( (int) ( $field['max'] ?? 0 ) ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $field['name'] ); ?>" value="" />
				<ul class="acfev-files__list">
					<?php foreach ( $ids as $id ) : ?>
						<?php
						$file = acf_get_attachment( $id );
						if ( ! $file ) {
							continue;
						}
						?>
						<li class="acfev-files__item" data-id="<?php echo esc_attr( $id ); ?>">
							<input type="hidden" name="<?php echo esc_attr( $field['name'] ); ?>[]" value="<?php echo esc_attr( $id ); ?>" />
							<img src="<?php echo esc_url( $file['icon'] ); ?>" alt="" />
							<span class="acfev-files__title"><?php echo esc_html( $file['title'] ); ?></span>
							<a class="acfev-files__name" href="<?php echo esc_url( $file['url'] ); ?>" target="_blank"><?php echo esc_html( $file['filename'] ); ?></a>
							<span class="acfev-files__size"><?php echo esc_html( size_format( $file['filesize'] ) ); ?></span>
							<a href="#" class="acfev-files__remove acf-icon -cancel small" title="<?php esc_attr_e( 'Remove', 'acf' ); ?>"></a>
						</li>
					<?php endforeach; ?>
				</ul>
				<button type="button" class="button acfev-files__add"><?php echo esc_html( $label ); ?></button>
			</div>
			<?php

			// ACF's eigen bestandsveld (priority 9) voor dit ene veld overslaan.
			$acf_type = acf_get_field_type( 'file' );
			if ( $acf_type && false !== has_action( 'acf/render_field/type=file', array( $acf_type, 'render_field' ) ) ) {
				remove_action( 'acf/render_field/type=file', array( $acf_type, 'render_field' ), 9 );
				$this->acf_renderer = $acf_type;
			}
		}

		public function restore_renderer( $field ) {
			if ( $this->acf_renderer ) {
				add_action( 'acf/render_field/type=file', array( $this->acf_renderer, 'render_field' ), 9, 1 );
				$this->acf_renderer = null;
			}
		}

		/**
		 * Formatteren vóór ACF's eigen bestandsformattering (die verwacht één ID).
		 */
		public function pre_format_value( $check, $value, $post_id, $field ) {
			if ( null !== $check || ! $this->is_multiple( $field ) ) {
				return $check;
			}

			$ids = $this->ids( $value );
			if ( ! $ids ) {
				return false;
			}

			$acf_type = acf_get_field_type( 'file' );
			$single   = $field;
			$single['multiple'] = 0;

			$output = array();
			foreach ( $ids as $id ) {
				$formatted = $acf_type ? $acf_type->format_value( $id, $post_id, $single ) : $id;
				if ( $formatted ) {
					$output[] = $formatted;
				}
			}

			return $output ? $output : false;
		}

		/**
		 * ACF's eigen opslag maakt van een lijst één ID; daarom de lijst hier bewaren en na ACF terugzetten.
		 */
		public function before_update( $value, $post_id, $field ) {
			if ( $this->is_multiple( $field ) ) {
				$ids = $this->ids( $value );
				$this->pending[ $field['key'] . '|' . $post_id ] = $ids;

				$info = function_exists( 'acf_get_post_id_info' ) ? acf_get_post_id_info( $post_id ) : array( 'type' => '' );
				if ( 'post' === $info['type'] && function_exists( 'acf_connect_attachment_to_post' ) ) {
					foreach ( $ids as $id ) {
						acf_connect_attachment_to_post( $id, $info['id'] );
					}
				}

				// ACF zelf krijgt één geldig ID (of niets); de volledige lijst zetten we in after_update terug.
				return $ids ? $ids[0] : '';
			}
			return $value;
		}

		public function after_update( $value, $post_id, $field ) {
			$key = ( $field['key'] ?? '' ) . '|' . $post_id;
			if ( $this->is_multiple( $field ) && array_key_exists( $key, $this->pending ) ) {
				$ids = $this->pending[ $key ];
				unset( $this->pending[ $key ] );
				return $ids ? array_map( 'strval', $ids ) : '';
			}
			return $value;
		}

		public function validate_value( $valid, $value, $field, $input ) {
			if ( true !== $valid || ! $this->is_multiple( $field ) ) {
				return $valid;
			}
			$count = count( $this->ids( $value ) );
			if ( ! empty( $field['min'] ) && $count < (int) $field['min'] ) {
				/* translators: %d: minimum */
				return sprintf( __( 'Kies minimaal %d bestanden.', 'acfe-vervanger' ), (int) $field['min'] );
			}
			if ( ! empty( $field['max'] ) && $count > (int) $field['max'] ) {
				/* translators: %d: maximum */
				return sprintf( __( 'Kies maximaal %d bestanden.', 'acfe-vervanger' ), (int) $field['max'] );
			}
			return $valid;
		}
	}

	new ACFEV_File_Multiple();
}

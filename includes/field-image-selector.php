<?php
/**
 * Onderdeel van ACFE Vervanger. Overgenomen uit de oorspronkelijke acf-extended.php.
 */

defined( 'ABSPATH' ) || exit;

/* ==========================================================================
   2. Image selector
   ========================================================================== */

/**
 * Custom ACFE Image Selector field (standalone clone)
 * Nabouw van acfe_field_image_selector zonder ACF Extended.
 */

if ( ! class_exists( 'Custom_ACFE_Image_Selector_Field' ) ) {

    class Custom_ACFE_Image_Selector_Field extends acf_field {

        public function __construct() {
            $this->name     = 'acfe_image_selector';
            $this->label    = __( 'Image Selector', 'acf' );
            $this->category = 'choice';
            $this->defaults = array(
                'choices'       => array(),
                'default_value' => '',
                'image_size'    => 'thumbnail',
                'width'         => '',
                'height'        => '',
                'border'        => 4,
                'return_format' => 'value',
                'allow_null'    => 0,
                'multiple'      => 0,
                'layout'        => 'horizontal',
            );
            parent::__construct();
        }

        /**
         * Veldinstellingen (zoals ACFE)
         */
        public function render_field_settings( $field ) {

            $field['choices']       = acf_encode_choices( $field['choices'] );
            $field['default_value'] = acf_encode_choices( $field['default_value'], false );

            acf_render_field_setting( $field, array(
                'label'        => __( 'Choices', 'acf' ),
                'instructions' => __( 'Enter each choice on a new line. Image can be an URL or an attachment ID. For example:', 'acf' ) . '<br /><br />' . __( 'choice1 : 895<br/>choice2 : /image.jpg', 'acf' ),
                'type'         => 'textarea',
                'name'         => 'choices',
            ) );

            acf_render_field_setting( $field, array(
                'label'        => __( 'Default Value', 'acf' ),
                'instructions' => __( 'Enter each default value on a new line', 'acf' ),
                'name'         => 'default_value',
                'type'         => 'textarea',
            ) );

            $image_sizes = $this->get_registered_image_sizes();
            unset( $image_sizes['full'] );

            acf_render_field_setting( $field, array(
                'label'   => __( 'Images Size', 'acf' ),
                'type'    => 'select',
                'name'    => 'image_size',
                'choices' => array_combine( array_keys( $image_sizes ), array_keys( $image_sizes ) ),
            ) );

            acf_render_field_setting( $field, array(
                'label'   => __( 'Container', 'acf' ),
                'type'    => 'text',
                'name'    => 'width',
                'prepend' => 'width',
            ) );

            acf_render_field_setting( $field, array(
                'label'   => '',
                'type'    => 'text',
                'name'    => 'height',
                'prepend' => 'height',
                '_append' => 'width',
            ) );

            acf_render_field_setting( $field, array(
                'label'   => '',
                'type'    => 'number',
                'min'     => 0,
                'name'    => 'border',
                'prepend' => 'border',
                'append'  => 'px',
                '_append' => 'width',
            ) );

            acf_render_field_setting( $field, array(
                'label'   => __( 'Return Value', 'acf' ),
                'type'    => 'radio',
                'name'    => 'return_format',
                'layout'  => 'horizontal',
                'choices' => array(
                    'value' => __( 'Value', 'acf' ),
                    'array' => __( 'Array', 'acf' ),
                    'image' => __( 'Image', 'acf' ),
                ),
            ) );

            acf_render_field_setting( $field, array(
                'label' => __( 'Allow Null?', 'acf' ),
                'name'  => 'allow_null',
                'type'  => 'true_false',
                'ui'    => 1,
            ) );

            acf_render_field_setting( $field, array(
                'label' => __( 'Select multiple values?', 'acf' ),
                'name'  => 'multiple',
                'type'  => 'true_false',
                'ui'    => 1,
            ) );

            acf_render_field_setting( $field, array(
                'label'   => __( 'Layout', 'acf' ),
                'type'    => 'radio',
                'name'    => 'layout',
                'layout'  => 'horizontal',
                'choices' => array(
                    'horizontal' => __( 'Horizontal', 'acf' ),
                    'vertical'   => __( 'Vertical', 'acf' ),
                ),
            ) );
        }

        /**
         * choices/default_value decoderen bij opslaan veldconfiguratie
         */
        public function update_field( $field ) {
            $field['choices']       = acf_decode_choices( $field['choices'] );
            $field['default_value'] = acf_decode_choices( $field['default_value'], true );

            if ( empty( $field['multiple'] ) ) {
                $field['default_value'] = $this->unarray( $field['default_value'] );
            }

            return $field;
        }

        /**
         * Keuzes omzetten naar image-HTML (zoals ACFE)
         */
        private function get_choices( $field ) {
            $choices = array();

            if ( empty( $field['choices'] ) || ! is_array( $field['choices'] ) ) {
                return $choices;
            }

            $size   = isset( $field['image_size'] ) ? $field['image_size'] : 'thumbnail';
            $width  = 150;
            $height = 150;

            if ( 'full' !== $size && function_exists( 'wp_get_registered_image_subsizes' ) ) {
                $subsizes = wp_get_registered_image_subsizes();
                if ( isset( $subsizes[ $size ] ) ) {
                    $width  = $subsizes[ $size ]['width'];
                    $height = $subsizes[ $size ]['height'] ? $subsizes[ $size ]['height'] : $width;
                }
            }

            $width  = $field['width'] ? $field['width'] : $width;
            $height = $field['height'] ? $field['height'] : $height;
            $border = isset( $field['border'] ) && $field['border'] ? $field['border'] : 0;

            foreach ( $field['choices'] as $value => $image ) {
                $url = $image;

                // attachment ID -> url
                if ( is_numeric( $image ) ) {
                    $src = wp_get_attachment_image_src( $image, $size );
                    if ( ! $src ) {
                        continue;
                    }
                    $url = $src[0];
                }

                $ext = strtolower( pathinfo( wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );

                $choices[ $value ] = sprintf(
                    '<div class="image %s %s" style="width:%spx;height:%spx;border-width:%spx"><img src="%s" /></div>',
                    esc_attr( $ext ),
                    esc_attr( $value ),
                    esc_attr( $width ),
                    esc_attr( $height ),
                    esc_attr( $border ),
                    esc_url( $url )
                );
            }

            return $choices;
        }

        /**
         * Render via ACF's eigen radio/checkbox
         */
        public function render_field( $field ) {
            $field['type']         = $field['multiple'] ? 'checkbox' : 'radio';
            $field['toggle']       = false;
            $field['allow_custom'] = false;
            $field['other_choice'] = false;

            if ( ! $field['multiple'] ) {
                $field['value'] = $this->unarray( $field['value'] );
            }

            $field['choices'] = $this->get_choices( $field );

            printf(
                '<div class="acfe-image-selector %s" data-allow_null="%s" data-multiple="%s">',
                esc_attr( $field['class'] ),
                esc_attr( $field['allow_null'] ),
                esc_attr( $field['multiple'] )
            );
            acf_render_field( $field );
            echo '</div>';
        }

        /**
         * Return format: value / array / image
         */
        public function format_value( $value, $post_id, $field ) {
            if ( empty( $value ) ) {
                return $value;
            }

            $is_array = is_array( $value );
            $value    = (array) $value;
            $choices  = isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array();

            foreach ( $value as &$v ) {
                $image = isset( $choices[ $v ] ) ? $choices[ $v ] : $v;

                // attachment ID naar URL resolven voor array/image formats
                if ( 'value' !== $field['return_format'] && is_numeric( $image ) ) {
                    $src = wp_get_attachment_image_src( $image, isset( $field['image_size'] ) ? $field['image_size'] : 'thumbnail' );
                    if ( $src ) {
                        $image = $src[0];
                    }
                }

                if ( 'image' === $field['return_format'] ) {
                    $v = $image;
                } elseif ( 'array' === $field['return_format'] ) {
                    $v = array(
                        'value' => $v,
                        'image' => $image,
                    );
                }
            }
            unset( $v );

            if ( ! $is_array ) {
                $value = $this->unarray( $value );
            }

            return $value;
        }

        /**
         * WP image sizes (vervangt acfe_get_registered_image_sizes)
         */
        private function get_registered_image_sizes() {
            $sizes = array();

            if ( function_exists( 'wp_get_registered_image_subsizes' ) ) {
                foreach ( wp_get_registered_image_subsizes() as $name => $data ) {
                    $sizes[ $name ] = array(
                        'name'   => $name,
                        'width'  => $data['width'],
                        'height' => $data['height'],
                    );
                }
            }

            $sizes['full'] = array( 'name' => 'full', 'width' => 0, 'height' => 0 );

            return $sizes;
        }

        /**
         * Single-element array uitpakken (vervangt acfe_unarray)
         */
        private function unarray( $value ) {
            if ( is_array( $value ) && 1 === count( $value ) ) {
                return reset( $value );
            }
            return $value;
        }
    }

    /**
     * Registratie + admin JS/CSS
     */
    class Custom_ACFE_Image_Selector_Bootstrap {

        public function __construct() {
            add_action( 'acf/include_field_types', array( $this, 'register_field_type' ) );
            add_action( 'acf/input/admin_footer', array( $this, 'admin_footer_scripts' ) );
        }

        public function register_field_type() {
            acf_register_field_type( 'Custom_ACFE_Image_Selector_Field' );
        }

        public function admin_footer_scripts() {
            ?>
            <style type="text/css">
				.acfe-image-selector .acf-radio-list,
				.acfe-image-selector .acf-checkbox-list {
					display: flex;
					flex-wrap: wrap;
					gap: 10px;
					padding: 5px 0;
				}
				.acfe-image-selector .acf-radio-list li,
				.acfe-image-selector .acf-checkbox-list li {
					margin: 0;
					line-height: 0;
					float: none;
				}
				.acfe-image-selector .acf-radio-list.acf-hl li,
				.acfe-image-selector .acf-checkbox-list.acf-hl li {
					margin-right: 0;
				}
				.acfe-image-selector .image {
					position: relative;
					display: flex;
					align-items: center;
					justify-content: center;
					box-sizing: border-box;
					border-style: solid;
					border-color: transparent;
					border-radius: 3px;
					overflow: hidden;
					background: #f0f0f1;
					transition: border-color 0.15s ease;
				}
				.acfe-image-selector .image img {
					max-width: 100%;
					max-height: 100%;
					object-fit: contain;
					display: block;
				}
				.acfe-image-selector input[type="radio"],
				.acfe-image-selector input[type="checkbox"] {
					position: absolute;
					opacity: 0;
					pointer-events: none;
				}
				.acfe-image-selector label {
					cursor: pointer;
					display: block;
				}
				.acfe-image-selector label:hover .image {
					border-color: #a7aaad;
				}
				.acfe-image-selector li.selected .image,
				.acfe-image-selector input:checked ~ .image,
				.acfe-image-selector label:has(input:checked) .image {
					border-color: #2271b1;
				}
				.acfe-image-selector .image::after {
					content: "";
					position: absolute;
					top: 4px;
					right: 4px;
					width: 16px;
					height: 16px;
					border-radius: 50%;
					background: #2271b1 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23fff' d='M9 18l-6-6 1.4-1.4L9 15.2 19.6 4.6 21 6z'/%3E%3C/svg%3E") center/11px no-repeat;
					opacity: 0;
					transition: opacity 0.15s ease;
				}
				.acfe-image-selector label:has(input:checked) .image::after {
					opacity: 1;
				}
            </style>

            <script type="text/javascript">
                (function($) {
                    if (typeof acf === 'undefined') {
                        return;
                    }

                    // Allow null: aangevinkte radio deselecteren bij klik
                    $(document).on('click', '.acfe-image-selector label', function(e) {
                        var $wrapper = $(this).closest('.acfe-image-selector');
                        if ($wrapper.data('allow_null') != 1 || $wrapper.data('multiple') == 1) {
                            return;
                        }
                        var $input = $(this).find('input[type="radio"]');
                        if ($input.length && $input.is(':checked')) {
                            e.preventDefault();
                            $input.prop('checked', false).trigger('change');
                        }
                    });
                })(jQuery);
            </script>
            <?php
        }
    }

    new Custom_ACFE_Image_Selector_Bootstrap();
}

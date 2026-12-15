<?php
/**
 * Onderdeel van ACFE Vervanger. Overgenomen uit de oorspronkelijke acf-extended.php.
 */

defined( 'ABSPATH' ) || exit;

/* ==========================================================================
   1. Color picker (palette, theme colors, return formats)
   ========================================================================== */

/**
 * Custom ACFE Color Picker Replacement
 * Breidt het standaard ACF Pro Color Picker veld uit met ACFE veldinstellingen,
 * Palette UI (cirkels) en Return Formats.
 */

if ( ! class_exists( 'Custom_ACFE_Color_Picker_Standalone' ) ) {

    class Custom_ACFE_Color_Picker_Standalone {

        /** ACF-veldtype waarvan de renderer tijdelijk is weggehaald (zie render_field). */
        private $acf_renderer_verwijderd = null;

        public function __construct() {
            // 1. Exact dezelfde ACFE veldinstellingen toevoegen aan de ACF Builder
            add_action( 'acf/render_field_settings/type=color_picker', array( $this, 'render_field_settings' ) );

            // 2. Schakel ACF JS-picker uit & render enkel Palette HTML bij display = palette
            add_action( 'acf/render_field/type=color_picker', array( $this, 'render_field' ), 5 );
            add_action( 'acf/render_field/type=color_picker', array( $this, 'herstel_acf_renderer' ), 99 );

            // 3. Styling & JS voor de cirkel-interactie
            add_action( 'acf/input/admin_footer', array( $this, 'admin_footer_scripts' ) );

            // 4. Return format afhandeling (Color Array, Slug, Label)
            add_filter( 'acf/format_value/type=color_picker', array( $this, 'format_value' ), 20, 3 );

            // 5. Hex normaliseren bij laden (#000 -> #000000, lowercase) zoals ACFE
            add_filter( 'acf/load_value/type=color_picker', array( $this, 'load_value' ), 20, 3 );

            // 6. 'colors' textarea naar array decoderen bij opslaan veldinstellingen
            add_filter( 'acf/update_field/type=color_picker', array( $this, 'update_field' ), 20, 1 );
        }

        /**
         * Normaliseer opgeslagen hex zodat 'selected' matching altijd werkt
         */
        public function load_value( $value, $post_id, $field ) {
            if ( empty( $value ) || ! is_string( $value ) ) {
                return $value;
            }
            return $this->normalize_hex( $value );
        }

        /**
         * Decodeer 'colors' textarea naar array bij opslaan van de veldconfiguratie
         */
        public function update_field( $field ) {
            if ( isset( $field['colors'] ) && ! is_array( $field['colors'] ) ) {
                $field['colors'] = acf_decode_choices( $field['colors'] );
            }
            return $field;
        }

        /**
         * Hex normaliseren zoals ACFE: shorthand uitklappen en lowercase forceren
         */
        private function normalize_hex( $value ) {
            if ( preg_match( '/^#[0-9a-f]{3}$/i', $value ) ) {
                $value = "#{$value[1]}{$value[1]}{$value[2]}{$value[2]}{$value[3]}{$value[3]}";
            }
            if ( preg_match( '/^#[0-9a-f]{6}$/i', $value ) ) {
                $value = strtolower( $value );
            }
            return $value;
        }

        /**
         * Veldinstellingen uitbreiden met ACFE-compatible keys
         */
        public function render_field_settings( $field ) {

            // Display Style ('default' vs 'palette')
            acf_render_field_setting( $field, array(
                'label'        => __( 'Display Style', 'acf' ),
                'instructions' => __( 'Kies hoe de color picker weergegeven moet worden', 'acf' ),
                'name'         => 'display',
                'type'         => 'select',
                'choices'      => array(
                    'default' => __( 'Default', 'acf' ),
                    'palette' => __( 'Palette', 'acf' ),
                ),
            ) );

            // Return Format
            acf_render_field_setting( $field, array(
                'label'        => __( 'Return Format', 'acf' ),
                'instructions' => __( 'Formaat van de geretourneerde waarde', 'acf' ),
                'type'         => 'select',
                'name'         => 'return_format',
                'choices'      => array(
                    'string'      => __( 'Color String (#hex of rgba)', 'acf' ),
                    'color_label' => __( 'Color Array', 'acf' ),
                    'slug'        => __( 'Slug', 'acf' ),
                    'label'       => __( 'Label', 'acf' ),
                ),
            ) );

            // Custom Colors (Vaste invoer van keuzes)
            // Opgeslagen als array (zie update_field); het textarea-veld verwacht tekst, anders crasht PHP 8.
            if ( isset( $field['colors'] ) && is_array( $field['colors'] ) ) {
                $field['colors'] = acf_encode_choices( $field['colors'], false );
            }
            acf_render_field_setting( $field, array(
                'label'        => __( 'Custom Colors', 'acf' ),
                'instructions' => __( 'Voer opties in per regel. Voorbeeld:<br>#2271b1 : Primary<br>#6c757d : Secondary', 'acf' ),
                'type'         => 'textarea',
                'name'         => 'colors',
            ) );

            // Use Theme Colors
            acf_render_field_setting( $field, array(
                'label'        => __( 'Use Theme Colors', 'acf' ),
                'instructions' => __( 'Automatisch theme.json en theme kleurenpaletten toevoegen', 'acf' ),
                'type'         => 'true_false',
                'name'         => 'theme_colors',
                'ui'           => 1,
            ) );
        }

        /**
         * Render enkel de Palette Cirkels als display op 'palette' staat
         */
        public function render_field( $field ) {
            if ( empty( $field['display'] ) || 'palette' !== $field['display'] ) {
                return;
            }

            $colors = $this->get_color_objects( $field );
            $value  = strtolower( (string) $field['value'] );

            ?>
            <div class="acfe-color-picker-palette-wrapper" data-name="<?php echo esc_attr( $field['name'] ); ?>">
                <input type="hidden" class="acfe-palette-input" name="<?php echo esc_attr( $field['name'] ); ?>" value="<?php echo esc_attr( $value ); ?>" />

                <div class="acf-color-picker-palette">
                    <?php foreach ( $colors as $color_code => $color_data ) : ?>
                        <?php
                        $color_code_clean = strtolower( $color_code );
                        $is_selected      = ( $color_code_clean === $value );
                        $class            = 'color' . ( $is_selected ? ' selected' : '' );
                        $label            = ! empty( $color_data['label'] ) ? $color_data['label'] : $color_code;
                        ?>
                        <a href="#" class="<?php echo esc_attr( $class ); ?>" data-color="<?php echo esc_attr( $color_code_clean ); ?>" title="<?php echo esc_attr( $label ); ?>">
                            <span class="color-alpha" style="background: <?php echo esc_attr( $color_code ); ?>;"></span>
                            <span class="dashicons dashicons-saved"></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php

            // Voorkom dat ACF daarna voor DIT veld de standaard input rendert (priority 9),
            // anders post een tweede input met dezelfde name en overschrijft die de palette-waarde.
            // Alleen tijdelijk: na dit veld zetten we ACF's renderer terug (priority 99), zodat
            // volgende kleurvelden (palette of niet) gewoon weer werken.
            $acf_type = acf_get_field_type( 'color_picker' );
            if ( $acf_type && false !== has_action( 'acf/render_field/type=color_picker', array( $acf_type, 'render_field' ) ) ) {
                remove_action( 'acf/render_field/type=color_picker', array( $acf_type, 'render_field' ), 9 );
                $this->acf_renderer_verwijderd = $acf_type;
            }
        }

        /**
         * Zet ACF's standaard-renderer terug nadat een palette-veld is gerenderd.
         */
        public function herstel_acf_renderer( $field ) {
            if ( $this->acf_renderer_verwijderd ) {
                add_action( 'acf/render_field/type=color_picker', array( $this->acf_renderer_verwijderd, 'render_field' ), 9, 1 );
                $this->acf_renderer_verwijderd = null;
            }
        }

        /**
         * Styling en JS interactie voor de cirkels
         */
        public function admin_footer_scripts() {
            ?>
            <style type="text/css">
				.acf-color-picker-palette {
					display: flex;
					flex-wrap: wrap;
					gap: 10px;
					align-items: center;
					padding: 5px 0;
				}
				.acf-color-picker-palette a.color {
					position: relative;
					width: 32px;
					height: 32px;
					border-radius: 50%;
					display: inline-flex;
					align-items: center;
					justify-content: center;
					text-decoration: none;
					transition: transform 0.15s ease, box-shadow 0.15s ease;
				}
				/* Rand over de kleur heen, zodat ook wit en lichte kleuren zichtbaar zijn */
				.acf-color-picker-palette a.color::after {
					content: '';
					position: absolute;
					inset: 0;
					border-radius: 50%;
					border: 1px solid rgba(0,0,0,0.25);
					pointer-events: none;
				}
				.acf-color-picker-palette a.color .color-alpha {
					position: absolute;
					top: 0; left: 0; right: 0; bottom: 0;
					border-radius: 50%;
				}
				.acf-color-picker-palette a.color .dashicons-saved {
					position: relative;
					z-index: 2;
					color: #fff;
					font-size: 18px;
					width: 18px;
					height: 18px;
					display: none;
					text-shadow: 0 1px 2px rgba(0,0,0,0.6);
				}
				.acf-color-picker-palette a.color:hover {
					transform: scale(1.1);
				}
				.acf-color-picker-palette a.color.selected {
					box-shadow: 0 0 0 2px #fff, 0 0 0 4px #2271b1;
				}
				.acf-color-picker-palette a.color.selected .dashicons-saved {
					display: block;
				}
				/* Vinkje leesbaar op witte/lichte kleuren */
				.acf-color-picker-palette a.color.selected .dashicons-saved {
					color: #fff;
					text-shadow: 0 0 2px rgba(0,0,0,0.9), 0 1px 3px rgba(0,0,0,0.6);
				}

				/* Noodgreep CSS: verberg eventuele Iris restanten strikt binnen het Palette veld */
				.acfe-color-picker-palette-wrapper ~ input,
				.acfe-color-picker-palette-wrapper ~ .wp-picker-container,
				.acf-field-color-picker[data-display="palette"] .wp-picker-container,
				.acf-field-color-picker[data-display="palette"] input.acf-color-picker {
					display: none !important;
				}
            </style>

            <script type="text/javascript">
                (function($) {
                    if (typeof acf === 'undefined') return;

                    // Klikken op kleurencirkel
                    $(document).on('click', '.acf-color-picker-palette a.color', function(e) {
                        e.preventDefault();
                        var $a = $(this);
                        var $wrapper = $a.closest('.acfe-color-picker-palette-wrapper');
                        var color = $a.data('color');

                        if ($a.hasClass('selected')) {
                            // Allow null: deselecteren bij nogmaals klikken
                            $wrapper.find('a.color').removeClass('selected');
                            $wrapper.find('.acfe-palette-input').val('').trigger('change');
                        } else {
                            $wrapper.find('a.color').removeClass('selected');
                            $a.addClass('selected');
                            $wrapper.find('.acfe-palette-input').val(color).trigger('change');
                        }
                    });
                })(jQuery);
            </script>
            <?php
        }

        /**
         * Converteer de opgeslagen waarde naar Color Array, Slug of Label bij get_field()
         */
        public function format_value( $value, $post_id, $field ) {
            if ( empty( $value ) ) {
                return $value;
            }

            $return_format = isset( $field['return_format'] ) ? $field['return_format'] : 'string';
            if ( 'string' === $return_format || 'value' === $return_format ) {
                return $value;
            }

            $objects        = $this->get_color_objects( $field );
            $normalized_val = strtolower( trim( $value ) );

            $object = isset( $objects[ $normalized_val ] ) ? $objects[ $normalized_val ] : array(
                'color' => $value,
                'slug'  => sanitize_title( $value ),
                'label' => $value,
                'rgba'  => $this->string_to_rgba_array( $value ),
            );

            if ( 'label' === $return_format ) {
                return $object['label'];
            }

            if ( 'slug' === $return_format ) {
                return $object['slug'];
            }

            if ( 'color_label' === $return_format || 'array' === $return_format ) {
                return $object;
            }

            return $value;
        }

        /**
         * Kleuren verzamelen uit theme.json, editor-color-palette en Custom Colors veldinstelling
         */
        private function get_color_objects( $field ) {
            $colors = array();

            // 1. Theme Colors
            if ( ! empty( $field['theme_colors'] ) ) {
                $editor_palette = get_theme_support( 'editor-color-palette' );
                if ( ! empty( $editor_palette[0] ) && is_array( $editor_palette[0] ) ) {
                    foreach ( $editor_palette[0] as $row ) {
                        $colors[ strtolower( $row['color'] ) ] = array(
                            'color' => $row['color'],
                            'slug'  => isset( $row['slug'] ) ? $row['slug'] : sanitize_title( $row['name'] ),
                            'label' => $row['name'],
                        );
                    }
                }

                // theme support: gradients
                $editor_gradients = get_theme_support( 'editor-gradient-presets' );
                if ( ! empty( $editor_gradients[0] ) && is_array( $editor_gradients[0] ) ) {
                    foreach ( $editor_gradients[0] as $row ) {
                        $gradient_key = strtolower( $row['gradient'] );
                        if ( ! isset( $colors[ $gradient_key ] ) ) {
                            $colors[ $gradient_key ] = array(
                                'color' => $row['gradient'],
                                'slug'  => isset( $row['slug'] ) ? $row['slug'] : sanitize_title( $row['name'] ),
                                'label' => $row['name'],
                            );
                        }
                    }
                }

                // theme.json (palette + gradients)
                $theme_json_palette = $this->get_theme_json_colors();
                foreach ( $theme_json_palette as $row ) {
                    $color_key = strtolower( $row['color'] );
                    if ( ! isset( $colors[ $color_key ] ) ) {
                        $colors[ $color_key ] = $row;
                    }
                }
            }

            // 2. Custom Colors
            if ( ! empty( $field['colors'] ) ) {
                $raw_colors = is_array( $field['colors'] ) ? $field['colors'] : acf_decode_choices( $field['colors'] );
                foreach ( $raw_colors as $color => $name ) {
                    $color_key = strtolower( $color );
                    if ( ! isset( $colors[ $color_key ] ) ) {
                        $colors[ $color_key ] = array(
                            'color' => $color,
                            'slug'  => sanitize_title( $name ),
                            'label' => $name,
                        );
                    }
                }
            }

            $objects = array();
            foreach ( $colors as $color => $row ) {
                $normalized = $this->normalize_hex( $color );
                $objects[ $normalized ] = array(
                    'color' => $normalized,
                    'slug'  => $row['slug'],
                    'label' => $row['label'],
                    'rgba'  => $this->string_to_rgba_array( $normalized ),
                );
            }

            return apply_filters( 'acfe/fields/color_picker/colors', $objects, $field );
        }

        /**
         * Kleuren en gradients uit theme.json lezen (zoals ACFE)
         */
        private function get_theme_json_colors() {
            $rows = array();

            if ( ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
                return $rows;
            }

            $theme_data     = WP_Theme_JSON_Resolver::get_theme_data();
            $theme_settings = $theme_data->get_settings();

            $sources = array(
                'color'    => isset( $theme_settings['color']['palette']['theme'] ) ? $theme_settings['color']['palette']['theme'] : array(),
                'gradient' => isset( $theme_settings['color']['gradients']['theme'] ) ? $theme_settings['color']['gradients']['theme'] : array(),
            );

            foreach ( $sources as $key => $list ) {
                foreach ( $list as $row ) {
                    if ( empty( $row[ $key ] ) ) {
                        continue;
                    }
                    $rows[] = array(
                        'color' => $row[ $key ],
                        'slug'  => isset( $row['slug'] ) ? $row['slug'] : sanitize_title( $row['name'] ),
                        'label' => isset( $row['name'] ) ? $row['name'] : $row[ $key ],
                    );
                }
            }

            return $rows;
        }

        /**
         * RGBA array genereren (matches met ACFE format)
         */
        private function string_to_rgba_array( $value ) {
            $value = is_string( $value ) ? trim( $value ) : '';

            preg_match( '/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $value, $matches );
            if ( count( $matches ) === 4 ) {
                return array(
                    'red'   => hexdec( $matches[1] ),
                    'green' => hexdec( $matches[2] ),
                    'blue'  => hexdec( $matches[3] ),
                    'alpha' => (float) 1,
                );
            }

            preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $value, $matches );
            if ( count( $matches ) === 4 ) {
                return array(
                    'red'   => hexdec( $matches[1] . $matches[1] ),
                    'green' => hexdec( $matches[2] . $matches[2] ),
                    'blue'  => hexdec( $matches[3] . $matches[3] ),
                    'alpha' => (float) 1,
                );
            }

            preg_match( '/^rgba?\(([0-9,.]+)\)/i', $value, $matches );
            if ( count( $matches ) === 2 ) {
                $decimals = explode( ',', $matches[1] );
                if ( count( $decimals ) === 4 ) {
                    return array(
                        'red'   => (int) $decimals[0],
                        'green' => (int) $decimals[1],
                        'blue'  => (int) $decimals[2],
                        'alpha' => (float) $decimals[3],
                    );
                }
                if ( count( $decimals ) === 3 ) {
                    return array(
                        'red'   => (int) $decimals[0],
                        'green' => (int) $decimals[1],
                        'blue'  => (int) $decimals[2],
                        'alpha' => (float) 1,
                    );
                }
            }

            return array( 'red' => 0, 'green' => 0, 'blue' => 0, 'alpha' => (float) 0 );
        }
    }

    new Custom_ACFE_Color_Picker_Standalone();
}

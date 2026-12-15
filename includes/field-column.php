<?php
/**
 * Onderdeel van ACFE Vervanger. Overgenomen uit de oorspronkelijke acf-extended.php.
 */

defined( 'ABSPATH' ) || exit;

/* ==========================================================================
   3. Column (alleen voor bestaande veldgroepen; liever niet meer gebruiken)
   ========================================================================== */

/**
 * Custom ACFE Column field (standalone clone)
 * Nabouw van acfe_field_column + acfe_pro_field_column zonder ACF Extended.
 */

if ( ! class_exists( 'Custom_ACFE_Column_Field' ) && class_exists( 'acf_field' ) ) {

    class Custom_ACFE_Column_Field extends acf_field {

        public function __construct() {
            $this->name     = 'acfe_column';
            $this->label    = __( 'Column', 'acf' );
            $this->category = 'layout';
            $this->defaults = array(
                'columns'         => '6/12',
                'endpoint'        => false,
                'border'          => '',
                'border_endpoint' => array( 'endpoint' ),
            );
            parent::__construct();
        }

        /**
         * Veldinstellingen: Columns, Endpoint, Border (zoals ACFE + Pro)
         */
        public function render_field_settings( $field ) {

            acf_render_field_setting( $field, array(
                'label'   => __( 'Columns', 'acf' ),
                'type'    => 'select',
                'name'    => 'columns',
                'choices' => array(
                    '1/12'  => '1/12',
                    '2/12'  => '2/12',
                    '3/12'  => '3/12',
                    '4/12'  => '4/12',
                    '5/12'  => '5/12',
                    '6/12'  => '6/12',
                    '7/12'  => '7/12',
                    '8/12'  => '8/12',
                    '9/12'  => '9/12',
                    '10/12' => '10/12',
                    '11/12' => '11/12',
                    '12/12' => '12/12',
                ),
                'class'             => 'acfe-field-columns',
                'conditional_logic' => array(
                    array(
                        array(
                            'field'    => 'endpoint',
                            'operator' => '!=',
                            'value'    => '1',
                        ),
                    ),
                ),
            ) );

            acf_render_field_setting( $field, array(
                'label'        => __( 'Endpoint', 'acf' ),
                'instructions' => __( 'Define an endpoint for the previous columns to stop.', 'acf' ),
                'name'         => 'endpoint',
                'type'         => 'true_false',
                'ui'           => 1,
                'class'        => 'acfe-field-columns-endpoint',
            ) );

            acf_render_field_setting( $field, array(
                'label'   => __( 'Border', 'acf' ),
                'type'    => 'checkbox',
                'name'    => 'border',
                'layout'  => 'horizontal',
                'choices' => array(
                    'column' => __( 'Column Border', 'acf' ),
                    'fields' => __( 'Fields Border', 'acf' ),
                ),
                'conditional_logic' => array(
                    array(
                        array(
                            'field'    => 'endpoint',
                            'operator' => '!=',
                            'value'    => '1',
                        ),
                    ),
                ),
            ) );

            acf_render_field_setting( $field, array(
                'label'   => __( 'Border', 'acf' ),
                'type'    => 'checkbox',
                'name'    => 'border_endpoint',
                'layout'  => 'horizontal',
                'choices' => array(
                    'endpoint' => __( 'Endpoint Border', 'acf' ),
                ),
                'conditional_logic' => array(
                    array(
                        array(
                            'field'    => 'endpoint',
                            'operator' => '==',
                            'value'    => '1',
                        ),
                    ),
                ),
            ) );
        }

        /**
         * Label aanpassen, veld slaat niets op
         */
        public function load_field( $field ) {
            $columns = $field['columns'] ? ucfirst( $field['columns'] ) : '';
            if ( ! empty( $field['endpoint'] ) ) {
                $columns = 'Endpoint';
            }

            $field['label']        = '(Column ' . $columns . ')';
            $field['name']         = '';
            $field['instructions'] = '';
            $field['required']     = 0;
            $field['value']        = false;

            return $field;
        }

        /**
         * Label verbergen in admin
         */
        public function prepare_field( $field ) {
            global $pagenow;

            // niet renderen op user/term schermen (zoals ACFE)
            if ( ( acf_is_screen( array( 'profile', 'user-edit' ) ) || ( acf_is_screen( 'user' ) && ! is_multisite() ) || 'term.php' === $pagenow ) ) {
                return false;
            }
            if ( 'edit-tags.php' === $pagenow ) {
                return false;
            }

            $field['label'] = false;
            return $field;
        }

        /**
         * Render enkel een lege .acf-fields container; JS vult deze met de
         * volgende velden tot aan de volgende column/endpooint.
         */
        public function render_field( $field ) {
            echo '<div class="acf-fields"></div>';
        }
    }

    /**
     * Registratie + wrapper attributes + JS/CSS
     */
    class Custom_ACFE_Column_Bootstrap {

        public function __construct() {
            add_action( 'acf/include_field_types', array( $this, 'register_field_type' ) );

            // Auto/Fill keuzes toevoegen aan de 'columns' setting
            add_filter( 'acf/prepare_field/name=columns', array( $this, 'prepare_columns' ), 5 );

            // data-columns / data-endpoint / borders op de field wrapper
            add_filter( 'acf/field_wrapper_attributes', array( $this, 'field_wrapper_attributes' ), 10, 2 );

            // Admin JS + CSS
            add_action( 'acf/input/admin_footer', array( $this, 'admin_footer_scripts' ) );
        }

        public function register_field_type() {
            acf_register_field_type( 'Custom_ACFE_Column_Field' );
        }

        /**
         * 'auto' en 'fill' keuzes (zoals ACFE Pro)
         */
        public function prepare_columns( $field ) {
            $wrapper = isset( $field['wrapper'] ) ? $field['wrapper'] : null;
            if ( ! $wrapper || ! isset( $wrapper['data-setting'] ) || 'acfe_column' !== $wrapper['data-setting'] ) {
                return $field;
            }

            $field['choices'] = array_merge( array(
                'auto' => 'Auto',
                'fill' => 'Fill',
            ), $field['choices'] );

            return $field;
        }

        /**
         * Wrapper attributes: data-columns, data-endpoint, data-column-border, data-fields-border
         */
        public function field_wrapper_attributes( $wrapper, $field ) {
            if ( ! isset( $field['type'] ) || 'acfe_column' !== $field['type'] ) {
                return $wrapper;
            }

            if ( ! empty( $field['endpoint'] ) ) {
                $wrapper['data-endpoint'] = $field['endpoint'];
            } elseif ( ! empty( $field['columns'] ) ) {
                $wrapper['data-columns'] = $field['columns'];
            }

            if ( is_array( $field['border'] ) && in_array( 'column', $field['border'], true ) ) {
                $wrapper['data-column-border'] = true;
            }

            if ( ! empty( $field['endpoint'] ) && is_array( $field['border_endpoint'] ) && in_array( 'endpoint', $field['border_endpoint'], true ) ) {
                $wrapper['data-column-border'] = true;
            }

            if ( is_array( $field['border'] ) && in_array( 'fields', $field['border'], true ) ) {
                $wrapper['data-fields-border'] = true;
            }

            return $wrapper;
        }

        /**
         * Column JS (verplaatst velden in de kolom-container) + CSS
         */
        public function admin_footer_scripts() {
            ?>
            <style type="text/css">
				.acf-fields.acfe-column-wrapper {
					display: -webkit-box;
					display: -ms-flexbox;
					display: flex;
					-ms-flex-wrap: wrap;
					flex-wrap: wrap;
					-ms-flex-line-pack: start;
					align-content: flex-start;
				}
				.acf-fields.acfe-column-wrapper > .acf-tab-wrap { width: 100%; }
				.acf-fields.acfe-column-wrapper > .acf-field { width: 100%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column {
					-webkit-box-sizing: border-box;
					box-sizing: border-box;
					padding: 0;
					border-top-width: 0;
				}
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-endpoint="1"] {
					width: 100%;
					border-top: 1px solid #eee;
				}
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-endpoint="1"] + .acf-field:not(.acf-field-acfe-column),
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-endpoint="1"]:last-child {
					border-top: none;
				}
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="1/12"]  { width: 8.333333%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="2/12"]  { width: 16.66666%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="3/12"]  { width: 25%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="4/12"]  { width: 33.33333%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="5/12"]  { width: 41.66667%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="6/12"]  { width: 50%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="7/12"]  { width: 58.33333%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="8/12"]  { width: 66.66666%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="9/12"]  { width: 75%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="10/12"] { width: 83.33333%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="11/12"] { width: 91.66667%; }
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="12/12"] { width: 100%; border-right: 0; }

				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="auto"] {
					-webkit-box-flex: 0;
					-ms-flex: 0 0 auto;
					flex: 0 0 auto;
				}
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="fill"] {
					-webkit-box-flex: 1;
					-ms-flex: 1;
					flex: 1;
				}
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="12/12"]:last-child,
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="auto"]:last-child {
					border-right: 0;
				}

				/* Borders */
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-column-border="1"] {
					border-right: 1px solid #eee;
				}
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-endpoint="1"][data-column-border="1"] {
					border-top: 1px solid #eee;
				}
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-endpoint="1"][data-column-border="1"] + .acf-field:not(.acf-field-acfe-column),
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-endpoint="1"][data-column-border="1"]:last-child {
					border-top: none;
				}
				.acf-fields.acfe-column-wrapper > .acf-field[data-fields-border="1"] > .acf-input > .acf-fields > .acf-field {
					border-top-width: 1px;
				}

				/* Inner fields van de column */
				.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column > .acf-input > .acf-fields > .acf-field {
					border-top-width: 0;
				}
				.acf-fields.acfe-column-wrapper.-left > .acf-field.acf-field-acfe-column > .acf-input {
					float: none;
					width: auto;
					margin: 0;
					padding: 0;
				}
				.acf-repeater .acf-row.-collapsed > .acf-fields.acfe-column-wrapper { display: table-cell; }
				.acf-repeater .acf-row.-collapsed > .acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column.-collapsed-target { width: 100%; }

				@media only screen and (max-width: 1024px) {
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="1/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="2/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="3/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="4/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="5/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="7/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="8/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="9/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="10/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="11/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="auto"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="fill"] {
						width: 50%;
					}
				}
				@media only screen and (max-width: 640px) {
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="1/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="2/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="3/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="4/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="5/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="6/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="7/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="8/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="9/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="10/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="11/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="12/12"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="auto"],
					.acf-fields.acfe-column-wrapper > .acf-field.acf-field-acfe-column[data-columns="fill"] {
						width: 100%;
					}
				}
            </style>

            <script type="text/javascript">
                (function($) {
                    if (typeof acf === 'undefined') {
                        return;
                    }

                    /**
                     * Column Field model (kloon van ACFE's Column field)
                     * Verplaatst de velden na een column in de eigen .acf-fields
                     * container tot de volgende acfe_column, en maakt de parent
                     * een flex-wrapper zodat de breedtes via data-columns werken.
                     */
                    var Column = acf.Field.extend({

                        wait: 'new_field',

                        type: 'acfe_column',

                        $control: function() {
                            return this.$('.acf-fields:first');
                        },

                        $inputWrap: function() {
                            return this.$('> .acf-input > .acf-fields:first');
                        },

                        initialize: function() {

                            // In tabel-context (repeater/layout table): kolom-verdeling
                            // niet mogelijk - th verwijderen en field weglaten.
                            if (this.$el.is('td')) {
                                this.$el.closest('.acf-table').find('th[data-type="acfe_column"]').remove();
                                this.remove();
                            }

                            // Endpoint: volledig onzichtbaar, fungeert alleen als stop
                            if (this.get('endpoint')) {
                                this.$el.find('> .acf-label').remove();
                                this.$el.find('> .acf-input').remove();
                                return;
                            }

                            var $field  = this.$el;
                            var $label  = $field.find('> .acf-label');
                            var $wrap   = this.$control();

                            $label.remove();

                            var $parent = $field.parent();
                            $parent.addClass('acfe-column-wrapper');
                            $wrap.addClass($parent.hasClass('-left') ? '-left' : '');
                            $wrap.addClass($parent.hasClass('-clear') ? '-clear' : '');

                            // Verplaats alle velden tot de volgende column in deze kolom
                            $wrap.append($field.nextUntil('.acf-field-acfe-column', '.acf-field'));
                        }

                    });

                    acf.registerFieldType(Column);

                })(jQuery);
            </script>
            <?php
        }
    }

    new Custom_ACFE_Column_Bootstrap();
}

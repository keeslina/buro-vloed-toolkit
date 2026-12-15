<?php
/**
 * Veldtype acfe_taxonomy_terms: kies termen uit één of meer taxonomieën.
 *
 * Opslag (gelijk aan ACFE): term-ID of een array met term-ID's.
 * Return format: "object" (WP_Term), "name" (naam) of "id" (term-ID).
 * Optioneel: save_terms / load_terms koppelen de termen ook echt aan het bericht.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACFEV_Field_Taxonomy_Terms' ) ) {

	class ACFEV_Field_Taxonomy_Terms extends ACFEV_Choice_Field {

		public function __construct() {
			$this->name     = 'acfe_taxonomy_terms';
			$this->label    = __( 'Taxonomy Terms', 'acf' );
			$this->category = 'relational';
			$this->defaults = array_merge( $this->choice_defaults(), array(
				'taxonomy'      => array(),
				'allow_terms'   => '',
				'allow_level'   => '',
				'return_format' => 'id',
				'save_terms'    => 0,
				'load_terms'    => 0,
			) );
			parent::__construct();
		}

		public function render_field_settings( $field ) {

			acf_render_field_setting( $field, array(
				'label'        => __( 'Allow Taxonomy', 'acf' ),
				'instructions' => __( 'Leeg laten om alle taxonomieën toe te staan.', 'acfe-vervanger' ),
				'type'         => 'select',
				'name'         => 'taxonomy',
				'choices'      => acf_get_taxonomy_labels(),
				'multiple'     => 1,
				'ui'           => 1,
				'allow_null'   => 1,
				'placeholder'  => __( 'All taxonomies', 'acf' ),
			) );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Allow Level', 'acf' ),
				'instructions' => __( 'Alleen termen op dit niveau tonen (1 = hoofdniveau). Leeg laten voor alle niveaus.', 'acfe-vervanger' ),
				'type'         => 'number',
				'name'         => 'allow_level',
				'min'          => 1,
			) );

			$this->render_appearance_settings( $field );

			acf_render_field_setting( $field, array(
				'label'   => __( 'Return Value', 'acf' ),
				'type'    => 'radio',
				'name'    => 'return_format',
				'layout'  => 'horizontal',
				'choices' => array(
					'object' => __( 'Term object', 'acf' ),
					'name'   => __( 'Term name', 'acf' ),
					'id'     => __( 'Term ID', 'acf' ),
				),
			) );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Save Terms', 'acf' ),
				'instructions' => __( 'Connect selected terms to the post', 'acf' ),
				'type'         => 'true_false',
				'name'         => 'save_terms',
				'ui'           => 1,
			) );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Load Terms', 'acf' ),
				'instructions' => __( 'Load value from posts terms', 'acf' ),
				'type'         => 'true_false',
				'name'         => 'load_terms',
				'ui'           => 1,
			) );
		}

		private function get_taxonomies( $field ) {
			$taxonomies = array_filter( (array) $field['taxonomy'] );
			if ( empty( $taxonomies ) ) {
				$taxonomies = array_keys( acf_get_taxonomy_labels() );
			}
			return array_values( array_filter( $taxonomies, 'taxonomy_exists' ) );
		}

		protected function get_choices( $field ) {
			$taxonomies = $this->get_taxonomies( $field );
			$level      = (int) $field['allow_level'];
			$choices    = array();

			foreach ( $taxonomies as $taxonomy ) {
				$terms = get_terms( array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				) );

				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					continue;
				}

				$group = array();
				foreach ( $this->sort_hierarchical( $terms ) as $item ) {
					list( $term, $depth ) = $item;
					if ( $level && ( $depth + 1 ) !== $level ) {
						continue;
					}
					$prefix                     = $level ? '' : str_repeat( '- ', $depth );
					$group[ (string) $term->term_id ] = $prefix . $term->name;
				}

				if ( count( $taxonomies ) > 1 ) {
					$tax_object                      = get_taxonomy( $taxonomy );
					$choices[ $tax_object->label ] = $group;
				} else {
					$choices = $group;
				}
			}

			return $choices;
		}

		/**
		 * Termen sorteren als boom: ouder, dan kinderen. Geeft [term, diepte] terug.
		 */
		private function sort_hierarchical( $terms ) {
			$by_parent = array();
			foreach ( $terms as $term ) {
				$by_parent[ (int) $term->parent ][] = $term;
			}

			$ids    = wp_list_pluck( $terms, 'term_id' );
			$result = array();

			$walk = function ( $parent, $depth ) use ( &$walk, &$by_parent, &$result ) {
				if ( empty( $by_parent[ $parent ] ) ) {
					return;
				}
				foreach ( $by_parent[ $parent ] as $term ) {
					$result[] = array( $term, $depth );
					$walk( (int) $term->term_id, $depth + 1 );
				}
			};

			// Wortels: termen zonder ouder, of waarvan de ouder niet in de lijst staat.
			$ids = array_map( 'intval', $ids );
			foreach ( $terms as $term ) {
				$parent = (int) $term->parent;
				if ( 0 === $parent || ! in_array( $parent, $ids, true ) ) {
					$result[] = array( $term, 0 );
					$walk( (int) $term->term_id, 1 );
				}
			}

			return $result;
		}

		public function load_value( $value, $post_id, $field ) {
			if ( empty( $field['load_terms'] ) ) {
				return $value;
			}

			$info = acf_get_post_id_info( $post_id );
			if ( 'post' !== $info['type'] ) {
				return $value;
			}

			$ids = array();
			foreach ( $this->get_taxonomies( $field ) as $taxonomy ) {
				$terms = wp_get_object_terms( $info['id'], $taxonomy, array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $terms ) ) {
					$ids = array_merge( $ids, $terms );
				}
			}

			return $ids ? array_map( 'strval', $ids ) : $value;
		}

		public function update_value( $value, $post_id, $field ) {
			$value = parent::update_value( $value, $post_id, $field );

			if ( ! empty( $field['save_terms'] ) ) {
				$info = acf_get_post_id_info( $post_id );
				if ( 'post' === $info['type'] ) {
					$ids = array_map( 'intval', array_filter( (array) $value ) );
					foreach ( $this->get_taxonomies( $field ) as $taxonomy ) {
						$tax_ids = array();
						foreach ( $ids as $id ) {
							$term = get_term( $id );
							if ( $term && ! is_wp_error( $term ) && $term->taxonomy === $taxonomy ) {
								$tax_ids[] = $id;
							}
						}
						wp_set_object_terms( $info['id'], $tax_ids, $taxonomy, false );
					}
				}
			}

			return $value;
		}

		/**
		 * Term opzoeken op ID; valt terug op slug voor oudere/afwijkende waarden.
		 */
		private function get_term_from_value( $value, $field ) {
			if ( $value instanceof WP_Term ) {
				return $value;
			}
			if ( is_numeric( $value ) ) {
				$term = get_term( (int) $value );
				return ( $term && ! is_wp_error( $term ) ) ? $term : null;
			}
			foreach ( $this->get_taxonomies( $field ) as $taxonomy ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				if ( $term ) {
					return $term;
				}
			}
			return null;
		}

		public function format_value( $value, $post_id, $field ) {
			if ( empty( $value ) ) {
				return $value;
			}

			$value    = $this->normalize_value( $value, $field );
			$is_array = is_array( $value );
			$output   = array();

			foreach ( (array) $value as $v ) {
				$term = $this->get_term_from_value( $v, $field );
				if ( ! $term ) {
					continue;
				}
				if ( 'object' === $field['return_format'] ) {
					$output[] = $term;
				} elseif ( 'name' === $field['return_format'] ) {
					$output[] = $term->name;
				} else {
					$output[] = (int) $term->term_id;
				}
			}

			if ( ! $is_array ) {
				return $output ? reset( $output ) : null;
			}

			return $output;
		}
	}

	add_action( 'acf/include_field_types', function () {
		acf_register_field_type( 'ACFEV_Field_Taxonomy_Terms' );
	} );
}

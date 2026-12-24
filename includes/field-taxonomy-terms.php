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
				'field_type'    => 'checkbox', // Zelfde standaard als ACFE.
				'allow_terms'   => array(),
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
				'label'        => __( 'Allow Terms', 'acf' ),
				'instructions' => __( 'Alleen deze termen tonen. Leeg laten voor alle termen.', 'acfe-vervanger' ),
				'type'         => 'select',
				'name'         => 'allow_terms',
				'choices'      => $this->get_allow_terms_choices( $field ),
				'multiple'     => 1,
				'ui'           => 1,
				'allow_null'   => 1,
				'placeholder'  => __( 'All terms', 'acf' ),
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

		/**
		 * Keuzes voor de instelling "Allow Terms", in het formaat van ACFE:
		 * all_{taxonomie}, all_{taxonomie}|{niveau}, {term-ID}, {term-ID}_childs, {term-ID}_all_childs.
		 */
		private function get_allow_terms_choices( $field ) {
			$choices = array();

			foreach ( $this->get_taxonomies( $field ) as $taxonomy ) {
				$tax_object = get_taxonomy( $taxonomy );
				$label      = $tax_object ? $tax_object->label : $taxonomy;
				$terms      = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
				$group      = array( 'all_' . $taxonomy => sprintf( '(Alle %s)', $label ) );

				if ( is_wp_error( $terms ) ) {
					$terms = array();
				}

				$max_depth = 0;
				foreach ( $this->sort_hierarchical( $terms ) as $item ) {
					list( $term, $depth ) = $item;
					$max_depth            = max( $max_depth, $depth );
				}
				if ( is_taxonomy_hierarchical( $taxonomy ) ) {
					for ( $i = 1; $i <= $max_depth + 1; $i++ ) {
						$group[ 'all_' . $taxonomy . '|' . $i ] = sprintf( '(Alle %s, niveau %d)', $label, $i );
					}
				}

				foreach ( $this->sort_hierarchical( $terms ) as $item ) {
					list( $term, $depth ) = $item;
					$name                 = str_repeat( '- ', $depth ) . $term->name;
					$group[ (string) $term->term_id ] = $name;
					if ( is_taxonomy_hierarchical( $taxonomy ) ) {
						$group[ $term->term_id . '_childs' ]     = $name . ' (directe subtermen)';
						$group[ $term->term_id . '_all_childs' ] = $name . ' (alle subtermen)';
					}
				}

				$choices[ $label ] = $group;
			}

			// Opgeslagen waarden die (nu) niet bestaan toch tonen, zodat ze niet stilletjes verdwijnen.
			foreach ( (array) $field['allow_terms'] as $id ) {
				$found = false;
				foreach ( $choices as $group ) {
					if ( isset( $group[ $id ] ) ) {
						$found = true;
						break;
					}
				}
				if ( ! $found && '' !== (string) $id ) {
					$choices[ __( 'Overig', 'acfe-vervanger' ) ][ $id ] = $id;
				}
			}

			return $choices;
		}

		/**
		 * Termen die door "Allow Terms" toegestaan zijn (null = geen beperking).
		 */
		private function get_allowed_term_ids( $field ) {
			$rules = array_filter( array_map( 'strval', (array) $field['allow_terms'] ), 'strlen' );
			if ( empty( $rules ) ) {
				return null;
			}

			$taxonomies = $this->get_taxonomies( $field );
			$allowed    = array();

			foreach ( $rules as $rule ) {
				if ( 0 === strpos( $rule, 'all_' ) ) {
					$taxonomy = substr( $rule, 4 );
					$level    = 0;
					if ( false !== strpos( $taxonomy, '|' ) ) {
						list( $taxonomy, $level ) = explode( '|', $taxonomy, 2 );
						$level                    = (int) $level;
					}
					if ( ! in_array( $taxonomy, $taxonomies, true ) ) {
						continue;
					}
					$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
					if ( is_wp_error( $terms ) ) {
						continue;
					}
					foreach ( $terms as $term ) {
						if ( ! $level || count( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) ) + 1 === $level ) {
							$allowed[ (int) $term->term_id ] = true;
						}
					}
				} elseif ( '_all_childs' === substr( $rule, -11 ) ) {
					$term = get_term( (int) substr( $rule, 0, -11 ) );
					if ( $term && ! is_wp_error( $term ) && in_array( $term->taxonomy, $taxonomies, true ) ) {
						$children = get_term_children( $term->term_id, $term->taxonomy );
						foreach ( is_wp_error( $children ) ? array() : $children as $child ) {
							$allowed[ (int) $child ] = true;
						}
					}
				} elseif ( '_childs' === substr( $rule, -7 ) ) {
					$term = get_term( (int) substr( $rule, 0, -7 ) );
					if ( $term && ! is_wp_error( $term ) && in_array( $term->taxonomy, $taxonomies, true ) ) {
						$children = get_terms( array( 'taxonomy' => $term->taxonomy, 'parent' => $term->term_id, 'hide_empty' => false, 'fields' => 'ids' ) );
						foreach ( is_wp_error( $children ) ? array() : $children as $child ) {
							$allowed[ (int) $child ] = true;
						}
					}
				} elseif ( is_numeric( $rule ) ) {
					$term = get_term( (int) $rule );
					if ( $term && ! is_wp_error( $term ) && in_array( $term->taxonomy, $taxonomies, true ) ) {
						$allowed[ (int) $term->term_id ] = true;
					}
				}
			}

			return $allowed;
		}

		protected function get_choices( $field ) {
			$taxonomies = $this->get_taxonomies( $field );
			$level      = (int) $field['allow_level'];
			$allowed    = $this->get_allowed_term_ids( $field );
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
					if ( null !== $allowed && ! isset( $allowed[ (int) $term->term_id ] ) ) {
						continue;
					}
					$prefix                     = $level ? '' : str_repeat( '- ', $depth );
					$group[ (string) $term->term_id ] = $prefix . $term->name;
				}

				if ( empty( $group ) ) {
					continue;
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

		/**
		 * Precies zoals ACFE: een opgeslagen lijst blijft een lijst, een losse waarde blijft los.
		 * Return "id" geeft de opgeslagen waarde ongewijzigd terug, zonder de term op te halen.
		 * Kan een term niet geladen worden (bijvoorbeeld omdat User Access Manager hem voor deze
		 * bezoeker verbergt), dan blijft de opgeslagen waarde staan, net als bij ACFE. Zo valt het
		 * thema nooit terug op "geen categorie".
		 */
		public function format_value( $value, $post_id, $field ) {
			if ( empty( $value ) ) {
				return $value;
			}

			$is_array = is_array( $value );
			$values   = $is_array ? $value : array( $value );

			if ( 'object' === $field['return_format'] || 'name' === $field['return_format'] ) {
				foreach ( $values as &$v ) {
					$term = $this->get_term_from_value( $v, $field );
					if ( ! $term ) {
						continue;
					}
					$v = 'object' === $field['return_format'] ? $term : $term->name;
				}
				unset( $v );
			}

			return $is_array ? $values : reset( $values );
		}
	}

	add_action( 'acf/include_field_types', function () {
		acf_register_field_type( 'ACFEV_Field_Taxonomy_Terms' );
	} );
}

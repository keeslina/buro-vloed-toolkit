<?php
/**
 * Veldtype acfe_advanced_link: link naar een eigen URL, een bericht/pagina of een term.
 *
 * Opslag (gelijk aan ACFE):
 *   array( 'type' => 'url'|'post'|'term', 'value' => URL of ID, 'title' => '', 'target' => true|false )
 *
 * Teruggegeven waarde (get_field):
 *   array(
 *     'type'   => 'url'|'post'|'term',
 *     'title'  => ingevulde linktekst,
 *     'name'   => naam van het gekozen bericht/term (of de URL),
 *     'url'    => de uiteindelijke URL,
 *     'target' => '_blank' als "nieuw venster" aan staat, anders '',
 *     'post'   => bericht-ID (bij type post),
 *     'term'   => term-ID (bij type term),
 *     'value'  => bericht-ID, term-ID of URL,
 *   )
 * of false als er niets is ingevuld.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACFEV_Field_Advanced_Link' ) ) {

	class ACFEV_Field_Advanced_Link extends acf_field {

		public function __construct() {
			$this->name     = 'acfe_advanced_link';
			$this->label    = __( 'Advanced Link', 'acf' );
			$this->category = 'relational';
			$this->defaults = array(
				'post_type'   => array(),
				'taxonomy'    => array(),
				'post_status' => array(),
			);
			parent::__construct();

			add_action( 'wp_ajax_acfev_link_query', array( $this, 'ajax_query' ) );
		}

		public function render_field_settings( $field ) {

			acf_render_field_setting( $field, array(
				'label'       => __( 'Filter by Post Type', 'acf' ),
				'type'        => 'select',
				'name'        => 'post_type',
				'choices'     => acf_get_pretty_post_types(),
				'multiple'    => 1,
				'ui'          => 1,
				'allow_null'  => 1,
				'placeholder' => __( 'All post types', 'acf' ),
			) );

			acf_render_field_setting( $field, array(
				'label'       => __( 'Filter by Post Status', 'acf' ),
				'type'        => 'select',
				'name'        => 'post_status',
				'choices'     => get_post_stati( array(), 'names' ),
				'multiple'    => 1,
				'ui'          => 1,
				'allow_null'  => 1,
				'placeholder' => __( 'Any post status', 'acf' ),
			) );

			acf_render_field_setting( $field, array(
				'label'        => __( 'Filter by Taxonomy', 'acf' ),
				'instructions' => __( 'Termen uit deze taxonomieën kunnen gekozen worden. Leeg = alle.', 'acfe-vervanger' ),
				'type'         => 'select',
				'name'         => 'taxonomy',
				'choices'      => acf_get_taxonomy_labels(),
				'multiple'     => 1,
				'ui'           => 1,
				'allow_null'   => 1,
				'placeholder'  => __( 'All taxonomies', 'acf' ),
			) );
		}

		/**
		 * Opgeslagen waarde omzetten naar losse velden voor het formulier.
		 * ACFE slaat op als type + value; oudere/afwijkende opslag met url/post/term wordt ook gelezen.
		 */
		private function parse_value( $value ) {
			$value = is_array( $value ) ? $value : array();
			$v     = array(
				'type'   => ! empty( $value['type'] ) ? $value['type'] : 'url',
				'url'    => $value['url'] ?? '',
				'post'   => $value['post'] ?? ( $value['post_id'] ?? '' ),
				'term'   => $value['term'] ?? ( $value['term_id'] ?? '' ),
				'title'  => $value['title'] ?? '',
				'target' => ! empty( $value['target'] ) && '0' !== $value['target'],
			);

			if ( isset( $value['value'] ) && '' !== $value['value'] && null !== $value['value'] ) {
				$raw = is_array( $value['value'] ) ? reset( $value['value'] ) : $value['value'];
				if ( 'post' === $v['type'] && empty( $v['post'] ) ) {
					$v['post'] = $raw;
				} elseif ( 'term' === $v['type'] && empty( $v['term'] ) ) {
					$v['term'] = $raw;
				} elseif ( 'url' === $v['type'] && '' === $v['url'] ) {
					$v['url'] = $raw;
				}
			}

			return $v;
		}

		private function post_label( $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post ) {
				return '';
			}
			$title = get_the_title( $post ) !== '' ? get_the_title( $post ) : __( '(no title)', 'acf' );
			$pto   = get_post_type_object( $post->post_type );
			return $title . ( $pto ? ' (' . $pto->labels->singular_name . ')' : '' );
		}

		private function term_label( $term_id ) {
			$term = get_term( (int) $term_id );
			if ( ! $term || is_wp_error( $term ) ) {
				return '';
			}
			$tax = get_taxonomy( $term->taxonomy );
			return $term->name . ( $tax ? ' (' . $tax->labels->singular_name . ')' : '' );
		}

		public function render_field( $field ) {
			$v    = $this->parse_value( $field['value'] );
			$name = $field['name'];
			$id   = $field['id'];

			$types = array(
				'url'  => __( 'URL', 'acf' ),
				'post' => __( 'Post', 'acf' ),
				'term' => __( 'Term', 'acf' ),
			);
			?>
			<div class="acfev-link" data-type="<?php echo esc_attr( $v['type'] ); ?>" data-key="<?php echo esc_attr( $field['key'] ); ?>">

				<div class="acfev-link__summary">
					<span class="acfev-link__preview"></span>
					<button type="button" class="button acfev-link__toggle"><?php esc_html_e( 'Bewerken', 'acfe-vervanger' ); ?></button>
					<button type="button" class="button-link acfev-link__clear" title="<?php esc_attr_e( 'Link verwijderen', 'acfe-vervanger' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
				</div>

				<div class="acfev-link__panel">
					<div class="acfev-link__row">
						<label for="<?php echo esc_attr( $id ); ?>-type"><?php esc_html_e( 'Type', 'acf' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-type" class="acfev-link__type" name="<?php echo esc_attr( $name ); ?>[type]">
							<?php foreach ( $types as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v['type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="acfev-link__row acfev-link__row--url">
						<label for="<?php echo esc_attr( $id ); ?>-url"><?php esc_html_e( 'URL', 'acf' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $id ); ?>-url" class="acfev-link__url" name="<?php echo esc_attr( $name ); ?>[url]" value="<?php echo esc_attr( $v['url'] ); ?>" placeholder="https://" />
					</div>

					<div class="acfev-link__row acfev-link__row--post">
						<label for="<?php echo esc_attr( $id ); ?>-post"><?php esc_html_e( 'Post', 'acf' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-post" class="acfev-link__post" name="<?php echo esc_attr( $name ); ?>[post]" data-kind="post">
							<option value=""></option>
							<?php if ( $v['post'] && $this->post_label( $v['post'] ) ) : ?>
								<option value="<?php echo esc_attr( $v['post'] ); ?>" selected><?php echo esc_html( $this->post_label( $v['post'] ) ); ?></option>
							<?php endif; ?>
						</select>
					</div>

					<div class="acfev-link__row acfev-link__row--term">
						<label for="<?php echo esc_attr( $id ); ?>-term"><?php esc_html_e( 'Term', 'acf' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-term" class="acfev-link__term" name="<?php echo esc_attr( $name ); ?>[term]" data-kind="term">
							<option value=""></option>
							<?php if ( $v['term'] && $this->term_label( $v['term'] ) ) : ?>
								<option value="<?php echo esc_attr( $v['term'] ); ?>" selected><?php echo esc_html( $this->term_label( $v['term'] ) ); ?></option>
							<?php endif; ?>
						</select>
					</div>

					<div class="acfev-link__row">
						<label for="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'Link Text', 'acf' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $id ); ?>-title" class="acfev-link__title" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $v['title'] ); ?>" />
					</div>

					<div class="acfev-link__row">
						<label class="acfev-link__target-label">
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[target]" value="" />
							<input type="checkbox" class="acfev-link__target" name="<?php echo esc_attr( $name ); ?>[target]" value="1" <?php checked( (bool) $v['target'] ); ?> />
							<?php esc_html_e( 'Open in a new window', 'acf' ); ?>
						</label>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Zoeken naar berichten of termen voor de keuzelijsten (select2).
		 */
		public function ajax_query() {
			check_ajax_referer( 'acfev', 'nonce' );

			if ( ! current_user_can( 'edit_posts' ) ) {
				wp_send_json_error();
			}

			$field = acf_get_field( sanitize_text_field( wp_unslash( $_GET['field_key'] ?? '' ) ) );
			if ( ! $field || $this->name !== $field['type'] ) {
				wp_send_json_error();
			}

			$kind   = sanitize_key( $_GET['kind'] ?? 'post' );
			$search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
			$page   = max( 1, (int) ( $_GET['page'] ?? 1 ) );
			$per    = 20;
			$groups = array();
			$more   = false;

			if ( 'term' === $kind ) {
				$taxonomies = array_filter( (array) $field['taxonomy'] );
				if ( ! $taxonomies ) {
					$taxonomies = array_keys( acf_get_taxonomy_labels() );
				}
				$terms = get_terms( array(
					'taxonomy'   => $taxonomies,
					'hide_empty' => false,
					'search'     => $search,
					'number'     => $per + 1,
					'offset'     => ( $page - 1 ) * $per,
					'orderby'    => 'name',
				) );
				if ( ! is_wp_error( $terms ) ) {
					$more  = count( $terms ) > $per;
					$terms = array_slice( $terms, 0, $per );
					foreach ( $terms as $term ) {
						$tax                         = get_taxonomy( $term->taxonomy );
						$groups[ $tax->label ][] = array( 'id' => $term->term_id, 'text' => $term->name );
					}
				}
			} else {
				$post_types = array_filter( (array) $field['post_type'] );
				if ( ! $post_types ) {
					$post_types = array_keys( acf_get_pretty_post_types() );
				}
				$stati = array_filter( (array) $field['post_status'] );

				$query = new WP_Query( array(
					'post_type'      => $post_types,
					'post_status'    => $stati ? $stati : array( 'publish', 'private', 'draft', 'future', 'pending' ),
					's'              => $search,
					'posts_per_page' => $per,
					'paged'          => $page,
					'orderby'        => $search ? 'relevance' : array( 'post_type' => 'ASC', 'menu_order' => 'ASC', 'title' => 'ASC' ),
					'no_found_rows'  => false,
				) );
				$more = $page < $query->max_num_pages;
				foreach ( $query->posts as $post ) {
					$pto                                = get_post_type_object( $post->post_type );
					$title                              = get_the_title( $post ) !== '' ? get_the_title( $post ) : __( '(no title)', 'acf' );
					$groups[ $pto->labels->name ][] = array( 'id' => $post->ID, 'text' => $title );
				}
			}

			$results = array();
			foreach ( $groups as $label => $children ) {
				$results[] = array( 'text' => $label, 'children' => $children );
			}

			wp_send_json( array(
				'results'    => $results,
				'pagination' => array( 'more' => $more ),
			) );
		}

		public function update_value( $value, $post_id, $field ) {
			if ( ! is_array( $value ) ) {
				return $value;
			}

			$v    = $this->parse_value( $value );
			$type = in_array( $v['type'], array( 'url', 'post', 'term' ), true ) ? $v['type'] : 'url';

			// Zelfde opslag als ACFE, zodat terugschakelen naar ACFE altijd kan.
			return array(
				'type'   => $type,
				'value'  => 'url' === $type ? trim( (string) $v['url'] ) : (string) $v[ $type ],
				'title'  => (string) $v['title'],
				'target' => (bool) $v['target'],
			);
		}

		public function validate_value( $valid, $value, $field, $input ) {
			if ( ! $field['required'] ) {
				return $valid;
			}
			$v = $this->parse_value( $value );
			if ( empty( $v[ $v['type'] ] ) ) {
				return false;
			}
			return $valid;
		}

		public function format_value( $value, $post_id, $field ) {
			if ( empty( $value ) || ! is_array( $value ) ) {
				return false;
			}

			$v = $this->parse_value( $value );

			$link = array(
				'type'   => $v['type'],
				'title'  => $v['title'],
				'name'   => '',
				'url'    => '',
				'target' => $v['target'] ? '_blank' : '',
				'post'   => '',
				'term'   => '',
				'value'  => '',
			);

			if ( 'post' === $v['type'] && $v['post'] ) {
				$link['post']  = (int) $v['post'];
				$link['value'] = (int) $v['post'];
				$link['url']   = (string) get_permalink( (int) $v['post'] );
				$link['name']  = get_the_title( (int) $v['post'] );
			} elseif ( 'term' === $v['type'] && $v['term'] ) {
				$term = get_term( (int) $v['term'] );
				if ( $term && ! is_wp_error( $term ) ) {
					$link['term']  = (int) $term->term_id;
					$link['value'] = (int) $term->term_id;
					$link['url']   = (string) get_term_link( $term );
					$link['name']  = $term->name;
				}
			} elseif ( 'url' === $v['type'] ) {
				$link['url']   = $v['url'];
				$link['value'] = $v['url'];
				$link['name']  = $v['url'];
			}

			if ( '' === $link['url'] && '' === $link['title'] ) {
				return false;
			}

			return $link;
		}
	}

	add_action( 'acf/include_field_types', function () {
		acf_register_field_type( 'ACFEV_Field_Advanced_Link' );
	} );
}

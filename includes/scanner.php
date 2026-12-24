<?php
/**
 * Gereedschap > ACFE-controle (Buro Vloed Toolkit): controleert welke ACFE-velden, -instellingen en -modules
 * op deze site gebruikt worden en of de vervanger die ondersteunt.
 * Werkt ook als ACF Extended nog actief is, zodat je vóór de overstap kunt controleren.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACFEV_Scanner' ) ) {

	class ACFEV_Scanner {

		/** Veldtypes die de vervanger nabouwt. */
		const SUPPORTED_TYPES = array(
			'acfe_column',
			'acfe_image_selector',
			'acfe_post_types',
			'acfe_taxonomy_terms',
			'acfe_code_editor',
			'acfe_advanced_link',
		);

		/** Veldinstellingen die de vervanger ondersteunt. */
		const SUPPORTED_SETTINGS = array(
			'acfe_wysiwyg_height',
			'acfe_wysiwyg_min_height',
			'acfe_wysiwyg_max_height',
			'acfe_wysiwyg_autoresize',
			'acfe_wysiwyg_custom_toolbar',
			'acfe_wysiwyg_toolbar_buttons',
			'acfe_repeater_stylised_button',
			'acfe_flexible_stylised_button',
			'acfe_flexible_layouts_state',
		);

		/** Instellingen op gewone ACF-velden die ACFE toevoegt en die de vervanger ondersteunt: [veldtype, sleutel]. */
		const SUPPORTED_EXTRAS = array(
			array( 'file', 'multiple' ),
		);

		/** Instellingen zonder effect (alleen opmaak van ACFE's eigen schermen of standaardwaarden). */
		const HARMLESS_SETTINGS = array(
			'acfe_advanced',
			'acfe_clone_modal_size',
			'acfe_group_modal_size',
			'acfe_layout_col',
			'acfe_layout_allowed_col',
			'acfe_flexible_modal_edit',
			'acfe_flexible_modal_settings',
			'acfe_flexible_grid',
			'acfe_flexible_advanced',
			'acfe_flexible_remove_top_actions',
			'acfe_form',
			'acfe_note',
			'acfe_display_title',
			'acfe_categories',
			'acfe_autosync',
			'acfe',
		);

		/** Post types van ACFE-modules (opgeslagen in de database). */
		const MODULES = array(
			'acfe-dop'      => 'Options pages (ACFE)',
			'acfe-dpt'      => 'Post types (ACFE)',
			'acfe-dt'       => 'Taxonomieën (ACFE)',
			'acfe-dbt'      => 'Block types (ACFE)',
			'acfe-form'     => 'Forms (ACFE)',
			'acfe-template' => 'Templates (ACFE)',
		);

		private $types    = array();
		private $settings = array();
		private $groups   = array();

		public function __construct() {
			add_action( 'admin_menu', array( $this, 'menu' ) );
		}

		public function menu() {
			add_management_page( 'ACFE-controle', 'ACFE-controle', 'manage_options', 'acfe-vervanger', array( $this, 'page' ) );
		}

		/** Is een instellingswaarde echt "aan"? */
		private function is_active( $value ) {
			if ( is_array( $value ) ) {
				$flags = array();
				foreach ( $value as $k => $v ) {
					if ( is_string( $k ) && ( '_enabled' === substr( $k, -8 ) || 'enable' === $k ) ) {
						$flags[] = $v;
					}
				}
				if ( $flags ) {
					foreach ( $flags as $f ) {
						if ( $f && '0' !== $f ) {
							return true;
						}
					}
					return false;
				}
				foreach ( $value as $v ) {
					if ( $this->is_active( $v ) ) {
						return true;
					}
				}
				return false;
			}
			return ! ( '' === $value || null === $value || false === $value || 0 === $value || '0' === $value );
		}

		private function add_setting( $key, $where ) {
			$this->settings[ $key ][ $where ] = true;
		}

		private function scan_fields( $fields, $group_title ) {
			foreach ( (array) $fields as $field ) {
				$type = isset( $field['type'] ) ? $field['type'] : '';
				if ( ! isset( $this->types[ $type ] ) ) {
					$this->types[ $type ] = array( 'count' => 0, 'groups' => array() );
				}
				$this->types[ $type ]['count']++;
				$this->types[ $type ]['groups'][ $group_title ] = true;

				foreach ( $field as $key => $value ) {
					if ( false !== strpos( $key, 'acfe' ) && $this->is_active( $value ) ) {
						$this->add_setting( $key, $group_title );
					}
				}

				// ACFE-opties op gewone ACF-velden zonder acfe-voorvoegsel.
				if ( in_array( $type, array( 'file', 'image' ), true ) && ! empty( $field['multiple'] ) ) {
					$this->add_setting( $type . ': multiple', $group_title );
				}

				if ( ! empty( $field['sub_fields'] ) ) {
					$this->scan_fields( $field['sub_fields'], $group_title );
				}
				if ( ! empty( $field['layouts'] ) && is_array( $field['layouts'] ) ) {
					foreach ( $field['layouts'] as $layout ) {
						foreach ( (array) $layout as $key => $value ) {
							if ( false !== strpos( $key, 'acfe' ) && $this->is_active( $value ) ) {
								$this->add_setting( $key, $group_title );
							}
						}
						if ( ! empty( $layout['sub_fields'] ) ) {
							$this->scan_fields( $layout['sub_fields'], $group_title );
						}
					}
				}
			}
		}

		private function scan() {
			foreach ( acf_get_field_groups() as $group ) {
				$title                   = $group['title'];
				$this->groups[ $title ] = $group;

				foreach ( $group as $key => $value ) {
					if ( false !== strpos( $key, 'acfe' ) && $this->is_active( $value ) ) {
						$this->add_setting( 'groep: ' . $key, $title );
					}
				}

				$this->scan_fields( acf_get_fields( $group ), $title );
			}
		}

		private function status( $key ) {
			$plain = preg_replace( '/^groep: /', '', $key );
			foreach ( self::SUPPORTED_EXTRAS as $extra ) {
				if ( $plain === $extra[0] . ': ' . $extra[1] ) {
					return array( 'ok', 'Ondersteund' );
				}
			}
			if ( in_array( $plain, self::SUPPORTED_SETTINGS, true ) ) {
				return array( 'ok', 'Ondersteund' );
			}
			if ( in_array( $plain, self::HARMLESS_SETTINGS, true ) ) {
				return array( 'info', 'Geen effect zonder ACFE, kan blijven staan' );
			}
			return array( 'warn', 'Niet ondersteund: controleren' );
		}

		private function badge( $status, $text ) {
			$colors = array( 'ok' => '#00a32a', 'info' => '#646970', 'warn' => '#d63638' );
			return '<span style="color:' . esc_attr( $colors[ $status ] ) . ';font-weight:600">' . esc_html( $text ) . '</span>';
		}

		private function group_list( $groups ) {
			$names = array_keys( $groups );
			$more  = count( $names ) > 5 ? ' +' . ( count( $names ) - 5 ) : '';
			return esc_html( implode( ', ', array_slice( $names, 0, 5 ) ) . $more );
		}

		public function page() {
			global $wpdb;

			if ( ! function_exists( 'acf_get_field_groups' ) ) {
				echo '<div class="wrap"><h1>ACFE-controle</h1><p>ACF Pro is niet actief op deze site, er valt niets te controleren.</p></div>';
				return;
			}

			$this->scan();
			$problems = 0;

			echo '<div class="wrap"><h1>ACFE-controle <small style="font-size:13px;font-weight:400">(' . esc_html( BVT_NAME ) . ')</small></h1>';

			if ( ! bvt_module_on( 'acfe' ) ) {
				echo '<div class="notice notice-warning inline"><p>De module ACF Extended-velden staat uit. Zet hem aan onder <a href="' . esc_url( bvt_settings_url() ) . '">Instellingen › ' . esc_html( BVT_NAME ) . '</a> voordat je ACF Extended deactiveert.</p></div>';
			} elseif ( class_exists( 'ACFE' ) ) {
				echo '<div class="notice notice-info inline"><p>ACF Extended is nog actief. De vervanging staat uit tot je ACF Extended deactiveert.</p></div>';
			} else {
				echo '<div class="notice notice-success inline"><p>De vervanging van de ACFE-velden is actief.</p></div>';
			}

			// Veldtypes.
			echo '<h2>ACFE-veldtypes</h2><table class="widefat striped"><thead><tr><th>Veldtype</th><th>Aantal</th><th>Status</th><th>Veldgroepen</th></tr></thead><tbody>';
			$found = false;
			ksort( $this->types );
			foreach ( $this->types as $type => $info ) {
				if ( 0 !== strpos( $type, 'acfe' ) ) {
					continue;
				}
				$found = true;
				$ok    = in_array( $type, self::SUPPORTED_TYPES, true );
				$problems += $ok ? 0 : 1;
				printf(
					'<tr><td><code>%s</code></td><td>%d</td><td>%s</td><td>%s</td></tr>',
					esc_html( $type ),
					(int) $info['count'],
					$ok ? $this->badge( 'ok', 'Ondersteund' ) : $this->badge( 'warn', 'Niet ondersteund' ),
					$this->group_list( $info['groups'] )
				);
			}
			if ( ! $found ) {
				echo '<tr><td colspan="4">Geen ACFE-veldtypes gevonden.</td></tr>';
			}
			echo '</tbody></table>';

			// Instellingen.
			echo '<h2>ACFE-instellingen die aan staan</h2><table class="widefat striped"><thead><tr><th>Instelling</th><th>Status</th><th>Veldgroepen</th></tr></thead><tbody>';
			ksort( $this->settings );
			foreach ( $this->settings as $key => $groups ) {
				list( $status, $text ) = $this->status( $key );
				$problems += 'warn' === $status ? 1 : 0;
				printf(
					'<tr><td><code>%s</code></td><td>%s</td><td>%s</td></tr>',
					esc_html( $key ),
					$this->badge( $status, $text ),
					$this->group_list( $groups )
				);
			}
			if ( ! $this->settings ) {
				echo '<tr><td colspan="3">Geen ACFE-instellingen gevonden.</td></tr>';
			}
			echo '</tbody></table>';

			// Modules.
			echo '<h2>ACFE-modules (in de database)</h2><table class="widefat striped"><thead><tr><th>Module</th><th>Aantal items</th><th>Status</th></tr></thead><tbody>';
			foreach ( self::MODULES as $post_type => $label ) {
				$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft')", $post_type ) );
				if ( $count ) {
					$problems++;
				}
				printf(
					'<tr><td>%s</td><td>%d</td><td>%s</td></tr>',
					esc_html( $label ),
					$count,
					$count ? $this->badge( 'warn', 'In gebruik: moet naar ACF zelf of code' ) : $this->badge( 'ok', 'Niet in gebruik' )
				);
			}
			echo '</tbody></table>';

			// Local JSON.
			$json_dir = get_stylesheet_directory() . '/acf-json';
			echo '<h2>Local JSON</h2><p>';
			if ( is_dir( $json_dir ) ) {
				echo $this->badge( 'ok', 'Map acf-json gevonden in het thema.' ) . ' ACF zelf blijft veldgroepen daar lezen en opslaan.';
			} else {
				echo $this->badge( 'info', 'Geen acf-json map in het thema.' ) . ' Veldgroepen staan dan in de database; dat werkt ook.';
			}
			echo '</p>';

			echo '<h2>Conclusie</h2><p style="font-size:14px">';
			if ( $problems ) {
				echo $this->badge( 'warn', sprintf( '%d punt(en) om te controleren voordat je ACF Extended uitzet.', $problems ) );
			} else {
				echo $this->badge( 'ok', 'Alles wat deze site van ACF Extended gebruikt, wordt ondersteund. Je kunt ACF Extended deactiveren.' );
			}
			echo '</p></div>';
		}
	}

	new ACFEV_Scanner();
}

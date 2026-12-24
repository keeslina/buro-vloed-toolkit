<?php
/**
 * Instellingen van de Buro Vloed Toolkit: aan/uit per module en de opties per module.
 * Alles staat in één optie: bvt_settings.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Standaardinstellingen. Op een site zonder opgeslagen instellingen staan alle modules aan,
 * net als in onze templates.
 */
function bvt_defaults() {
	return array(
		'modules' => array(
			'acfe'    => 1,
			'buttons' => 1,
			'blocks'  => 1,
		),
		'buttons' => array(
			'inline_link_off' => 1,
			'rel'             => 1,
			'title'           => 0,
			'target_default'  => 0,
			'editor_preview'  => 1,
			'styles'          => array(
				array( 'name' => 'Knop', 'selector' => 'button' ),
				array( 'name' => 'Knop alt', 'selector' => 'button-primary' ),
			),
		),
		'blocks'  => array(
			'v3'                  => 1,
			'auto_open'           => 1,
			'open_on'             => 'click',
			'exclude'             => array(),
			'hide_sidebar_fields' => 1,
			'button_text'         => '',
			'modal_size'          => 'default',
		),
	);
}

/**
 * Instellingen als er nog niets opgeslagen is. Instellingen van de losse plugin
 * "Advanced Buttons" (optie nm-awl_options) worden overgenomen.
 */
function bvt_initial_settings() {
	$settings = bvt_defaults();

	$awl = get_option( 'nm-awl_options' );
	if ( is_array( $awl ) ) {
		$settings['buttons']['inline_link_off'] = ( isset( $awl['inline_link'] ) && 'enabled' === $awl['inline_link'] ) ? 0 : 1;
		$settings['buttons']['rel']             = ( isset( $awl['rel'] ) && 'enabled' === $awl['rel'] ) ? 1 : 0;
		$settings['buttons']['title']           = ( isset( $awl['title'] ) && 'enabled' === $awl['title'] ) ? 1 : 0;

		if ( isset( $awl['wplink_styling'] ) ) {
			$styles = json_decode( stripslashes( (string) $awl['wplink_styling'] ), true );
			if ( is_array( $styles ) ) {
				$settings['buttons']['styles'] = bvt_sanitize_styles( $styles );
			}
		}
	}

	return $settings;
}

/**
 * Alle instellingen (opgeslagen waarden aangevuld met de standaardwaarden).
 */
function bvt_settings( $reset = false ) {
	static $cache = null;

	if ( $reset ) {
		$cache = null;
	}
	if ( null !== $cache ) {
		return $cache;
	}

	$saved    = get_option( 'bvt_settings' );
	$defaults = bvt_defaults();

	if ( ! is_array( $saved ) ) {
		$saved = bvt_initial_settings();
	}

	$settings = array();
	foreach ( $defaults as $section => $values ) {
		$settings[ $section ] = isset( $saved[ $section ] ) && is_array( $saved[ $section ] )
			? array_merge( $values, $saved[ $section ] )
			: $values;
	}

	$cache = $settings;
	return $cache;
}

/**
 * Eén instelling ophalen.
 */
function bvt_get( $section, $key ) {
	$settings = bvt_settings();
	return isset( $settings[ $section ][ $key ] ) ? $settings[ $section ][ $key ] : null;
}

/**
 * Staat een module aan? Kan per site ook in wp-config.php geforceerd worden:
 *   define( 'BVT_DISABLE_BLOCKS', true );
 */
function bvt_module_on( $module ) {
	$constant = 'BVT_DISABLE_' . strtoupper( $module );
	if ( defined( $constant ) && constant( $constant ) ) {
		return false;
	}
	return (bool) bvt_get( 'modules', $module );
}

function bvt_settings_url() {
	return admin_url( 'options-general.php?page=buro-vloed-toolkit' );
}

/**
 * Knopstijlen opschonen: alleen naam + geldige class-namen.
 */
function bvt_sanitize_styles( $styles ) {
	$clean = array();
	foreach ( (array) $styles as $style ) {
		if ( ! is_array( $style ) ) {
			continue;
		}
		$name     = isset( $style['name'] ) ? sanitize_text_field( $style['name'] ) : '';
		$selector = isset( $style['selector'] ) ? preg_replace( '/[^a-z0-9_\s-]/i', '', (string) $style['selector'] ) : '';
		$selector = trim( preg_replace( '/\s+/', ' ', $selector ) );
		if ( '' !== $name && '' !== $selector ) {
			$clean[] = array( 'name' => $name, 'selector' => $selector );
		}
	}
	return $clean;
}

/**
 * Formulierwaarden omzetten naar opgeslagen instellingen.
 */
function bvt_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$defaults = bvt_defaults();
	$out      = array();

	foreach ( array_keys( $defaults['modules'] ) as $module ) {
		$out['modules'][ $module ] = empty( $input['modules'][ $module ] ) ? 0 : 1;
	}

	$b = isset( $input['buttons'] ) && is_array( $input['buttons'] ) ? $input['buttons'] : array();
	foreach ( array( 'inline_link_off', 'rel', 'title', 'target_default', 'editor_preview' ) as $key ) {
		$out['buttons'][ $key ] = empty( $b[ $key ] ) ? 0 : 1;
	}
	$out['buttons']['styles'] = bvt_sanitize_styles( isset( $b['styles'] ) ? array_values( (array) $b['styles'] ) : array() );

	$k = isset( $input['blocks'] ) && is_array( $input['blocks'] ) ? $input['blocks'] : array();
	foreach ( array( 'v3', 'auto_open', 'hide_sidebar_fields' ) as $key ) {
		$out['blocks'][ $key ] = empty( $k[ $key ] ) ? 0 : 1;
	}
	$out['blocks']['open_on']     = ( isset( $k['open_on'] ) && 'insert' === $k['open_on'] ) ? 'insert' : 'click';
	$out['blocks']['modal_size']  = ( isset( $k['modal_size'] ) && in_array( $k['modal_size'], array( 'default', 'large', 'full' ), true ) ) ? $k['modal_size'] : 'default';
	$out['blocks']['button_text'] = isset( $k['button_text'] ) ? sanitize_text_field( $k['button_text'] ) : '';
	$out['blocks']['exclude']     = array();
	if ( isset( $k['exclude'] ) ) {
		$exclude = is_array( $k['exclude'] ) ? $k['exclude'] : preg_split( '/[\s,]+/', (string) $k['exclude'] );
		foreach ( $exclude as $name ) {
			$name = strtolower( trim( (string) $name ) );
			if ( preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $name ) ) {
				$out['blocks']['exclude'][] = $name;
			}
		}
		$out['blocks']['exclude'] = array_values( array_unique( $out['blocks']['exclude'] ) );
	}

	return $out;
}

/**
 * Meldingen over oude losse plugins of thema-code die hetzelfde doen als een module.
 */
function bvt_conflicts() {
	$conflicts = array();

	if ( bvt_module_on( 'buttons' ) && defined( 'AWL_VERSION' ) ) {
		$conflicts['buttons'] = 'De losse plugin <strong>Advanced Buttons</strong> is nog actief. De module Editorknoppen wacht daarom. De instellingen zijn al overgenomen: deactiveer en verwijder Advanced Buttons om over te stappen.';
	}

	if ( bvt_module_on( 'blocks' ) && bvt_theme_has_block_fix() ) {
		$conflicts['blocks'] = 'Het thema bevat nog de oude ACF-blokfix (<code>my_custom_function_to_bump_the_block_version</code> en het script dat de uitgebreide editor opent). De module ACF-blokken wacht daarom. Haal die code uit <code>functions.php</code> van het thema om over te stappen.';
	}

	return $conflicts;
}

/**
 * Bevat het thema (of een andere plugin) nog de oude losse ACF-blokfix?
 */
function bvt_theme_has_block_fix() {
	return function_exists( 'my_custom_function_to_bump_the_block_version' );
}

/**
 * Instellingen van Advanced Buttons direct vastleggen, zodat ze bewaard blijven als die plugin verwijderd wordt.
 */
add_action( 'admin_init', function () {
	if ( false === get_option( 'bvt_settings' ) && is_array( get_option( 'nm-awl_options' ) ) ) {
		update_option( 'bvt_settings', bvt_initial_settings() );
		bvt_settings( true );
	}
} );

/**
 * Instellingenpagina en meldingen.
 */
add_action( 'admin_menu', function () {
	add_options_page( BVT_NAME, BVT_NAME, 'manage_options', 'buro-vloed-toolkit', 'bvt_render_settings_page' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( ACFEV_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( bvt_settings_url() ) . '">Instellingen</a>' );
	return $links;
} );

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'settings_page_buro-vloed-toolkit' ), true ) ) {
		return;
	}
	foreach ( bvt_conflicts() as $message ) {
		echo '<div class="notice notice-warning"><p><strong>' . esc_html( BVT_NAME ) . ':</strong> ' . wp_kses_post( $message ) . '</p></div>';
	}
} );

/**
 * Opslaan.
 */
add_action( 'admin_post_bvt_save_settings', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Geen toegang.' );
	}
	check_admin_referer( 'bvt_save_settings' );

	$input = isset( $_POST['bvt'] ) ? wp_unslash( $_POST['bvt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wordt in bvt_sanitize_settings opgeschoond.
	update_option( 'bvt_settings', bvt_sanitize_settings( $input ) );
	bvt_settings( true );

	wp_safe_redirect( add_query_arg( 'bvt-saved', '1', bvt_settings_url() ) );
	exit;
} );

/**
 * Lijst van geregistreerde ACF-blokken (naam => titel).
 */
function bvt_acf_block_types() {
	$blocks = array();
	if ( class_exists( 'WP_Block_Type_Registry' ) ) {
		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
			if ( 0 === strpos( $name, 'acf/' ) ) {
				$blocks[ $name ] = $type->title ? $type->title : $name;
			}
		}
	}
	asort( $blocks );
	return $blocks;
}

function bvt_checkbox( $name, $checked, $label, $description = '' ) {
	printf(
		'<label><input type="hidden" name="%1$s" value="0"><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>%4$s',
		esc_attr( $name ),
		checked( (bool) $checked, true, false ),
		wp_kses_post( $label ),
		$description ? '<p class="description">' . wp_kses_post( $description ) . '</p>' : ''
	);
}

function bvt_render_settings_page() {
	$s         = bvt_settings();
	$conflicts = bvt_conflicts();
	$acf_ok    = function_exists( 'acf_register_field_type' );
	?>
	<div class="wrap bvt-settings">
		<h1><?php echo esc_html( BVT_NAME ); ?> <small style="font-size:13px;font-weight:400">versie <?php echo esc_html( ACFEV_VERSION ); ?></small></h1>

		<?php if ( isset( $_GET['bvt-saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Instellingen opgeslagen.</p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bvt_save_settings">
			<?php wp_nonce_field( 'bvt_save_settings' ); ?>

			<h2>Modules</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">ACF Extended-velden</th>
					<td>
						<?php
						bvt_checkbox(
							'bvt[modules][acfe]',
							$s['modules']['acfe'],
							'Aan',
							'Vervangt de ACF Extended-veldtypes en -instellingen die op onze sites gebruikt worden. Staat vanzelf stil zolang ACF Extended actief is. Controleer per site via <a href="' . esc_url( admin_url( 'tools.php?page=acfe-vervanger' ) ) . '">Gereedschap › ACFE-controle</a>.<br><strong>Let op:</strong> zet deze niet uit als de site ACFE-velden gebruikt en ACF Extended niet actief is, dan werken die velden niet meer.'
							. ( $acf_ok ? '' : '<br><em>ACF Pro is niet actief op deze site.</em>' )
						);
						?>
					</td>
				</tr>
				<tr>
					<th scope="row">Editorknoppen</th>
					<td>
						<?php bvt_checkbox( 'bvt[modules][buttons]', $s['modules']['buttons'], 'Aan', 'Knopstijlen, nofollow en linktitel in het linkvenster van de klassieke editor (ook in ACF-wysiwygvelden). Voorheen de plugin Advanced Buttons.' ); ?>
						<?php if ( isset( $conflicts['buttons'] ) ) : ?>
							<p class="bvt-warning"><?php echo wp_kses_post( $conflicts['buttons'] ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">ACF-blokken</th>
					<td>
						<?php bvt_checkbox( 'bvt[modules][blocks]', $s['modules']['blocks'], 'Aan', 'Blokversie 3 en het automatisch openen van de uitgebreide editor. Voorheen de losse fix in functions.php.' ); ?>
						<?php if ( isset( $conflicts['blocks'] ) ) : ?>
							<p class="bvt-warning"><?php echo wp_kses_post( $conflicts['blocks'] ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			</table>

			<h2>Editorknoppen</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Knopstijlen</th>
					<td>
						<p class="description" style="margin-bottom:8px">Deze stijlen verschijnen als keuzelijst in het linkvenster. De class komt op de link (<code>&lt;a class="button"&gt;</code>). Meerdere classes scheiden met een spatie.</p>
						<table class="widefat bvt-styles" style="max-width:640px">
							<thead><tr><th>Naam</th><th>Class</th><th style="width:40px"></th></tr></thead>
							<tbody>
							<?php foreach ( $s['buttons']['styles'] as $i => $style ) : ?>
								<tr>
									<td><input type="text" class="regular-text" style="width:100%" name="bvt[buttons][styles][<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr( $style['name'] ); ?>"></td>
									<td><input type="text" class="regular-text" style="width:100%" name="bvt[buttons][styles][<?php echo (int) $i; ?>][selector]" value="<?php echo esc_attr( $style['selector'] ); ?>"></td>
									<td><button type="button" class="button-link bvt-remove" aria-label="Verwijderen"><span class="dashicons dashicons-no-alt"></span></button></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						<p><button type="button" class="button bvt-add">Stijl toevoegen</button></p>
						<script type="text/html" id="tmpl-bvt-style-row">
							<tr>
								<td><input type="text" class="regular-text" style="width:100%" name="bvt[buttons][styles][__i__][name]" value=""></td>
								<td><input type="text" class="regular-text" style="width:100%" name="bvt[buttons][styles][__i__][selector]" value=""></td>
								<td><button type="button" class="button-link bvt-remove" aria-label="Verwijderen"><span class="dashicons dashicons-no-alt"></span></button></td>
							</tr>
						</script>
					</td>
				</tr>
				<tr>
					<th scope="row">Linkvenster</th>
					<td>
						<fieldset>
							<?php bvt_checkbox( 'bvt[buttons][rel]', $s['buttons']['rel'], 'Vinkje voor <code>rel="nofollow"</code> tonen' ); ?><br>
							<?php bvt_checkbox( 'bvt[buttons][title]', $s['buttons']['title'], 'Veld voor een linktitel (<code>title</code>-attribuut) tonen' ); ?><br>
							<?php bvt_checkbox( 'bvt[buttons][target_default]', $s['buttons']['target_default'], 'Externe links standaard in een nieuw tabblad openen', 'Zet het vinkje "Link in een nieuw tabblad openen" vast aan bij een nieuwe link naar een ander domein. Je kunt het per link nog uitzetten.' ); ?><br>
							<?php bvt_checkbox( 'bvt[buttons][inline_link_off]', $s['buttons']['inline_link_off'], 'Het kleine inline-linkvak uitzetten en altijd het volledige linkvenster openen', 'Nodig om bij het invoegen van een link direct een knopstijl te kunnen kiezen.' ); ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row">Weergave in de editor</th>
					<td><?php bvt_checkbox( 'bvt[buttons][editor_preview]', $s['buttons']['editor_preview'], 'Links met een knopstijl in de editor als knop tonen', 'Eenvoudige grijze knop, zodat redacteuren zien dat het een knop is. Uitzetten als het thema zelf een editor-stylesheet met knoppen heeft.' ); ?></td>
				</tr>
			</table>

			<h2>ACF-blokken</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Blokversie 3</th>
					<td><?php bvt_checkbox( 'bvt[blocks][v3]', $s['blocks']['v3'], 'ACF-blokken standaard als versie 3 laden', 'Vereist ACF Pro 6.6 of nieuwer. Een <code>blockVersion</code> in block.json gaat altijd voor.' ); ?></td>
				</tr>
				<tr>
					<th scope="row">Uitgebreide editor</th>
					<td>
						<fieldset>
							<?php bvt_checkbox( 'bvt[blocks][auto_open]', $s['blocks']['auto_open'], 'Uitgebreide editor automatisch openen' ); ?>
							<p style="margin:8px 0 0 24px">
								<label><input type="radio" name="bvt[blocks][open_on]" value="click" <?php checked( 'click', $s['blocks']['open_on'] ); ?>> Bij elke klik op een ACF-blok en bij een nieuw blok</label><br>
								<label><input type="radio" name="bvt[blocks][open_on]" value="insert" <?php checked( 'insert', $s['blocks']['open_on'] ); ?>> Alleen als je een nieuw ACF-blok toevoegt</label>
							</p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row">Niet automatisch openen voor</th>
					<td>
						<?php
						$blocks = bvt_acf_block_types();
						if ( $blocks ) {
							echo '<fieldset style="columns:2;max-width:640px">';
							foreach ( $blocks as $name => $title ) {
								printf(
									'<label style="display:block"><input type="checkbox" name="bvt[blocks][exclude][]" value="%1$s" %2$s> %3$s <code style="font-size:11px">%1$s</code></label>',
									esc_attr( $name ),
									checked( in_array( $name, (array) $s['blocks']['exclude'], true ), true, false ),
									esc_html( $title )
								);
							}
							// Uitgesloten blokken die (nu) niet geregistreerd zijn bewaren.
							foreach ( (array) $s['blocks']['exclude'] as $name ) {
								if ( ! isset( $blocks[ $name ] ) ) {
									printf( '<input type="hidden" name="bvt[blocks][exclude][]" value="%s">', esc_attr( $name ) );
								}
							}
							echo '</fieldset>';
						} else {
							printf(
								'<input type="text" class="large-text" name="bvt[blocks][exclude]" value="%s" placeholder="acf/slider, acf/tekst"><p class="description">Geen ACF-blokken gevonden. Bloknamen gescheiden door komma\'s.</p>',
								esc_attr( implode( ', ', (array) $s['blocks']['exclude'] ) )
							);
						}
						?>
					</td>
				</tr>
				<tr>
					<th scope="row">Zijbalk</th>
					<td><?php bvt_checkbox( 'bvt[blocks][hide_sidebar_fields]', $s['blocks']['hide_sidebar_fields'], 'Blokvelden niet in de zijbalk tonen', 'De velden staan dan alleen in de uitgebreide editor; de knop om die te openen blijft in de zijbalk staan. Velden van de pagina zelf (meta boxes) blijven zichtbaar.' ); ?></td>
				</tr>
				<tr>
					<th scope="row">Grootte uitgebreide editor</th>
					<td>
						<select name="bvt[blocks][modal_size]">
							<option value="default" <?php selected( 'default', $s['blocks']['modal_size'] ); ?>>Standaard (ACF)</option>
							<option value="large" <?php selected( 'large', $s['blocks']['modal_size'] ); ?>>Breed</option>
							<option value="full" <?php selected( 'full', $s['blocks']['modal_size'] ); ?>>Volledig scherm</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bvt-button-text">Knoptekst</label></th>
					<td>
						<input type="text" id="bvt-button-text" class="regular-text" name="bvt[blocks][button_text]" value="<?php echo esc_attr( $s['blocks']['button_text'] ); ?>" placeholder="Open Expanded Editor">
						<p class="description">Eigen tekst voor de knop in de zijbalk, bijvoorbeeld "Blok bewerken". Leeg = tekst van ACF. Werkt vanaf ACF Pro 6.8.</p>
					</td>
				</tr>
			</table>

			<?php submit_button( 'Wijzigingen opslaan' ); ?>
		</form>
	</div>
	<style>
		.bvt-settings .bvt-warning { background: #fcf9e8; border-left: 4px solid #dba617; padding: 6px 10px; max-width: 640px; }
		.bvt-settings .bvt-styles td { vertical-align: middle; }
		.bvt-settings .bvt-remove { color: #b32d2e; }
	</style>
	<script>
		( function () {
			var table = document.querySelector( '.bvt-styles tbody' );
			var tmpl = document.getElementById( 'tmpl-bvt-style-row' );
			var index = 1000;
			document.querySelector( '.bvt-add' ).addEventListener( 'click', function () {
				table.insertAdjacentHTML( 'beforeend', tmpl.innerHTML.replace( /__i__/g, String( index++ ) ) );
			} );
			table.addEventListener( 'click', function ( e ) {
				var btn = e.target.closest( '.bvt-remove' );
				if ( btn ) {
					btn.closest( 'tr' ).remove();
				}
			} );
			document.querySelectorAll( '.bvt-styles' ).forEach( function ( t ) {
				t.addEventListener( 'input', function ( e ) {
					if ( /\[selector\]$/.test( e.target.name ) ) {
						e.target.value = e.target.value.replace( /[^a-z0-9_\s-]/gi, '' );
					}
				} );
			} );
		} )();
	</script>
	<?php
}

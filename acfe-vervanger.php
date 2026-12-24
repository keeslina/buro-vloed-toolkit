<?php
/**
 * Plugin Name:       Buro Vloed Toolkit
 * Description:       Vaste uitbreidingen voor onze sites in één plugin: vervanging van de ACF Extended-velden, extra knopstijlen in de editor en verbeteringen voor ACF-blokken. Elk onderdeel staat apart aan of uit onder Instellingen › Buro Vloed Toolkit.
 * Version:           2.0.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Buro Vloed
 * Author URI:        https://www.burovloed.nl/
 * Update URI:        https://github.com/keeslina/buro-vloed-toolkit
 * Text Domain:       acfe-vervanger
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Voorheen "ACFE Vervanger". Map- en bestandsnaam zijn bewust gelijk gebleven (acfe-vervanger/acfe-vervanger.php),
 * zodat bestaande sites deze versie als gewone update binnenkrijgen.
 *
 * De ACFE-module is geen onderdeel van ACF Extended en wordt niet door de makers daarvan ondersteund.
 * Hij bootst alleen de veldtypes en instellingen na, zodat bestaande veldgroepen en opgeslagen
 * waarden blijven werken. ACF Extended is ook GPL-gelicenseerd.
 */

defined( 'ABSPATH' ) || exit;

define( 'ACFEV_VERSION', '2.0.2' );
define( 'ACFEV_FILE', __FILE__ );
define( 'ACFEV_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACFEV_URL', plugin_dir_url( __FILE__ ) );
define( 'BVT_NAME', 'Buro Vloed Toolkit' );

/*
 * Updates vanuit GitHub (Plugin Update Checker). De repository is openbaar, dus er is geen token nodig.
 */
require_once ACFEV_DIR . 'includes/updater.php';

// Instellingen (aan/uit per module) en de instellingenpagina.
require_once ACFEV_DIR . 'includes/settings.php';

/**
 * Modules pas laden als alle plugins geladen zijn: ACF Pro en de oude losse plugins staan alfabetisch ná deze plugin.
 */
add_action( 'plugins_loaded', 'bvt_boot', 20 );

function bvt_boot() {

	if ( bvt_module_on( 'acfe' ) ) {
		acfev_boot();
	}

	if ( bvt_module_on( 'buttons' ) ) {
		require_once ACFEV_DIR . 'includes/module-buttons.php';
	}

	if ( bvt_module_on( 'blocks' ) ) {
		require_once ACFEV_DIR . 'includes/module-blocks.php';
	}

	// De ACFE-controle onder Gereedschap is er altijd, ook als de module uit staat.
	if ( is_admin() && ! class_exists( 'ACFEV_Scanner' ) ) {
		require_once ACFEV_DIR . 'includes/scanner.php';
	}
}

/**
 * Module "ACF Extended-velden".
 */
function acfev_boot() {

	// Zonder ACF (Pro) doen we niets.
	if ( ! function_exists( 'acf_register_field_type' ) || ! class_exists( 'acf_field' ) ) {
		add_action( 'admin_notices', function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p><strong>' . esc_html( BVT_NAME ) . ':</strong> ACF Pro is niet actief, daarom doet de module ACF Extended-velden niets. Gebruikt deze site geen ACF, zet de module dan uit onder <a href="' . esc_url( bvt_settings_url() ) . '">Instellingen › ' . esc_html( BVT_NAME ) . '</a>.</p></div>';
		} );
		return;
	}

	// Is ACF Extended (nog) actief, dan laten we die het werk doen en laden we niets.
	if ( class_exists( 'ACFE' ) ) {
		add_action( 'admin_notices', function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-info"><p><strong>' . esc_html( BVT_NAME ) . ':</strong> ACF Extended is nog actief, daarom staat de vervanging van de ACFE-velden uit. Deactiveer ACF Extended om over te stappen. Controleer eerst via <a href="' . esc_url( admin_url( 'tools.php?page=acfe-vervanger' ) ) . '">Gereedschap › ACFE-controle</a> of alles op deze site ondersteund wordt.</p></div>';
		} );
		return;
	}

	require_once ACFEV_DIR . 'includes/helpers.php';

	// Veldtypes en veldinstellingen.
	require_once ACFEV_DIR . 'includes/field-color-picker.php';
	require_once ACFEV_DIR . 'includes/field-image-selector.php';
	require_once ACFEV_DIR . 'includes/field-column.php';
	require_once ACFEV_DIR . 'includes/field-post-types.php';
	require_once ACFEV_DIR . 'includes/field-taxonomy-terms.php';
	require_once ACFEV_DIR . 'includes/field-code-editor.php';
	require_once ACFEV_DIR . 'includes/field-advanced-link.php';
	require_once ACFEV_DIR . 'includes/setting-wysiwyg.php';
	require_once ACFEV_DIR . 'includes/setting-repeater.php';
	require_once ACFEV_DIR . 'includes/setting-flexible.php';
	require_once ACFEV_DIR . 'includes/setting-file-multiple.php';
}

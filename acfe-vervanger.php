<?php
/**
 * Plugin Name:       ACFE Vervanger
 * Description:       Eigen nabouw van de ACF Extended-velden en -instellingen die op onze sites gebruikt worden, zodat ACF Extended niet meer nodig is. Vereist ACF Pro.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Kees
 * Update URI:        https://github.com/keeslina/acfe-vervanger
 * Text Domain:       acfe-vervanger
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Deze plugin is geen onderdeel van ACF Extended en wordt niet door de makers daarvan ondersteund.
 * Hij bootst alleen de veldtypes en instellingen na, zodat bestaande veldgroepen en opgeslagen
 * waarden blijven werken. ACF Extended is ook GPL-gelicenseerd.
 */

defined( 'ABSPATH' ) || exit;

define( 'ACFEV_VERSION', '1.1.0' );
define( 'ACFEV_FILE', __FILE__ );
define( 'ACFEV_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACFEV_URL', plugin_dir_url( __FILE__ ) );

/*
 * Updates vanuit GitHub (Plugin Update Checker). De repository is openbaar, dus er is geen token nodig.
 */
require_once ACFEV_DIR . 'includes/updater.php';

/**
 * Pas laden als alle plugins geladen zijn: ACF Pro staat alfabetisch ná deze plugin.
 */
add_action( 'plugins_loaded', 'acfev_boot', 20 );

function acfev_boot() {

	// Zonder ACF (Pro) doen we niets.
	if ( ! function_exists( 'acf_register_field_type' ) || ! class_exists( 'acf_field' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-warning"><p><strong>ACFE Vervanger:</strong> ACF Pro is niet actief, de vervanger doet daarom niets.</p></div>';
		} );
		return;
	}

	// Is ACF Extended (nog) actief, dan laten we die het werk doen en laden we niets.
	if ( class_exists( 'ACFE' ) ) {
		add_action( 'admin_notices', function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-info"><p><strong>ACFE Vervanger:</strong> ACF Extended is nog actief, daarom staat de vervanger uit. Deactiveer ACF Extended om over te stappen. Controleer eerst via <a href="' . esc_url( admin_url( 'tools.php?page=acfe-vervanger' ) ) . '">Gereedschap &rsaquo; ACFE Vervanger</a> of alles op deze site ondersteund wordt.</p></div>';
		} );
		// De scanner werkt ook als ACFE nog actief is: zo kun je vóór de overstap controleren.
		require_once ACFEV_DIR . 'includes/scanner.php';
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
	require_once ACFEV_DIR . 'includes/setting-file-multiple.php';

	require_once ACFEV_DIR . 'includes/scanner.php';
}

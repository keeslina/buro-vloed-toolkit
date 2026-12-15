<?php
/**
 * Updates vanuit GitHub via Plugin Update Checker (https://github.com/YahnisElsts/plugin-update-checker).
 *
 * Een nieuwe versie uitbrengen:
 *  1. Verhoog "Version" in acfe-vervanger.php en ACFEV_VERSION.
 *  2. Commit, push en maak op GitHub een release met tag v1.x.x.
 *  3. Sites zien de update binnen 12 uur in Dashboard > Updates (of direct via "Opnieuw controleren").
 *
 * Privé-repository: zet in wp-config.php van elke site
 *   define( 'ACFEV_GITHUB_TOKEN', 'github_pat_...' );
 * met een fine-grained token dat alleen "Contents: read" heeft op deze repository.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'ACFEV_REPO_URL' ) ) {
	define( 'ACFEV_REPO_URL', 'https://github.com/keeslina/acfe-vervanger/' );
}

require_once ACFEV_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';

$acfev_update_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	ACFEV_REPO_URL,
	ACFEV_FILE,
	'acfe-vervanger'
);

// Alleen releases gebruiken, geen losse commits op main.
$acfev_update_checker->getVcsApi()->enableReleaseAssets( '/acfe-vervanger\.zip$/i' );

if ( defined( 'ACFEV_GITHUB_TOKEN' ) && ACFEV_GITHUB_TOKEN ) {
	$acfev_update_checker->setAuthentication( ACFEV_GITHUB_TOKEN );
}

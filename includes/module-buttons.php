<?php
/**
 * Module "Editorknoppen": knopstijl, linktitel en rel="nofollow" in het linkvenster van de
 * klassieke editor (TinyMCE, ook in ACF-wysiwygvelden). Voorheen de plugin Advanced Buttons.
 */

defined( 'ABSPATH' ) || exit;

// Is de oude losse plugin nog actief, dan doet die het werk (melding via bvt_conflicts()).
if ( defined( 'AWL_VERSION' ) ) {
	return;
}

if ( bvt_get( 'buttons', 'editor_preview' ) ) {
	add_action( 'admin_init', function () {
		add_editor_style( ACFEV_URL . 'assets/buttons/editor-styles.css' );
	} );
}

add_action( 'admin_enqueue_scripts', function () {
	if ( ! user_can_richedit() ) {
		return;
	}

	wp_enqueue_style( 'bvt-buttons', ACFEV_URL . 'assets/buttons/admin.css', array(), ACFEV_VERSION );
	wp_enqueue_script( 'wplink' );
	wp_enqueue_script( 'bvt-buttons', ACFEV_URL . 'assets/buttons/wplink.js', array( 'jquery', 'wplink' ), ACFEV_VERSION, true );
	wp_localize_script( 'bvt-buttons', 'bvtButtons', array(
		'rel'           => (bool) bvt_get( 'buttons', 'rel' ),
		'title'         => (bool) bvt_get( 'buttons', 'title' ),
		'targetDefault' => (bool) bvt_get( 'buttons', 'target_default' ),
		'styles'        => array_values( (array) bvt_get( 'buttons', 'styles' ) ),
		'l10n'          => array(
			'style'     => 'Stijl',
			'none'      => 'Gewone link',
			'title'     => 'Linktitel',
			'titleDesc' => 'title-attribuut (optioneel)',
			'nofollow'  => 'rel="nofollow"',
		),
	) );
}, 999 );

/**
 * Het kleine inline-linkvak vervangen door het volledige linkvenster, zodat er direct een stijl gekozen kan worden.
 */
if ( bvt_get( 'buttons', 'inline_link_off' ) ) {
	add_filter( 'mce_external_plugins', function ( $plugins ) {
		$plugins['wplinkpre45'] = ACFEV_URL . 'assets/buttons/wplinkpre45.js';
		return $plugins;
	} );
}

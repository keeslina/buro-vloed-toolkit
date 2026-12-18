<?php
/**
 * Module "ACF-blokken": blokversie 3 als standaard, de uitgebreide editor automatisch openen,
 * blokvelden uit de zijbalk halen en de uitgebreide editor groter maken.
 * Voorheen de losse fix in functions.php (acf-v3-fix.php).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Blokversie 3 voor alle ACF-blokken zonder eigen blockVersion.
 */
add_filter( 'acf/blocks/default_block_version', function ( $version ) {
	if ( bvt_get( 'blocks', 'v3' ) ) {
		return 3;
	}
	return $version;
}, 10, 1 );

/**
 * Blokvelden niet in de zijbalk tonen. ACF kent hier zelf een instelling voor (hideFieldsInSidebar
 * in block.json, hide_fields_in_sidebar in PHP); die zetten we standaard aan als het blok niets instelt.
 */
if ( bvt_get( 'blocks', 'hide_sidebar_fields' ) ) {
	add_filter( 'block_type_metadata', function ( $metadata ) {
		if ( isset( $metadata['acf'] ) && is_array( $metadata['acf'] ) && ! isset( $metadata['acf']['hideFieldsInSidebar'] ) && ( ! isset( $metadata['acf']['expandedEditorButtons'] ) || false !== $metadata['acf']['expandedEditorButtons'] ) && ! bvt_theme_has_block_fix() ) {
			$metadata['acf']['hideFieldsInSidebar'] = true;
		}
		return $metadata;
	} );

	add_filter( 'acf/register_block_type_args', function ( $block ) {
		if ( is_array( $block ) && ! isset( $block['hide_fields_in_sidebar'] ) && ( ! isset( $block['expanded_editor_buttons'] ) || false !== $block['expanded_editor_buttons'] ) && ! bvt_theme_has_block_fix() ) {
			$block['hide_fields_in_sidebar'] = true;
		}
		return $block;
	} );
}

/**
 * Eigen knoptekst voor "Open Expanded Editor" (ACF Pro 6.8+).
 */
add_filter( 'acf/blocks/default_expanded_editor_button_text', function ( $text ) {
	$custom = (string) bvt_get( 'blocks', 'button_text' );
	return '' !== $custom ? $custom : $text;
} );

/**
 * Script en opmaak in de blokeditor.
 */
add_action( 'enqueue_block_editor_assets', function () {

	// De oude fix in het thema doet dit nog: niet dubbel laden.
	if ( bvt_theme_has_block_fix() ) {
		return;
	}

	$css = '';

	if ( bvt_get( 'blocks', 'hide_sidebar_fields' ) ) {
		// Reserve voor ACF-versies die hideFieldsInSidebar niet kennen. Alleen in de blokinstellingen,
		// zodat veldgroepen van de pagina zelf (meta boxes in de zijbalk) zichtbaar blijven.
		$css .= '.block-editor-block-inspector .acf-block-fields, .block-editor-block-inspector .acf-fields { display: none !important; }';
	}

	switch ( bvt_get( 'blocks', 'modal_size' ) ) {
		case 'large':
			$css .= '.components-modal__frame.acf-block-form-modal { width: min(1200px, calc(100vw - 48px)); max-width: none; max-height: calc(100vh - 48px); }';
			break;
		case 'full':
			$css .= '.components-modal__frame.acf-block-form-modal { width: 100vw; max-width: none; height: 100vh; max-height: none; margin: 0; border-radius: 0; }';
			break;
	}

	if ( $css ) {
		wp_register_style( 'bvt-blocks', false, array(), ACFEV_VERSION );
		wp_enqueue_style( 'bvt-blocks' );
		wp_add_inline_style( 'bvt-blocks', $css );
	}

	if ( bvt_get( 'blocks', 'auto_open' ) ) {
		wp_enqueue_script( 'bvt-blocks', ACFEV_URL . 'assets/blocks/auto-open.js', array( 'wp-data', 'wp-dom-ready', 'wp-block-editor' ), ACFEV_VERSION, true );
		wp_localize_script( 'bvt-blocks', 'bvtBlocks', array(
			'openOn'  => bvt_get( 'blocks', 'open_on' ),
			'exclude' => array_values( (array) bvt_get( 'blocks', 'exclude' ) ),
		) );
	}
} );

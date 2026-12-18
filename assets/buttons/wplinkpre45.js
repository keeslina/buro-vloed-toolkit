/**
 * Buro Vloed Toolkit – TinyMCE-plugin: de link-knop (en Ctrl+K) opent altijd het volledige
 * linkvenster in plaats van het kleine inline-linkvak, zodat direct een knopstijl gekozen kan worden.
 * Bewust niet in jQuery(ready) verpakt: TinyMCE verwacht de plugin direct bij het laden.
 */
( function () {
	if ( typeof window.tinymce === 'undefined' ) {
		return;
	}

	window.tinymce.PluginManager.add( 'wplinkpre45', function ( editor ) {
		editor.on( 'init', function () {
			editor.addCommand( 'WP_Link', function () {
				if ( ! window.wpLink ) {
					return;
				}
				var link = editor.dom.getParent( editor.selection.getNode(), 'a[href]' );
				if ( link ) {
					editor.dom.setAttrib( link, 'data-wplink-edit', 'true' );
				}
				window.wpLink.open( editor.id );
			} );
		} );
	} );
} )();

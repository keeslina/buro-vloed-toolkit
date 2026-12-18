/**
 * Buro Vloed Toolkit – uitgebreide editor van ACF-blokken (versie 3) automatisch openen.
 *
 * Werkt via de blokeditor-store in plaats van via knopteksten:
 *  - een nieuw toegevoegd ACF-blok opent direct;
 *  - bij openOn = "click" opent ook elke klik op een ACF-blok.
 * De knop wordt gezocht op de vaste class van ACF (.acf-blocks-open-expanded-editor-btn) of op het
 * aria-label van de werkbalkknop in de taal van de site (acf.__('Edit Block')), dus ook in het Nederlands.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.data || ! wp.domReady ) {
		return;
	}

	var cfg = window.bvtBlocks || {};
	var exclude = Array.isArray( cfg.exclude ) ? cfg.exclude : [];
	var openOnClick = cfg.openOn !== 'insert';
	var STORE = 'core/block-editor';

	var lastOpen = 0;
	var timer = null;

	function store() {
		return wp.data.select( STORE );
	}

	function isAcfBlock( clientId ) {
		var name = clientId ? store().getBlockName( clientId ) : null;
		return !! name && name.indexOf( 'acf/' ) === 0 && exclude.indexOf( name ) === -1;
	}

	function modalIsOpen() {
		return !! document.querySelector( '.acf-block-form-modal, .components-modal__frame' );
	}

	function buttonLabels() {
		var labels = [ 'Edit Block', 'Blok bewerken', 'Bewerk blok' ];
		if ( window.acf && typeof window.acf.__ === 'function' ) {
			labels.unshift( window.acf.__( 'Edit Block' ) );
		}
		return labels;
	}

	function findButton() {
		var sidebar = document.querySelector( '.acf-blocks-open-expanded-editor-btn' );
		if ( sidebar ) {
			return sidebar;
		}

		var labels = buttonLabels();
		var buttons = document.querySelectorAll( '.block-editor-block-toolbar button[aria-label], .block-editor-block-contextual-toolbar button[aria-label]' );
		for ( var i = 0; i < buttons.length; i++ ) {
			if ( labels.indexOf( buttons[ i ].getAttribute( 'aria-label' ) ) !== -1 ) {
				return buttons[ i ];
			}
		}
		return null;
	}

	/**
	 * Wacht tot het blok geselecteerd is en de knop van ACF er staat, en klik er dan op.
	 */
	function openFor( clientId ) {
		if ( Date.now() - lastOpen < 600 || modalIsOpen() ) {
			return;
		}
		if ( timer ) {
			clearInterval( timer );
		}

		var attempts = 0;
		timer = setInterval( function () {
			attempts++;

			if ( attempts > 40 || modalIsOpen() ) {
				clearInterval( timer );
				timer = null;
				return;
			}
			if ( store().getSelectedBlockClientId() !== clientId ) {
				return; // Selectie is nog niet bijgewerkt.
			}

			var button = findButton();
			if ( button ) {
				clearInterval( timer );
				timer = null;
				lastOpen = Date.now();
				button.click();
			}
		}, 50 );
	}

	/* ------------------------------------------------------------------
	 * Nieuw blok: een geselecteerd blok dat er bij de vorige wijziging nog niet was.
	 * ------------------------------------------------------------------ */
	var knownIds = null;
	var lastIdsRef = null;
	var addedIds = {};
	var lastSelected = null;

	// Lege nieuwe pagina: na het laden telt elk blok als nieuw.
	wp.domReady( function () {
		setTimeout( function () {
			if ( ! knownIds ) {
				knownIds = {};
				store().getClientIdsWithDescendants().forEach( function ( id ) {
					knownIds[ id ] = true;
				} );
			}
		}, 1500 );
	} );

	wp.data.subscribe( function () {
		var editor = store();
		if ( ! editor || ! editor.getClientIdsWithDescendants ) {
			return;
		}

		var ids = editor.getClientIdsWithDescendants();
		if ( ids !== lastIdsRef ) {
			lastIdsRef = ids;
			var next = {};
			addedIds = {};
			for ( var i = 0; i < ids.length; i++ ) {
				next[ ids[ i ] ] = true;
				if ( knownIds && ! knownIds[ ids[ i ] ] ) {
					addedIds[ ids[ i ] ] = true;
				}
			}
			// Bij het laden van de pagina tellen de bestaande blokken niet als nieuw.
			knownIds = ids.length || knownIds ? next : null;
		}

		var selected = editor.getSelectedBlockClientId();
		if ( selected !== lastSelected ) {
			lastSelected = selected;
			if ( selected && addedIds[ selected ] && isAcfBlock( selected ) ) {
				openFor( selected );
			}
		}
	}, STORE );

	/* ------------------------------------------------------------------
	 * Klik op een ACF-blok (in het editor-iframe of, zonder iframe, in de pagina zelf).
	 * ------------------------------------------------------------------ */
	var IGNORE = [
		'[data-acf-inline-contenteditable]', // Inline bewerken van ACF zelf.
		'[data-acf-inline-fields-uid]',
		'.acf-inline-editing-toolbar',
		'.block-editor-inner-blocks', // Klikken in geneste blokken laten we aan die blokken.
		'.block-list-appender',
		'.block-editor-default-block-appender',
		'[contenteditable="true"]',
		'input, textarea, select'
	].join( ',' );

	function onClick( event ) {
		var target = event.target;
		if ( ! target || ! target.closest ) {
			return;
		}

		var block = target.closest( '[data-block]' );
		var clientId = block ? block.getAttribute( 'data-block' ) : null;
		var name = clientId ? store().getBlockName( clientId ) : null;
		if ( ! name || name.indexOf( 'acf/' ) !== 0 ) {
			return;
		}

		// Links in de voorbeeldweergave van een ACF-blok nooit volgen (anders laadt het editor-iframe die pagina).
		if ( target.closest( 'a[href]' ) ) {
			event.preventDefault();
		}

		if ( ! openOnClick || modalIsOpen() || ! isAcfBlock( clientId ) ) {
			return;
		}

		// Niet bij klikken op inline bewerkbare velden van ACF of in geneste blokken.
		var ignored = target.closest( IGNORE );
		if ( ignored && block.contains( ignored ) && ignored !== block ) {
			return;
		}

		openFor( clientId );
	}

	var bound = typeof WeakSet === 'function' ? new WeakSet() : null;

	function bind( doc ) {
		if ( ! doc || ( bound && bound.has( doc ) ) || doc.bvtBound ) {
			return;
		}
		doc.addEventListener( 'click', onClick, true );
		if ( bound ) {
			bound.add( doc );
		} else {
			doc.bvtBound = true;
		}
	}

	function bindAll() {
		bind( document );
		var frames = document.querySelectorAll( 'iframe[name="editor-canvas"]' );
		for ( var i = 0; i < frames.length; i++ ) {
			try {
				bind( frames[ i ].contentDocument );
			} catch ( e ) {
				// Iframe nog niet klaar.
			}
		}
	}

	wp.domReady( function () {
		bindAll();
		// Het editor-iframe kan opnieuw opgebouwd worden (voorbeeldweergave, template bewerken).
		setInterval( bindAll, 1000 );
	} );
} )( window.wp );

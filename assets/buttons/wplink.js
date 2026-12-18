/**
 * Buro Vloed Toolkit – extra velden in het WordPress-linkvenster (wpLink):
 * knopstijl (class), linktitel en rel="nofollow". Voorheen de plugin Advanced Buttons.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.bvtButtons || {};
	var l10n = cfg.l10n || {};

	function esc( value ) {
		return $( '<div>' ).text( value == null ? '' : String( value ) ).html();
	}

	function addFields() {
		var $options = $( '#link-options' );

		if ( ! $options.length || $( '#bvt-link-fields' ).length ) {
			return;
		}

		var html = '<div id="bvt-link-fields">';

		if ( cfg.title ) {
			html += '<div class="link-title"><label><span>' + esc( l10n.title ) + '</span><input type="text" id="bvt-link-title" placeholder="' + esc( l10n.titleDesc ) + '"></label></div>';
		}

		if ( Array.isArray( cfg.styles ) && cfg.styles.length ) {
			html += '<div class="link-style"><label><span>' + esc( l10n.style ) + '</span><select id="bvt-link-style"><option value="">' + esc( l10n.none ) + '</option>';
			cfg.styles.forEach( function ( style ) {
				html += '<option value="' + esc( style.selector ) + '">' + esc( style.name ) + '</option>';
			} );
			html += '</select></label></div>';
		}

		if ( cfg.rel ) {
			html += '<div class="link-nofollow"><label><span></span><input type="checkbox" id="bvt-link-nofollow"> ' + esc( l10n.nofollow ) + '</label></div>';
		}

		html += '</div>';
		$options.append( html );
	}

	function getCurrentLink() {
		var editor = window.tinymce && window.wpActiveEditor ? window.tinymce.get( window.wpActiveEditor ) : null;

		if ( ! editor || editor.isHidden() ) {
			return $();
		}

		var $link = editor.$( 'a[data-wplink-edit="true"]' );
		if ( $link.length ) {
			return $( $link[ 0 ] );
		}
		var node = editor.dom.getParent( editor.selection.getNode(), 'a[href]' );
		return node ? $( node ) : $();
	}

	/** Class van de link terugvinden in de keuzelijst, ook als er extra classes op staan. */
	function matchStyle( className ) {
		var classes = ( className || '' ).split( /\s+/ ).filter( Boolean ).sort().join( ' ' );
		var found = '';
		( cfg.styles || [] ).forEach( function ( style ) {
			var sel = style.selector.split( /\s+/ ).filter( Boolean ).sort().join( ' ' );
			if ( sel === classes ) {
				found = style.selector;
			}
		} );
		return found;
	}

	var targetTouched = false;

	function isExternal( url ) {
		if ( ! /^https?:\/\//i.test( url ) ) {
			return false;
		}
		try {
			return new URL( url ).host !== window.location.host;
		} catch ( e ) {
			return false;
		}
	}

	function refreshFields() {
		var $link = getCurrentLink();
		$( '#bvt-link-style' ).val( matchStyle( $link.attr( 'class' ) ) );
		$( '#bvt-link-title' ).val( $link.attr( 'title' ) || '' );
		$( '#bvt-link-nofollow' ).prop( 'checked', ( $link.attr( 'rel' ) || '' ).split( /\s+/ ).indexOf( 'nofollow' ) !== -1 );
		// Alleen bij een nieuwe link het nieuw-tabblad-vinkje automatisch zetten.
		targetTouched = $link.length > 0;
	}

	$( function () {
		if ( ! window.wpLink ) {
			return;
		}

		addFields();

		var getAttrs = window.wpLink.getAttrs;
		window.wpLink.getAttrs = function () {
			var attrs = getAttrs.apply( this, arguments );

			if ( cfg.rel ) {
				var rel = attrs.rel ? attrs.rel.split( /\s+/ ).filter( Boolean ) : [];
				rel = rel.filter( function ( r ) {
					return r !== 'nofollow';
				} );
				if ( $( '#bvt-link-nofollow' ).prop( 'checked' ) ) {
					rel.push( 'nofollow' );
				}
				attrs.rel = rel.length ? rel.join( ' ' ) : null;
			}

			if ( $( '#bvt-link-style' ).length ) {
				attrs[ 'class' ] = $( '#bvt-link-style' ).val() || null;
			}
			if ( cfg.title ) {
				attrs.title = $( '#bvt-link-title' ).val() || null;
			}
			return attrs;
		};

		// Tekstmodus (Quicktags): attributen ook in de HTML zetten.
		var buildHtml = window.wpLink.buildHtml;
		window.wpLink.buildHtml = function ( attrs ) {
			var html = buildHtml.apply( this, arguments );
			var extra = '';

			[ 'rel', 'class', 'title' ].forEach( function ( name ) {
				if ( attrs[ name ] && html.indexOf( ' ' + name + '=' ) === -1 ) {
					extra += ' ' + name + '="' + esc( attrs[ name ] ) + '"';
				}
			} );

			return html.replace( '>', extra + '>' );
		};

		$( document ).on( 'wplink-open', refreshFields );

		if ( cfg.targetDefault ) {
			$( document ).on( 'change', '#wp-link-target', function () {
				targetTouched = true;
			} );
			$( document ).on( 'input change', '#wp-link-url', function () {
				if ( ! targetTouched ) {
					$( '#wp-link-target' ).prop( 'checked', isExternal( $( this ).val() ) );
				}
			} );
			// Keuze uit de zoekresultaten is altijd een interne link.
			$( document ).on( 'click', '#wp-link .query-results li', function () {
				if ( ! targetTouched ) {
					$( '#wp-link-target' ).prop( 'checked', false );
				}
			} );
		}
	} );
} )( jQuery );

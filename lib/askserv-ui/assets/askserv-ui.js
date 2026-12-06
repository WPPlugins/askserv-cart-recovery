/*! ASKSERV UI 1.2.0 — theme switch, save bar, toasts, drawers, chips and live previews for ASKSERV plugins. No dependencies. */
( function () {
	'use strict';

	var cfg = window.asuiConfig || {};
	var api = window.asui = window.asui || {};

	function qs( sel, root ) { return ( root || document ).querySelector( sel ); }
	function qsa( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }

	/* Toast: asui.toast( 'Saved' ) or asui.toast( 'Failed', 'bad' ). */
	api.toast = function ( text, kind ) {
		var el = qs( '.asui-toast' );
		if ( ! el ) {
			el = document.createElement( 'div' );
			el.className = 'asui-toast';
			el.setAttribute( 'role', 'status' );
			( qs( '.asui' ) || document.body ).appendChild( el );
		}
		el.textContent = text;
		el.className = 'asui-toast' + ( kind ? ' is-' + kind : '' );
		el.hidden = false;
		clearTimeout( api._toastTimer );
		api._toastTimer = setTimeout( function () { el.hidden = true; }, 2600 );
	};

	/* Theme: light | dark | auto, saved per user. */
	function setTheme( mode, save ) {
		qsa( '.asui' ).forEach( function ( root ) { root.setAttribute( 'data-theme', mode ); } );
		qsa( '[data-asui-theme]' ).forEach( function ( b ) {
			var on = b.getAttribute( 'data-asui-theme' ) === mode;
			b.classList.toggle( 'is-on', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		if ( save && cfg.ajaxUrl ) {
			var fd = new FormData();
			fd.append( 'action', 'asui_theme' );
			fd.append( 'nonce', cfg.themeNonce || '' );
			fd.append( 'theme', mode );
			fetch( cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } );
		}
	}

	/* Save bar: forms marked data-asui-form show it on the first change. */
	var dirty = false;
	function markDirty( form ) {
		if ( dirty ) { return; }
		dirty = true;
		var bar = qs( '.asui-savebar' );
		if ( bar ) {
			bar.hidden = false;
			bar.setAttribute( 'data-form', form.id || '' );
		}
	}

	/* Live text: elements with data-asui-mirror="#field" show the field's text with sample values filled in. */
	function sample() {
		var root = qs( '[data-asui-sample]' );
		if ( ! root ) { return {}; }
		try { return JSON.parse( root.getAttribute( 'data-asui-sample' ) ) || {}; } catch ( e ) { return {}; }
	}
	function fill( text, map ) {
		return String( text ).replace( /\{([^{}]+)\}/g, function ( m, key ) { return Object.prototype.hasOwnProperty.call( map, key ) ? map[ key ] : m; } );
	}
	function mirrors( field ) {
		if ( ! field.id ) { return; }
		var map = sample();
		qsa( '[data-asui-mirror="#' + field.id + '"]' ).forEach( function ( el ) {
			el.textContent = fill( field.value, map );
		} );
		qsa( '[data-asui-count="#' + field.id + '"]' ).forEach( function ( el ) {
			el.textContent = String( fill( field.value, map ).length );
		} );
	}

	function insertAtCursor( field, text ) {
		var start = field.selectionStart === undefined ? field.value.length : field.selectionStart;
		var end = field.selectionEnd === undefined ? start : field.selectionEnd;
		field.value = field.value.slice( 0, start ) + text + field.value.slice( end );
		field.focus();
		field.selectionStart = field.selectionEnd = start + text.length;
		field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	function open( target ) {
		var el = qs( target );
		if ( ! el ) { return; }
		el.hidden = false;
		var back = qs( '.asui-backdrop' );
		if ( back ) { back.hidden = false; }
		var focusable = qs( 'input, select, textarea, button', el );
		if ( focusable ) { focusable.focus(); }
	}
	function closeAll() {
		qsa( '.asui-drawer, .asui-modal, .asui-backdrop' ).forEach( function ( el ) { el.hidden = true; } );
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( '[data-asui-theme], [data-asui-insert], [data-asui-open], [data-asui-close], [data-asui-save], [data-asui-discard], [data-asui-toast], .asui-backdrop' );
		if ( ! t ) { return; }
		if ( t.hasAttribute( 'data-asui-theme' ) ) {
			setTheme( t.getAttribute( 'data-asui-theme' ), true );
		} else if ( t.hasAttribute( 'data-asui-insert' ) ) {
			var field = qs( t.getAttribute( 'data-asui-target' ) );
			if ( field ) { insertAtCursor( field, t.getAttribute( 'data-asui-insert' ) ); }
		} else if ( t.hasAttribute( 'data-asui-open' ) ) {
			e.preventDefault();
			open( t.getAttribute( 'data-asui-open' ) );
		} else if ( t.hasAttribute( 'data-asui-close' ) || t.classList.contains( 'asui-backdrop' ) ) {
			e.preventDefault();
			closeAll();
		} else if ( t.hasAttribute( 'data-asui-save' ) ) {
			var bar = qs( '.asui-savebar' );
			var form = bar && bar.getAttribute( 'data-form' ) ? document.getElementById( bar.getAttribute( 'data-form' ) ) : qs( 'form[data-asui-form]' );
			if ( form ) {
				dirty = false;
				if ( form.requestSubmit ) { form.requestSubmit(); } else { form.submit(); }
			}
		} else if ( t.hasAttribute( 'data-asui-discard' ) ) {
			dirty = false;
			window.location.reload();
		}
		if ( t.hasAttribute( 'data-asui-toast' ) ) {
			api.toast( t.getAttribute( 'data-asui-toast' ) );
		}
	} );

	document.addEventListener( 'input', function ( e ) {
		var form = e.target.closest && e.target.closest( 'form[data-asui-form]' );
		if ( form ) { markDirty( form ); }
		mirrors( e.target );
	} );
	document.addEventListener( 'change', function ( e ) {
		var form = e.target.closest && e.target.closest( 'form[data-asui-form]' );
		if ( form ) { markDirty( form ); }
	} );
	document.addEventListener( 'submit', function ( e ) {
		if ( e.target.matches && e.target.matches( 'form[data-asui-form]' ) ) { dirty = false; }
	} );
	/* Review card: later / done / rate are saved for the current user, then the card hides. */
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-asui-review-act]' ) : null;
		if ( ! btn ) { return; }
		var card = btn.closest( '[data-asui-review]' );
		if ( ! card ) { return; }
		var act = btn.getAttribute( 'data-asui-review-act' );
		if ( 'rate' !== act ) { e.preventDefault(); }
		if ( cfg.ajaxUrl ) {
			var fd = new FormData();
			fd.append( 'action', 'asui_review' );
			fd.append( 'nonce', cfg.reviewNonce || '' );
			fd.append( 'slug', card.getAttribute( 'data-asui-review' ) );
			fd.append( 'act', act );
			fetch( cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } );
		}
		card.hidden = true;
		var msg = card.getAttribute( 'data-asui-thanks-' + act );
		if ( msg ) { api.toast( msg ); }
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) { closeAll(); }
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	function start() {
		var root = qs( '.asui' );
		if ( root ) {
			setTheme( root.getAttribute( 'data-theme' ) || 'light', false );
			if ( root.getAttribute( 'data-asui-flash' ) ) {
				api.toast( root.getAttribute( 'data-asui-flash' ), root.getAttribute( 'data-asui-flash-kind' ) || '' );
			}
		}
		qsa( '[data-asui-mirror]' ).forEach( function ( el ) {
			var field = qs( el.getAttribute( 'data-asui-mirror' ) );
			if ( field ) { mirrors( field ); }
		} );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );

/* ASKSERV Cart Recovery: saves the cart when an email or phone appears at checkout (classic form and checkout block). */
( function () {
	'use strict';

	var cfg = window.askservCr;
	if ( ! cfg ) {
		return;
	}

	var lastKey = '';
	var lastAt = 0;
	var emailRe = /^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/;

	function byId( id ) {
		return document.getElementById( id );
	}

	function val( ids ) {
		for ( var i = 0; i < ids.length; i++ ) {
			var el = byId( ids[ i ] );
			if ( el && el.value ) {
				return String( el.value ).trim();
			}
		}
		return '';
	}

	function checked( selector ) {
		var el = document.querySelector( selector );
		return !! ( el && el.checked );
	}

	// Values from the checkout block's data store when present, else from the form fields.
	function read() {
		var d = { email: '', phone: '', first_name: '', country: '' };
		try {
			if ( window.wp && wp.data && wp.data.select( 'wc/store/cart' ) ) {
				var c = wp.data.select( 'wc/store/cart' ).getCustomerData();
				var b = ( c && c.billingAddress ) || {};
				var s = ( c && c.shippingAddress ) || {};
				d.email = b.email || '';
				d.phone = b.phone || s.phone || '';
				d.first_name = b.first_name || s.first_name || '';
				d.country = b.country || s.country || '';
			}
		} catch ( e ) {}
		d.email = d.email || val( [ 'billing_email', 'email' ] );
		d.phone = d.phone || val( [ 'billing_phone', 'billing-phone', 'shipping-phone' ] );
		d.first_name = d.first_name || val( [ 'billing_first_name', 'billing-first_name', 'shipping-first_name' ] );
		d.country = d.country || val( [ 'billing_country', 'billing-country', 'shipping-country' ] );
		d.email_consent = checked( '#askserv_cr_email_consent, [id$="askserv-cr-email-consent"]' );
		d.phone_consent = checked( '#askserv_cr_phone_consent, [id$="askserv-cr-phone-consent"]' );
		return d;
	}

	// touch = other activity on the page; resent at most once a minute so timers count from the last activity.
	function send( touch ) {
		var d = read();
		var hasEmail = emailRe.test( d.email ) && ( cfg.consentMode !== 'checkbox' || d.email_consent );
		var hasPhone = d.phone_consent && d.phone.replace( /\D/g, '' ).length >= 7;
		if ( ! hasEmail && ! hasPhone ) {
			return;
		}
		var key = [ d.email, d.phone, d.first_name, d.email_consent, d.phone_consent ].join( '|' );
		var now = Date.now();
		if ( key === lastKey && ! ( touch && now - lastAt > 60000 ) ) {
			return;
		}
		lastKey = key;
		lastAt = now;

		var fd = new FormData();
		fd.append( 'action', 'askserv_cr_capture' );
		fd.append( 'nonce', cfg.nonce );
		fd.append( 'url', location.href.split( '#' )[ 0 ] );
		Object.keys( d ).forEach( function ( k ) {
			fd.append( k, typeof d[ k ] === 'boolean' ? ( d[ k ] ? '1' : '' ) : d[ k ] );
		} );
		if ( navigator.sendBeacon ) {
			navigator.sendBeacon( cfg.ajaxUrl, fd );
		} else if ( window.fetch ) {
			fetch( cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' } );
		}
	}

	// Notice under the email field of the checkout block (the classic form gets it from PHP).
	function blockNotice() {
		if ( cfg.consentMode === 'checkbox' || document.querySelector( '.askserv-cr-notice' ) ) {
			return;
		}
		var email = byId( 'email' );
		var wrap = email && email.closest( '.wc-block-components-text-input' );
		if ( wrap ) {
			var p = document.createElement( 'p' );
			p.className = 'askserv-cr-notice wc-block-components-checkout-step__description';
			p.textContent = cfg.notice;
			wrap.insertAdjacentElement( 'afterend', p );
		}
	}

	document.addEventListener( 'change', function ( e ) {
		var id = ( e.target && e.target.id ) || '';
		send( ! /email|phone|first_name|consent/.test( id ) );
	}, true );
	document.addEventListener( 'focusout', function ( e ) {
		if ( e.target && /email|phone/.test( e.target.id || '' ) ) {
			send( false );
		}
	}, true );

	function start() {
		send( false );
		blockNotice();
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
	// Fields filled by the browser or the block after load.
	setTimeout( start, 2000 );
	setTimeout( blockNotice, 5000 );
}() );

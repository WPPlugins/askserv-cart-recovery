/* ASKSERV Cart Recovery admin: cart side panel and setup guide. Uses ASKSERV UI. */
( function () {
	'use strict';

	function qs( sel, root ) { return ( root || document ).querySelector( sel ); }

	function text( el, value ) { if ( el ) { el.textContent = value || ''; } }

	function openCart( row ) {
		var data;
		try { data = JSON.parse( row.getAttribute( 'data-askserv-cart' ) ); } catch ( e ) { return; }
		var drawer = qs( '#askserv-cr-drawer' );
		if ( ! drawer ) { return; }
		text( qs( '[data-cr="name"]', drawer ), data.name );
		text( qs( '[data-cr="contact"]', drawer ), data.contact );
		text( qs( '[data-cr="products"]', drawer ), data.products );
		text( qs( '[data-cr="total"]', drawer ), data.total );
		var status = qs( '[data-cr="status"]', drawer );
		text( status, data.status );
		status.className = 'asui-pill' + ( data.kind ? ' is-' + data.kind : '' );
		text( qs( '[data-cr="coupon"]', drawer ), data.coupon );
		qs( '[data-cr-row="coupon"]', drawer ).hidden = ! data.coupon;
		var orderRow = qs( '[data-cr-row="order"]', drawer );
		orderRow.hidden = ! data.order;
		if ( data.order ) {
			var link = qs( '[data-cr="order"]', drawer );
			link.textContent = data.order[ 0 ];
			link.href = data.order[ 1 ];
		}
		var steps = qs( '[data-cr="steps"]', drawer );
		steps.textContent = '';
		( data.steps || [] ).forEach( function ( step ) {
			var item = document.createElement( 'div' );
			item.className = 'asui-tl' + ( step[ 2 ] ? ' is-' + step[ 2 ] : '' );
			var dot = document.createElement( 'i' );
			var body = document.createElement( 'div' );
			var title = document.createElement( 'b' );
			var detail = document.createElement( 'span' );
			title.textContent = step[ 0 ];
			detail.textContent = step[ 1 ];
			body.appendChild( title );
			body.appendChild( detail );
			item.appendChild( dot );
			item.appendChild( body );
			steps.appendChild( item );
		} );
		drawer.hidden = false;
		var back = qs( '.asui-backdrop' );
		if ( back ) { back.hidden = false; }
		var close = qs( '[data-asui-close]', drawer );
		if ( close ) { close.focus(); }
	}

	document.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '[data-askserv-cart]' );
		if ( row && ! e.target.closest( 'a' ) ) { openCart( row ); }
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( ( 'Enter' === e.key || ' ' === e.key ) && e.target.matches && e.target.matches( '[data-askserv-cart]' ) ) {
			e.preventDefault();
			openCart( e.target );
		}
	} );

	// Open one cart's panel from a link: &cart=<id>.
	var match = /[?&]cart=(\d+)/.exec( window.location.search );
	if ( match ) {
		var target = qs( '[data-askserv-cart-id="' + match[ 1 ] + '"]' );
		if ( target ) { openCart( target ); }
	}

	// Open the setup guide when arriving from the welcome notice.
	if ( /[?&]guide=1/.test( window.location.search ) ) {
		var guide = qs( '#askserv-cr-guide' );
		var back = qs( '.asui-backdrop' );
		if ( guide ) { guide.hidden = false; }
		if ( back ) { back.hidden = false; }
	}
}() );

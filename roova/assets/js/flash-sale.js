/**
 * The homepage flash sale's countdown.
 *
 * Every flash hour is a clock hour, so the time left is read off the clock
 * rather than off anything the server printed — a page served from cache
 * still counts down to the right moment. When the hour turns, or when the page
 * arrives carrying an hour that has already ended (a cached copy), the cards
 * are fetched again for the new hour.
 */
( function () {
	'use strict';

	var section = document.querySelector( '[data-roova-flash]' );
	if ( ! section ) {
		return;
	}

	var data = window.roovaData || {};
	var minEl = section.querySelector( '[data-roova-flash-min]' );
	var secEl = section.querySelector( '[data-roova-flash-sec]' );
	var grid = section.querySelector( '[data-roova-flash-grid]' );
	var HOUR = 3600000;
	var shown = parseInt( section.getAttribute( 'data-slot' ), 10 ) || 0;
	var fetching = false;
	var lastTry = 0;

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function currentSlot() {
		return Math.floor( Date.now() / HOUR );
	}

	function refresh() {
		if ( fetching || ! data.ajaxUrl || ! grid || Date.now() - lastTry < 5000 ) {
			return;
		}
		fetching = true;
		lastTry = Date.now();

		var body = new FormData();
		body.append( 'action', 'roova_flash_sale' );

		window.fetch( data.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				fetching = false;
				if ( ! json || ! json.success ) {
					return;
				}
				if ( json.data.html ) {
					grid.innerHTML = json.data.html;
				} else {
					// Nothing on offer this hour: the section goes rather than
					// sitting there empty.
					section.hidden = true;
				}
				shown = parseInt( json.data.slot, 10 ) || shown;
				section.setAttribute( 'data-slot', String( shown ) );
			} )
			[ 'catch' ]( function () {
				fetching = false;
			} );
	}

	function tick() {
		var now = Date.now();
		var left = HOUR - ( now % HOUR );
		var seconds = Math.floor( left / 1000 );

		if ( minEl ) {
			minEl.textContent = pad( Math.floor( seconds / 60 ) );
		}
		if ( secEl ) {
			secEl.textContent = pad( seconds % 60 );
		}

		if ( shown < currentSlot() ) {
			refresh();
		}
	}

	tick();
	window.setInterval( tick, 1000 );
}() );

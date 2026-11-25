/**
 * The destination page's "On the map" panel.
 *
 * One map, a marker for every hotel and landmark in the list beside it, the
 * list driving the map, and the pins the way out of it: a row selects, a pin
 * opens that place in Google Maps. Vanilla like theme.js — nothing on this page
 * is WooCommerce's, so there are no jQuery events to listen for.
 *
 * The rows are real links to Google Maps and the section works without this
 * script at all: with no Maps key the map is not drawn and this file is not
 * even enqueued. So everything here is an enhancement laid over a list that
 * already worked, and a click is only stolen from a row once its pin exists.
 */
( function () {
	'use strict';

	var data = window.roovaData || {};
	var panel = document.querySelector( '[data-roova-dest-map]' );

	if ( ! panel || ! data.mapsKey ) {
		return;
	}

	var canvas = panel.querySelector( '[data-roova-dest-canvas]' );
	var rows = Array.prototype.slice.call( panel.querySelectorAll( '[data-roova-pin]' ) );

	if ( ! canvas || ! rows.length ) {
		return;
	}

	var card = panel.querySelector( '[data-roova-dest-active]' );
	var cardMarker = panel.querySelector( '[data-roova-dest-active-marker]' );
	var cardName = panel.querySelector( '[data-roova-dest-active-name]' );
	var cardDetail = panel.querySelector( '[data-roova-dest-active-detail]' );

	var map;
	var markers = [];
	var current = -1;

	function coords( row ) {
		var lat = parseFloat( row.dataset.lat );
		var lng = parseFloat( row.dataset.lng );

		return ( isNaN( lat ) || isNaN( lng ) ) ? null : { lat: lat, lng: lng };
	}

	/**
	 * Select a place: highlight its row, move the map to it and name it in the
	 * card. `pan` is false for the first selection, which is drawn at the
	 * framing the bounds already chose rather than zoomed into one pin.
	 *
	 * @param {number}  index Row index.
	 * @param {boolean} pan   Move the map as well.
	 */
	function select( index, pan ) {
		if ( index === current || ! rows[ index ] ) {
			return;
		}

		current = index;

		rows.forEach( function ( row, i ) {
			row.classList.toggle( 'is-active', i === index );
		} );

		var row = rows[ index ];
		var point = coords( row );
		var isHotel = '1' === row.dataset.hotel;

		if ( pan && point && map ) {
			map.panTo( point );

			if ( map.getZoom() < 14 ) {
				map.setZoom( 15 );
			}
		}

		markers.forEach( function ( marker, i ) {
			marker.setZIndex( i === index ? 100 : 1 );
		} );

		if ( card ) {
			card.href = row.href;
		}

		if ( cardMarker ) {
			cardMarker.textContent = row.dataset.marker || '';
			cardMarker.classList.toggle( 'roova-dp__marker--hotel', isHotel );
		}
		if ( cardName ) {
			cardName.textContent = row.dataset.name || '';
		}
		if ( cardDetail ) {
			cardDetail.textContent = row.dataset.detail || '';
		}
	}

	/**
	 * A numbered pin, drawn rather than loaded: a marker carrying the same
	 * label as its row is what ties the list to the map, and an SVG data URL
	 * needs no image files and no Map ID.
	 *
	 * google.maps.Marker is deprecated in favour of AdvancedMarkerElement,
	 * which needs a Map ID configured in the client's Google console. A theme
	 * cannot assume they have one, so this stays where theme.js and
	 * admin-map.js are.
	 *
	 * @param {string}  label  One or two characters.
	 * @param {boolean} hotel  Navy for a hotel, gold for a landmark.
	 * @return {Object} A Google Maps icon.
	 */
	function pin( label, hotel ) {
		var fill = hotel ? '#0d3a52' : '#b4823c';
		var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="34" height="42" viewBox="0 0 34 42">' +
			'<path fill="' + fill + '" d="M17 0C7.6 0 0 7.6 0 17c0 12.2 15.3 24 16 24.5.6.4 1.4.4 2 0C18.7 41 34 29.2 34 17 34 7.6 26.4 0 17 0z"/>' +
			'<text x="17" y="23" text-anchor="middle" font-family="Georgia, serif" font-size="15" fill="#fbf8f3">' +
			label.replace( /[<>&]/g, '' ) + '</text></svg>';

		return {
			url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent( svg ),
			scaledSize: new window.google.maps.Size( 34, 42 ),
			anchor: new window.google.maps.Point( 17, 42 )
		};
	}

	window.roovaDestinationMap = function () {
		var bounds = new window.google.maps.LatLngBounds();
		var placed = 0;

		map = new window.google.maps.Map( canvas, {
			center: {
				lat: parseFloat( canvas.dataset.lat ) || 0,
				lng: parseFloat( canvas.dataset.lng ) || 0
			},
			zoom: 14,
			mapTypeControl: false,
			streetViewControl: false,
			fullscreenControl: false
		} );

		rows.forEach( function ( row, index ) {
			var point = coords( row );

			if ( ! point ) {
				markers.push( null );
				return;
			}

			var marker = new window.google.maps.Marker( {
				position: point,
				map: map,
				title: row.dataset.name || '',
				icon: pin( row.dataset.marker || '', '1' === row.dataset.hotel )
			} );

			/*
			 * The pin is the way out (asked for directly): clicking it opens
			 * that hotel or landmark in Google Maps, the same place its row
			 * points at. It selects first, so the page behind names what was
			 * just opened. window.open rather than assigning location: this is
			 * a user gesture, so it is not a blocked popup, and the destination
			 * page is not thrown away to look at a map.
			 *
			 * The map around the pin stays draggable and zoomable — the rule
			 * the contact page's own map follows.
			 */
			marker.addListener( 'click', function () {
				select( index, true );

				if ( row.href ) {
					window.open( row.href, '_blank', 'noopener' );
				}
			} );

			markers.push( marker );
			bounds.extend( point );
			placed++;

			// The row drives the map now, so it stops navigating. The card in
			// the corner is what opens Google Maps from here — the same
			// arrangement the contact page's own map takes, where only the pin
			// is the way out.
			row.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				select( index, true );
			} );
		} );

		if ( ! placed ) {
			return;
		}

		if ( placed > 1 ) {
			map.fitBounds( bounds, 48 );
		} else {
			map.setCenter( bounds.getCenter() );
			map.setZoom( 15 );
		}

		// Whichever row was drawn active server-side, without moving the map
		// off the framing the bounds just chose.
		var first = rows.findIndex ? rows.findIndex( function ( row, i ) {
			return markers[ i ];
		} ) : 0;

		current = -1;
		select( first < 0 ? 0 : first, false );

		panel.classList.add( 'is-mapped' );
	};

	var script = document.createElement( 'script' );
	script.src = 'https://maps.googleapis.com/maps/api/js?key=' +
		encodeURIComponent( data.mapsKey ) + '&callback=roovaDestinationMap';
	script.async = true;
	document.head.appendChild( script );
}() );

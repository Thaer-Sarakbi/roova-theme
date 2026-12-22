/**
 * "Filter by map" on the search results page.
 *
 * A Leaflet map of the areas the listed hotels are in — a dashed border per
 * area (the hotel's destination), labelled with its name. Clicking a border or
 * its label shows only that area's hotels; clicking it again, "Show all" or
 * "Reset map" shows every hotel. That is the only filter (asked for directly):
 * no price pins and nothing that follows the map as it moves.
 *
 * Every card is drawn by the server and this only hides some of them, so the
 * list is whole with the script blocked or the CDN down — the block itself is
 * printed `hidden` and unhidden here. The sort stays a query argument.
 *
 * Vanilla like theme.js. Leaflet is the dependency; roova-theme is not.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-roova-search-map]' );
	var L = window.L;

	if ( ! root || ! L ) {
		return;
	}

	var data;
	try {
		data = JSON.parse( root.querySelector( '[data-roova-map-data]' ).textContent );
	} catch ( e ) {
		return;
	}

	var canvas = root.querySelector( '[data-roova-map-canvas]' );
	var chip = root.querySelector( '[data-roova-map-chip]' );
	var chipName = root.querySelector( '[data-roova-map-chip-name]' );
	var showAll = root.querySelector( '[data-roova-map-show-all]' );
	var count = document.querySelector( '.roova-sp__count' );
	var cards = Array.prototype.slice.call( document.querySelectorAll( '.roova-result[data-roova-hotel]' ) );

	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	var hotels = {};
	data.hotels.forEach( function ( hotel ) {
		hotels[ hotel.key ] = hotel;
	} );

	var areas = {};
	data.areas.forEach( function ( area ) {
		areas[ area.key ] = area;
	} );

	var selected = null;
	var hover = null;

	// Unhide before Leaflet measures the container, or it lays out at 0×0.
	root.hidden = false;

	if ( count ) {
		count.setAttribute( 'aria-live', 'polite' );
	}

	var map = L.map( canvas, {
		scrollWheelZoom: false,
		zoomControl: false
	} );

	map.attributionControl.setPrefix( false );
	L.control.zoom( { position: 'topright' } ).addTo( map );

	// CARTO with the client's key, or OpenStreetMap greyed — roova_search_map_tiles().
	var tiles = data.tiles || {};
	var tileOptions = { maxZoom: 19, attribution: tiles.attribution || '' };
	if ( tiles.subdomains ) {
		tileOptions.subdomains = tiles.subdomains;
	}
	L.tileLayer( tiles.url, tileOptions ).addTo( map );
	if ( tiles.grey ) {
		root.classList.add( 'roova-sp__map--grey' );
	}

	/*
	 * Every bound is worked out from the data, not from drawn layers: Leaflet
	 * adds no layer to a map that has no view yet, so the view has to be set
	 * first, from numbers alone. A circle's box is its centre grown by its
	 * diameter, which is what Leaflet's own getBounds() returns for it.
	 */
	function areaBounds( area ) {
		return L.latLng( area.lat, area.lng ).toBounds( area.radius * 2 );
	}

	function fitAll( animate ) {
		var bounds = L.latLngBounds( [] );
		data.areas.forEach( function ( area ) {
			bounds.extend( areaBounds( area ) );
		} );

		if ( bounds.isValid() ) {
			map.fitBounds( bounds.pad( 0.12 ), { animate: !! animate && ! reduce, maxZoom: 16 } );
		}
	}

	fitAll( false );

	/* ------------------------------------------------------------ Areas */

	var zones = {};

	function pick( area ) {
		if ( selected === area.key ) {
			reset();
			return;
		}

		selected = area.key;
		map.fitBounds( areaBounds( area ), { padding: [ 30, 30 ], maxZoom: 16, animate: ! reduce } );
		render();
	}

	function setHover( key ) {
		hover = key;
		paint();
	}

	data.areas.forEach( function ( area ) {
		var zone = L.circle( [ area.lat, area.lng ], {
			radius: area.radius,
			color: '#b4823c',
			weight: 1.5,
			dashArray: '6 6',
			fillColor: '#b4823c',
			fillOpacity: 0.08
		} ).addTo( map );

		// The label is a real button, so the name is as clickable as the border.
		var label = document.createElement( 'button' );
		label.type = 'button';
		label.textContent = area.name;
		label.setAttribute( 'aria-pressed', 'false' );
		L.DomEvent.disableClickPropagation( label );
		label.addEventListener( 'click', function () {
			pick( area );
		} );
		label.addEventListener( 'mouseenter', function () {
			setHover( area.key );
		} );
		label.addEventListener( 'mouseleave', function () {
			setHover( null );
		} );

		zone.bindTooltip( label, {
			permanent: true,
			direction: 'center',
			className: 'roova-zone-label',
			opacity: 1
		} );

		zone.on( 'click', function () {
			pick( area );
		} );
		zone.on( 'mouseover', function () {
			setHover( area.key );
		} );
		zone.on( 'mouseout', function () {
			setHover( null );
		} );

		zones[ area.key ] = { circle: zone, label: label };
	} );

	function reset() {
		selected = null;
		fitAll( true );
		render();
	}

	/* ------------------------------------------------------------ Paint */

	function paint() {
		Object.keys( zones ).forEach( function ( key ) {
			var on = selected === key;
			var zone = zones[ key ];

			zone.circle.setStyle( on
				? { weight: 2.5, dashArray: null, color: '#8a5f24', fillOpacity: 0.16 }
				: { weight: 1.5, dashArray: '6 6', color: '#b4823c', fillOpacity: hover === key ? 0.14 : 0.08 } );

			zone.label.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			var tip = zone.circle.getTooltip() && zone.circle.getTooltip().getElement();
			if ( tip ) {
				tip.classList.toggle( 'is-active', on );
			}
		} );
	}

	function render() {
		var shown = 0;

		cards.forEach( function ( card ) {
			var hotel = hotels[ card.getAttribute( 'data-roova-hotel' ) ];
			var show = ! selected || ! hotel || hotel.area_key === selected;
			card.hidden = ! show;
			if ( show ) {
				shown++;
			}
		} );

		if ( count ) {
			count.textContent = shown === cards.length
				? data.i18n.countAll
				: data.i18n.countSome.replace( '{n}', String( shown ) );
		}

		var name = selected && areas[ selected ] ? areas[ selected ].chip : '';
		if ( chip ) {
			chip.hidden = ! name;
			chipName.textContent = name;
			chipName.title = name;
		}

		paint();
	}

	/* ----------------------------------------------------------- Wiring */

	if ( showAll ) {
		showAll.addEventListener( 'click', reset );
	}

	Array.prototype.forEach.call( root.querySelectorAll( '[data-roova-map-reset]' ), function ( button ) {
		button.addEventListener( 'click', reset );
	} );

	render();
}() );

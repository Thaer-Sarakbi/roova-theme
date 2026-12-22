/**
 * The featured-resort popup in the bottom-left corner (inc/avani.php).
 *
 * Opens after a short delay when the page is reloaded or the site is freshly
 * opened, not on clicks between pages. Closing it is deliberately not
 * remembered (asked for directly). Closes on × or Esc. Non-modal: the page
 * stays usable behind it and focus is never moved into it.
 */
( function () {
	'use strict';

	var promo = document.querySelector( '[data-roova-promo]' );
	if ( ! promo ) {
		return;
	}

	/*
	 * Only on a reload or a fresh arrival (typed URL, bookmark, a link from
	 * another site, a new browser) — never when the guest clicks from one page
	 * of this site to another, and never on Back/Forward (asked for directly).
	 */
	function navigationType() {
		try {
			var entry = window.performance && performance.getEntriesByType && performance.getEntriesByType( 'navigation' )[ 0 ];
			if ( entry && entry.type ) {
				return entry.type;
			}
			if ( window.performance && performance.navigation ) {
				return [ 'navigate', 'reload', 'back_forward' ][ performance.navigation.type ] || 'navigate';
			}
		} catch ( e ) {}
		return 'navigate';
	}

	function cameFromThisSite() {
		if ( ! document.referrer ) {
			return false;
		}
		try {
			return new URL( document.referrer ).origin === window.location.origin;
		} catch ( e ) {
			return false;
		}
	}

	var type = navigationType();
	if ( 'back_forward' === type || ( 'reload' !== type && cameFromThisSite() ) ) {
		return;
	}

	var delay = parseInt( promo.getAttribute( 'data-delay' ), 10 );
	if ( isNaN( delay ) || delay < 0 ) {
		delay = 1200;
	}

	function close() {
		promo.hidden = true;
		document.removeEventListener( 'keydown', onKey );
	}

	function onKey( event ) {
		if ( 'Escape' === event.key || 'Esc' === event.key ) {
			close();
		}
	}

	var button = promo.querySelector( '[data-roova-promo-close]' );
	if ( button ) {
		button.addEventListener( 'click', close );
	}

	window.setTimeout( function () {
		promo.hidden = false;
		document.addEventListener( 'keydown', onKey );
	}, delay );
}() );

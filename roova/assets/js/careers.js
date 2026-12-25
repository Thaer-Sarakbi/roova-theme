/**
 * The Join us page: the team and location filters, the share menus, the apply
 * popup and its form.
 *
 * Everything here has a server-side twin, so the page works with the script
 * blocked: the chips are links, the location select is a GET form, each role
 * links to its own URL (which draws the popup open), and the form posts there.
 * The script does the same things in place.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-roova-roles]' );
	var overlay = document.querySelector( '[data-roova-apply]' );
	var data = window.roovaCareers || {};
	var messages = data.messages || {};

	/* ------------------------------------------------------------ Filters */

	var state = { team: 'all', loc: 'all' };

	function readFilters() {
		var params = new URLSearchParams( window.location.search );
		state.team = params.get( 'roova_team' ) || 'all';
		state.loc = params.get( 'roova_loc' ) || 'all';
	}

	function applyFilters( writeUrl ) {
		if ( ! root ) {
			return;
		}
		var rows = root.querySelectorAll( '[data-roova-role]' );
		var shown = 0;
		var counts = { all: 0 };

		rows.forEach( function ( row ) {
			var inLoc = 'all' === state.loc || row.dataset.loc === state.loc;
			if ( inLoc ) {
				counts.all++;
				counts[ row.dataset.team ] = ( counts[ row.dataset.team ] || 0 ) + 1;
			}
			var on = inLoc && ( 'all' === state.team || row.dataset.team === state.team );
			row.hidden = ! on;
			if ( on ) {
				shown++;
			}
		} );

		root.querySelectorAll( '[data-roova-team]' ).forEach( function ( chip ) {
			var slug = chip.dataset.roovaTeam;
			chip.setAttribute( 'aria-pressed', slug === state.team ? 'true' : 'false' );
			var count = chip.querySelector( '[data-roova-team-count]' );
			if ( count ) {
				count.textContent = counts[ slug ] || 0;
			}
		} );

		var select = root.querySelector( '[data-roova-loc]' );
		if ( select ) {
			select.value = state.loc;
		}

		var empty = root.querySelector( '[data-roova-empty]' );
		if ( empty ) {
			empty.hidden = shown > 0;
		}

		if ( writeUrl && ( ! overlay || overlay.hidden ) ) {
			var url = new URL( window.location.href );
			url.searchParams.delete( 'roova_team' );
			url.searchParams.delete( 'roova_loc' );
			if ( 'all' !== state.team ) {
				url.searchParams.set( 'roova_team', state.team );
			}
			if ( 'all' !== state.loc ) {
				url.searchParams.set( 'roova_loc', state.loc );
			}
			try {
				history.replaceState( null, '', url.pathname + url.search + url.hash );
			} catch ( e ) {}
		}
	}

	if ( root ) {
		readFilters();

		root.addEventListener( 'click', function ( event ) {
			var chip = event.target.closest( '[data-roova-team]' );
			if ( chip ) {
				event.preventDefault();
				state.team = chip.dataset.roovaTeam;
				applyFilters( true );
				return;
			}
			if ( event.target.closest( '[data-roova-clear]' ) ) {
				event.preventDefault();
				state.team = 'all';
				state.loc = 'all';
				applyFilters( true );
			}
		} );

		var select = root.querySelector( '[data-roova-loc]' );
		var go = root.querySelector( '[data-roova-loc-go]' );
		if ( go ) {
			go.hidden = true;
		}
		if ( select ) {
			select.addEventListener( 'change', function () {
				state.loc = select.value;
				applyFilters( true );
			} );
			select.form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
			} );
		}
	}

	/* -------------------------------------------------------- Share menus */

	var openMenu = null;

	function closeMenu() {
		if ( ! openMenu ) {
			return false;
		}
		openMenu.menu.hidden = true;
		openMenu.button.setAttribute( 'aria-expanded', 'false' );
		openMenu = null;
		return true;
	}

	document.querySelectorAll( '[data-roova-share-toggle]' ).forEach( function ( button ) {
		button.hidden = false;
		var menu = document.getElementById( button.getAttribute( 'aria-controls' ) );
		if ( ! menu ) {
			return;
		}
		button.addEventListener( 'click', function () {
			var was = openMenu && openMenu.menu === menu;
			closeMenu();
			if ( ! was ) {
				menu.hidden = false;
				button.setAttribute( 'aria-expanded', 'true' );
				openMenu = { menu: menu, button: button };
			}
		} );
		menu.querySelectorAll( '[data-roova-share-pick]' ).forEach( function ( link ) {
			link.addEventListener( 'click', function () {
				closeMenu();
			} );
		} );
	} );

	document.addEventListener( 'click', function ( event ) {
		if ( openMenu && ! event.target.closest( '[data-share]' ) ) {
			closeMenu();
		}
	} );

	// "More options": the phone's own share sheet, only where there is one.
	if ( navigator.share ) {
		document.querySelectorAll( '[data-roova-native-share]' ).forEach( function ( button ) {
			button.hidden = false;
			button.addEventListener( 'click', function () {
				navigator.share( {
					title: button.dataset.title,
					text: button.dataset.text,
					url: button.dataset.url
				} ).catch( function () {} );
				closeMenu();
			} );
		} );
	}

	/* ---------------------------------------------------------- Copy link */

	function copyText( text ) {
		function fallback() {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			try {
				document.execCommand( 'copy' );
			} catch ( e ) {}
			document.body.removeChild( area );
			return Promise.resolve();
		}
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			// writeText exists and refuses in an unfocused document, so the
			// fallback hangs off the rejection, not just the API's absence.
			return navigator.clipboard.writeText( text ).catch( fallback );
		}
		return fallback();
	}

	document.querySelectorAll( '[data-roova-copy]' ).forEach( function ( button ) {
		button.hidden = false;
		var timer = null;
		button.addEventListener( 'click', function () {
			copyText( button.dataset.roovaCopy ).then( function () {
				var idle = button.querySelector( '.roova-cr__copy-idle' );
				var done = button.querySelector( '.roova-cr__copy-done' );
				var status = button.parentNode.querySelector( '[data-roova-copied]' );
				if ( idle && done ) {
					idle.hidden = true;
					done.hidden = false;
				}
				if ( status ) {
					status.textContent = data.copied || '';
				}
				clearTimeout( timer );
				timer = setTimeout( function () {
					if ( idle && done ) {
						idle.hidden = false;
						done.hidden = true;
					}
					if ( status ) {
						status.textContent = '';
					}
					if ( button.closest( '[data-roova-share-menu]' ) ) {
						closeMenu();
					}
				}, 2000 );
			} );
		} );
	} );

	/* -------------------------------------------------------------- Popup */

	if ( ! overlay ) {
		return;
	}

	var dialog = overlay.querySelector( '[data-roova-dialog]' );
	var form = overlay.querySelector( '[data-roova-form]' );
	var formWrap = overlay.querySelector( '[data-roova-form-wrap]' );
	var done = overlay.querySelector( '[data-roova-done]' );
	var closeButton = overlay.querySelector( '.roova-cr__close' );
	var careersUrl = overlay.dataset.careersUrl;
	var opener = null;
	var current = null;
	var returnUrl = null;
	var tried = form && form.hasAttribute( 'data-tried' );

	function panelFor( id ) {
		return overlay.querySelector( '[data-roova-job="' + id + '"]' );
	}

	function bare( url ) {
		return String( url ).split( '#' )[ 0 ].split( '?' )[ 0 ].replace( /\/$/, '' );
	}

	function isRoleUrl( url ) {
		return Array.prototype.some.call( overlay.querySelectorAll( '[data-roova-job]' ), function ( el ) {
			return bare( el.dataset.url ) === bare( url );
		} );
	}

	function resetForm() {
		if ( ! form ) {
			return;
		}
		form.reset();
		tried = false;
		overlay.querySelectorAll( '[data-roova-error]' ).forEach( function ( el ) {
			el.hidden = true;
			el.textContent = '';
		} );
		form.querySelectorAll( '[aria-invalid]' ).forEach( function ( el ) {
			el.removeAttribute( 'aria-invalid' );
			el.removeAttribute( 'aria-describedby' );
		} );
		var drop = form.querySelector( '[data-roova-drop]' );
		if ( drop ) {
			drop.classList.remove( 'is-invalid' );
		}
		updateCvName();
		formWrap.hidden = false;
		done.hidden = true;
	}

	function open( id, from ) {
		var panel = panelFor( id );
		if ( ! panel ) {
			return false;
		}
		closeMenu();
		opener = from || document.activeElement;
		current = id;

		overlay.querySelectorAll( '[data-roova-job]' ).forEach( function ( el ) {
			el.hidden = el !== panel;
		} );
		dialog.setAttribute( 'aria-labelledby', 'roova-cr-job-' + id );

		resetForm();
		form.querySelector( '[data-roova-job-id]' ).value = id;
		form.action = panel.dataset.url;

		overlay.hidden = false;
		document.body.classList.add( 'roova-cr-locked' );
		dialog.scrollTop = 0;

		returnUrl = window.location.href;
		try {
			history.replaceState( null, '', panel.dataset.url );
		} catch ( e ) {}

		setTimeout( function () {
			closeButton.focus();
		}, 60 );
		return true;
	}

	function close() {
		overlay.hidden = true;
		document.body.classList.remove( 'roova-cr-locked' );

		// Back to where the guest was, or to the page if they arrived on a role.
		var back = returnUrl && ! isRoleUrl( returnUrl ) ? returnUrl : careersUrl;
		try {
			var url = new URL( back, window.location.href );
			url.searchParams.delete( 'roova_applied' );
			url.hash = '';
			history.replaceState( null, '', url.pathname + url.search );
		} catch ( e ) {}

		current = null;
		returnUrl = null;
		if ( opener && opener.focus && document.contains( opener ) ) {
			opener.focus();
		} else if ( root ) {
			root.setAttribute( 'tabindex', '-1' );
			root.focus();
		}
		opener = null;
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( '[data-roova-open]' );
		if ( link && ! event.metaKey && ! event.ctrlKey && ! event.shiftKey && 0 === event.button ) {
			if ( open( link.dataset.roovaOpen, link ) ) {
				event.preventDefault();
			}
		}
	} );

	overlay.addEventListener( 'click', function ( event ) {
		if ( event.target === overlay ) {
			close();
			return;
		}
		if ( event.target.closest( '[data-roova-close]' ) ) {
			event.preventDefault();
			close();
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key ) {
			if ( closeMenu() ) {
				return;
			}
			if ( ! overlay.hidden ) {
				close();
			}
			return;
		}

		// Keep Tab inside the open dialog.
		if ( 'Tab' === event.key && ! overlay.hidden ) {
			var focusable = Array.prototype.filter.call(
				dialog.querySelectorAll( 'a[href], button, input:not([type="hidden"]), select, textarea' ),
				function ( el ) {
					return ! el.disabled && el.offsetParent !== null && '-1' !== el.getAttribute( 'tabindex' );
				}
			);
			if ( ! focusable.length ) {
				return;
			}
			var first = focusable[ 0 ];
			var last = focusable[ focusable.length - 1 ];
			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		}
	} );

	// Drawn open by the server (a role's own URL, or after a post).
	if ( ! overlay.hidden ) {
		var visible = overlay.querySelector( '[data-roova-job]:not([hidden])' );
		current = visible ? visible.dataset.roovaJob : null;
		document.body.classList.add( 'roova-cr-locked' );
		setTimeout( function () {
			closeButton.focus();
		}, 60 );
	}

	/* --------------------------------------------------------------- Form */

	if ( ! form ) {
		return;
	}

	var cvInput = form.querySelector( 'input[type="file"]' );
	var cvName = form.querySelector( '[data-roova-cv-name]' );
	var submit = form.querySelector( '[data-roova-submit]' );

	function updateCvName() {
		if ( ! cvName ) {
			return;
		}
		var file = cvInput && cvInput.files && cvInput.files[ 0 ];
		cvName.textContent = file ? file.name : cvName.dataset.empty;
	}

	if ( cvInput ) {
		cvInput.addEventListener( 'change', function () {
			updateCvName();
			if ( tried ) {
				showErrors( validate() );
			}
		} );
	}

	// The server's rules, word for word (inc/careers.php).
	function validate() {
		var errors = {};
		var name = form.elements.namedItem( 'name' ).value.trim();
		var email = form.elements.namedItem( 'email' ).value.trim();
		if ( ! name ) {
			errors.name = messages.name;
		}
		if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
			errors.email = messages.email;
		}
		var file = cvInput && cvInput.files && cvInput.files[ 0 ];
		if ( ! file ) {
			errors.cv = messages.cv;
		} else if ( file.size > ( data.maxBytes || 5242880 ) ) {
			errors.cv = messages.cv_size;
		} else {
			var ext = file.name.split( '.' ).pop().toLowerCase();
			if ( ( data.exts || [ 'pdf', 'doc', 'docx' ] ).indexOf( ext ) === -1 ) {
				errors.cv = messages.cv_type;
			}
		}
		if ( ! form.elements.namedItem( 'agree' ).checked ) {
			errors.agree = messages.agree;
		}
		return errors;
	}

	function showErrors( errors ) {
		overlay.querySelectorAll( '[data-roova-error]' ).forEach( function ( el ) {
			var key = el.dataset.roovaError;
			el.hidden = ! errors[ key ];
			el.textContent = errors[ key ] || '';
		} );
		form.querySelectorAll( '[data-roova-input]' ).forEach( function ( input ) {
			var key = input.dataset.roovaInput;
			if ( errors[ key ] ) {
				input.setAttribute( 'aria-invalid', 'true' );
				input.setAttribute( 'aria-describedby', 'roova-cr-err-' + key );
			} else {
				input.removeAttribute( 'aria-invalid' );
				input.removeAttribute( 'aria-describedby' );
			}
		} );
		var drop = form.querySelector( '[data-roova-drop]' );
		if ( drop ) {
			drop.classList.toggle( 'is-invalid', !! errors.cv );
		}
	}

	form.addEventListener( 'input', function () {
		if ( tried ) {
			showErrors( validate() );
		}
	} );
	form.addEventListener( 'change', function () {
		if ( tried ) {
			showErrors( validate() );
		}
	} );

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();

		var errors = validate();
		if ( Object.keys( errors ).length ) {
			tried = true;
			showErrors( errors );
			var firstBad = form.querySelector( '[aria-invalid="true"]' );
			if ( firstBad ) {
				firstBad.focus();
			}
			return;
		}

		if ( ! window.fetch || ! window.FormData || ! data.ajaxUrl ) {
			form.submit();
			return;
		}

		var body = new FormData( form );
		body.append( 'action', 'roova_job_apply' );
		var label = submit.innerHTML;
		submit.disabled = true;
		submit.textContent = data.sending || '…';

		fetch( data.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				submit.disabled = false;
				submit.innerHTML = label;
				if ( json && json.success ) {
					done.querySelector( '[data-roova-done-name]' ).textContent = json.data.first_name;
					done.querySelector( '[data-roova-done-role]' ).textContent = json.data.role;
					done.querySelector( '[data-roova-done-email]' ).textContent = json.data.email;
					formWrap.hidden = true;
					done.hidden = false;
					dialog.scrollTop = 0;
					var back = done.querySelector( '[data-roova-close]' );
					if ( back ) {
						back.focus();
					}
					return;
				}
				tried = true;
				showErrors( ( json && json.data && json.data.errors ) || { form: messages.save } );
			} )
			.catch( function () {
				submit.disabled = false;
				submit.innerHTML = label;
				// The script's route failed; the plain post still works.
				form.submit();
			} );
	} );
}() );

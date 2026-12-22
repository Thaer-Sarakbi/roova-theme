<?php
/**
 * Front-end styles and scripts.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the theme's assets.
 */
function roova_enqueue_assets() {
	wp_enqueue_style(
		'roova-fonts',
		'https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,300;6..72,400;6..72,500&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&display=swap',
		array(),
		null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts is versioned by URL.
	);

	wp_enqueue_style( 'roova-style', ROOVA_URI . 'assets/css/theme.css', array( 'roova-fonts' ), ROOVA_VERSION );
	wp_add_inline_style( 'roova-style', roova_inline_brand_css() );

	/*
	 * The coverage map draws real Natural Earth geometry, so it needs d3 and
	 * topojson. They are only loaded on the page that has the map, and
	 * theme.js takes them as dependencies so d3 is defined before it runs.
	 */
	$deps = array();
	if ( function_exists( 'roova_show_coverage_map' ) && roova_show_coverage_map() ) {
		foreach ( roova_map_libraries() as $handle => $library ) {
			// No ?ver= — the URL is pinned, and its integrity hash covers exactly
			// what that URL serves.
			wp_enqueue_script( $handle, $library['src'], array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			$deps[] = $handle;
		}
	}

	wp_enqueue_script( 'roova-theme', ROOVA_URI . 'assets/js/theme.js', $deps, ROOVA_VERSION, true );

	wp_localize_script( 'roova-theme', 'roovaData', roova_script_data() );

	if ( is_singular() ) {
		wp_enqueue_style( 'roova-print', ROOVA_URI . 'assets/css/print.css', array( 'roova-style' ), ROOVA_VERSION, 'print' );
	}
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_assets' );

/**
 * The search results page's own stylesheet.
 *
 * Loaded only there. Like checkout, the account dashboard and the single order,
 * the page prints its own document, so it carries the page's worth of rules
 * nothing else on the site uses.
 */
function roova_enqueue_search_assets() {
	if ( ! function_exists( 'roova_is_search_page' ) || ! roova_is_search_page() ) {
		return;
	}

	wp_enqueue_style( 'roova-search', ROOVA_URI . 'assets/css/search.css', array( 'roova-style' ), ROOVA_VERSION );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_search_assets', 20 );

/**
 * The destination page's own stylesheet and script.
 *
 * search.css comes with it, and that is deliberate rather than an oversight of
 * the "one stylesheet per page" convention: the hotels on a destination page
 * are drawn with roova_search_result_card(), the results page's own card. A
 * third copy of those rules is a third thing to keep in step, and the whole
 * point of reusing the card is that a hotel reads the same on both pages.
 *
 * The script draws the pins on "On the map" and does nothing else. Every row in
 * that list is already a link to Google Maps, so a blocked script costs the
 * map, never the addresses.
 */
function roova_enqueue_destination_assets() {
	if ( ! function_exists( 'roova_is_destination_page' ) || ! roova_is_destination_page() ) {
		return;
	}

	wp_enqueue_style( 'roova-search', ROOVA_URI . 'assets/css/search.css', array( 'roova-style' ), ROOVA_VERSION );
	wp_enqueue_style( 'roova-destination', ROOVA_URI . 'assets/css/destination.css', array( 'roova-search' ), ROOVA_VERSION );

	// No Maps key, no map: the section falls back to the list alone and the
	// script would have nothing to draw. Same rule the hotel page's map and the
	// admin address picker follow.
	if ( ! roova_option( 'maps_api_key', '' ) ) {
		return;
	}

	// roova-theme is the dependency for roovaData alone — the key is printed
	// with that handle, and an undeclared dependency is an ordering that
	// happens to work rather than one that is guaranteed.
	wp_enqueue_script( 'roova-destination', ROOVA_URI . 'assets/js/destination.js', array( 'roova-theme' ), ROOVA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_destination_assets', 20 );

/**
 * The landmark cards and section head the hotel page's "Discover" section
 * borrows from the destination page. The stylesheet alone — no search.css, no
 * map script — because only the cards are drawn here.
 */
function roova_enqueue_hotel_discover_assets() {
	if ( ! function_exists( 'roova_is_hotel_page' ) || ! roova_is_hotel_page() ) {
		return;
	}

	wp_enqueue_style( 'roova-destination', ROOVA_URI . 'assets/css/destination.css', array( 'roova-style' ), ROOVA_VERSION );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_hotel_discover_assets', 20 );

/**
 * The contact page's own stylesheet and script.
 *
 * Loaded only there. The page prints its own document, so the styles are a
 * page's worth of rules nothing else uses; the script does one thing — copy the
 * address — and the button it belongs to stays hidden until it runs.
 */
function roova_enqueue_contact_assets() {
	if ( ! function_exists( 'roova_is_contact_page' ) || ! roova_is_contact_page() ) {
		return;
	}

	wp_enqueue_style( 'roova-contact', ROOVA_URI . 'assets/css/contact.css', array( 'roova-style' ), ROOVA_VERSION );
	wp_enqueue_script( 'roova-contact', ROOVA_URI . 'assets/js/contact.js', array(), ROOVA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_contact_assets', 20 );

/**
 * The About us page's stylesheet. No script: the page is all text and links,
 * and its one animation is CSS.
 */
function roova_enqueue_about_assets() {
	if ( ! function_exists( 'roova_is_about_page' ) || ! roova_is_about_page() ) {
		return;
	}

	wp_enqueue_style( 'roova-about', ROOVA_URI . 'assets/css/about.css', array( 'roova-style' ), ROOVA_VERSION );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_about_assets', 20 );

/**
 * Checkout's own stylesheet and script.
 *
 * Both are loaded only on the checkout, order-pay and order-received views —
 * the styles are a page's worth of rules that nothing else uses, and the script
 * hangs off WooCommerce's checkout events, which exist nowhere else.
 */
function roova_enqueue_checkout_assets() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}

	/*
	 * is_checkout() is true on the confirmation too, but that page is its own
	 * document now with its own stylesheet — see roova_enqueue_received_assets().
	 * Nothing on it wears a checkout class, so checkout.css would be a page's
	 * worth of rules with nothing to style.
	 */
	if ( function_exists( 'roova_is_order_received' ) && roova_is_order_received() ) {
		return;
	}

	wp_enqueue_style( 'roova-checkout', ROOVA_URI . 'assets/css/checkout.css', array( 'roova-style' ), ROOVA_VERSION );

	// The order-received page has no form to validate and no countdown to run.
	if ( is_order_received_page() ) {
		return;
	}

	/*
	 * wc-checkout is what fires the events the script listens for. WooCommerce
	 * registers it on checkout pages; take it as a dependency when it is there
	 * so load order is guaranteed, and fall back to jQuery alone when it is not
	 * — an unregistered dependency would stop the script printing at all.
	 */
	$deps = wp_script_is( 'wc-checkout', 'registered' ) ? array( 'jquery', 'wc-checkout' ) : array( 'jquery' );

	wp_enqueue_script( 'roova-checkout', ROOVA_URI . 'assets/js/checkout.js', $deps, ROOVA_VERSION, true );

	wp_localize_script(
		'roova-checkout',
		'roovaCheckout',
		array(
			'i18n' => array(
				'firstName'    => __( 'Enter the guest\'s first name.', 'roova' ),
				'lastName'     => __( 'Enter the guest\'s last name.', 'roova' ),
				'phone'        => __( 'Enter a valid phone number.', 'roova' ),
				'email'        => __( 'Enter a valid email address.', 'roova' ),
				'terms'        => __( 'Please accept the booking terms to continue.', 'roova' ),
				'holdExpired'  => __( 'Your hold has run out — refresh to check the rooms are still free.', 'roova' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_checkout_assets', 20 );

/**
 * The sign-in and sign-up pages' own stylesheet and script.
 *
 * Loaded only there. The script is vanilla like theme.js — nothing on these
 * pages is WooCommerce's, so there are no jQuery events to listen for — and it
 * only ever adds to a form that already works without it: every rule it checks
 * in the browser is checked again in `inc/auth.php`.
 */
function roova_enqueue_auth_assets() {
	if ( ! roova_is_auth_page() ) {
		return;
	}

	wp_enqueue_style( 'roova-auth', ROOVA_URI . 'assets/css/auth.css', array( 'roova-style' ), ROOVA_VERSION );
	wp_enqueue_script( 'roova-auth', ROOVA_URI . 'assets/js/auth.js', array(), ROOVA_VERSION, true );

	wp_localize_script(
		'roova-auth',
		'roovaAuth',
		array(
			'i18n' => array(
				'firstName'       => __( 'Enter your first name.', 'roova' ),
				'lastName'        => __( 'Enter your last name.', 'roova' ),
				'email'           => __( 'Enter a valid email address.', 'roova' ),
				'phone'           => __( 'Enter a valid phone number.', 'roova' ),
				'password'        => __( 'Use at least 8 characters, with a letter and a number.', 'roova' ),
				'passwordEmpty'   => __( 'Enter your password.', 'roova' ),
				'passwordConfirm' => __( 'Passwords do not match.', 'roova' ),
				'terms'           => __( 'Please accept the terms to create your account.', 'roova' ),
				'showPassword'    => __( 'Show password', 'roova' ),
				'hidePassword'    => __( 'Hide password', 'roova' ),
				'strength'        => __( 'Password strength', 'roova' ),
				'weak'            => __( 'Weak', 'roova' ),
				'fair'            => __( 'Fair', 'roova' ),
				'good'            => __( 'Good', 'roova' ),
				'strong'          => __( 'Strong', 'roova' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_auth_assets', 20 );

/**
 * The account dashboard's own stylesheet and script.
 *
 * Only the dashboard: a WooCommerce endpoint underneath My account — a single
 * order, the address book, lost password — is WooCommerce's own screen and has
 * none of this markup on it.
 *
 * The script is vanilla like theme.js, and every rule it checks is checked
 * again in inc/account.php, so the forms work with it blocked.
 */
function roova_enqueue_account_assets() {
	if ( ! function_exists( 'roova_is_account_dashboard' ) || ! roova_is_account_dashboard() ) {
		return;
	}

	wp_enqueue_style( 'roova-account', ROOVA_URI . 'assets/css/account.css', array( 'roova-style' ), ROOVA_VERSION );
	wp_enqueue_script( 'roova-account', ROOVA_URI . 'assets/js/account.js', array(), ROOVA_VERSION, true );

	wp_localize_script(
		'roova-account',
		'roovaAccount',
		array(
			'i18n' => array(
				'saved'           => __( 'Saved', 'roova' ),
				'showPassword'    => __( 'Show password', 'roova' ),
				'hidePassword'    => __( 'Hide password', 'roova' ),
				'firstName'       => __( 'Enter your first name.', 'roova' ),
				'lastName'        => __( 'Enter your last name.', 'roova' ),
				'phone'           => __( 'Enter a valid phone number.', 'roova' ),
				'currentPassword' => __( 'Enter your current password.', 'roova' ),
				'newPassword'     => __( 'New password needs 8+ characters with a letter and a number.', 'roova' ),
				'confirmPassword' => __( 'New passwords don\'t match.', 'roova' ),
				'rating'          => __( 'Choose a rating from 1 to 5 stars.', 'roova' ),
				'reviewBody'      => __( 'Tell other guests a little more — at least a sentence.', 'roova' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_account_assets', 20 );

/**
 * The single-order page's own stylesheet and script.
 *
 * Only WooCommerce's view-order endpoint, which the theme draws itself — every
 * other endpoint under My account is WooCommerce's own screen and has none of
 * this markup on it.
 *
 * The script does one thing, and the page works without it: everything else on
 * it is a link.
 */
function roova_enqueue_order_assets() {
	if ( ! function_exists( 'roova_is_view_order' ) || ! roova_is_view_order() ) {
		return;
	}

	wp_enqueue_style( 'roova-order', ROOVA_URI . 'assets/css/order.css', array( 'roova-style' ), ROOVA_VERSION );
	wp_enqueue_script( 'roova-order', ROOVA_URI . 'assets/js/order.js', array(), ROOVA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_order_assets', 20 );

/**
 * The confirmation's own stylesheet.
 *
 * Only the order-received view, and only while the theme is drawing it in its
 * own document — filter `roova_use_order_received_template` off and the page
 * goes back to checkout.php, where checkout.css is the right stylesheet and
 * this one has no markup to style.
 *
 * assets/js/order.js is shared with the order page rather than copied: both
 * pages print a voucher, and the script's whole job is the one button that does
 * it. Registering it under the same handle means it loads once, whichever page
 * the guest is on.
 */
function roova_enqueue_received_assets() {
	if ( ! function_exists( 'roova_is_order_received' ) || ! roova_is_order_received() ) {
		return;
	}

	wp_enqueue_style( 'roova-received', ROOVA_URI . 'assets/css/received.css', array( 'roova-style' ), ROOVA_VERSION );
	wp_enqueue_script( 'roova-order', ROOVA_URI . 'assets/js/order.js', array(), ROOVA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_received_assets', 20 );

/**
 * The pinned map libraries, with the hashes their tags are checked against.
 *
 * @return array[] Handle => array( src, integrity ).
 */
function roova_map_libraries() {
	return array(
		'roova-d3'       => array(
			'src'       => 'https://unpkg.com/d3@7.9.0/dist/d3.min.js',
			'integrity' => 'sha384-CjloA8y00+1SDAUkjs099PVfnY2KmDC2BZnws9kh8D/lX1s46w6EPhpXdqMfjK6i',
		),
		'roova-topojson' => array(
			'src'       => 'https://unpkg.com/topojson-client@3.1.0/dist/topojson-client.min.js',
			'integrity' => 'sha384-Ukv1p/xTma6P4/2bY5KzWBw+ydSpXmhCMtyciIQVDJ1RmOxtCYNMF1uXT9T63H67',
		),
	);
}

/**
 * Add subresource integrity to the map library tags.
 *
 * WordPress has no API for the integrity attribute, so the tag is patched on
 * the way out. Without it the browser would run whatever the CDN served.
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @return string
 */
function roova_script_integrity( $tag, $handle ) {
	$libraries = roova_map_libraries();
	if ( function_exists( 'roova_leaflet_assets' ) ) {
		$leaflet                    = roova_leaflet_assets();
		$libraries['roova-leaflet'] = $leaflet['script'];
	}
	if ( ! isset( $libraries[ $handle ] ) ) {
		return $tag;
	}

	return str_replace(
		' src=',
		sprintf( ' integrity="%s" crossorigin="anonymous" src=', esc_attr( $libraries[ $handle ]['integrity'] ) ),
		$tag
	);
}
add_filter( 'script_loader_tag', 'roova_script_integrity', 10, 2 );

/**
 * The same for Leaflet's stylesheet, the one pinned style.
 *
 * @param string $tag    Link tag.
 * @param string $handle Style handle.
 * @return string
 */
function roova_style_integrity( $tag, $handle ) {
	if ( 'roova-leaflet' !== $handle || ! function_exists( 'roova_leaflet_assets' ) ) {
		return $tag;
	}

	$leaflet = roova_leaflet_assets();

	return str_replace(
		' href=',
		sprintf( ' integrity="%s" crossorigin="anonymous" href=', esc_attr( $leaflet['style']['integrity'] ) ),
		$tag
	);
}
add_filter( 'style_loader_tag', 'roova_style_integrity', 10, 2 );

/**
 * Data handed to the front-end script.
 *
 * @return array
 */
function roova_script_data() {
	$criteria = function_exists( 'roova_get_criteria' ) ? roova_get_criteria() : array();

	$months = array();
	$days   = array();
	global $wp_locale;
	if ( $wp_locale ) {
		for ( $i = 1; $i <= 12; $i++ ) {
			$months[] = $wp_locale->get_month( $i );
		}
		for ( $i = 0; $i <= 6; $i++ ) {
			$days[] = $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $i ) );
		}
	}

	return array(
		'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'roova_ajax' ),
		'searchUrl'  => function_exists( 'roova_search_url' ) ? roova_search_url() : home_url( '/' ),
		'criteria'   => $criteria,
		'today'      => function_exists( 'roova_today' ) ? roova_today() : gmdate( 'Y-m-d' ),
		'startOfWeek' => (int) get_option( 'start_of_week', 1 ),
		'months'     => $months,
		'days'       => $days,
		'mapsKey'    => function_exists( 'roova_option' ) ? roova_option( 'maps_api_key', '' ) : '',

		/**
		 * Filter the world geometry the coverage map is drawn from.
		 *
		 * Natural Earth 110m country outlines, public domain.
		 *
		 * @param string $url TopoJSON URL.
		 */
		'atlasUrl'   => apply_filters( 'roova_atlas_url', 'https://cdn.jsdelivr.net/npm/world-atlas@2.0.2/countries-110m.json' ),

		/**
		 * Filter the two map framings, as [[west, north], [east, south]].
		 *
		 * @param array $views country => bbox, region => bbox.
		 */
		'atlasViews' => apply_filters( 'roova_atlas_views', array(
			'country' => array( array( 99.3, 7.6 ), array( 119.6, 0.6 ) ),
			'region'  => array( array( 101.35, 3.45 ), array( 102.45, 2.05 ) ),
		) ),

		/**
		 * Filter the country the map fills in navy.
		 *
		 * @param string $name Country name as Natural Earth spells it.
		 */
		'atlasHome'  => apply_filters( 'roova_atlas_home_country', 'Malaysia' ),

		'i18n'       => array(
			'room'        => __( 'room', 'roova' ),
			'rooms'       => __( 'rooms', 'roova' ),
			'guest'       => __( 'guest', 'roova' ),
			'guests'      => __( 'guests', 'roova' ),
			'night'       => __( 'night', 'roova' ),
			'nights'      => __( 'nights', 'roova' ),
			'selectDates' => __( 'Select dates', 'roova' ),
			'noResults'   => __( 'Nothing matched that search.', 'roova' ),
			'loading'     => __( 'Loading…', 'roova' ),
			'soldOut'     => __( 'Sold out', 'roova' ),
			'close'       => __( 'Close', 'roova' ),
		),
	);
}

/**
 * Preconnect to the Google Fonts hosts.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Relation.
 * @return array
 */
function roova_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && wp_style_is( 'roova-fonts', 'enqueued' ) ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'roova_resource_hints', 10, 2 );

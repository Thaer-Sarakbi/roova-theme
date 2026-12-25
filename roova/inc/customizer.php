<?php
/**
 * Theme options, exposed through the Customizer.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the theme's Customizer panels.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function roova_customize_register( $wp_customize ) {
	$wp_customize->add_panel( 'roova_panel', array(
		'title'    => __( 'Roova hotel theme', 'roova' ),
		'priority' => 30,
	) );

	/* ---------------------------------------------------------------- Brand */
	$wp_customize->add_section( 'roova_brand', array(
		'title' => __( 'Brand colours', 'roova' ),
		'panel' => 'roova_panel',
	) );

	$colors = array(
		'color_deep'  => array( __( 'Navy (headings, buttons)', 'roova' ), '#0d3a52' ),
		'color_ocean' => array( __( 'Ocean (secondary accents)', 'roova' ), '#1d6f96' ),
		'color_gold'  => array( __( 'Gold (eyebrows, hover, stars)', 'roova' ), '#b4823c' ),
		'color_sand'  => array( __( 'Sand (footer, tinted sections)', 'roova' ), '#f6f1e8' ),
		'color_cream' => array( __( 'Cream (page background)', 'roova' ), '#fbf8f3' ),
		'color_ink'   => array( __( 'Ink (body text)', 'roova' ), '#16302f' ),
	);

	foreach ( $colors as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'roova_' . $key, array(
			'label'   => $data[0],
			'section' => 'roova_brand',
		) ) );
	}

	/* ------------------------------------------------------------------ Hero */
	$wp_customize->add_section( 'roova_hero', array(
		'title' => __( 'Homepage hero', 'roova' ),
		'panel' => 'roova_panel',
	) );

	$hero_fields = array(
		'hero_eyebrow'  => array( __( 'Eyebrow', 'roova' ), __( 'Selangor · KL · Lumut · Port Dickson · Cameron Highlands', 'roova' ), 'text' ),
		'hero_title'    => array( __( 'Headline', 'roova' ), __( 'Budget hotels & hotel murah in Selangor and KL', 'roova' ), 'text' ),
		'hero_subtitle' => array( __( 'Sub-heading', 'roova' ), __( 'Book ARK, New Wave and De Glory hotels direct at the best price — near airports, Batu Caves, the coast and the highlands.', 'roova' ), 'textarea' ),
	);

	foreach ( $hero_fields as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'textarea' === $data[2] ? 'sanitize_textarea_field' : 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'   => $data[0],
			'section' => 'roova_hero',
			'type'    => $data[2],
		) );
	}

	$wp_customize->add_setting( 'roova_hero_image', array(
		'default'           => '',
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_hero_image', array(
		'label'       => __( 'Hero background image', 'roova' ),
		'description' => __( 'A wide photo — a lobby, a room or a skyline. Shown behind the headline and search bar.', 'roova' ),
		'section'     => 'roova_hero',
		'mime_type'   => 'image',
	) ) );

	$wp_customize->add_setting( 'roova_popular_searches', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'roova_popular_searches', array(
		'label'       => __( 'Popular searches', 'roova' ),
		'description' => __( 'One per line, shown as pills under the search bar. Use "Label | destination-slug" to point a pill at a destination.', 'roova' ),
		'section'     => 'roova_hero',
		'type'        => 'textarea',
	) );

	/* ---------------------------------------------------------- Guarantees */
	$wp_customize->add_section( 'roova_guarantees', array(
		'title'       => __( 'Booking promises', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The four promises under the hero. Clear a title to drop that promise. Only claim what the hotels actually honour.', 'roova' ),
	) );

	foreach ( roova_guarantee_defaults() as $slot => $item ) {
		$wp_customize->add_setting( 'roova_guarantee_' . $slot . '_title', array(
			'default'           => $item['title'],
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_guarantee_' . $slot . '_title', array(
			/* translators: %d: promise number */
			'label'   => sprintf( __( 'Promise %d title', 'roova' ), $slot ),
			'section' => 'roova_guarantees',
			'type'    => 'text',
		) );

		$wp_customize->add_setting( 'roova_guarantee_' . $slot . '_body', array(
			'default'           => $item['body'],
			'sanitize_callback' => 'sanitize_textarea_field',
		) );
		$wp_customize->add_control( 'roova_guarantee_' . $slot . '_body', array(
			/* translators: %d: promise number */
			'label'   => sprintf( __( 'Promise %d text', 'roova' ), $slot ),
			'section' => 'roova_guarantees',
			'type'    => 'textarea',
		) );
	}

	/* -------------------------------------------------------------- Sections */
	$wp_customize->add_section( 'roova_sections', array(
		'title' => __( 'Homepage sections', 'roova' ),
		'panel' => 'roova_panel',
	) );

	$section_fields = array(
		'hotels_eyebrow'       => array( __( 'Hotels eyebrow', 'roova' ), __( 'The collection', 'roova' ) ),
		'hotels_title'         => array( __( 'Hotels heading', 'roova' ), __( 'Our hotels', 'roova' ) ),
		'destinations_eyebrow' => array( __( 'Destinations eyebrow', 'roova' ), __( 'Where we are', 'roova' ) ),
		'destinations_title'   => array( __( 'Destinations heading', 'roova' ), __( 'Explore our destinations', 'roova' ) ),
		'band_eyebrow'         => array( __( 'Photo band eyebrow', 'roova' ), __( 'Klang Valley & Malacca', 'roova' ) ),
		'band_statement'       => array( __( 'Photo band statement', 'roova' ), __( 'A short walk from wherever you\'re headed.', 'roova' ) ),
		'map_eyebrow'          => array( __( 'Map eyebrow', 'roova' ), __( 'Our map', 'roova' ) ),
		'map_title'            => array( __( 'Map heading', 'roova' ), __( 'Areas we cover', 'roova' ) ),
	);

	foreach ( $section_fields as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'   => $data[0],
			'section' => 'roova_sections',
			'type'    => 'text',
		) );
	}

	$band_images = array(
		'band_image' => __( 'Photo band image (above the hotels)', 'roova' ),
	);

	foreach ( $band_images as $key => $label ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => '',
			'sanitize_callback' => 'absint',
		) );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_' . $key, array(
			'label'     => $label,
			'section'   => 'roova_sections',
			'mime_type' => 'image',
		) ) );
	}

	$toggles = array(
		'show_hotels'       => __( 'Show the hotels section', 'roova' ),
		'show_destinations' => __( 'Show the destinations section', 'roova' ),
		'show_map'          => __( 'Show the coverage map', 'roova' ),
	);

	foreach ( $toggles as $key => $label ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => true,
			'sanitize_callback' => 'roova_sanitize_checkbox',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'   => $label,
			'section' => 'roova_sections',
			'type'    => 'checkbox',
		) );
	}

	/* ----------------------------------------------------------- Booking */
	$wp_customize->add_section( 'roova_booking', array(
		'title'       => __( 'Booking', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'A room is held while it sits in a guest\'s cart, and booked once their order is paid for. Placing an order does not take the dates on its own.', 'roova' ),
	) );

	$wp_customize->add_setting( 'roova_hold_minutes', array(
		'default'           => 30,
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( 'roova_hold_minutes', array(
		'label'       => __( 'Cart hold (minutes)', 'roova' ),
		'description' => __( 'Dates are held for this long after a room is added to the cart.', 'roova' ),
		'section'     => 'roova_booking',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 5, 'max' => 240 ),
	) );

	$wp_customize->add_setting( 'roova_pending_minutes', array(
		'default'           => 60,
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( 'roova_pending_minutes', array(
		'label'       => __( 'Unpaid order expiry (minutes)', 'roova' ),
		'description' => __( 'An unpaid order does not keep its rooms — the dates go back on sale the moment it is placed, and are only booked once the order is paid. This is how long the booking waits before it is marked cancelled on the Bookings screen.', 'roova' ),
		'section'     => 'roova_booking',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 0, 'max' => 1440 ),
	) );

	/* --------------------------------------------------------------- Maps */
	$wp_customize->add_section( 'roova_maps', array(
		'title'       => __( 'Google Maps', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'Paste a Google Maps JavaScript API key to show interactive maps on hotel pages. Without a key the theme shows a styled placeholder that links to Google Maps.', 'roova' ),
	) );

	$wp_customize->add_setting( 'roova_maps_api_key', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'roova_maps_api_key', array(
		'label'   => __( 'Google Maps API key', 'roova' ),
		'section' => 'roova_maps',
		'type'    => 'text',
	) );

	// The results page's "Filter by map" is Leaflet, not Google, and its light
	// grey tiles are CARTO's, which now carry an "API key required" watermark
	// without a key. Empty falls back to OpenStreetMap's own tiles, greyed.
	$wp_customize->add_setting( 'roova_carto_key', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'roova_carto_key', array(
		'label'       => __( 'CARTO basemap key (search results map)', 'roova' ),
		'description' => __( 'Free from carto.com/basemaps/apikey (commercial use is free up to 1 million tiles a month). Without it the search results map uses OpenStreetMap tiles in grey.', 'roova' ),
		'section'     => 'roova_maps',
		'type'        => 'text',
	) );

	/* ------------------------------------------------------------- Header */
	$wp_customize->add_section( 'roova_header', array(
		'title'       => __( 'Header', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The links beside the account control — a "Sign in" button for a visitor, a profile icon for a member. Menus themselves live under Appearance > Menus.', 'roova' ),
	) );

	$wp_customize->add_setting( 'roova_support_url', array(
		'default'           => '',
		'sanitize_callback' => 'esc_url_raw',
	) );
	$wp_customize->add_control( 'roova_support_url', array(
		'label'       => __( 'Support link', 'roova' ),
		'description' => __( 'Leave empty to hide it.', 'roova' ),
		'section'     => 'roova_header',
		'type'        => 'url',
	) );

	$wp_customize->add_setting( 'roova_support_label', array(
		'default'           => __( 'Support', 'roova' ),
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'roova_support_label', array(
		'label'   => __( 'Support link text', 'roova' ),
		'section' => 'roova_header',
		'type'    => 'text',
	) );

	/* ---------------------------------------------------- Search results */
	$wp_customize->add_section( 'roova_search', array(
		'title'       => __( 'Search results', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The "Find a room" page. It prints its own header — a navy band with the wordmark, the account button and the search bar.', 'roova' ),
	) );

	$wp_customize->add_setting( 'roova_search_tagline', array(
		'default'           => __( 'Global hotel booking', 'roova' ),
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'roova_search_tagline', array(
		'label'       => __( 'Line beside the wordmark', 'roova' ),
		'description' => __( 'Leave empty to show the wordmark on its own.', 'roova' ),
		'section'     => 'roova_search',
		'type'        => 'text',
	) );

	/* ----------------------------------------------------------- Checkout */
	$wp_customize->add_section( 'roova_checkout', array(
		'title'       => __( 'Checkout', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The banner and the small print on the checkout page. Only promise what the hotels actually honour — the line under the Book now button is the last thing a guest reads before paying.', 'roova' ),
	) );

	$checkout_fields = array(
		'checkout_eyebrow'      => array( __( 'Banner eyebrow', 'roova' ), __( 'Secure checkout', 'roova' ) ),
		'checkout_secure_label' => array( __( 'Header reassurance', 'roova' ), __( 'Secure booking', 'roova' ) ),
		'checkout_reassurance'  => array( __( 'Under the Book now button', 'roova' ), __( 'Free cancellation until 24 hours before check-in.', 'roova' ) ),
	);

	foreach ( $checkout_fields as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'   => $data[0],
			'section' => 'roova_checkout',
			'type'    => 'text',
		) );
	}

	$wp_customize->add_setting( 'roova_checkout_banner_image', array(
		'default'           => '',
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_checkout_banner_image', array(
		'label'       => __( 'Banner photo', 'roova' ),
		'description' => __( 'A wide reception or check-in photo. The theme ships one, so this can stay empty.', 'roova' ),
		'section'     => 'roova_checkout',
		'mime_type'   => 'image',
	) ) );

	$wp_customize->add_setting( 'roova_terms_url', array(
		'default'           => '',
		'sanitize_callback' => 'esc_url_raw',
	) );
	$wp_customize->add_control( 'roova_terms_url', array(
		'label'       => __( 'Booking terms link', 'roova' ),
		'description' => __( 'Only used when no terms page is set in WooCommerce > Settings > Advanced.', 'roova' ),
		'section'     => 'roova_checkout',
		'type'        => 'url',
	) );

	/* --------------------------------------------- Sign in and sign up */
	$wp_customize->add_section( 'roova_auth', array(
		'title'       => __( 'Sign in and sign up', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The photo panel beside the two account forms. The figures are yours to stand behind — clear either one and its column disappears rather than showing a number nobody can back up.', 'roova' ),
	) );

	// These defaults are repeated at the call sites in inc/auth.php and the two
	// page templates: get_theme_mod() falls back to what the caller passes, not
	// to the default registered here, so the pair has to match.
	$auth_fields = array(
		'auth_signin_headline' => array( __( 'Sign in headline', 'roova' ), __( 'Your next stay is two taps away. Member rates apply the moment you sign in.', 'roova' ) ),
		'auth_signup_headline' => array( __( 'Sign up headline', 'roova' ), __( 'Book a room in Malaysia in under a minute, and keep every stay in one place.', 'roova' ) ),
		'auth_stat_1_figure'   => array( __( 'First figure', 'roova' ), __( '1,240+', 'roova' ) ),
		'auth_stat_1_label'    => array( __( 'First figure label', 'roova' ), __( 'Stays across Malaysia', 'roova' ) ),
		'auth_stat_2_figure'   => array( __( 'Second figure', 'roova' ), __( 'Zero', 'roova' ) ),
		'auth_stat_2_label'    => array( __( 'Second figure label', 'roova' ), __( 'Booking fees, always', 'roova' ) ),
	);

	foreach ( $auth_fields as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'   => $data[0],
			'section' => 'roova_auth',
			'type'    => 'text',
		) );
	}

	/*
	 * The theme's own switch, not WooCommerce's "Allow customers to create an
	 * account" — that one governs the form on WooCommerce's account page, and
	 * has no bearing on the sign-up page, which calls wc_create_new_customer()
	 * directly. Default on: the theme ships the page, so shipping it closed
	 * would make no sense.
	 */
	$wp_customize->add_setting( 'roova_registration_open', array(
		'default'           => true,
		'sanitize_callback' => 'roova_sanitize_checkbox',
	) );
	$wp_customize->add_control( 'roova_registration_open', array(
		'label'       => __( 'Let guests create accounts', 'roova' ),
		'description' => __( 'Off replaces the sign-up form with a short note, and leaves sign-in working for members who already have an account.', 'roova' ),
		'section'     => 'roova_auth',
		'type'        => 'checkbox',
	) );

	/*
	 * Its own setting rather than the site logo: the header's logo is picked to
	 * sit on the hero photograph and is usually the light, reversed-out version
	 * of a mark, which would vanish against the white form column here.
	 */
	$wp_customize->add_setting( 'roova_auth_logo', array(
		'default'           => '',
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_auth_logo', array(
		'label'       => __( 'Logo on these pages', 'roova' ),
		'description' => __( 'The full-colour version of your logo — these pages are white, so the light one used over the hero would disappear. The theme ships one, so this can stay empty.', 'roova' ),
		'section'     => 'roova_auth',
		'mime_type'   => 'image',
	) ) );

	// A photo each: the two pages are seen one after the other, and the same
	// picture twice reads as a page that failed to change.
	$auth_images = array(
		'roova_auth_signin_image' => array(
			__( 'Sign in photo', 'roova' ),
			__( 'Tall crops read best — the panel is a full-height column on a desktop, and at least 700 × 900 keeps it sharp. The theme ships one, so this can stay empty.', 'roova' ),
		),
		'roova_auth_signup_image' => array(
			__( 'Sign up photo', 'roova' ),
			__( 'The same again for the sign-up page. Choose a different picture from the sign-in one.', 'roova' ),
		),
	);

	foreach ( $auth_images as $key => $data ) {
		$wp_customize->add_setting( $key, array(
			'default'           => '',
			'sanitize_callback' => 'absint',
		) );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $key, array(
			'label'       => $data[0],
			'description' => $data[1],
			'section'     => 'roova_auth',
			'mime_type'   => 'image',
		) ) );
	}

	/* ------------------------------------------------------- Contact page */

	/*
	 * The Contact us page. The phone, email and address here are the same three
	 * settings the footer prints — one place to fill them in, so the footer and
	 * the contact page can never disagree about how to reach the company.
	 */
	$wp_customize->add_section( 'roova_contact', array(
		'title'       => __( 'Contact page', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The "Contact us" page, and the contact details the footer shows. Clear a channel to drop its card — an empty one is worse than none. The phone, WhatsApp and email are shared with the Guest support column of the footer.', 'roova' ),
	) );

	// The defaults are repeated at the call sites in inc/contact.php:
	// get_theme_mod() falls back to what the caller passes, not to the default
	// registered here, so each pair has to match.
	$contact_text = array(
		'contact_title'         => array( __( 'Headline', 'roova' ), __( 'Talk to a real person about your stay', 'roova' ), '' ),
		'contact_phone'         => array( __( 'Phone number', 'roova' ), '', __( 'Written however you want it read — spaces and brackets are stripped out of the dial link.', 'roova' ) ),
		'contact_phone_note'    => array( __( 'Under the phone number', 'roova' ), __( 'Have your booking reference to hand.', 'roova' ), '' ),
		'contact_whatsapp'      => array( __( 'WhatsApp number', 'roova' ), '', __( 'In full, with the country code — it becomes a wa.me link.', 'roova' ) ),
		'contact_whatsapp_note' => array( __( 'Under the WhatsApp number', 'roova' ), __( 'Best for a change to a stay that starts soon.', 'roova' ), '' ),
		'contact_email'         => array( __( 'Email address', 'roova' ), '', '' ),
		'contact_email_note'    => array( __( 'Under the email address', 'roova' ), __( 'Invoices, refunds and anything that needs a paper trail.', 'roova' ), '' ),
	);

	foreach ( $contact_text as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'       => $data[0],
			'description' => $data[2],
			'section'     => 'roova_contact',
			'type'        => 'text',
		) );
	}

	$contact_areas = array(
		'contact_intro'   => array(
			__( 'Opening paragraph', 'roova' ),
			__( 'Our reservations desk handles booking changes, invoices, cashback and anything a hotel has not sorted out for you.', 'roova' ),
			'',
		),
		'contact_address' => array(
			__( 'Office address', 'roova' ),
			'',
			__( 'One line per line, as you would write it on an envelope. It is the office panel and the map pin.', 'roova' ),
		),
		'contact_hours'   => array(
			__( 'Opening hours', 'roova' ),
			'',
			__( 'One row per line, "Days | Times" — for example "Monday — Saturday | 9:00 am — 6:00 pm". The first row is also the line beside the phone number at the top of the page. Left empty, the page shows no hours.', 'roova' ),
		),
	);

	foreach ( $contact_areas as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'sanitize_textarea_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'       => $data[0],
			'description' => $data[2],
			'section'     => 'roova_contact',
			'type'        => 'textarea',
		) );
	}

	$wp_customize->add_setting( 'roova_contact_image', array(
		'default'           => '',
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_contact_image', array(
		'label'       => __( 'Photo beside the headline', 'roova' ),
		'description' => __( 'Your office, your reception, your team. No photo ships for this page — leave it empty and the headline runs the full width rather than sitting beside somebody else\'s building.', 'roova' ),
		'section'     => 'roova_contact',
		'mime_type'   => 'image',
	) ) );

	/*
	 * Find the office on a map rather than typing coordinates. The control
	 * fills in the address, the pin and the zoom below it; what it stores
	 * itself is Google's ID for the place, which is what opens the office's
	 * own listing when a visitor taps the map — see roova_contact_place_url().
	 */
	roova_require( 'inc/customize-map-control.php' );

	$wp_customize->add_setting( 'roova_contact_place_id', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	) );

	if ( class_exists( 'Roova_Customize_Map_Control' ) ) {
		$wp_customize->add_control( new Roova_Customize_Map_Control( $wp_customize, 'roova_contact_place_id', array(
			'label'       => __( 'Find your office', 'roova' ),
			'description' => __( 'Search for the office and the fields below fill themselves in.', 'roova' ),
			'section'     => 'roova_contact',
		) ) );
	}

	/*
	 * The map is a Google Maps embed, not the Maps JavaScript API the hotel
	 * pages use: that one needs a billable key, and an address is enough here.
	 * Coordinates are optional and only worth filling in when the address
	 * lands Google on the wrong side of the street.
	 */
	$contact_pin = array(
		'contact_lat' => array( __( 'Latitude (optional)', 'roova' ), __( 'Only needed when the address alone puts the pin in the wrong place.', 'roova' ) ),
		'contact_lng' => array( __( 'Longitude (optional)', 'roova' ), '' ),
	);

	foreach ( $contact_pin as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'       => $data[0],
			'description' => $data[1],
			'section'     => 'roova_contact',
			'type'        => 'text',
		) );
	}

	/*
	 * Sanitized with roova_maps_link() rather than esc_url_raw: this one is
	 * printed behind the map, so anything that is not a Google Maps URL is
	 * dropped and the map falls back to searching for the office by name.
	 */
	$wp_customize->add_setting( 'roova_contact_map_link', array(
		'default'           => '',
		'sanitize_callback' => function_exists( 'roova_maps_link' ) ? 'roova_maps_link' : 'esc_url_raw',
	) );
	$wp_customize->add_control( 'roova_contact_map_link', array(
		'label'       => __( 'Google Maps link', 'roova' ),
		'description' => __( 'Optional. Open your office in Google Maps, press Share and paste the link here — tapping the map then opens exactly that place. Leave it empty and the map opens a search for your address.', 'roova' ),
		'section'     => 'roova_contact',
		'type'        => 'url',
	) );

	$wp_customize->add_setting( 'roova_contact_map_zoom', array(
		'default'           => 16,
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( 'roova_contact_map_zoom', array(
		'label'       => __( 'Map zoom', 'roova' ),
		'description' => __( 'Higher is closer. 16 shows the street, 13 the district.', 'roova' ),
		'section'     => 'roova_contact',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 1, 'max' => 21 ),
	) );

	/* --------------------------------------------------------- About page */

	/*
	 * The About us page. Every word on it is here; the defaults come from
	 * roova_about_defaults(), which the page reads too, so the two cannot drift.
	 */
	$wp_customize->add_section( 'roova_about', array(
		'title'       => __( 'About page', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The "About us" page. Clear a field to leave that line off the page.', 'roova' ),
	) );

	$about_defaults = function_exists( 'roova_about_defaults' ) ? roova_about_defaults() : array();
	$about_icons    = function_exists( 'roova_icon_library' ) ? implode( ', ', array_keys( roova_icon_library() ) ) : '';

	$about_fields = array(
		'about_title'          => array( __( 'Headline', 'roova' ), false, '' ),
		'about_intro'          => array( __( 'Introduction', 'roova' ), true, '' ),
		'about_brand_name'     => array( __( 'Brand name (beside the logo)', 'roova' ), false, '' ),
		'about_group_name'     => array( __( 'Group name (under "Powered by")', 'roova' ), false, '' ),
		'about_group_suffix'   => array( __( 'Under the group name', 'roova' ), false, '' ),
		'about_who_title'      => array( __( '"Who we are" heading', 'roova' ), false, '' ),
		'about_who_text'       => array( __( '"Who we are" text', 'roova' ), true, __( 'A blank line starts a new paragraph.', 'roova' ) ),
		'about_group_title'    => array( __( 'Group card heading', 'roova' ), false, '' ),
		'about_group_text'     => array( __( 'Group card text', 'roova' ), true, '' ),
		'about_why_title'      => array( __( '"Why book direct" heading', 'roova' ), false, '' ),
		'about_why'            => array( __( 'Reasons to book direct', 'roova' ), true, __( 'One per line, as "Title | text". They are numbered for you.', 'roova' ) ),
		'about_promise'        => array( __( 'Our promise', 'roova' ), true, '' ),
		'about_vision'         => array( __( 'Our vision (the large statement)', 'roova' ), true, '' ),
		'about_vision_text'    => array( __( 'Under the vision', 'roova' ), true, '' ),
		'about_services_title' => array( __( 'Services heading', 'roova' ), false, '' ),
		/* translators: %s: comma-separated list of icon names. */
		'about_services'       => array( __( 'Services', 'roova' ), true, sprintf( __( 'One per line, as "icon | Title | text". The icon is optional; an unknown one shows a tick. Icons: %s', 'roova' ), $about_icons ) ),
		'about_cta_title'      => array( __( 'Closing panel heading', 'roova' ), false, '' ),
		'about_cta_text'       => array( __( 'Closing panel text', 'roova' ), true, '' ),
	);

	foreach ( $about_fields as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => isset( $about_defaults[ $key ] ) ? $about_defaults[ $key ] : '',
			'sanitize_callback' => $data[1] ? 'sanitize_textarea_field' : 'sanitize_text_field',
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'       => $data[0],
			'description' => $data[2],
			'section'     => 'roova_about',
			'type'        => $data[1] ? 'textarea' : 'text',
		) );
	}

	$wp_customize->add_setting( 'roova_about_logo', array(
		'default'           => '',
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_about_logo', array(
		'label'       => __( 'Logo beside the brand name', 'roova' ),
		'description' => __( 'Leave empty to use the Roova mark that ships with the theme.', 'roova' ),
		'section'     => 'roova_about',
		'mime_type'   => 'image',
	) ) );

	/*
	 * The Join us page. The defaults come from roova_careers_defaults(), which
	 * the page reads too. The jobs themselves are under Careers in the
	 * dashboard, not here.
	 */
	$wp_customize->add_section( 'roova_careers', array(
		'title'       => __( 'Join us page', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The careers page. Add and edit the jobs under Careers in the dashboard; applications arrive there too.', 'roova' ),
	) );

	$careers_defaults = function_exists( 'roova_careers_defaults' ) ? roova_careers_defaults() : array();

	$careers_fields = array(
		'careers_title'       => array( __( 'Headline', 'roova' ), 'text', '' ),
		'careers_intro'       => array( __( 'Introduction', 'roova' ), 'textarea', '' ),
		'careers_perks_title' => array( __( 'Benefits heading', 'roova' ), 'text', '' ),
		/* translators: %s: comma-separated list of icon names. */
		'careers_perks'       => array( __( 'Benefits', 'roova' ), 'textarea', sprintf( __( 'One per line, as "icon | Title | text". Icons: %s', 'roova' ), $about_icons ) ),
		'careers_roles_title' => array( __( 'Open roles heading', 'roova' ), 'text', '' ),
		'careers_steps_title' => array( __( 'Hiring steps heading', 'roova' ), 'text', '' ),
		'careers_steps'       => array( __( 'Hiring steps', 'roova' ), 'textarea', __( 'One per line, as "Title | text". They are numbered for you.', 'roova' ) ),
		'careers_reply_days'  => array( __( 'Reply within (working days)', 'roova' ), 'number', __( 'Shown above the form, after sending it, and in the email the applicant gets.', 'roova' ) ),
		'careers_consent'     => array( __( 'Consent checkbox text', 'roova' ), 'textarea', __( 'Applications are deleted automatically after 12 months, to match the stock wording.', 'roova' ) ),
		'careers_email'       => array( __( 'Send applications to', 'roova' ), 'email', __( 'Each application is emailed here with the CV attached. Empty: the site\'s admin email.', 'roova' ) ),
	);

	foreach ( $careers_fields as $key => $data ) {
		$sanitize = 'sanitize_text_field';
		if ( 'textarea' === $data[1] ) {
			$sanitize = 'sanitize_textarea_field';
		} elseif ( 'number' === $data[1] ) {
			$sanitize = 'absint';
		} elseif ( 'email' === $data[1] ) {
			$sanitize = 'sanitize_email';
		}
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => isset( $careers_defaults[ $key ] ) ? $careers_defaults[ $key ] : '',
			'sanitize_callback' => $sanitize,
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'       => $data[0],
			'description' => $data[2],
			'section'     => 'roova_careers',
			'type'        => $data[1],
		) );
	}

	$wp_customize->add_setting( 'roova_careers_image', array(
		'default'           => '',
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_careers_image', array(
		'label'       => __( 'Team photo', 'roova' ),
		'description' => __( 'Beside the headline, and the picture a shared job link previews with. Empty: the reception photo that ships with the theme.', 'roova' ),
		'section'     => 'roova_careers',
		'mime_type'   => 'image',
	) ) );

	/* ------------------------------------------------------ Social links */
	$wp_customize->add_section( 'roova_social', array(
		'title'       => __( 'Social links', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'Full links to your own accounts. An empty one is left off the page rather than pointing at a profile that is not yours.', 'roova' ),
	) );

	// The list lives with the icons that draw it, in inc/contact.php.
	$networks = function_exists( 'roova_social_networks' ) ? roova_social_networks() : array();

	foreach ( $networks as $key => $label ) {
		$wp_customize->add_setting( 'roova_social_' . $key, array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		) );
		$wp_customize->add_control( 'roova_social_' . $key, array(
			'label'   => $label,
			'section' => 'roova_social',
			'type'    => 'url',
		) );
	}

	/* ------------------------------------------------------------- Footer */
	$wp_customize->add_section( 'roova_footer', array(
		'title'       => __( 'Footer', 'roova' ),
		'panel'       => 'roova_panel',
		'description' => __( 'The phone, WhatsApp and email under Guest support are set under Contact page, and the round icons under Social links. Column links live under Appearance > Menus: a column with no menu assigned shows the theme\'s own pages. Clear a field to hide its line; a legal link with no URL is hidden.', 'roova' ),
	) );

	$wp_customize->add_setting( 'roova_footer_logo', array(
		'default'           => 0,
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_footer_logo', array(
		'label'       => __( 'Logo (in the cream tile)', 'roova' ),
		'description' => __( 'A square mark works best. Empty uses the bundled R mark.', 'roova' ),
		'section'     => 'roova_footer',
		'mime_type'   => 'image',
	) ) );

	$footer_fields = function_exists( 'roova_footer_defaults' ) ? roova_footer_defaults() : array();

	foreach ( $footer_fields as $key => $data ) {
		$wp_customize->add_setting( 'roova_' . $key, array(
			'default'           => $data[1],
			'sanitize_callback' => 'url' === $data[2] ? 'esc_url_raw' : ( 'textarea' === $data[2] ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
		) );
		$wp_customize->add_control( 'roova_' . $key, array(
			'label'   => $data[0],
			'section' => 'roova_footer',
			'type'    => $data[2],
		) );
	}

	/* ---------------------------------------------------------- Flash sale */
	// The list lives in inc/flash-sale.php, which loads only with WooCommerce.
	if ( function_exists( 'roova_flash_defaults' ) ) {
		$wp_customize->add_section( 'roova_flash', array(
			'title'       => __( 'Flash sale', 'roova' ),
			'panel'       => 'roova_panel',
			'description' => __( 'The band under the homepage search box. Every hour it shows four double rooms (any room with "Double" in its name) from four hotels, for one night tonight at a fixed price. Clear a field to hide its line.', 'roova' ),
		) );

		$wp_customize->add_setting( 'roova_flash_show', array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		) );
		$wp_customize->add_control( 'roova_flash_show', array(
			'label'   => __( 'Show the flash sale', 'roova' ),
			'section' => 'roova_flash',
			'type'    => 'checkbox',
		) );

		foreach ( roova_flash_defaults() as $key => $data ) {
			$wp_customize->add_setting( 'roova_' . $key, array(
				'default'           => $data[1],
				'sanitize_callback' => 'sanitize_text_field',
			) );
			$wp_customize->add_control( 'roova_' . $key, array(
				'label'   => $data[0],
				'section' => 'roova_flash',
				'type'    => $data[2],
			) );
		}
	}

	/* ------------------------------------------------------ Featured resort */
	// The list lives in inc/avani.php, which loads only with WooCommerce.
	if ( function_exists( 'roova_avani_defaults' ) ) {
		$wp_customize->add_section( 'roova_avani', array(
			'title'       => __( 'Featured resort', 'roova' ),
			'panel'       => 'roova_panel',
			'description' => __( 'The resort section under "Our hotels" on the homepage, and the small card in the bottom-left corner of every page. The card opens on every page load, except on the resort\'s own page, checkout, My account and the sign-in pages. Clear a field to hide its line.', 'roova' ),
		) );

		$roova_hotel_choices = array( 0 => __( '— Any hotel with "AVANI" in its name —', 'roova' ) );
		if ( function_exists( 'roova_get_hotel_ids' ) ) {
			foreach ( roova_get_hotel_ids() as $roova_hotel_id ) {
				$roova_hotel_choices[ $roova_hotel_id ] = get_the_title( $roova_hotel_id );
			}
		}

		$wp_customize->add_setting( 'roova_avani_hotel', array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		) );
		$wp_customize->add_control( 'roova_avani_hotel', array(
			'label'   => __( 'Hotel', 'roova' ),
			'section' => 'roova_avani',
			'type'    => 'select',
			'choices' => $roova_hotel_choices,
		) );

		$roova_switches = array(
			'avani_show'       => __( 'Show the homepage section', 'roova' ),
			'avani_popup_show' => __( 'Show the corner popup', 'roova' ),
		);
		foreach ( $roova_switches as $key => $label ) {
			$wp_customize->add_setting( 'roova_' . $key, array(
				'default'           => true,
				'sanitize_callback' => 'roova_sanitize_checkbox',
			) );
			$wp_customize->add_control( 'roova_' . $key, array(
				'label'   => $label,
				'section' => 'roova_avani',
				'type'    => 'checkbox',
			) );
		}

		$wp_customize->add_setting( 'roova_avani_image', array(
			'default'           => '',
			'sanitize_callback' => 'absint',
		) );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'roova_avani_image', array(
			'label'     => __( 'Photo', 'roova' ),
			'section'   => 'roova_avani',
			'mime_type' => 'image',
		) ) );

		foreach ( roova_avani_defaults() as $key => $data ) {
			$wp_customize->add_setting( 'roova_' . $key, array(
				'default'           => $data[1],
				'sanitize_callback' => 'textarea' === $data[2] ? 'sanitize_textarea_field' : 'sanitize_text_field',
			) );
			$wp_customize->add_control( 'roova_' . $key, array(
				'label'   => $data[0],
				'section' => 'roova_avani',
				'type'    => $data[2],
			) );
		}
	}
}
add_action( 'customize_register', 'roova_customize_register' );

/**
 * The "Find your office" control's script and styles.
 *
 * Only with a Google Maps key: without one the control prints a note saying
 * where the key goes and there is no map to drive.
 */
function roova_customize_map_assets() {
	$key = roova_option( 'maps_api_key', '' );

	if ( ! $key ) {
		return;
	}

	wp_enqueue_script( 'roova-customize-map', ROOVA_URI . 'assets/js/customize-map.js', array( 'customize-controls' ), ROOVA_VERSION, true );
	wp_localize_script(
		'roova-customize-map',
		'roovaCustomizeMap',
		array(
			'key'        => $key,
			'defaultLat' => (string) apply_filters( 'roova_admin_map_default_lat', '4.2105' ),
			'defaultLng' => (string) apply_filters( 'roova_admin_map_default_lng', '101.9758' ),
			'i18n'       => array(
				'searching' => __( 'Searching…', 'roova' ),
				'updated'   => __( 'Address, pin and zoom updated below.', 'roova' ),
				'notFound'  => __( 'Google Maps found nothing for that. Try the street address, or drag the pin instead.', 'roova' ),
				'noAddress' => __( 'No address at that point — the pin was still moved.', 'roova' ),
				'mapFailed' => __( 'The map could not load. Check the Google Maps API key and that Maps JavaScript and Geocoding are enabled for it.', 'roova' ),
			),
		)
	);

	$css = '.roova-cmap__search { display: flex; gap: 6px; margin-bottom: 8px; }'
		. '.roova-cmap__input { flex: 1; }'
		. '.roova-cmap__canvas { height: 240px; border: 1px solid #dcdcde; border-radius: 4px; background: #f0f0f1; }'
		. '.roova-cmap__status:empty { display: none; }'
		. '.roova-cmap .pac-container { z-index: 500000; }';

	wp_add_inline_style( 'customize-controls', $css );
}
add_action( 'customize_controls_enqueue_scripts', 'roova_customize_map_assets' );

/**
 * Checkbox sanitiser.
 *
 * @param mixed $checked Value.
 * @return bool
 */
function roova_sanitize_checkbox( $checked ) {
	return ( isset( $checked ) && true === (bool) $checked );
}

/**
 * Brand colours as CSS custom properties.
 *
 * @return string
 */
function roova_inline_brand_css() {
	$deep  = roova_option( 'color_deep', '#0d3a52' );
	$ocean = roova_option( 'color_ocean', '#1d6f96' );
	$gold  = roova_option( 'color_gold', '#b4823c' );
	$sand  = roova_option( 'color_sand', '#f6f1e8' );
	$cream = roova_option( 'color_cream', '#fbf8f3' );
	$ink   = roova_option( 'color_ink', '#16302f' );

	return sprintf(
		':root{--roova-deep:%1$s;--roova-ocean:%2$s;--roova-gold:%3$s;--roova-sand:%4$s;--roova-cream:%5$s;--roova-ink:%6$s;}',
		esc_attr( $deep ),
		esc_attr( $ocean ),
		esc_attr( $gold ),
		esc_attr( $sand ),
		esc_attr( $cream ),
		esc_attr( $ink )
	);
}

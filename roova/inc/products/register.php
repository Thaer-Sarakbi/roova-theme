<?php
/**
 * Registration and admin wiring for the Hotel and Room product types.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * The product types this theme adds: slug => label.
 *
 * @return array
 */
function roova_product_types() {
	return array(
		'hotel' => __( 'Hotel', 'roova' ),
		'room'  => __( 'Room (bookable)', 'roova' ),
	);
}

/**
 * Make sure the product_type terms exist.
 */
function roova_register_product_type_terms() {
	foreach ( array_keys( roova_product_types() ) as $type ) {
		if ( ! get_term_by( 'slug', $type, 'product_type' ) ) {
			wp_insert_term( $type, 'product_type' );
		}
	}
}
add_action( 'after_switch_theme', 'roova_register_product_type_terms' );
add_action( 'woocommerce_after_register_taxonomy', 'roova_register_product_type_terms' );

/**
 * Add the types to the product data dropdown.
 *
 * @param array $types Existing types.
 * @return array
 */
function roova_product_type_selector( $types ) {
	return array_merge( $types, roova_product_types() );
}
add_filter( 'product_type_selector', 'roova_product_type_selector' );

/**
 * Map product types to their classes.
 *
 * @param string $classname Class name.
 * @param string $type      Product type.
 * @return string
 */
function roova_product_class( $classname, $type ) {
	if ( 'hotel' === $type ) {
		return 'WC_Product_Hotel';
	}
	if ( 'room' === $type ) {
		return 'WC_Product_Room';
	}
	return $classname;
}
add_filter( 'woocommerce_product_class', 'roova_product_class', 10, 2 );

/**
 * Show the price fields for rooms and hide the irrelevant panels for hotels.
 *
 * @param array $tabs Product data tabs.
 * @return array
 */
function roova_product_data_tabs( $tabs ) {
	if ( isset( $tabs['inventory'] ) ) {
		$tabs['inventory']['class'][] = 'hide_if_hotel';
		$tabs['inventory']['class'][] = 'hide_if_room';
	}
	if ( isset( $tabs['shipping'] ) ) {
		$tabs['shipping']['class'][] = 'hide_if_hotel';
		$tabs['shipping']['class'][] = 'hide_if_room';
	}
	if ( isset( $tabs['linked_product'] ) ) {
		$tabs['linked_product']['class'][] = 'hide_if_hotel';
	}
	if ( isset( $tabs['attribute'] ) ) {
		$tabs['attribute']['class'][] = 'show_if_hotel';
		$tabs['attribute']['class'][] = 'show_if_room';
	}
	if ( isset( $tabs['general'] ) ) {
		$tabs['general']['class'][] = 'show_if_room';
		$tabs['general']['class'][] = 'hide_if_hotel';
	}
	return $tabs;
}
add_filter( 'woocommerce_product_data_tabs', 'roova_product_data_tabs' );

/**
 * Rooms are booked from their hotel page, so keep them out of the shop
 * catalogue and site search results by default.
 *
 * @param WP_Query $query Query.
 */
function roova_hide_rooms_from_catalog( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( ! apply_filters( 'roova_hide_rooms_from_catalog', true ) ) {
		return;
	}

	/*
	 * Conditional tags are not reliable this early, so ask the query object
	 * itself: the shop archive, a product taxonomy archive, or a site search.
	 */
	$is_catalog = $query->is_post_type_archive( 'product' )
		|| $query->is_tax( get_object_taxonomies( 'product' ) );

	if ( ! $is_catalog && ! $query->is_search() ) {
		return;
	}

	$tax_query   = (array) $query->get( 'tax_query' );
	$tax_query[] = array(
		'taxonomy' => 'product_type',
		'field'    => 'slug',
		'terms'    => array( 'room' ),
		'operator' => 'NOT IN',
	);
	$query->set( 'tax_query', $tax_query );
}
add_action( 'pre_get_posts', 'roova_hide_rooms_from_catalog' );

/**
 * Admin scripts and styles for the product editor.
 *
 * @param string $hook Current admin page.
 */
function roova_admin_product_assets( $hook ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( $screen && 'product' === $screen->id ) {
		wp_enqueue_script( 'roova-admin-product', ROOVA_URI . 'assets/js/admin-product.js', array( 'jquery', 'wc-enhanced-select' ), ROOVA_VERSION, true );
		wp_enqueue_style( 'roova-admin', ROOVA_URI . 'assets/css/admin.css', array(), ROOVA_VERSION );
	}

	/*
	 * The map picker: the address in Hotel Details, and the pin on a Landmark
	 * term. One script, because it is one picker — it reads the field ids off
	 * the element. Only with a Maps key: without one there is no map to draw,
	 * and the panel says so instead.
	 */
	$map_screens = array( 'product', 'edit-' . roova_landmark_taxonomy() );
	$maps_key    = function_exists( 'roova_option' ) ? roova_option( 'maps_api_key', '' ) : '';

	if ( $screen && $maps_key && in_array( $screen->id, $map_screens, true ) ) {
		wp_enqueue_script( 'roova-admin-map', ROOVA_URI . 'assets/js/admin-map.js', array(), ROOVA_VERSION, true );
		wp_localize_script(
			'roova-admin-map',
			'roovaAdminMap',
			array(
				'key' => $maps_key,
				// Where the map opens for a hotel with no coordinates yet:
				// the store's own country, not the middle of the ocean.
				'defaultLat' => (string) apply_filters( 'roova_admin_map_default_lat', '4.2105' ),
				'defaultLng' => (string) apply_filters( 'roova_admin_map_default_lng', '101.9758' ),
				'i18n'       => array(
					'searching'  => __( 'Searching…', 'roova' ),
					'updated'    => __( 'Address and coordinates updated below.', 'roova' ),
					'notFound'   => __( 'Google Maps found nothing for that. Try the street address, or drag the pin instead.', 'roova' ),
					'noAddress'  => __( 'No address at that point — the coordinates were still updated.', 'roova' ),
					'mapFailed'  => __( 'The map could not load. Check the Google Maps API key and that Maps JavaScript and Geocoding are enabled for it.', 'roova' ),
				),
			)
		);
	}

	/*
	 * The term screens that carry a media picker. Built from the taxonomy
	 * functions rather than typed out, so a renamed attribute cannot leave the
	 * "Choose image" button on one of them dead.
	 */
	$term_screens = array(
		'edit-' . roova_amenity_taxonomy(),
		'edit-' . roova_destination_taxonomy(),
		'edit-' . roova_landmark_taxonomy(),
	);

	if ( $screen && in_array( $screen->id, $term_screens, true ) ) {
		wp_enqueue_media();
		wp_enqueue_script( 'roova-admin-term', ROOVA_URI . 'assets/js/admin-term.js', array( 'jquery' ), ROOVA_VERSION, true );
		wp_enqueue_style( 'roova-admin', ROOVA_URI . 'assets/css/admin.css', array(), ROOVA_VERSION );
	}

	if ( $screen && false !== strpos( (string) $screen->id, 'roova-bookings' ) ) {
		wp_enqueue_style( 'roova-admin', ROOVA_URI . 'assets/css/admin.css', array(), ROOVA_VERSION );
	}

	unset( $hook );
}
add_action( 'admin_enqueue_scripts', 'roova_admin_product_assets' );

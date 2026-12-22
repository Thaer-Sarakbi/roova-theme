<?php
/**
 * Hotel search: matching a destination, then filtering by real availability.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * Create the search results page on activation, if it is missing.
 */
function roova_create_search_page() {
	$page_id = (int) get_option( 'roova_search_page_id' );

	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		return;
	}

	$existing = get_page_by_path( 'find-a-room' );
	if ( $existing ) {
		update_option( 'roova_search_page_id', $existing->ID );
		update_post_meta( $existing->ID, '_wp_page_template', 'template-search.php' );
		return;
	}

	$page_id = wp_insert_post( array(
		'post_title'   => __( 'Find a room', 'roova' ),
		'post_name'    => 'find-a-room',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => '',
	) );

	if ( $page_id && ! is_wp_error( $page_id ) ) {
		update_post_meta( $page_id, '_wp_page_template', 'template-search.php' );
		update_option( 'roova_search_page_id', $page_id );
	}
}
add_action( 'after_switch_theme', 'roova_create_search_page' );

/**
 * Resolve whatever the visitor typed into the destination box.
 *
 * @param string $destination Raw destination value (term slug, term name or hotel name).
 * @return array array( 'term' => WP_Term|null, 'hotel_id' => int, 'text' => string ).
 */
function roova_resolve_destination( $destination ) {
	$result = array(
		'term'     => null,
		'hotel_id' => 0,
		'text'     => (string) $destination,
	);

	$destination = trim( (string) $destination );
	if ( '' === $destination ) {
		return $result;
	}

	$taxonomy = roova_destination_taxonomy();

	if ( taxonomy_exists( $taxonomy ) ) {
		$term = get_term_by( 'slug', sanitize_title( $destination ), $taxonomy );
		if ( ! $term ) {
			$term = get_term_by( 'name', $destination, $taxonomy );
		}
		if ( $term && ! is_wp_error( $term ) ) {
			$result['term'] = $term;
			return $result;
		}
	}

	// Fall back to an exact-ish hotel name match.
	$hotels = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		's'              => $destination,
		'tax_query'      => array(
			array(
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => 'hotel',
			),
		),
	) );

	if ( $hotels ) {
		$result['hotel_id'] = (int) $hotels[0];
	}

	return $result;
}

/**
 * The criteria the "Find a room" page lists hotels for.
 *
 * The dates and party come from roova_get_criteria() as everywhere else, but
 * the destination and hotel filters come from this request's URL only, never
 * from the session. The page lists every hotel unless the guest submitted a
 * destination or hotel name (or followed a destination link), so a search
 * from last week cannot quietly narrow the list when they open the page from
 * the menu.
 *
 * @return array
 */
function roova_search_page_criteria() {
	$criteria = roova_get_criteria();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only, shareable GET search.
	$criteria['destination'] = isset( $_GET['roova_dest'] ) ? sanitize_text_field( wp_unslash( $_GET['roova_dest'] ) ) : '';
	$criteria['hotel_id']    = isset( $_GET['roova_hotel'] ) ? absint( $_GET['roova_hotel'] ) : 0;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	return $criteria;
}

/**
 * Hotels matching the search criteria, with their availability worked out.
 *
 * @param array $criteria Search criteria.
 * @return array[] Each: hotel_id, product, rate, has_availability, rooms_left.
 */
function roova_search_hotels( $criteria = null ) {
	$criteria = $criteria ? roova_normalise_criteria( $criteria ) : roova_get_criteria();

	$args = array();

	if ( $criteria['hotel_id'] ) {
		$args['post__in'] = array( $criteria['hotel_id'] );
	} else {
		$resolved = roova_resolve_destination( $criteria['destination'] );

		if ( $resolved['term'] ) {
			$args['tax_query'] = array(
				'relation' => 'AND',
				array(
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => 'hotel',
				),
				array(
					'taxonomy' => roova_destination_taxonomy(),
					'field'    => 'term_id',
					'terms'    => $resolved['term']->term_id,
				),
			);
		} elseif ( $resolved['hotel_id'] ) {
			$args['post__in'] = array( $resolved['hotel_id'] );
		}
	}

	$hotel_ids = roova_get_hotel_ids( $args );
	$results   = array();

	foreach ( $hotel_ids as $hotel_id ) {
		$product = wc_get_product( $hotel_id );
		if ( ! $product ) {
			continue;
		}

		$rooms      = Roova_Availability::get_bookable_rooms( $hotel_id, $criteria );
		$rates      = array();
		$rooms_left = 0;

		foreach ( $rooms as $room ) {
			if ( $room['bookable'] && $room['fits'] ) {
				$rooms_left += (int) $room['available'];
				if ( $room['rate'] > 0 ) {
					$rates[] = $room['rate'];
				}
			}
		}

		$results[] = array(
			'hotel_id'         => $hotel_id,
			'product'          => $product,
			'rate'             => $rates ? min( $rates ) : null,
			'has_availability' => (bool) $rates,
			'rooms_left'       => $rooms_left,
			'rooms'            => $rooms,
		);
	}

	// Available hotels first, then cheapest.
	usort( $results, function ( $a, $b ) {
		if ( $a['has_availability'] !== $b['has_availability'] ) {
			return $a['has_availability'] ? -1 : 1;
		}
		if ( null === $a['rate'] || null === $b['rate'] ) {
			return 0;
		}
		if ( $a['rate'] === $b['rate'] ) {
			return 0;
		}
		return ( $a['rate'] < $b['rate'] ) ? -1 : 1;
	} );

	return $results;
}

/**
 * Suggestions for the destination box: destinations first, then hotels.
 *
 * @param string $search Search term.
 * @return array[] Each: label, sub, value, type.
 */
function roova_destination_suggestions( $search = '' ) {
	$search      = trim( (string) $search );
	$suggestions = array();

	foreach ( roova_get_destinations( false ) as $destination ) {
		$term = $destination['term'];
		if ( $search && false === stripos( $term->name, $search ) ) {
			continue;
		}
		$suggestions[] = array(
			'label' => $term->name,
			'sub'   => sprintf(
				/* translators: %d: number of hotels */
				_n( '%d hotel', '%d hotels', $destination['count'], 'roova' ),
				$destination['count']
			),
			'value' => $term->slug,
			'type'  => 'destination',
		);
	}

	$args = array( 'posts_per_page' => 8 );
	if ( $search ) {
		$args['s'] = $search;
	}

	foreach ( roova_get_hotel_ids( $args ) as $hotel_id ) {
		$suggestions[] = array(
			'label' => get_the_title( $hotel_id ),
			'sub'   => roova_hotel_location_label( $hotel_id ),
			'value' => get_the_title( $hotel_id ),
			'type'  => 'hotel',
			'id'    => $hotel_id,
		);
	}

	return $suggestions;
}

/**
 * Is this the search results page?
 *
 * The page template rather than the stored page ID, so a page the client
 * rebuilt by hand and assigned the template still counts — the same rule
 * roova_is_auth_page() follows.
 *
 * @return bool
 */
function roova_is_search_page() {
	return is_page_template( 'template-search.php' );
}

/**
 * The orders the results can be listed in: key => label.
 *
 * @return array
 */
function roova_search_sort_options() {
	return array(
		'recommended' => __( 'Recommended', 'roova' ),
		'price-low'   => __( 'Price · low to high', 'roova' ),
		'price-high'  => __( 'Price · high to low', 'roova' ),
		'rating'      => __( 'Guest rating', 'roova' ),
	);
}

/**
 * The order the visitor asked for.
 *
 * A plain query argument, like the review list's sort: the select posts the
 * page back to itself, so sorting works with JavaScript blocked and a sorted
 * list can be linked to.
 *
 * @return string
 */
function roova_search_sort() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sorts a public list; it changes nothing.
	$sort = isset( $_GET['roova_sort'] ) ? sanitize_key( wp_unslash( $_GET['roova_sort'] ) ) : 'recommended';

	return array_key_exists( $sort, roova_search_sort_options() ) ? $sort : 'recommended';
}

/**
 * Put search results in the visitor's chosen order.
 *
 * Hotels with nothing free for these dates stay at the bottom whatever the
 * sort: "price, low to high" that opens with a sold-out room is not a price
 * list, it is a disappointment in three clicks.
 *
 * @param array[] $results Results from roova_search_hotels().
 * @param string  $sort    One of roova_search_sort_options().
 * @return array[]
 */
function roova_sort_search_results( $results, $sort = '' ) {
	$sort = $sort ? $sort : roova_search_sort();

	if ( 'recommended' === $sort || count( $results ) < 2 ) {
		return $results;
	}

	usort( $results, function ( $a, $b ) use ( $sort ) {
		if ( $a['has_availability'] !== $b['has_availability'] ) {
			return $a['has_availability'] ? -1 : 1;
		}

		if ( 'rating' === $sort ) {
			$left  = function_exists( 'roova_hotel_rating' ) ? roova_hotel_rating( $a['hotel_id'] ) : 0.0;
			$right = function_exists( 'roova_hotel_rating' ) ? roova_hotel_rating( $b['hotel_id'] ) : 0.0;

			if ( $left === $right ) {
				return 0;
			}
			return ( $left > $right ) ? -1 : 1;
		}

		// A hotel with no rate has no price to compare; leave it where it is.
		if ( null === $a['rate'] || null === $b['rate'] || $a['rate'] === $b['rate'] ) {
			return 0;
		}

		if ( 'price-high' === $sort ) {
			return ( $a['rate'] > $b['rate'] ) ? -1 : 1;
		}

		return ( $a['rate'] < $b['rate'] ) ? -1 : 1;
	} );

	return $results;
}

/* -------------------------------------------------------------------------
 * Filter by map
 *
 * The map above the results (the "roova Search Results, filter by map"
 * handoff). Leaflet with CARTO's light tiles, asked for directly over the
 * Google Maps the rest of the site uses: it needs no key, so the block shows on
 * every install. Everything it filters is already on the page — the map only
 * hides cards the server has drawn, so the list is whole with the script
 * blocked or the CDN down, and the sort stays a query argument.
 *
 * An "area" is the hotel's first destination term. There is no boundary data
 * for a town, so its border is a circle drawn around its hotels.
 * ---------------------------------------------------------------------- */

/**
 * Distance between two points in metres, on Leaflet's own sphere (6371 km), so
 * a radius worked out here draws the circle Leaflet would have.
 *
 * @param float $lat1 Latitude of the first point.
 * @param float $lng1 Longitude of the first point.
 * @param float $lat2 Latitude of the second point.
 * @param float $lng2 Longitude of the second point.
 * @return float
 */
function roova_search_map_distance( $lat1, $lng1, $lat2, $lng2 ) {
	$rad  = M_PI / 180;
	$sin1 = sin( ( $lat2 - $lat1 ) * $rad / 2 );
	$sin2 = sin( ( $lng2 - $lng1 ) * $rad / 2 );
	$a    = $sin1 * $sin1 + cos( $lat1 * $rad ) * cos( $lat2 * $rad ) * $sin2 * $sin2;

	return 6371000 * 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );
}

/**
 * Group the map's hotels into areas, one border each.
 *
 * Pure: takes the hotels as roova_search_map_hotels() returns them. The circle
 * can only be drawn around hotels that have a pin, so an area none of whose
 * hotels is placed gets no border at all rather than one guessed at. Clicking
 * a border still shows every hotel in the area, placed or not.
 *
 * Centre: the average of the placed hotels. Radius: the farthest of them plus
 * 400 m, and never under 450 m — the handoff's numbers.
 *
 * @param array[] $hotels Map hotels: key, area_key, area, lat, lng.
 * @return array[] Areas in the order first met: key, name, chip, lat, lng, radius.
 */
function roova_search_map_areas( $hotels ) {
	$groups = array();

	foreach ( $hotels as $hotel ) {
		if ( empty( $hotel['area_key'] ) ) {
			continue;
		}

		$key = $hotel['area_key'];
		if ( ! isset( $groups[ $key ] ) ) {
			$groups[ $key ] = array(
				'name'   => $hotel['area'],
				'placed' => array(),
			);
		}

		if ( null !== $hotel['lat'] && null !== $hotel['lng'] ) {
			$groups[ $key ]['placed'][] = $hotel;
		}
	}

	$areas = array();

	foreach ( $groups as $key => $group ) {
		$placed = $group['placed'];
		if ( ! $placed ) {
			continue;
		}

		$lat = array_sum( array_column( $placed, 'lat' ) ) / count( $placed );
		$lng = array_sum( array_column( $placed, 'lng' ) ) / count( $placed );

		$far = 0;
		foreach ( $placed as $hotel ) {
			$far = max( $far, roova_search_map_distance( $lat, $lng, $hotel['lat'], $hotel['lng'] ) );
		}

		$areas[] = array(
			'key'    => $key,
			'name'   => $group['name'],
			/* translators: %s: area name */
			'chip'   => sprintf( __( 'All hotels in %s', 'roova' ), $group['name'] ),
			'lat'    => round( $lat, 6 ),
			'lng'    => round( $lng, 6 ),
			'radius' => (int) round( max( 450, $far + 400 ) ),
		);
	}

	return $areas;
}

/**
 * Every hotel on the results page, as the map needs it.
 *
 * All of them, not only the ones with a pin: the script filters the cards by
 * this list, and a hotel with no coordinates still belongs to its area.
 * Coordinates are taken only when both are numbers — roova_map_places()'s rule.
 *
 * @param array[] $results roova_search_hotels() results.
 * @return array[]
 */
function roova_search_map_hotels( $results ) {
	$hotels = array();

	foreach ( $results as $result ) {
		$hotel_id = absint( $result['hotel_id'] );
		if ( ! $hotel_id ) {
			continue;
		}

		$details = roova_get_hotel_details( $hotel_id );
		$terms   = roova_get_hotel_destinations( $hotel_id );
		$placed  = is_numeric( $details['lat'] ) && is_numeric( $details['lng'] );

		$hotels[] = array(
			'key'      => (string) $hotel_id,
			'area_key' => $terms ? 'd' . $terms[0]->term_id : '',
			'area'     => $terms ? html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) : '',
			'lat'      => $placed ? (float) $details['lat'] : null,
			'lng'      => $placed ? (float) $details['lng'] : null,
		);
	}

	return $hotels;
}

/**
 * Leaflet, pinned to one release with an integrity hash on each file — the
 * coverage map's d3 rule. roova_script_integrity() and
 * roova_style_integrity() patch the hashes onto the tags.
 *
 * @return array{script: array, style: array}
 */
function roova_leaflet_assets() {
	return array(
		'script' => array(
			'src'       => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
			'integrity' => 'sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH',
		),
		'style'  => array(
			'src'       => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
			'integrity' => 'sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H',
		),
	);
}

/**
 * Which tiles the map is drawn on.
 *
 * CARTO's light_all ("Positron") is the handoff's look, but CARTO watermarks
 * every keyless tile with "API key required" since autumn 2026, whatever site
 * asks for it. So: the client's CARTO key when there is one, and otherwise
 * OpenStreetMap's own tiles, which search.css greys to sit close to Positron.
 *
 * @return array{url: string, subdomains: string, attribution: string, grey: bool}
 */
function roova_search_map_tiles() {
	$osm  = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
	$key  = trim( (string) roova_option( 'carto_key', '' ) );

	$tiles = $key
		? array(
			'url'         => 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png?key=' . rawurlencode( $key ),
			'subdomains'  => 'abcd',
			'attribution' => $osm . ' &copy; <a href="https://carto.com/attributions">CARTO</a>',
			'grey'        => false,
		)
		: array(
			'url'         => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
			'subdomains'  => '',
			'attribution' => $osm,
			'grey'        => true,
		);

	return apply_filters( 'roova_search_map_tiles', $tiles );
}

/**
 * The "Filter by map" block above the results.
 *
 * Printed `hidden`; search-map.js unhides it once Leaflet is there to draw
 * into, so a blocked script or a failed CDN leaves no empty grey box. Its
 * assets are enqueued from here rather than on wp_enqueue_scripts: only now is
 * it known whether any area can be drawn, and WordPress prints a script or
 * style enqueued mid-page in the footer.
 *
 * The map filters by area and nothing else (asked for directly): no price
 * pins, no "update as I move the map", and so no empty state — an area is only
 * drawn around hotels that are on the list.
 *
 * @param array[] $hotels roova_search_map_hotels().
 * @return bool Whether the block was drawn.
 */
function roova_search_map_section( $hotels ) {
	$areas = roova_search_map_areas( $hotels );
	if ( ! apply_filters( 'roova_search_map', true ) || ! $areas ) {
		return false;
	}

	$leaflet = roova_leaflet_assets();
	// No ?ver= — the URL is pinned, and the hash covers exactly what it serves.
	wp_enqueue_style( 'roova-leaflet', $leaflet['style']['src'], array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'roova-leaflet', $leaflet['script']['src'], array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_script( 'roova-search-map', ROOVA_URI . 'assets/js/search-map.js', array( 'roova-leaflet' ), ROOVA_VERSION, true );

	$total = count( $hotels );
	$data  = array(
		'tiles'  => roova_search_map_tiles(),
		'hotels' => $hotels,
		'areas'  => $areas,
		'i18n'   => array(
			'countAll'  => sprintf(
				/* translators: %s: number of hotels */
				_n( '%s hotel', '%s hotels', $total, 'roova' ),
				number_format_i18n( $total )
			),
			'countSome' => sprintf(
				/* translators: 1: hotels shown, 2: hotels in all */
				_n( '%1$s of %2$s hotel', '%1$s of %2$s hotels', $total, 'roova' ),
				'{n}',
				number_format_i18n( $total )
			),
		),
	);
	?>
	<section class="roova-sp__map" aria-label="<?php esc_attr_e( 'Filter hotels by map', 'roova' ); ?>" data-roova-search-map hidden>
		<div class="roova-sp__map-canvas" data-roova-map-canvas></div>

		<div class="roova-sp__map-card">
			<div class="roova-sp__map-eyebrow">
				<?php roova_the_icon( 'map', 16 ); ?>
				<span><?php esc_html_e( 'Filter by map', 'roova' ); ?></span>
			</div>

			<div class="roova-sp__map-chip" data-roova-map-chip hidden>
				<span data-roova-map-chip-name></span>
				<button type="button" data-roova-map-show-all><?php esc_html_e( 'Show all', 'roova' ); ?></button>
			</div>

			<div class="roova-sp__map-foot">
				<span><?php esc_html_e( 'Tap an area to see its hotels', 'roova' ); ?></span>
				<button type="button" data-roova-map-reset>
					<?php roova_the_icon( 'rotate-ccw', 13 ); ?>
					<?php esc_html_e( 'Reset map', 'roova' ); ?>
				</button>
			</div>
		</div>

		<script type="application/json" data-roova-map-data><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
	</section>
	<?php

	return true;
}

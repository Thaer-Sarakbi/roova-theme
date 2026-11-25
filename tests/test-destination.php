<?php
/**
 * Exercises the destination page's own decisions outside WordPress: which
 * destination a request is about, which landmarks survive the category filter,
 * what the filter pills say, where the map opens, and which places get a pin.
 *
 * Same shape as the other test scripts — a flat script with a `check()` helper
 * and WordPress stubbed down to the handful of functions the pure logic
 * touches. Landmarks are handed in as roova_landmark_details() arrays and
 * hotels as stubbed meta, so this covers the whole page's reasoning without a
 * database, a product or a term.
 */

define( 'ABSPATH', __DIR__ );
define( 'ROOVA_VERSION', 'test' );

$GLOBALS['roova_terms']       = array();
$GLOBALS['roova_term_meta']   = array();
$GLOBALS['roova_hotel_meta']  = array();

/**
 * A term, as much of one as this page ever asks for.
 */
class WP_Term {
	public $term_id;
	public $name;
	public $slug;
	public $description;

	public function __construct( $term_id, $name, $slug, $description = '' ) {
		$this->term_id     = $term_id;
		$this->name        = $name;
		$this->slug        = $slug;
		$this->description = $description;
	}
}

function absint( $value ) {
	return abs( (int) $value );
}

function apply_filters( $tag, $value ) {
	return $value;
}

function add_action() {}

function add_filter() {}

function __( $text ) {
	return $text;
}

function _n( $single, $plural, $number ) {
	return 1 === (int) $number ? $single : $plural;
}

function esc_html( $text ) {
	return $text;
}

function sanitize_title( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( str_replace( ' ', '-', (string) $value ) ) );
}

function sanitize_text_field( $value ) {
	return trim( (string) $value );
}

function wp_unslash( $value ) {
	return $value;
}

function wp_strip_all_tags( $value ) {
	return trim( strip_tags( (string) $value ) );
}

function number_format_i18n( $number, $decimals = 0 ) {
	return number_format( (float) $number, (int) $decimals );
}

function get_option( $key, $default = false ) {
	return $default;
}

function taxonomy_exists() {
	return true;
}

function get_term_by( $field, $value, $taxonomy ) {
	foreach ( $GLOBALS['roova_terms'] as $term ) {
		if ( 'slug' === $field && $term->slug === $value ) {
			return $term;
		}
		if ( 'name' === $field && $term->name === $value ) {
			return $term;
		}
	}
	return false;
}

function get_term_meta( $term_id, $key, $single = true ) {
	return isset( $GLOBALS['roova_term_meta'][ $term_id ][ $key ] ) ? $GLOBALS['roova_term_meta'][ $term_id ][ $key ] : '';
}

function get_the_title( $post_id ) {
	return isset( $GLOBALS['roova_hotel_meta'][ $post_id ]['title'] ) ? $GLOBALS['roova_hotel_meta'][ $post_id ]['title'] : '';
}



function add_query_arg( $key, $value = null, $url = '' ) {
	if ( is_array( $key ) ) {
		$url  = null === $value ? '' : $value;
		$args = $key;
	} else {
		$args = array( $key => $value );
	}

	foreach ( $args as $name => $arg ) {
		$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . $name . '=' . $arg;
	}

	return $url;
}

function remove_query_arg( $key, $url = '' ) {
	return preg_replace( '/[?&]' . preg_quote( $key, '/' ) . '=[^&]*/', '', (string) $url );
}

function wc_price( $amount ) {
	return '<span class="amount">$' . number_format( (float) $amount, 2 ) . '</span>';
}

/* -------------------------------------------------------------------------
 * The theme functions inc/destination.php reaches for by name.
 * ---------------------------------------------------------------------- */

function roova_destination_taxonomy() {
	return 'pa_destination';
}

function roova_destination_gazetteer() {
	return array( 'ampang' => array( 101.760, 3.150 ) );
}

function roova_destination_url( $term ) {
	return 'https://example.test/destination/?roova_dest=' . ( is_object( $term ) ? $term->slug : $term );
}

function roova_get_hotel_details( $hotel_id ) {
	$defaults = array( 'lat' => '', 'lng' => '' );
	return isset( $GLOBALS['roova_hotel_meta'][ $hotel_id ] )
		? array_merge( $defaults, $GLOBALS['roova_hotel_meta'][ $hotel_id ] )
		: $defaults;
}

function roova_hotel_location_label( $hotel_id ) {
	return isset( $GLOBALS['roova_hotel_meta'][ $hotel_id ]['area'] ) ? $GLOBALS['roova_hotel_meta'][ $hotel_id ]['area'] : '';
}

function roova_hotel_map_url( $hotel_id ) {
	return 'https://maps.example/hotel/' . $hotel_id;
}

require __DIR__ . '/../roova/inc/destination.php';

$failures = 0;
$checks   = 0;

function check( $label, $actual, $expected ) {
	global $failures, $checks;
	$checks++;
	$ok = $actual === $expected;
	if ( ! $ok ) {
		$failures++;
		printf( "FAIL  %s\n      expected: %s\n      actual:   %s\n", $label, var_export( $expected, true ), var_export( $actual, true ) );
	} else {
		printf( "ok    %s\n", $label );
	}
}

/**
 * One landmark in the shape roova_landmark_details() returns.
 *
 * @param int    $id       Term ID.
 * @param string $name     Landmark name.
 * @param array  $category array( slug, name ), or null.
 * @param string $lat      Latitude, or ''.
 * @param string $lng      Longitude, or ''.
 * @param string $distance Distance label.
 * @return array
 */
function landmark( $id, $name, $category, $lat = '', $lng = '', $distance = '' ) {
	$term = new WP_Term( $id, $name, sanitize_title( $name ) );
	$cat  = $category ? new WP_Term( 900 + $id, $category[1], $category[0] ) : null;

	return array(
		'term'             => $term,
		'name'             => $name,
		'description'      => $name . ' description',
		'image_id'         => 0,
		'distance'         => '',
		'unit'             => 'km',
		'distance_label'   => $distance,
		'category'         => $cat,
		'category_name'    => $cat ? $cat->name : '',
		'destination'      => null,
		'destination_name' => '',
		'lat'              => $lat,
		'lng'              => $lng,
		'map_url'          => 'https://maps.example/landmark/' . $id,
	);
}

$ampang = new WP_Term( 11, 'Ampang', 'ampang', 'Embassies and hill trails.' );
$kajang = new WP_Term( 12, 'Kajang', 'kajang' );

$GLOBALS['roova_terms'] = array( $ampang, $kajang );

$landmarks = array(
	landmark( 1, 'Ampang Point', array( 'shopping-mall', 'Shopping mall' ), '3.1601', '101.7522', '1.2 km' ),
	landmark( 2, 'Little Korea', array( 'restaurant', 'Restaurant' ), '3.1585', '101.7310', '800 m' ),
	landmark( 3, 'Kopi Hill Roasters', array( 'cafe', 'Cafe' ), '', '', '450 m' ),
	landmark( 4, 'Leaf & Co.', array( 'cafe', 'Cafe' ), '3.1550', '101.7400' ),
	landmark( 5, 'Embassy Row', null, '3.1620', '101.7200', '2 km' ),
);

/* ------------------------------------------- Which destination is opened */

$_GET = array( 'roova_dest' => 'ampang' );
check( 'a slug in the URL opens that destination', roova_destination_page_term()->term_id, 11 );

$_GET = array( 'roova_dest' => 'Kajang' );
check( 'the town name works too', roova_destination_page_term()->slug, 'kajang' );

$_GET = array( 'roova_dest' => 'nowhere' );
check( 'an unknown destination opens none', roova_destination_page_term(), null );

$_GET = array();
check( 'no destination in the URL opens none', roova_destination_page_term(), null );

$_GET = array( 'roova_dest' => '   ' );
check( 'whitespace is not a destination', roova_destination_page_term(), null );

/* ----------------------------------------------------- The category filter */

$_GET = array();
check( 'no category asked for', roova_destination_landmark_filter(), '' );

$_GET = array( 'roova_lmcat' => 'Shopping Mall' );
check( 'the asked-for category is a slug', roova_destination_landmark_filter(), 'shopping-mall' );

check(
	'no category keeps every landmark',
	count( roova_filter_landmarks_by_category( $landmarks, '' ) ),
	5
);

$cafes = roova_filter_landmarks_by_category( $landmarks, 'cafe' );
check( 'a category keeps only its own', count( $cafes ), 2 );
check( 'and they really are its own', $cafes[0]['name'] . ', ' . $cafes[1]['name'], 'Kopi Hill Roasters, Leaf & Co.' );

check(
	'a category nothing is in shows everything rather than an empty page',
	count( roova_filter_landmarks_by_category( $landmarks, 'night-market' ) ),
	5
);

check(
	'an uncategorised landmark is in no category',
	count( roova_filter_landmarks_by_category( $landmarks, 'restaurant' ) ),
	1
);

/* -------------------------------------------------------------- The pills */

$_GET = array();
$pills = roova_destination_landmark_categories( $landmarks, $ampang );

check( 'All, then one pill per category really used', count( $pills ), 4 );
check( 'All comes first', $pills[0]['label'], 'All' );
check( 'and counts every landmark, uncategorised included', $pills[0]['count'], 5 );
check( 'All is the active pill when nothing is asked for', $pills[0]['active'], true );
check( 'a category pill counts only its own', $pills[1]['count'], 1 );
check( 'the cafes pill knows there are two', $pills[3]['count'], 2 );
check( 'a pill links to its own filter', $pills[3]['url'], 'https://example.test/destination/?roova_dest=ampang&roova_lmcat=cafe#landmarks' );
check( 'and All links back out of one', $pills[0]['url'], 'https://example.test/destination/?roova_dest=ampang' );

$_GET = array( 'roova_lmcat' => 'cafe' );
$pills = roova_destination_landmark_categories( $landmarks, $ampang );
check( 'the chosen pill is the active one', $pills[3]['active'], true );
check( 'and All is no longer', $pills[0]['active'], false );

$_GET = array();
check(
	'one category is not a choice, so there are no pills',
	roova_destination_landmark_categories( array( $landmarks[2], $landmarks[3] ), $ampang ),
	array()
);

check(
	'a destination with no landmarks has no pills either',
	roova_destination_landmark_categories( array(), $ampang ),
	array()
);

/* ------------------------------------------------------ Where a map opens */

$GLOBALS['roova_term_meta'][11] = array( 'roova_lat' => '3.1500', 'roova_lng' => '101.7600' );
check( 'the term\'s own coordinates come first', roova_destination_coords( $ampang ), array( 'lat' => 3.15, 'lng' => 101.76 ) );

// Kajang, so the gazetteer cannot quietly answer for the meta and make this
// pass for the wrong reason.
$GLOBALS['roova_term_meta'][12] = array( 'roova_lat' => '2.9930', 'roova_lng' => '' );
check( 'half a coordinate is no coordinate', roova_destination_coords( $kajang ), null );

$GLOBALS['roova_term_meta'] = array();
check( 'the gazetteer catches a town nobody pinned', roova_destination_coords( $ampang ), array( 'lat' => 3.15, 'lng' => 101.76 ) );
check( 'a town in neither is not framed by hand', roova_destination_coords( $kajang ), null );

check(
	'the town opens in Maps by name, never by coordinates',
	roova_destination_map_url( $ampang ),
	'https://www.google.com/maps/search/?api=1&query=Ampang'
);

/* --------------------------------------------------------------- The pins */

$GLOBALS['roova_hotel_meta'] = array(
	21 => array( 'title' => 'Roova Residence Ampang', 'area' => 'Jalan Ampang', 'lat' => '3.1605', 'lng' => '101.7420' ),
	22 => array( 'title' => 'Hillside Ampang', 'area' => 'Bukit Antarabangsa', 'lat' => '', 'lng' => '' ),
);

$results = array(
	array( 'hotel_id' => 21, 'has_availability' => true, 'rate' => 168.0 ),
	array( 'hotel_id' => 22, 'has_availability' => true, 'rate' => 112.0 ),
);

$places = roova_destination_map_places( $results, $landmarks );

check( 'a hotel with no coordinates gets no pin', count( $places ), 5 );
check( 'the hotels come first', $places[0]['key'], 'hotel-21' );
check( 'and wear a letter, not a number', $places[0]['marker'], 'R' );
check( 'a hotel says where it is and what it costs', $places[0]['detail'], 'Jalan Ampang · from $168.00' );
check( 'a hotel opens its own listing', $places[0]['url'], 'https://maps.example/hotel/21' );

check( 'the landmarks are numbered from one', $places[1]['marker'], '1' );
check( 'and the numbering skips the landmark with no pin', $places[3]['name'], 'Leaf & Co.' );
check( 'so the third numbered pin is the third placed landmark', $places[3]['marker'], '3' );
check( 'a landmark shows its category above its name', $places[1]['kind'], 'Shopping mall' );
check( 'an uncategorised landmark still says what it is', $places[4]['kind'], 'Landmark' );
check( 'a landmark\'s detail line is its distance', $places[1]['detail'], '1.2 km' );
check( 'a landmark with no distance says nothing rather than something', $places[3]['detail'], '' );
check( 'a landmark opens its own Maps link', $places[1]['url'], 'https://maps.example/landmark/1' );
check( 'hotels and landmarks are told apart', $places[0]['hotel'] . '/' . $places[1]['hotel'], '1/' );

/*
 * Every place carries the URL its pin opens — clicking a marker is what opens
 * that hotel or landmark, so a place whose `url` were empty would be a pin that
 * does nothing.
 */
foreach ( $places as $index => $place ) {
	check(
		'pin ' . $place['marker'] . ' (' . $place['name'] . ') has somewhere to open',
		'' !== $place['url'],
		true
	);
}

/*
 * The map is handed the whole town, never the filtered list — the pills narrow
 * what a guest is reading about, and the map underneath stays the picture of
 * where everything is. template-destination.php passes $roova_all_landmarks for
 * this reason, so the two calls below are what the page does and what it must
 * not do.
 */
$filtered = roova_filter_landmarks_by_category( $landmarks, 'cafe' );
check( 'the cafe pill really does narrow the cards', count( $filtered ), 2 );
check(
	'and the map would shrink with it if it were handed the same list',
	count( roova_destination_map_places( $results, $filtered ) ),
	2
);
check( 'but the page hands it the whole town instead', count( $places ), 5 );

check(
	'a hotel that cannot be placed costs the map nothing else',
	count( roova_destination_map_places( array( array( 'hotel_id' => 22, 'has_availability' => false, 'rate' => null ) ), $landmarks ) ),
	4
);

$places = roova_destination_map_places( array(), array() );
check( 'nothing to place is an empty list, not a blank map', $places, array() );

printf( "\n%d checks, %d failures\n", $checks, $failures );
exit( $failures ? 1 : 0 );

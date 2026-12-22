<?php
/**
 * Exercises what the theme tells search engines, outside WordPress: a town's
 * own URL, its title and description, the sitemap entries, and the schema.org
 * Hotel node — above all, what that node does *not* claim when the data behind
 * a field is missing.
 *
 * Same shape as the other test scripts: a flat script with a `check()` helper
 * and only the WordPress functions the pure logic touches stubbed.
 */

define( 'ABSPATH', __DIR__ );
define( 'ROOVA_VERSION', 'test' );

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
function wp_strip_all_tags( $value ) {
	return trim( strip_tags( (string) $value ) );
}
function absint( $value ) {
	return abs( (int) $value );
}

$GLOBALS['roova_permalinks'] = '/%postname%/';
function get_option( $key ) {
	return 'permalink_structure' === $key ? $GLOBALS['roova_permalinks'] : '';
}
function add_query_arg( $key, $value, $url ) {
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . rawurlencode( $value );
}
function roova_destination_page_url() {
	return 'https://example.my/destination/';
}

require __DIR__ . '/../roova/inc/seo.php';

// destination.php's URL helpers, without the rest of the file's hooks.
$source = file_get_contents( __DIR__ . '/../roova/inc/destination.php' );
foreach ( array( 'roova_destination_pretty_urls', 'roova_destination_path_url', 'roova_destination_canonical_url' ) as $fn ) {
	if ( ! preg_match( '/function ' . $fn . '\(.*?\n}\n/s', $source, $m ) ) {
		fwrite( STDERR, "could not find $fn\n" );
		exit( 1 );
	}
	eval( $m[0] ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- test harness only.
}

$checks   = 0;
$failures = 0;

function check( $label, $actual, $expected ) {
	global $checks, $failures;
	$checks++;
	if ( $actual === $expected ) {
		echo "ok    $label\n";
		return;
	}
	$failures++;
	echo "FAIL  $label\n      expected: " . var_export( $expected, true ) . "\n      actual:   " . var_export( $actual, true ) . "\n";
}

/* --------------------------------------------------------- town URLs */

check( 'a town gets a path of its own', roova_destination_path_url( 'https://example.my/destination/', 'ampang' ), 'https://example.my/destination/ampang/' );
check( 'with or without the trailing slash', roova_destination_path_url( 'https://example.my/destination', 'ampang' ), 'https://example.my/destination/ampang/' );
check( 'a query on the page URL stays after the path', roova_destination_path_url( 'https://example.my/destination/?lang=ms', 'kajang' ), 'https://example.my/destination/kajang/?lang=ms' );
check( 'no slug is the page itself', roova_destination_path_url( 'https://example.my/destination/', '' ), 'https://example.my/destination/' );
check( 'a slug is encoded, never trusted', roova_destination_path_url( 'https://example.my/destination/', 'a b' ), 'https://example.my/destination/a%20b/' );

check( 'the canonical is the path', roova_destination_canonical_url( 'batu-caves' ), 'https://example.my/destination/batu-caves/' );
$GLOBALS['roova_permalinks'] = '';
check( 'plain permalinks keep the query string', roova_destination_pretty_urls(), false );
check( 'and the canonical follows it', roova_destination_canonical_url( 'batu-caves' ), 'https://example.my/destination/?roova_dest=batu-caves' );
$GLOBALS['roova_permalinks'] = '/%postname%/';

/* --------------------------------------------------------- title and description */

check( 'the title names the town', roova_destination_seo_title( 'Ampang' ), 'Budget Hotels in Ampang | Hotel Murah Ampang' );
check( 'entities in a term name are decoded once', roova_destination_seo_title( 'Kuala &amp; Selangor' ), 'Budget Hotels in Kuala & Selangor | Hotel Murah Kuala & Selangor' );

$own = 'Ampang is a leafy district on the eastern edge of Kuala Lumpur, close to the Petronas Towers.';
check( 'a description the client wrote is used', roova_destination_seo_description( 'Ampang', "<p>$own</p>", 3 ), $own );
check( 'an empty description is built from the hotel count', roova_destination_seo_description( 'Ampang', '', 3 ), '3 hotels in Ampang. Compare rooms and prices for your dates, see what is nearby on the map, and book online in minutes.' );
check( 'one hotel is singular', 0 === strpos( roova_destination_seo_description( 'Lumut', '', 1 ), '1 hotel in Lumut.' ), true );
check( 'a one-word description is not worth quoting', 0 === strpos( roova_destination_seo_description( 'Nilai', 'Nice.', 1 ), '1 hotel in Nilai.' ), true );
check( 'no hotels claims no number', 0 === strpos( roova_destination_seo_description( 'Ipoh', '', 0 ), 'Hotels in Ipoh.' ), true );

$long = str_repeat( 'Lovely place to stay near the sea. ', 20 );
$cut  = roova_seo_trim( $long );
check( 'a long description fits a snippet', mb_strlen( $cut ) <= 155, true );
check( 'and ends on a whole word with an ellipsis', (bool) preg_match( '/[a-z]\x{2026}$/u', $cut ), true );
check( 'a short text is untouched', roova_seo_trim( '  Two   spaces ' ), 'Two spaces' );
check( 'trimming never splits a multibyte character', mb_check_encoding( roova_seo_trim( str_repeat( 'Café — ', 40 ) ), 'UTF-8' ), true );

/* --------------------------------------------------------- sitemap */

check(
	'town URLs become sitemap entries, escaped',
	roova_seo_sitemap_xml( array( 'https://example.my/destination/ampang/?a=1&b=2' ) ),
	"\t<url>\n\t\t<loc>https://example.my/destination/ampang/?a=1&amp;b=2</loc>\n\t</url>\n"
);
check( 'no towns, no entries', roova_seo_sitemap_xml( array() ), '' );

/* --------------------------------------------------------- price range */

check( 'a range from cheapest to dearest', roova_seo_price_range( array( 159, 89, 120 ), 'MYR' ), 'MYR 89 - 159' );
check( 'one price is not a range', roova_seo_price_range( array( 99, 99 ), 'MYR' ), 'MYR 99' );
check( 'cents are kept when there are some', roova_seo_price_range( array( 89.5, 100 ), 'MYR' ), 'MYR 89.50 - 100' );
check( 'free or unpriced rooms are ignored', roova_seo_price_range( array( 0, '', 75 ), 'MYR' ), 'MYR 75' );
check( 'no prices, no range', roova_seo_price_range( array(), 'MYR' ), '' );

/* --------------------------------------------------------- Hotel node */

$full = roova_hotel_schema_data( array(
	'name'         => 'ARK Malacca Hotel',
	'url'          => 'https://example.my/product/ark-malacca-hotel/',
	'description'  => '<p>When it comes to convenience, ARK Malacca Hotel has got you covered.</p>',
	'images'       => array( 'https://example.my/a.jpg', 'https://example.my/a.jpg', 'https://example.my/b.jpg', '' ),
	'address'      => "12 Jalan Hang Tuah,\n75300 Melaka",
	'locality'     => 'Malacca',
	'country'      => 'MY',
	'lat'          => '2.1960',
	'lng'          => '102.2490',
	'phone'        => '+60 6-123 4567',
	'prices'       => array( 120, 89 ),
	'currency'     => 'MYR',
	'amenities'    => array( 'Wi-Fi [free]', 'Air conditioning', 'air conditioning', 'Laundry &amp; dry cleaning' ),
	'stars'        => '3',
	'checkin'      => '15:00',
	'checkout'     => '12:00',
	'rating'       => 4.66,
	'review_count' => 3,
) );

check( 'it is a Hotel', $full['@type'], 'Hotel' );
check( 'with an @id of its own on the page URL', $full['@id'], 'https://example.my/product/ark-malacca-hotel/#hotel' );
check( 'pointing at the page Yoast describes', $full['mainEntityOfPage'], array( '@id' => 'https://example.my/product/ark-malacca-hotel/' ) );
check( 'the description is plain text', $full['description'], 'When it comes to convenience, ARK Malacca Hotel has got you covered.' );
check( 'images are de-duplicated and blanks dropped', $full['image'], array( 'https://example.my/a.jpg', 'https://example.my/b.jpg' ) );
check( 'the address is one line, with the town and country', $full['address'], array(
	'@type'           => 'PostalAddress',
	'streetAddress'   => '12 Jalan Hang Tuah, 75300 Melaka',
	'addressLocality' => 'Malacca',
	'addressCountry'  => 'MY',
) );
check( 'the pin is numbers', $full['geo'], array( '@type' => 'GeoCoordinates', 'latitude' => 2.196, 'longitude' => 102.249 ) );
check( 'the phone is as typed', $full['telephone'], '+60 6-123 4567' );
check( 'the price range comes from the rooms', $full['priceRange'], 'MYR 89 - 120' );
check( 'stars are a rating', $full['starRating'], array( '@type' => 'Rating', 'ratingValue' => 3.0 ) );
check( 'check-in time', $full['checkinTime'], '15:00' );
check( 'amenities are de-duplicated, case-insensitively', count( $full['amenityFeature'] ), 3 );
check( 'and decoded', $full['amenityFeature'][2]['name'], 'Laundry & dry cleaning' );
check( 'reviews are summarised', $full['aggregateRating'], array(
	'@type'       => 'AggregateRating',
	'ratingValue' => 4.7,
	'reviewCount' => 3,
	'bestRating'  => 5,
	'worstRating' => 1,
) );

$bare = roova_hotel_schema_data( array(
	'name'   => 'Kajang Star Hotel',
	'url'    => 'https://example.my/product/kajang-star-hotel/',
	'lat'    => '2.99',
	'lng'    => '',
	'phone'  => 'ask at the desk',
	'stars'  => '0',
	'rating' => 4.5,
) );

check( 'a hotel with nothing else is still a Hotel', $bare['name'], 'Kajang Star Hotel' );
foreach ( array( 'description', 'image', 'address', 'geo', 'telephone', 'priceRange', 'starRating', 'amenityFeature' ) as $key ) {
	check( "no $key is claimed without data", isset( $bare[ $key ] ), false );
}
check( 'a score with no reviews behind it is never sent', isset( $bare['aggregateRating'] ), false );
check( 'nor is a ten-point score posing as five', isset( roova_hotel_schema_data( array( 'name' => 'A', 'url' => 'u', 'rating' => 8.9, 'review_count' => 2 ) )['aggregateRating'] ), false );
check( 'the live site\'s "02:00 PM" becomes 14:00', roova_seo_time( '02:00 PM' ), '14:00' );
check( 'noon stays noon', roova_seo_time( '12:00 PM' ), '12:00' );
check( 'midnight is 00:00', roova_seo_time( '12:00 AM' ), '00:00' );
check( 'morning is untouched', roova_seo_time( '11:00 am' ), '11:00' );
check( '24-hour time passes through', roova_seo_time( '15:00' ), '15:00' );
check( '"13:00 PM" is nonsense, not 25:00', roova_seo_time( '13:00 PM' ), '' );
check( 'nor is 25:00', roova_seo_time( '25:00' ), '' );
check( 'a 12-hour time reaches the node', roova_hotel_schema_data( array( 'name' => 'A', 'url' => 'u', 'checkin' => '02:00 PM', 'checkout' => '12:00 PM' ) )['checkoutTime'], '12:00' );
check( 'a check-in "time" that is not a time is dropped', isset( roova_hotel_schema_data( array( 'name' => 'A', 'url' => 'u', 'checkin' => 'after lunch' ) )['checkinTime'] ), false );
check( 'no name, no node', roova_hotel_schema_data( array( 'url' => 'u' ) ), null );
check( 'no URL, no node', roova_hotel_schema_data( array( 'name' => 'A' ) ), null );

printf( "\n%d checks, %d failures\n", $checks, $failures );
exit( $failures ? 1 : 0 );

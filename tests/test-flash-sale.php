<?php
/**
 * Exercises the homepage flash sale's pure logic outside WordPress: which
 * rooms count as double rooms, which four are picked for an hour, that last
 * hour's hotels give way to others, and when a flash line stops being payable.
 *
 * Same shape as the other test scripts: a flat script with a `check()` helper.
 */

define( 'ABSPATH', __DIR__ );

function apply_filters( $tag, $value ) {
	return $value;
}
function add_action() {}
function add_filter() {}
function __( $text ) {
	return $text;
}
$GLOBALS['roova_test_meta'] = array( 1520 => array( '_roova_flash_exclude' => 'yes' ), 62 => array( '_roova_flash_exclude' => 'no' ) );
function get_post_meta( $id, $key, $single = false ) {
	return isset( $GLOBALS['roova_test_meta'][ $id ][ $key ] ) ? $GLOBALS['roova_test_meta'][ $id ][ $key ] : '';
}

require __DIR__ . '/../roova/inc/flash-sale.php';

$failures = 0;
$count    = 0;

function check( $label, $actual, $expected ) {
	global $failures, $count;
	$count++;
	if ( $actual !== $expected ) {
		$failures++;
		echo "FAIL: $label\n  expected: " . var_export( $expected, true ) . "\n  actual:   " . var_export( $actual, true ) . "\n";
	}
}

/* ------------------------------------------------------------ double rooms */

check( 'Double Room', roova_flash_is_double( 'Double Room' ), true );
check( 'Deluxe Double', roova_flash_is_double( 'Deluxe Double' ), true );
check( 'lowercase', roova_flash_is_double( 'superior double room' ), true );
check( 'with pax', roova_flash_is_double( 'Double (2 pax)' ), true );
check( 'hyphenated', roova_flash_is_double( 'Double-bed room' ), true );
check( 'Doubletree is not', roova_flash_is_double( 'Doubletree Suite' ), false );
check( 'Twin is not', roova_flash_is_double( 'Twin Room' ), false );
check( 'Quad is not', roova_flash_is_double( 'Quad Room' ), false );
check( 'empty', roova_flash_is_double( '' ), false );

/* ----------------------------------------------------------------- the hour */

check( 'slot 0', roova_flash_slot( 0 ), 0 );
check( 'slot 3599', roova_flash_slot( 3599 ), 0 );
check( 'slot 3600', roova_flash_slot( 3600 ), 1 );
check( 'slot end', roova_flash_slot_end( 5 ), 6 * 3600 );

/* -------------------------------------------------------------------- pick */

$candidates = array(
	10 => array( 101, 102 ),
	20 => array( 201 ),
	30 => array( 301, 302, 303 ),
	40 => array( 401 ),
	50 => array( 501 ),
	60 => array( 601 ),
	70 => array(),
);

$pick = roova_flash_pick( $candidates, 1000, array(), 4 );
check( 'four rooms', count( $pick ), 4 );

$hotels = array();
foreach ( $pick as $room ) {
	$hotels[] = (int) floor( $room / 10 );
}
check( 'four different hotels', count( array_unique( $hotels ) ), 4 );
check( 'hotel with no rooms never picked', in_array( 7, $hotels, true ), false );
check( 'same hour, same pick', roova_flash_pick( $candidates, 1000, array(), 4 ), $pick );

// Over many hours the pick moves around.
$seen = array();
for ( $slot = 0; $slot < 50; $slot++ ) {
	$seen[ implode( ',', roova_flash_pick( $candidates, $slot, array(), 4 ) ) ] = true;
}
check( 'different hours, different picks', count( $seen ) > 5, true );

// Last hour's hotels give way while there are others.
$previous = array( 10, 20, 30, 40 );
$next     = roova_flash_pick( $candidates, 1001, $previous, 4 );
$fresh    = 0;
foreach ( $next as $room ) {
	if ( ! in_array( (int) floor( $room / 10 ), $previous, true ) ) {
		$fresh++;
	}
}
check( 'two fresh hotels lead', $fresh, 2 );
check( 'still four rooms', count( $next ), 4 );
check( 'fresh hotels first', in_array( (int) floor( $next[0] / 10 ), array( 50, 60 ), true ) && in_array( (int) floor( $next[1] / 10 ), array( 50, 60 ), true ), true );

// All other hotels available: none of last hour's come back.
$big = array();
for ( $h = 1; $h <= 12; $h++ ) {
	$big[ $h ] = array( $h * 100 );
}
$prev = roova_flash_pick( $big, 7, array(), 4 );
$prev_hotels = array();
foreach ( $prev as $room ) {
	$prev_hotels[] = (int) ( $room / 100 );
}
$then = roova_flash_pick( $big, 8, $prev_hotels, 4 );
$overlap = 0;
foreach ( $then as $room ) {
	if ( in_array( (int) ( $room / 100 ), $prev_hotels, true ) ) {
		$overlap++;
	}
}
check( 'no repeat hotels when there are enough', $overlap, 0 );

check( 'fewer hotels than wanted', count( roova_flash_pick( array( 1 => array( 11 ), 2 => array( 21 ) ), 3, array(), 4 ) ), 2 );
check( 'no candidates', roova_flash_pick( array(), 3, array(), 4 ), array() );

/* ------------------------------------------------------------------ expiry */

$flash = array( 'slot' => 10, 'price' => 30.0 );
$end   = 11 * 3600;
check( 'inside the hour', roova_flash_line_expired( $flash, $end - 1 ), false );
check( 'inside the grace', roova_flash_line_expired( $flash, $end + 14 * 60 ), false );
check( 'after the grace', roova_flash_line_expired( $flash, $end + 15 * 60 ), true );

/* ------------------------------------------------------ excluded hotels */

check( 'ticked hotel is excluded', roova_flash_hotel_excluded( 1520 ), true );
check( 'unticked hotel is not', roova_flash_hotel_excluded( 62 ), false );
check( 'never-saved hotel is not', roova_flash_hotel_excluded( 13 ), false );
check( 'no hotel is not', roova_flash_hotel_excluded( 0 ), false );

/* -------------------------------------------------------------- the cart */

check( 'flash line', roova_flash_is_line( array( 'roova_booking' => array( 'flash' => $flash ) ) ), true );
check( 'ordinary line', roova_flash_is_line( array( 'roova_booking' => array( 'nights' => 2 ) ) ), false );
check( 'price', roova_flash_price(), 30.0 );
check( 'count', roova_flash_count(), 4 );

echo $failures ? "\n$failures of $count failed\n" : "All $count assertions passed\n";
exit( $failures ? 1 : 0 );

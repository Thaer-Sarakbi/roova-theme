<?php
/**
 * Exercises the Join us page's own logic outside WordPress: the shift labels,
 * the summary a role's row shows, the team and location filters and the
 * counts on the chips, the share links, and the application form's rules.
 *
 * Same shape as the other test scripts — a flat script with a `check()`
 * helper and WordPress stubbed down to what the pure logic touches.
 */

define( 'ABSPATH', __DIR__ );
define( 'ROOVA_VERSION', 'test' );
define( 'ROOVA_URI', 'https://example.test/wp-content/themes/roova/' );

$GLOBALS['roova_mods'] = array();

function add_action() {}
function add_filter() {}

function __( $text ) {
	return $text;
}

function _n( $single, $plural, $n ) {
	return 1 === (int) $n ? $single : $plural;
}

function apply_filters( $hook, $value ) {
	return $value;
}

function absint( $n ) {
	return abs( (int) $n );
}

function is_email( $email ) {
	return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
}

function roova_option( $key, $default = '' ) {
	return array_key_exists( $key, $GLOBALS['roova_mods'] ) ? $GLOBALS['roova_mods'][ $key ] : $default;
}

function roova_icon_library() {
	return array( 'bed-double' => 1, 'trending-up' => 1, 'graduation-cap' => 1, 'utensils' => 1, 'award' => 1, 'check-circle' => 1 );
}

require __DIR__ . '/../roova/inc/about.php';
require __DIR__ . '/../roova/inc/careers.php';

$checks   = 0;
$failures = 0;

function check( $label, $actual, $expected ) {
	global $checks, $failures;
	++$checks;
	if ( $actual === $expected ) {
		echo "  ok  {$label}\n";
		return;
	}
	++$failures;
	echo "FAIL  {$label}\n      expected: " . var_export( $expected, true ) . "\n      actual:   " . var_export( $actual, true ) . "\n";
}

// --- Shifts and type ---------------------------------------------------------

check( 'day shift', roova_careers_shift_label( 'day' ), 'Day shift' );
check( 'night shift', roova_careers_shift_label( 'night' ), 'Night shift' );
check( 'office hours', roova_careers_shift_label( 'office' ), 'Office hours' );
check( 'an unknown shift prints nothing', roova_careers_shift_label( 'rotating' ), '' );
check( 'three shifts, no more', count( roova_careers_shifts() ), 3 );
check( 'every role is full-time', roova_careers_type_label(), 'Full-time' );

// --- Summary -----------------------------------------------------------------

check( 'a short description is its own summary', roova_careers_summary( 'Welcome guests at the desk.' ), 'Welcome guests at the desk.' );
check( 'only the first paragraph', roova_careers_summary( "First part.\n\nSecond part." ), 'First part.' );
check( 'line breaks inside a paragraph fold', roova_careers_summary( "One\ntwo" ), 'One two' );
check( 'empty stays empty', roova_careers_summary( "  \n " ), '' );
$long    = str_repeat( 'word ', 60 );
$summary = roova_careers_summary( $long, 40 );
check( 'a long one is cut', mb_strlen( $summary ) <= 41, true );
check( '…at a word', '…' === mb_substr( $summary, -1 ) && ' ' !== mb_substr( $summary, -2, 1 ), true );
check( 'never mid-word', 0 === ( mb_strlen( rtrim( $summary, '…' ) ) + 1 ) % 5, true );
check( 'trailing punctuation dropped before the ellipsis', roova_careers_summary( 'Aaaa bbbb, cccc dddd eeee', 11 ), 'Aaaa bbbb…' );

// --- Filters -----------------------------------------------------------------

$jobs = array(
	array( 'id' => 1, 'team' => 'Front office', 'team_slug' => 'front-office', 'location' => 'Subang', 'loc_slug' => 'subang' ),
	array( 'id' => 2, 'team' => 'Front office', 'team_slug' => 'front-office', 'location' => 'Malacca', 'loc_slug' => 'malacca' ),
	array( 'id' => 3, 'team' => 'Housekeeping', 'team_slug' => 'housekeeping', 'location' => 'Ampang', 'loc_slug' => 'ampang' ),
	array( 'id' => 4, 'team' => 'Housekeeping', 'team_slug' => 'housekeeping', 'location' => 'Subang', 'loc_slug' => 'subang' ),
	array( 'id' => 5, 'team' => 'Technology', 'team_slug' => 'technology', 'location' => 'Kuala Lumpur', 'loc_slug' => 'kuala-lumpur' ),
	array( 'id' => 6, 'team' => '', 'team_slug' => '', 'location' => '', 'loc_slug' => '' ),
);
$ids = function ( $list ) {
	return array_map( function ( $j ) { return $j['id']; }, $list );
};

check( 'no filter shows everything', $ids( roova_careers_filter( $jobs, 'all', 'all' ) ), array( 1, 2, 3, 4, 5, 6 ) );
check( 'empty filters are "all"', count( roova_careers_filter( $jobs, '', '' ) ), 6 );
check( 'by team', $ids( roova_careers_filter( $jobs, 'housekeeping', 'all' ) ), array( 3, 4 ) );
check( 'by location', $ids( roova_careers_filter( $jobs, 'all', 'subang' ) ), array( 1, 4 ) );
check( 'both combine', $ids( roova_careers_filter( $jobs, 'housekeeping', 'subang' ) ), array( 4 ) );
check( 'a combination with nothing in it', roova_careers_filter( $jobs, 'technology', 'subang' ), array() );
check( 'an invented slug shows nothing', roova_careers_filter( $jobs, 'pilots', 'all' ), array() );

$teams = roova_careers_teams( $jobs, 'all' );
check( 'chips: All + each team that has a role', array_map( function ( $t ) { return $t['slug']; }, $teams ), array( 'all', 'front-office', 'housekeeping', 'technology' ) );
check( 'a role with no category makes no chip, but counts in All', $teams[0]['count'], 6 );
check( 'team count', $teams[1]['count'], 2 );

$in_subang = roova_careers_teams( $jobs, 'subang' );
check( 'chips keep their place when a location empties them', count( $in_subang ), 4 );
check( 'counts are within the location: All', $in_subang[0]['count'], 2 );
check( 'counts are within the location: Front office', $in_subang[1]['count'], 1 );
check( 'counts are within the location: Technology', $in_subang[3]['count'], 0 );
check( 'labels are the category names', $in_subang[2]['label'], 'Housekeeping' );

check( 'locations: each place once, first-seen order, none for an empty one', roova_careers_locations( $jobs ), array(
	'subang'       => 'Subang',
	'malacca'      => 'Malacca',
	'ampang'       => 'Ampang',
	'kuala-lumpur' => 'Kuala Lumpur',
) );

// --- Share links -------------------------------------------------------------

$url   = 'https://roovainn.com/join-us/front-desk-executive/';
$links = roova_careers_share_links( 'Front Desk Executive', 'Subang', $url, 'Roova Holidays' );
$by    = array();
foreach ( $links as $link ) {
	$by[ $link['key'] ] = $link['href'];
}
check( 'six share links', array_keys( $by ), array( 'whatsapp', 'facebook', 'linkedin', 'x', 'telegram', 'email' ) );
check( 'share text', roova_careers_share_text( 'Front Desk Executive', 'Subang', 'Roova Holidays' ), "We're hiring: Front Desk Executive in Subang at Roova Holidays." );
check( 'share text with no place', roova_careers_share_text( 'Night Auditor', '', 'Roova Holidays' ), "We're hiring: Night Auditor at Roova Holidays." );
check( 'WhatsApp: text then the link', $by['whatsapp'], 'https://wa.me/?text=' . rawurlencode( "We're hiring: Front Desk Executive in Subang at Roova Holidays. " . $url ) );
check( 'Facebook: the link only', $by['facebook'], 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ) );
check( 'LinkedIn', $by['linkedin'], 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url ) );
check( 'X carries text and url apart', false !== strpos( $by['x'], '&url=' . rawurlencode( $url ) ), true );
check( 'Telegram', 0 === strpos( $by['telegram'], 'https://t.me/share/url?url=' . rawurlencode( $url ) . '&text=' ), true );
check( 'Email subject', 0 === strpos( $by['email'], 'mailto:?subject=' . rawurlencode( 'Front Desk Executive at Roova Holidays' ) . '&body=' ), true );
check( 'Email body ends with the link', false !== strpos( $by['email'], rawurlencode( "\n\n" . $url ) ), true );

// --- The form ----------------------------------------------------------------

$good_fields = array( 'name' => 'Aisyah Rahman', 'email' => 'aisyah@example.com', 'agree' => '1' );
$good_file   = array( 'name' => 'cv.pdf', 'size' => 120000, 'error' => 0 );

check( 'a complete application passes', roova_careers_validate( $good_fields, $good_file ), array() );
check( 'everything missing: four errors', array_keys( roova_careers_validate( array(), array() ) ), array( 'name', 'email', 'cv', 'agree' ) );
check( 'a blank name', roova_careers_validate( array( 'name' => '   ' ) + $good_fields, $good_file ), array( 'name' => 'Please enter your name.' ) );
check( 'a bad email', roova_careers_validate( array( 'email' => 'aisyah@' ) + $good_fields, $good_file ), array( 'email' => 'Please enter a valid email.' ) );
check( 'no consent', roova_careers_validate( array( 'agree' => '' ) + $good_fields, $good_file ), array( 'agree' => 'Please agree so we can consider your application.' ) );
check( 'no file', roova_careers_validate( $good_fields, array( 'name' => '', 'size' => 0, 'error' => 4 ) ), array( 'cv' => 'Please attach your CV.' ) );
check( 'a Word file passes', roova_careers_validate( $good_fields, array( 'name' => 'My CV.DOCX', 'size' => 10, 'error' => 0 ) ), array() );
check( 'an old Word file passes', roova_careers_validate( $good_fields, array( 'name' => 'cv.doc', 'size' => 10, 'error' => 0 ) ), array() );
check( 'an image is refused', roova_careers_validate( $good_fields, array( 'name' => 'cv.jpg', 'size' => 10, 'error' => 0 ) ), array( 'cv' => 'Please attach a PDF or Word file.' ) );
check( 'a script is refused', roova_careers_validate( $good_fields, array( 'name' => 'cv.pdf.php', 'size' => 10, 'error' => 0 ) ), array( 'cv' => 'Please attach a PDF or Word file.' ) );
check( 'exactly 5 MB passes', roova_careers_validate( $good_fields, array( 'name' => 'cv.pdf', 'size' => 5 * 1024 * 1024, 'error' => 0 ) ), array() );
check( 'a byte over is refused', roova_careers_validate( $good_fields, array( 'name' => 'cv.pdf', 'size' => 5 * 1024 * 1024 + 1, 'error' => 0 ) ), array( 'cv' => 'Your CV must be 5 MB or smaller.' ) );
check( 'PHP\'s own size limit reads as too big', roova_careers_validate( $good_fields, array( 'name' => 'cv.pdf', 'size' => 0, 'error' => 1 ) ), array( 'cv' => 'Your CV must be 5 MB or smaller.' ) );
check( 'a broken upload asks again', roova_careers_validate( $good_fields, array( 'name' => 'cv.pdf', 'size' => 0, 'error' => 3 ) ), array( 'cv' => 'Please attach your CV.' ) );
check( 'an empty file asks again', roova_careers_validate( $good_fields, array( 'name' => 'cv.pdf', 'size' => 0, 'error' => 0 ) ), array( 'cv' => 'Please attach your CV.' ) );

check( 'first name', roova_careers_first_name( '  Aisyah  binti Rahman ' ), 'Aisyah' );
check( 'one name', roova_careers_first_name( 'Kumar' ), 'Kumar' );
check( 'role name with place', roova_careers_role_name( 'Night Auditor', 'Malacca' ), 'Night Auditor (Malacca)' );
check( 'role name without', roova_careers_role_name( 'Night Auditor', '' ), 'Night Auditor' );

// --- The copy ----------------------------------------------------------------

check( 'five stock benefits', count( roova_about_services( roova_careers_text( 'careers_perks' ) ) ), 5 );
check( 'every stock benefit has its icon', array_map( function ( $p ) { return $p['icon']; }, roova_about_services( roova_careers_text( 'careers_perks' ) ) ), array( 'bed-double', 'trending-up', 'graduation-cap', 'utensils', 'award' ) );
check( 'four stock steps, numbered', array_map( function ( $s ) { return $s['num'] . ' ' . $s['title']; }, roova_about_why( roova_careers_text( 'careers_steps' ) ) ), array( '01 Apply', '02 First chat', '03 Meet the team', '04 Offer' ) );
check( 'reply within 5 days by default', roova_careers_reply_days(), 5 );
$GLOBALS['roova_mods']['careers_reply_days'] = '3';
check( 'a client\'s number of days', roova_careers_reply_days(), 3 );
$GLOBALS['roova_mods']['careers_reply_days'] = 'soon';
check( 'nonsense falls back to 5', roova_careers_reply_days(), 5 );
$GLOBALS['roova_mods']['careers_perks'] = '';
check( 'a cleared benefits field draws none', roova_about_services( roova_careers_text( 'careers_perks' ) ), array() );

echo "\n{$checks} checks, {$failures} failed\n";
exit( $failures ? 1 : 0 );

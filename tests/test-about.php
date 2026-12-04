<?php
/**
 * Exercises the About us page's own logic outside WordPress: how the two list
 * textareas ("Why book direct" and "Our services") are read, how the "Who we
 * are" text is split into paragraphs, and that a cleared field stays cleared
 * rather than coming back as the stock copy.
 *
 * Same shape as the other test scripts — a flat script with a `check()` helper
 * and WordPress stubbed down to what the pure logic touches. The Customizer is
 * a settable array.
 */

define( 'ABSPATH', __DIR__ );
define( 'ROOVA_VERSION', 'test' );
define( 'ROOVA_URI', 'https://example.test/wp-content/themes/roova/' );

$GLOBALS['roova_mods'] = array();

function add_action() {}

function __( $text ) {
	return $text;
}

function roova_option( $key, $default = '' ) {
	return array_key_exists( $key, $GLOBALS['roova_mods'] ) ? $GLOBALS['roova_mods'][ $key ] : $default;
}

function roova_icon_library() {
	return array( 'bed-double' => 1, 'crown' => 1, 'check-circle' => 1, 'headset' => 1 );
}

require __DIR__ . '/../roova/inc/about.php';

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

// --- The stock copy --------------------------------------------------------

$defaults = roova_about_defaults();
check( 'a fresh install has five reasons to book direct', count( roova_about_why() ), 5 );
check( 'numbered from 01', roova_about_why()[0]['num'], '01' );
check( 'to 05', roova_about_why()[4]['num'], '05' );
check( 'and nine services', count( roova_about_services() ), 9 );

$known = array_keys( roova_icon_library() );
foreach ( roova_about_services( $defaults['about_services'], null ) as $i => $service ) {
	check( "stock service {$i} has a title", '' !== $service['title'], true );
	check( "stock service {$i} has text", '' !== $service['text'], true );
}

check( 'the hero reads the stock headline', roova_about_text( 'about_title' ), $defaults['about_title'] );

// A client who clears a field means it: the stored empty string wins over the
// default, so the line drops off the page instead of reappearing.
$GLOBALS['roova_mods']['about_title'] = '';
check( 'a cleared field stays empty', roova_about_text( 'about_title' ), '' );
$GLOBALS['roova_mods']['about_title'] = "  Our story \n";
check( 'and a typed one is trimmed', roova_about_text( 'about_title' ), 'Our story' );
$GLOBALS['roova_mods'] = array();

// --- Why book direct -------------------------------------------------------

$why = roova_about_why( "Best price | Booking with us costs less.\n\n  Free changes |  Up to a day before.  \nJust a title\n | \n" );
check( 'blank and empty lines are skipped', count( $why ), 3 );
check( 'the title is trimmed', $why[1]['title'], 'Free changes' );
check( 'and the text', $why[1]['text'], 'Up to a day before.' );
check( 'a line with no pipe is a title alone', $why[2], array( 'num' => '03', 'title' => 'Just a title', 'text' => '' ) );
check( 'numbering skips nothing after a blank line', $why[1]['num'], '02' );

$why = roova_about_why( "Prices | Rooms | suites and villas" );
check( 'a pipe inside the text survives', $why[0]['text'], 'Rooms | suites and villas' );

$why = roova_about_why( "Windows line\r\nendings | work\r\n" );
check( 'Windows line endings split too', count( $why ), 2 );

check( 'an empty field is an empty list', roova_about_why( '' ), array() );

// --- Our services ----------------------------------------------------------

$services = roova_about_services( "crown | VIP rewards | Climb the tiers.", $known );
check( 'a known icon is used', $services[0]['icon'], 'crown' );
check( 'and the title follows it', $services[0]['title'], 'VIP rewards' );
check( 'and the text', $services[0]['text'], 'Climb the tiers.' );

$services = roova_about_services( "Crown | VIP rewards | Climb the tiers.", $known );
check( 'icon names are not case sensitive', $services[0]['icon'], 'crown' );

$services = roova_about_services( "Airport transfer | We meet you at arrivals.", $known );
check( 'two parts with no icon is title and text', $services[0]['title'], 'Airport transfer' );
check( 'with the neutral tick', $services[0]['icon'], 'check-circle' );

$services = roova_about_services( "rocket | Fast check-in | Under five minutes.", $known );
check( 'an unknown icon is read as the title, never lost', $services[0]['title'], 'rocket' );
check( 'its text keeps the rest', $services[0]['text'], 'Fast check-in | Under five minutes.' );
check( 'and gets the tick', $services[0]['icon'], 'check-circle' );

$services = roova_about_services( " | Laundry | Same day.", $known );
check( 'an empty icon slot is dropped', $services[0]['title'], 'Laundry' );
check( 'and the text kept', $services[0]['text'], 'Same day.' );

$services = roova_about_services( "headset", $known );
check( 'a lone word that is an icon name is still a title', $services[0]['title'], 'headset' );

$services = roova_about_services( "crown | Gold", $known );
check( 'icon and title with no text', $services[0], array( 'icon' => 'crown', 'title' => 'Gold', 'text' => '' ) );

check( 'an empty field is an empty grid', roova_about_services( "\n\n", $known ), array() );

// --- Paragraphs ------------------------------------------------------------

check( 'one block is one paragraph', roova_about_paragraphs( 'We run hotels.' ), array( 'We run hotels.' ) );
check( 'a blank line starts another', roova_about_paragraphs( "First.\n\nSecond." ), array( 'First.', 'Second.' ) );
check( 'a single break is folded into a space', roova_about_paragraphs( "One\nline." ), array( 'One line.' ) );
check( 'blank lines with spaces on them count', roova_about_paragraphs( "A.\r\n  \r\nB." ), array( 'A.', 'B.' ) );
check( 'several blank lines make one break', roova_about_paragraphs( "A.\n\n\n\nB." ), array( 'A.', 'B.' ) );
check( 'empty text is no paragraphs', roova_about_paragraphs( '' ), array() );

printf( "\n%d checks, %d failures\n", $checks, $failures );
exit( $failures > 0 ? 1 : 0 );

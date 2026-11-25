<?php
/**
 * Template Name: Destination
 *
 * One town: its photograph, the hotels roova keeps in it, the landmarks guests
 * go out for, and all of them on a map.
 *
 * Its own document rather than header.php + footer.php — the design gives the
 * page a navy header, and that header is the contact page's own function, which
 * hotel pages already wear too. One bar, three callers.
 *
 * Which destination is read from ?roova_dest= and nowhere else; see
 * roova_destination_page_term(). With none, the page offers the whole list.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

$roova_wc   = roova_has_woocommerce() && function_exists( 'roova_destination_page_term' );
$roova_term = $roova_wc ? roova_destination_page_term() : null;

if ( $roova_term ) {
	$roova_criteria = roova_destination_criteria( $roova_term );
	$roova_results  = roova_search_hotels( $roova_criteria );

	$roova_all_landmarks = roova_destination_landmarks( $roova_term );
	$roova_landmarks     = roova_filter_landmarks_by_category(
		$roova_all_landmarks,
		roova_destination_landmark_filter()
	);

	/*
	 * The map gets the *whole* town — every hotel and every landmark in it —
	 * not the filtered list the cards above it show (asked for directly). The
	 * category pills narrow what a guest is reading about; the map underneath
	 * stays the picture of where everything is.
	 */
	$roova_places = roova_destination_map_places( $roova_results, $roova_all_landmarks );
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'roova-page-white roova-destination-page' ); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#roova-content"><?php esc_html_e( 'Skip to content', 'roova' ); ?></a>

<?php roova_contact_page_header(); ?>

<main id="roova-content" class="roova-dp">

	<?php if ( $roova_term ) : ?>

		<?php roova_destination_hero( $roova_term ); ?>

		<div class="roova-dp__inner">
			<?php if ( function_exists( 'woocommerce_output_all_notices' ) ) : ?>
				<div class="roova-notices"><?php woocommerce_output_all_notices(); ?></div>
			<?php endif; ?>

			<?php roova_destination_hotels( $roova_term, $roova_criteria, $roova_results ); ?>

			<?php roova_destination_landmarks_section( $roova_term, $roova_all_landmarks, $roova_landmarks ); ?>

			<?php roova_destination_map_section( $roova_term, $roova_places ); ?>

			<?php
			// Anything typed into the page editor renders below the sections.
			while ( have_posts() ) :
				the_post();
				if ( '' !== trim( get_the_content() ) ) :
					?>
					<div class="roova-prose roova-dp__content"><?php the_content(); ?></div>
					<?php
				endif;
			endwhile;
			?>
		</div>

	<?php else : ?>

		<div class="roova-dp__inner roova-dp__inner--bare">
			<?php
			if ( $roova_wc ) {
				roova_destination_chooser();
			} else {
				echo '<p class="roova-empty">' . esc_html__( 'Destinations need WooCommerce.', 'roova' ) . '</p>';
			}
			?>
		</div>

	<?php endif; ?>

<?php
/*
 * footer.php opens with </main> and closes the document, so it is the page's
 * whole footer from here. The full cream footer rather than the slim one the
 * search and contact pages wear: this is a browsing page, and its three menu
 * columns are the way on to the rest of the site.
 */
get_footer();

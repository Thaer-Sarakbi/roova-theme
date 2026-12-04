<?php
/**
 * Template Name: About us
 *
 * Who Roova Holidays is and the group behind it. Every word is a Customizer
 * setting under "About page"; see inc/about.php.
 *
 * Its own <head> and the shared navy header (roova_contact_page_header(), the
 * bar the contact, destination and hotel pages wear), then footer.php — the
 * destination page's arrangement, and for its reason: this is a browsing page,
 * and the footer's three menu columns are the way on.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'roova-page-white roova-about-page' ); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#roova-content"><?php esc_html_e( 'Skip to content', 'roova' ); ?></a>

<?php roova_contact_page_header(); ?>

<main id="roova-content" class="roova-ap">

	<?php roova_about_hero(); ?>

	<div class="roova-ap__inner">
		<?php roova_about_who(); ?>
		<?php roova_about_why_section(); ?>
	</div>

	<?php roova_about_vision(); ?>

	<div class="roova-ap__inner roova-ap__inner--last">
		<?php roova_about_services_section(); ?>

		<?php
		// Anything typed into the page editor renders above the closing panel.
		while ( have_posts() ) :
			the_post();
			if ( '' !== trim( get_the_content() ) ) :
				?>
				<div class="roova-prose roova-ap__content"><?php the_content(); ?></div>
				<?php
			endif;
		endwhile;
		?>

		<?php roova_about_cta(); ?>
	</div>

<?php
// footer.php opens with </main> and closes the document.
get_footer();

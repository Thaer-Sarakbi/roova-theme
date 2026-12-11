<?php
/**
 * Template Name: Contact us
 *
 * The desk: the ways to reach the company, where its office is, and when it is
 * open.
 *
 * Its own document rather than header.php + footer.php — the eighth page in the
 * theme to print one, for the reason the search results page does: the design
 * gives it a navy band of its own. That band still carries the Primary menu,
 * the account button and the hamburger, so a guest who arrives here from a
 * search engine can reach the rest of the site.
 *
 * Everything on the page is a Customizer setting, under Roova hotel theme →
 * Contact page and → Social links. See inc/contact.php.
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

<body <?php body_class( 'roova-page-white roova-contact-page' ); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#roova-content"><?php esc_html_e( 'Skip to content', 'roova' ); ?></a>

<?php roova_contact_page_header(); ?>

<main id="roova-content">
	<?php roova_contact_hero(); ?>

	<div class="roova-cp__inner">
		<?php if ( function_exists( 'woocommerce_output_all_notices' ) ) : ?>
			<div class="roova-notices"><?php woocommerce_output_all_notices(); ?></div>
		<?php endif; ?>

		<?php roova_contact_channels_row(); ?>
		<?php roova_contact_office(); ?>

		<?php
		// Anything typed into the page editor renders between the office panel
		// and the social row — a legal notice, a company registration number,
		// a form from a plugin.
		while ( have_posts() ) :
			the_post();
			if ( '' !== trim( get_the_content() ) ) :
				?>
				<div class="roova-prose roova-cp__content"><?php the_content(); ?></div>
				<?php
			endif;
		endwhile;
		?>

		<?php roova_contact_follow(); ?>
	</div>
</main>

<?php roova_site_footer(); ?>

<?php wp_footer(); ?>
</body>
</html>

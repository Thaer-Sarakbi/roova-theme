<?php
/**
 * Template Name: Join us
 *
 * The careers page: the hero, the benefits, the open roles and how hiring
 * works, then the apply popup. See inc/careers.php.
 *
 * A role's own URL (/join-us/{role}/) is routed here too, by
 * roova_careers_template(), and draws the same page with that role's popup
 * open — so the shared link lands on the page and not on a bare post.
 *
 * Built like the About page: its own <head>, the shared navy header, then
 * footer.php, which opens with </main>.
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

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#roova-content"><?php esc_html_e( 'Skip to content', 'roova' ); ?></a>

<?php roova_contact_page_header(); ?>

<main id="roova-content" class="roova-cr">

	<?php roova_careers_hero(); ?>

	<div class="roova-cr__inner roova-cr__inner--top">
		<?php roova_careers_perks(); ?>
	</div>

	<?php // Open roles sit on their own full-width band. ?>
	<div class="roova-cr__band">
		<div class="roova-cr__inner">
			<?php roova_careers_roles(); ?>
		</div>
	</div>

	<div class="roova-cr__inner roova-cr__inner--bottom">
		<?php roova_careers_steps(); ?>

		<?php
		// The page editor's content, below the steps — only on the page itself,
		// not on a role's URL, where the loop holds the role.
		if ( is_page() ) :
			while ( have_posts() ) :
				the_post();
				if ( '' !== trim( get_the_content() ) ) :
					?>
					<div class="roova-prose roova-cr__content"><?php the_content(); ?></div>
					<?php
				endif;
			endwhile;
		endif;
		?>
	</div>

	<?php roova_careers_popup(); ?>

<?php
// footer.php opens with </main> and closes the document.
get_footer();

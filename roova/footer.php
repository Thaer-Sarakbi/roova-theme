<?php
/**
 * Site footer. The markup is roova_site_footer() in inc/footer.php, shared
 * with the search results and contact pages, which print their own documents.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<?php roova_site_footer(); ?>

<?php roova_room_modal(); ?>
<?php wp_footer(); ?>
</body>
</html>

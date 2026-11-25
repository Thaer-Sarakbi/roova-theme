<?php
/**
 * The towns, as a sitemap in WordPress's own sitemap index (wp-sitemap.xml).
 *
 * Only used when no SEO plugin has replaced WordPress's sitemaps — with Yoast
 * the towns go into its page sitemap instead (inc/seo.php). Required from the
 * `wp_sitemaps_init` callback, the one moment WP_Sitemaps_Provider is certain
 * to exist.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * Destination pages sitemap provider.
 */
class Roova_Sitemaps_Destinations extends WP_Sitemaps_Provider {

	public function __construct() {
		$this->name        = 'roovadestinations';
		$this->object_type = 'roovadestinations';
	}

	/**
	 * @param int    $page_num       Page of the sitemap.
	 * @param string $object_subtype Unused.
	 * @return array[]
	 */
	public function get_url_list( $page_num, $object_subtype = '' ) {
		if ( (int) $page_num > 1 ) {
			return array();
		}

		$list = array();
		foreach ( roova_seo_destination_urls() as $url ) {
			$list[] = array( 'loc' => $url );
		}

		return $list;
	}

	/**
	 * @param string $object_subtype Unused.
	 * @return int
	 */
	public function get_max_num_pages( $object_subtype = '' ) {
		return roova_seo_destination_urls() ? 1 : 0;
	}
}

<?php
/**
 * What search engines are told about the site — and only the parts an SEO
 * plugin cannot know on its own.
 *
 * Yoast (or any SEO plugin) still owns titles, descriptions, social cards and
 * the sitemap. This file fills three holes it cannot see into, because they
 * come from how this theme is built:
 *
 * 1. Every town is one page template read with a different URL, so to a plugin
 *    all twenty are "Destination". Each gets its own title, description,
 *    canonical URL, social image and sitemap entry here.
 * 2. Rooms are products, so a plugin lists them in the sitemap — but every room
 *    URL redirects to its hotel. They are taken back out.
 * 3. A hotel is a WooCommerce product to a plugin, so nothing says "Hotel" to
 *    Google. The address, pin, phone, prices, amenities and reviews the theme
 *    already stores are printed as schema.org Hotel data.
 *
 * Without an SEO plugin the title, canonical and meta description for a town
 * are still set, through WordPress's own filters, so the pages do not collapse
 * back into one.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Pure helpers
 * ---------------------------------------------------------------------- */

/**
 * Text cut to a search snippet's length, at a word, with an ellipsis.
 *
 * @param string $text Plain or HTML text.
 * @param int    $max  Maximum characters.
 * @return string
 */
function roova_seo_trim( $text, $max = 155 ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );

	if ( '' === $text || mb_strlen( $text ) <= $max ) {
		return $text;
	}

	$cut   = mb_substr( $text, 0, $max - 1 );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $max * 0.6 ) {
		$cut = mb_substr( $cut, 0, $space );
	}

	// A regex, not rtrim(): rtrim works on bytes and would split a multibyte dash.
	return preg_replace( '/[\s,.;:\-\x{2013}\x{2014}]+$/u', '', $cut ) . "\u{2026}";
}

/**
 * The search title for a town: "Budget Hotels in Ampang | Hotel Murah Ampang".
 *
 * Both the English and the Malay phrase, because Search Console showed guests
 * searching by area in both ("budget hotel ampang", "hotel murah ampang").
 *
 * The site name and separator are the SEO plugin's to add; this is only the
 * part that replaces the page's own title.
 *
 * @param string $name Destination name.
 * @return string
 */
function roova_destination_seo_title( $name ) {
	/* translators: %1$s: destination name, e.g. "Ampang". Keep the local-language phrase guests search with. */
	return sprintf( __( 'Budget Hotels in %1$s | Hotel Murah %1$s', 'roova' ), html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ) );
}

/**
 * The meta description for a town.
 *
 * The town's own description when the client has written one worth quoting;
 * otherwise a sentence built from facts the page really carries — never a
 * claim about prices or ratings nobody has checked.
 *
 * @param string $name        Destination name.
 * @param string $description The term's description.
 * @param int    $count       Published hotels in it.
 * @return string
 */
function roova_destination_seo_description( $name, $description, $count ) {
	$own = roova_seo_trim( $description );
	if ( mb_strlen( $own ) >= 50 ) {
		return $own;
	}

	$name  = html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' );
	$count = (int) $count;

	if ( $count > 0 ) {
		return sprintf(
			/* translators: 1: number of hotels, 2: destination name. */
			_n(
				'%1$d hotel in %2$s. Compare rooms and prices for your dates, see what is nearby on the map, and book online in minutes.',
				'%1$d hotels in %2$s. Compare rooms and prices for your dates, see what is nearby on the map, and book online in minutes.',
				$count,
				'roova'
			),
			$count,
			$name
		);
	}

	return sprintf(
		/* translators: %s: destination name. */
		__( 'Hotels in %s. Compare rooms and prices for your dates, see what is nearby on the map, and book online in minutes.', 'roova' ),
		$name
	);
}

/**
 * A price range for schema.org: "MYR 89 - 159", or "MYR 89" for one price.
 *
 * @param float[] $prices   Nightly rates.
 * @param string  $currency ISO currency code.
 * @return string '' when there are no prices.
 */
function roova_seo_price_range( $prices, $currency ) {
	$prices = array_values( array_filter( array_map( 'floatval', (array) $prices ), function ( $p ) {
		return $p > 0;
	} ) );

	if ( ! $prices ) {
		return '';
	}

	$fmt = function ( $n ) {
		return ( floor( $n ) == $n ) ? number_format( $n, 0, '.', '' ) : number_format( $n, 2, '.', '' ); // phpcs:ignore Universal.Operators.StrictComparisons
	};

	$min = min( $prices );
	$max = max( $prices );
	$cur = $currency ? $currency . ' ' : '';

	return $min === $max ? $cur . $fmt( $min ) : $cur . $fmt( $min ) . ' - ' . $fmt( $max );
}

/**
 * A time as schema.org wants it, "14:00", from however the client typed it.
 *
 * The Hotel Details fields hold "02:00 PM" on the live site and "15:00" on a
 * fresh install, so both are read. Anything else ("after lunch") is ''.
 *
 * @param string $value Time as stored.
 * @return string HH:MM in 24-hour time, or ''.
 */
function roova_seo_time( $value ) {
	if ( ! preg_match( '/^\s*(\d{1,2}):(\d{2})\s*([ap]\.?m\.?)?\s*$/i', (string) $value, $m ) ) {
		return '';
	}

	$hour   = (int) $m[1];
	$minute = (int) $m[2];
	$period = isset( $m[3] ) ? strtolower( $m[3][0] ) : '';

	if ( $minute > 59 || ( $period && ( $hour < 1 || $hour > 12 ) ) || ( ! $period && $hour > 23 ) ) {
		return '';
	}

	if ( 'p' === $period && $hour < 12 ) {
		$hour += 12;
	} elseif ( 'a' === $period && 12 === $hour ) {
		$hour = 0;
	}

	return sprintf( '%02d:%02d', $hour, $minute );
}

/**
 * The schema.org Hotel node for a hotel, from plain data.
 *
 * Pure: everything is handed in, so the tests can check what is and is not
 * claimed. A field with nothing behind it is left out, never sent empty — and
 * the rating is only sent when real reviews on this site stand behind it, not
 * the stand-in score typed on the Hotel Details tab.
 *
 * @param array $hotel name, url, description, images[], address, locality,
 *                     country, lat, lng, phone, prices[], currency,
 *                     amenities[], stars, checkin, checkout, rating,
 *                     review_count.
 * @return array|null Null without a name and URL.
 */
function roova_hotel_schema_data( $hotel ) {
	$hotel = array_merge( array(
		'name'         => '',
		'url'          => '',
		'description'  => '',
		'images'       => array(),
		'address'      => '',
		'locality'     => '',
		'country'      => '',
		'lat'          => '',
		'lng'          => '',
		'phone'        => '',
		'prices'       => array(),
		'currency'     => '',
		'amenities'    => array(),
		'stars'        => 0,
		'checkin'      => '',
		'checkout'     => '',
		'rating'       => 0,
		'review_count' => 0,
	), (array) $hotel );

	$name = trim( html_entity_decode( (string) $hotel['name'], ENT_QUOTES, 'UTF-8' ) );
	$url  = trim( (string) $hotel['url'] );

	if ( '' === $name || '' === $url ) {
		return null;
	}

	$data = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'Hotel',
		'@id'              => $url . '#hotel',
		'name'             => $name,
		'url'              => $url,
		'mainEntityOfPage' => array( '@id' => $url ),
	);

	$description = roova_seo_trim( $hotel['description'], 300 );
	if ( '' !== $description ) {
		$data['description'] = $description;
	}

	$images = array_values( array_unique( array_filter( array_map( 'strval', (array) $hotel['images'] ) ) ) );
	if ( $images ) {
		$data['image'] = array_slice( $images, 0, 10 );
	}

	$address = array_filter( array(
		'streetAddress'   => trim( preg_replace( '/\s+/', ' ', (string) $hotel['address'] ) ),
		'addressLocality' => trim( html_entity_decode( (string) $hotel['locality'], ENT_QUOTES, 'UTF-8' ) ),
		'addressCountry'  => trim( (string) $hotel['country'] ),
	) );
	if ( isset( $address['streetAddress'] ) || isset( $address['addressLocality'] ) ) {
		$data['address'] = array( '@type' => 'PostalAddress' ) + $address;
	}

	if ( is_numeric( $hotel['lat'] ) && is_numeric( $hotel['lng'] ) ) {
		$data['geo'] = array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => (float) $hotel['lat'],
			'longitude' => (float) $hotel['lng'],
		);
	}

	$phone = trim( (string) $hotel['phone'] );
	if ( '' !== $phone && preg_match( '/\d/', $phone ) ) {
		$data['telephone'] = $phone;
	}

	$range = roova_seo_price_range( $hotel['prices'], $hotel['currency'] );
	if ( '' !== $range ) {
		$data['priceRange'] = $range;
	}
	if ( $hotel['currency'] ) {
		$data['currenciesAccepted'] = (string) $hotel['currency'];
	}

	$stars = (float) $hotel['stars'];
	if ( $stars > 0 && $stars <= 5 ) {
		$data['starRating'] = array(
			'@type'       => 'Rating',
			'ratingValue' => $stars,
		);
	}

	foreach ( array( 'checkin' => 'checkinTime', 'checkout' => 'checkoutTime' ) as $key => $prop ) {
		$time = roova_seo_time( $hotel[ $key ] );
		if ( '' !== $time ) {
			$data[ $prop ] = $time;
		}
	}

	$amenities = array();
	foreach ( (array) $hotel['amenities'] as $amenity ) {
		$amenity = trim( html_entity_decode( (string) $amenity, ENT_QUOTES, 'UTF-8' ) );
		if ( '' !== $amenity ) {
			$amenities[ strtolower( $amenity ) ] = $amenity;
		}
	}
	if ( $amenities ) {
		$data['amenityFeature'] = array();
		foreach ( $amenities as $amenity ) {
			$data['amenityFeature'][] = array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => $amenity,
				'value' => true,
			);
		}
	}

	$count  = (int) $hotel['review_count'];
	$rating = (float) $hotel['rating'];
	if ( $count > 0 && $rating > 0 && $rating <= 5 ) {
		$data['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => round( $rating, 1 ),
			'reviewCount' => $count,
			'bestRating'  => 5,
			'worstRating' => 1,
		);
	}

	return $data;
}

/**
 * Destination sitemap entries, as the <url> elements Yoast's sitemap expects.
 *
 * @param string[] $urls Absolute URLs.
 * @return string
 */
function roova_seo_sitemap_xml( $urls ) {
	$xml = '';
	foreach ( (array) $urls as $url ) {
		$xml .= "\t<url>\n\t\t<loc>" . htmlspecialchars( (string) $url, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . "</loc>\n\t</url>\n";
	}
	return $xml;
}

/* -------------------------------------------------------------------------
 * What this request is about
 * ---------------------------------------------------------------------- */

/**
 * Is an SEO plugin printing the head's metadata?
 *
 * @return bool
 */
function roova_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );

	/**
	 * Filter whether an SEO plugin is handling titles and meta descriptions.
	 *
	 * @param bool $active
	 */
	return (bool) apply_filters( 'roova_seo_plugin_active', $active );
}

/**
 * The town this request is the destination page for, or null.
 *
 * @return WP_Term|null
 */
function roova_seo_destination() {
	static $term = false;

	if ( false === $term ) {
		$term = ( function_exists( 'roova_is_destination_page' ) && roova_is_destination_page() )
			? roova_destination_page_term()
			: null;
	}

	return $term;
}

/**
 * Title, description, canonical and image for the town on this request.
 *
 * @return array|null title, description, canonical, image_id.
 */
function roova_seo_destination_meta() {
	static $meta = false;

	if ( false !== $meta ) {
		return $meta;
	}

	$term = roova_seo_destination();
	if ( ! $term ) {
		$meta = null;
		return $meta;
	}

	$meta = array(
		'title'       => roova_destination_seo_title( $term->name ),
		'description' => roova_destination_seo_description(
			$term->name,
			$term->description,
			roova_destination_hotel_count( $term->term_id )
		),
		'canonical'   => roova_destination_canonical_url( $term ),
		'image_id'    => absint( get_term_meta( $term->term_id, 'roova_image_id', true ) ),
	);

	/**
	 * Filter what search engines are told about a destination page.
	 *
	 * @param array   $meta title, description, canonical, image_id.
	 * @param WP_Term $term Destination term.
	 */
	$meta = apply_filters( 'roova_destination_seo_meta', $meta, $term );

	return $meta;
}

/* -------------------------------------------------------------------------
 * 1. A page per town
 * ---------------------------------------------------------------------- */

/**
 * Yoast: the town's title in place of the page's, inside the client's own
 * title template — so the separator and site name stay whatever they chose.
 *
 * @param array $replacements Yoast replacement variables.
 * @return array
 */
function roova_seo_yoast_replacements( $replacements ) {
	$meta = roova_seo_destination_meta();
	if ( $meta ) {
		$replacements['%%title%%'] = $meta['title'];
	}
	return $replacements;
}
add_filter( 'wpseo_replacements', 'roova_seo_yoast_replacements' );

/**
 * @param string $description Yoast's description.
 * @return string
 */
function roova_seo_yoast_description( $description ) {
	$meta = roova_seo_destination_meta();
	return $meta ? $meta['description'] : $description;
}
add_filter( 'wpseo_metadesc', 'roova_seo_yoast_description' );
add_filter( 'wpseo_opengraph_desc', 'roova_seo_yoast_description' );
add_filter( 'wpseo_twitter_description', 'roova_seo_yoast_description' );

/**
 * @param string $url Yoast's canonical.
 * @return string
 */
function roova_seo_yoast_canonical( $url ) {
	$meta = roova_seo_destination_meta();
	return ( $meta && $meta['canonical'] ) ? $meta['canonical'] : $url;
}
add_filter( 'wpseo_canonical', 'roova_seo_yoast_canonical' );
add_filter( 'wpseo_opengraph_url', 'roova_seo_yoast_canonical' );

/**
 * The town's tile photograph as its social card.
 *
 * @param object $container Yoast's Images container.
 */
function roova_seo_yoast_image( $container ) {
	$meta = roova_seo_destination_meta();
	if ( $meta && $meta['image_id'] && is_object( $container ) && method_exists( $container, 'add_image_by_id' ) ) {
		$container->add_image_by_id( $meta['image_id'] );
	}
}
add_action( 'wpseo_add_opengraph_images', 'roova_seo_yoast_image' );

/**
 * Without an SEO plugin: the town in the document title.
 *
 * @param array $parts Title parts.
 * @return array
 */
function roova_seo_document_title( $parts ) {
	$meta = roova_seo_destination_meta();
	if ( $meta ) {
		$parts['title'] = $meta['title'];
	}
	return $parts;
}
add_filter( 'document_title_parts', 'roova_seo_document_title' );

/**
 * Without an SEO plugin: the town's own canonical, not the bare page's.
 *
 * @param string $url Canonical URL.
 * @return string
 */
function roova_seo_core_canonical( $url ) {
	$meta = roova_seo_destination_meta();
	return ( $meta && $meta['canonical'] ) ? $meta['canonical'] : $url;
}
add_filter( 'get_canonical_url', 'roova_seo_core_canonical' );

/**
 * Without an SEO plugin: a meta description for the town.
 */
function roova_seo_core_description() {
	if ( roova_seo_plugin_active() ) {
		return;
	}

	$meta = roova_seo_destination_meta();
	if ( $meta && '' !== $meta['description'] ) {
		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $meta['description'] ) );
	}
}
add_action( 'wp_head', 'roova_seo_core_description', 1 );

/* -------------------------------------------------------------------------
 * 2. The sitemap: towns in, rooms out
 * ---------------------------------------------------------------------- */

/**
 * Every published room's ID.
 *
 * @return int[]
 */
function roova_seo_room_ids() {
	static $ids = null;

	if ( null === $ids ) {
		$query = new WP_Query( array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => 'room',
				),
			),
		) );
		$ids   = array_map( 'absint', $query->posts );
	}

	return $ids;
}

/**
 * The canonical URL of every town that has a hotel in it.
 *
 * @return string[]
 */
function roova_seo_destination_urls() {
	if ( ! function_exists( 'roova_get_destinations' ) || ! function_exists( 'roova_destination_canonical_url' ) ) {
		return array();
	}

	$urls = array();
	foreach ( roova_get_destinations( true ) as $destination ) {
		$url = roova_destination_canonical_url( $destination['term'] );
		if ( $url ) {
			$urls[] = $url;
		}
	}

	return $urls;
}

/**
 * Yoast: rooms are not pages, so they are not in the sitemap.
 *
 * @param int[] $ids Excluded post IDs.
 * @return int[]
 */
function roova_seo_yoast_exclude_rooms( $ids ) {
	return array_merge( (array) $ids, roova_seo_room_ids() );
}
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', 'roova_seo_yoast_exclude_rooms' );

/**
 * Yoast: the towns are added to the page sitemap, beside the page they live on.
 *
 * @param string $content Extra <url> entries.
 * @return string
 */
function roova_seo_yoast_sitemap_towns( $content ) {
	return $content . roova_seo_sitemap_xml( roova_seo_destination_urls() );
}
add_filter( 'wpseo_sitemap_page_content', 'roova_seo_yoast_sitemap_towns' );

/**
 * WordPress's own sitemap: rooms out.
 *
 * @param array  $args      WP_Query arguments.
 * @param string $post_type Post type.
 * @return array
 */
function roova_seo_core_sitemap_rooms( $args, $post_type ) {
	if ( 'product' === $post_type ) {
		$args['tax_query']   = isset( $args['tax_query'] ) ? (array) $args['tax_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		$args['tax_query'][] = array(
			'taxonomy' => 'product_type',
			'field'    => 'slug',
			'terms'    => 'room',
			'operator' => 'NOT IN',
		);
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'roova_seo_core_sitemap_rooms', 10, 2 );

/**
 * WordPress's own sitemap: the towns, as a sitemap of their own.
 *
 * @param WP_Sitemaps $sitemaps The sitemaps object.
 */
function roova_seo_core_sitemap_towns( $sitemaps ) {
	if ( ! class_exists( 'WP_Sitemaps_Provider' ) || ! is_object( $sitemaps ) || empty( $sitemaps->registry ) ) {
		return;
	}

	require_once ROOVA_DIR . 'inc/class-roova-sitemaps-destinations.php';
	$sitemaps->registry->add_provider( 'roovadestinations', new Roova_Sitemaps_Destinations() );
}
add_action( 'wp_sitemaps_init', 'roova_seo_core_sitemap_towns' );

/* -------------------------------------------------------------------------
 * 2b. Pages that are doors, not destinations
 *
 * The cart, checkout, My account and the two sign-in pages are steps in a
 * booking, not answers to a search; the shop is the hotel list "Find a room"
 * already is, under the title "Shop". The category, tag and brand archives are
 * the same list again, cut thinner. All of them are noindexed and left out of
 * both sitemaps. They are still followed, so their links still count.
 * ---------------------------------------------------------------------- */

/**
 * Taxonomies whose archives are kept out of search.
 *
 * @return string[]
 */
function roova_seo_hidden_taxonomies() {
	return (array) apply_filters( 'roova_seo_hidden_taxonomies', array( 'product_cat', 'product_tag', 'product_brand' ) );
}

/**
 * Post types kept out of the sitemap (MailPoet's subscription and captcha pages).
 *
 * @return string[]
 */
function roova_seo_hidden_post_types() {
	return (array) apply_filters( 'roova_seo_hidden_post_types', array( 'mailpoet_page' ) );
}

/**
 * IDs of the utility pages: cart, checkout, My account, shop, sign in, sign up.
 *
 * @return int[]
 */
function roova_seo_utility_page_ids() {
	$ids = array();

	if ( function_exists( 'wc_get_page_id' ) ) {
		foreach ( array( 'cart', 'checkout', 'myaccount', 'shop' ) as $page ) {
			$ids[] = (int) wc_get_page_id( $page );
		}
	}

	if ( function_exists( 'roova_auth_page_id' ) ) {
		$ids[] = roova_auth_page_id( 'signin' );
		$ids[] = roova_auth_page_id( 'signup' );
	}

	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ), function ( $id ) {
		return $id > 0;
	} ) ) );

	return array_map( 'intval', (array) apply_filters( 'roova_seo_utility_page_ids', $ids ) );
}

/**
 * Whether this request is one of the pages kept out of search.
 *
 * @return bool
 */
function roova_seo_is_hidden_request() {
	if ( is_admin() ) {
		return false;
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}

	if ( is_page() && in_array( (int) get_queried_object_id(), roova_seo_utility_page_ids(), true ) ) {
		return true;
	}

	if ( function_exists( 'roova_is_auth_page' ) && roova_is_auth_page() ) {
		return true;
	}

	foreach ( roova_seo_hidden_taxonomies() as $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) && is_tax( $taxonomy ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Yoast: noindex, follow.
 *
 * @param string $robots Robots value.
 * @return string
 */
function roova_seo_yoast_robots( $robots ) {
	return roova_seo_is_hidden_request() ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'roova_seo_yoast_robots' );

/**
 * WordPress's own robots tag, for a site with no SEO plugin.
 *
 * @param array $robots Directives.
 * @return array
 */
function roova_seo_core_robots( $robots ) {
	if ( roova_seo_is_hidden_request() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'], $robots['max-image-preview'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'roova_seo_core_robots' );

/**
 * Yoast: the utility pages leave the page sitemap.
 *
 * @param int[] $ids Excluded post IDs.
 * @return int[]
 */
function roova_seo_yoast_exclude_pages( $ids ) {
	return array_merge( (array) $ids, roova_seo_utility_page_ids() );
}
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', 'roova_seo_yoast_exclude_pages' );

/**
 * Yoast: the shop is also printed as the product sitemap's archive link.
 *
 * @param string|false $link      Archive URL.
 * @param string       $post_type Post type.
 * @return string|false
 */
function roova_seo_yoast_archive_link( $link, $post_type ) {
	return 'product' === $post_type ? false : $link;
}
add_filter( 'wpseo_sitemap_post_type_archive_link', 'roova_seo_yoast_archive_link', 10, 2 );

/**
 * Yoast: whole post types out.
 *
 * @param bool   $excluded  Whether excluded.
 * @param string $post_type Post type.
 * @return bool
 */
function roova_seo_yoast_exclude_post_type( $excluded, $post_type ) {
	return in_array( $post_type, roova_seo_hidden_post_types(), true ) ? true : $excluded;
}
add_filter( 'wpseo_sitemap_exclude_post_type', 'roova_seo_yoast_exclude_post_type', 10, 2 );

/**
 * Yoast: whole taxonomies out.
 *
 * @param bool   $excluded Whether excluded.
 * @param string $taxonomy Taxonomy.
 * @return bool
 */
function roova_seo_yoast_exclude_taxonomy( $excluded, $taxonomy ) {
	return in_array( $taxonomy, roova_seo_hidden_taxonomies(), true ) ? true : $excluded;
}
add_filter( 'wpseo_sitemap_exclude_taxonomy', 'roova_seo_yoast_exclude_taxonomy', 10, 2 );

/**
 * WordPress's own sitemap: the same pages, post types and taxonomies out.
 *
 * @param array  $args      WP_Query arguments.
 * @param string $post_type Post type.
 * @return array
 */
function roova_seo_core_sitemap_pages( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), roova_seo_utility_page_ids() );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'roova_seo_core_sitemap_pages', 10, 2 );

/**
 * @param array $post_types Post type objects keyed by name.
 * @return array
 */
function roova_seo_core_sitemap_post_types( $post_types ) {
	return array_diff_key( (array) $post_types, array_flip( roova_seo_hidden_post_types() ) );
}
add_filter( 'wp_sitemaps_post_types', 'roova_seo_core_sitemap_post_types' );

/**
 * @param array $taxonomies Taxonomy objects keyed by name.
 * @return array
 */
function roova_seo_core_sitemap_taxonomies( $taxonomies ) {
	return array_diff_key( (array) $taxonomies, array_flip( roova_seo_hidden_taxonomies() ) );
}
add_filter( 'wp_sitemaps_taxonomies', 'roova_seo_core_sitemap_taxonomies' );

/**
 * Yoast caches its sitemaps; empty that cache once per release so the towns
 * appear and the rooms go without waiting for a product to be saved.
 */
function roova_seo_maybe_clear_sitemap_cache() {
	if ( get_option( 'roova_seo_version' ) === ROOVA_VERSION ) {
		return;
	}

	if ( class_exists( 'WPSEO_Sitemaps_Cache' ) && method_exists( 'WPSEO_Sitemaps_Cache', 'clear' ) ) {
		WPSEO_Sitemaps_Cache::clear();
	}

	update_option( 'roova_seo_version', ROOVA_VERSION );
}
add_action( 'admin_init', 'roova_seo_maybe_clear_sitemap_cache' );

/* -------------------------------------------------------------------------
 * 3. A hotel says it is a hotel
 * ---------------------------------------------------------------------- */

/**
 * Gather a hotel's schema data from what the theme stores.
 *
 * @param int $hotel_id Hotel product ID.
 * @return array|null
 */
function roova_hotel_schema( $hotel_id ) {
	$product = wc_get_product( $hotel_id );
	if ( ! $product || 'hotel' !== $product->get_type() ) {
		return null;
	}

	$details = roova_get_hotel_details( $hotel_id );

	$images = array();
	foreach ( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) as $image_id ) {
		$src = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
		if ( $src ) {
			$images[] = $src;
		}
	}

	$prices = array();
	foreach ( roova_get_hotel_room_ids( $hotel_id ) as $room_id ) {
		$prices[] = roova_room_rate( $room_id );
	}

	$amenities = array();
	foreach ( array_merge( roova_get_amenities( $hotel_id ), roova_get_facilities( $hotel_id ) ) as $term ) {
		$amenities[] = $term->name;
	}

	$destinations = roova_get_hotel_destinations( $hotel_id );
	$summary      = function_exists( 'roova_hotel_review_summary' ) ? roova_hotel_review_summary( $hotel_id ) : array( 'count' => 0, 'score' => 0 );
	$description  = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
	$country      = ( function_exists( 'WC' ) && WC()->countries ) ? WC()->countries->get_base_country() : '';

	$data = roova_hotel_schema_data( array(
		'name'         => $product->get_name(),
		'url'          => get_permalink( $hotel_id ),
		'description'  => $description,
		'images'       => $images,
		'address'      => $details['address'],
		'locality'     => $destinations ? $destinations[0]->name : '',
		'country'      => $country,
		'lat'          => $details['lat'],
		'lng'          => $details['lng'],
		'phone'        => $details['phone'],
		'prices'       => $prices,
		'currency'     => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
		'amenities'    => $amenities,
		'stars'        => $details['stars'],
		'checkin'      => $details['checkin_time'],
		'checkout'     => $details['checkout_time'],
		'rating'       => $summary['score'],
		'review_count' => $summary['count'],
	) );

	/**
	 * Filter the schema.org Hotel data printed on a hotel page.
	 *
	 * @param array|null $data     The node, or null to print nothing.
	 * @param int        $hotel_id Hotel product ID.
	 */
	return apply_filters( 'roova_hotel_schema', $data, $hotel_id );
}

/**
 * Print the Hotel node on a hotel page.
 *
 * Its own script block rather than a piece of Yoast's graph, so it works the
 * same with any SEO plugin or none; it points at the page through
 * mainEntityOfPage, which is the @id Yoast gives its WebPage.
 */
function roova_print_hotel_schema() {
	if ( ! is_singular( 'product' ) || ! apply_filters( 'roova_print_hotel_schema', true ) ) {
		return;
	}

	$data = roova_hotel_schema( get_queried_object_id() );
	if ( ! $data ) {
		return;
	}

	echo '<script type="application/ld+json" class="roova-schema">'
		. wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP )
		. "</script>\n";
}
add_action( 'wp_head', 'roova_print_hotel_schema', 30 );

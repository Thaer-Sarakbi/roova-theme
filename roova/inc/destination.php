<?php
/**
 * The destination page: one town, the hotels roova keeps in it, and the places
 * guests go out for while they are there.
 *
 * Every destination link on the site lands here — the homepage mosaic, the
 * coverage map, the popular searches under the hero, the breadcrumb on a hotel
 * page. "See all availability" is what goes on to the filtered results, so the
 * search page keeps its one job.
 *
 * Nothing on the page is typed into the theme. The photograph, the name and the
 * introduction are the destination term's own fields; the hotels are the hotels
 * really in it, priced for the guest's dates; the landmarks are the Landmark
 * terms put in this destination, with the category, picture, description,
 * distance and Maps link the client wrote on each one.
 *
 * Its own document rather than header.php + footer.php — the ninth page in the
 * theme to print one, and for the same reason as the rest: the design gives it
 * a navy header. That header is roova_contact_page_header(), the same function
 * the contact page and every hotel page already wear, so a fourth copy of one
 * bar cannot drift from the other three.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * The page itself
 * ---------------------------------------------------------------------- */

/**
 * Make sure there is a Destination page, with this template on it.
 *
 * Adopts whatever is already at /destination/, untrashes and republishes a page
 * that was removed, and only creates one when there is nothing to adopt — the
 * shape the checkout, account, auth, search and contact pages' own checks take,
 * and for a reason as strong as any of theirs: every destination name on the
 * site links here, so a trashed page is a dead link on the homepage.
 */
function roova_ensure_destination_page() {
	$page_id = (int) get_option( 'roova_destination_page_id' );

	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		// Re-assert the template: a page can be published with the wrong one.
		if ( 'template-destination.php' !== get_page_template_slug( $page_id ) ) {
			update_post_meta( $page_id, '_wp_page_template', 'template-destination.php' );
		}
		return;
	}

	$existing = $page_id ? get_post( $page_id ) : null;
	if ( ! $existing ) {
		$existing = get_page_by_path( 'destination' );
	}

	if ( $existing && 'page' === $existing->post_type ) {
		if ( 'trash' === $existing->post_status ) {
			// Untrashing restores the slug too, which trashing had suffixed.
			wp_untrash_post( $existing->ID );
		}

		if ( 'publish' !== get_post_status( $existing->ID ) ) {
			wp_update_post( array(
				'ID'          => $existing->ID,
				'post_status' => 'publish',
			) );
		}

		update_post_meta( $existing->ID, '_wp_page_template', 'template-destination.php' );
		update_option( 'roova_destination_page_id', $existing->ID );
		return;
	}

	$new_id = wp_insert_post( array(
		'post_title'     => __( 'Destination', 'roova' ),
		'post_name'      => 'destination',
		'post_status'    => 'publish',
		'post_type'      => 'page',
		'post_content'   => '',
		'comment_status' => 'closed',
	) );

	if ( $new_id && ! is_wp_error( $new_id ) ) {
		update_post_meta( $new_id, '_wp_page_template', 'template-destination.php' );
		update_option( 'roova_destination_page_id', $new_id );
	}
}
add_action( 'after_switch_theme', 'roova_ensure_destination_page' );

/**
 * Check again on admin load, once per release.
 *
 * `after_switch_theme` never fires for a theme uploaded over a live site, which
 * is how this theme is updated.
 */
function roova_maybe_ensure_destination_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( get_option( 'roova_destination_version' ) === ROOVA_VERSION ) {
		return;
	}

	roova_ensure_destination_page();
	roova_destination_reset_rewrites();
	update_option( 'roova_destination_version', ROOVA_VERSION );
}
add_action( 'admin_init', 'roova_maybe_ensure_destination_page' );

/* -------------------------------------------------------------------------
 * One URL per town: /destination/ampang/
 * ---------------------------------------------------------------------- */

/**
 * Should destinations get a path of their own rather than ?roova_dest=?
 *
 * Only on a site with pretty permalinks — with plain ones there is no path for
 * a rewrite rule to match, and the query string is the only URL there is.
 *
 * @return bool
 */
function roova_destination_pretty_urls() {
	$enabled = '' !== (string) get_option( 'permalink_structure' );

	/**
	 * Filter whether destination pages use /destination/{town}/ URLs.
	 *
	 * @param bool $enabled True on a site with pretty permalinks.
	 */
	return (bool) apply_filters( 'roova_destination_pretty_urls', $enabled );
}

/**
 * A town's own URL under the destination page: page URL + slug + "/".
 *
 * Pure, so the tests can hold it to one shape.
 *
 * @param string $page_url The destination page's permalink.
 * @param string $slug     Destination term slug.
 * @return string
 */
function roova_destination_path_url( $page_url, $slug ) {
	$slug = trim( (string) $slug, '/' );
	if ( '' === $slug ) {
		return (string) $page_url;
	}

	$parts = explode( '?', (string) $page_url, 2 );
	$url   = rtrim( $parts[0], '/' ) . '/' . rawurlencode( $slug ) . '/';

	return isset( $parts[1] ) ? $url . '?' . $parts[1] : $url;
}

/**
 * The one URL a town is known by — what search engines are told is canonical.
 *
 * No dates, no party, no category pill: those are views of this page, not
 * other pages.
 *
 * @param WP_Term|string $term Destination term, or a slug.
 * @return string '' when there is no destination page.
 */
function roova_destination_canonical_url( $term ) {
	$slug = is_object( $term ) ? $term->slug : (string) $term;
	$page = roova_destination_page_url();

	if ( ! $page ) {
		return '';
	}

	return roova_destination_pretty_urls()
		? roova_destination_path_url( $page, $slug )
		: add_query_arg( 'roova_dest', $slug, $page );
}

/**
 * Teach WordPress the /destination/{town}/ path.
 *
 * `pagename` rather than `page_id`, which is how WordPress routes its own pages
 * — a page_id request is one redirect_canonical() would happily "correct" back
 * to the bare page, throwing the town away.
 */
function roova_destination_rewrite_rule() {
	$page_id = roova_destination_page_id();
	if ( ! $page_id || ! roova_destination_pretty_urls() ) {
		return;
	}

	$path = get_page_uri( $page_id );
	if ( ! $path ) {
		return;
	}

	add_rewrite_rule(
		'^' . preg_quote( $path, '#' ) . '/([^/]+)/?$',
		'index.php?pagename=' . $path . '&roova_town=$matches[1]',
		'top'
	);
}
add_action( 'init', 'roova_destination_rewrite_rule' );

/**
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function roova_destination_query_vars( $vars ) {
	$vars[] = 'roova_town';
	return $vars;
}
add_filter( 'query_vars', 'roova_destination_query_vars' );

/**
 * Have WordPress rebuild its rewrite rules on the next request.
 *
 * Deleting the stored rules rather than flushing them here: when this runs
 * straight after the page was created, the rule above was not registered on
 * this request (the page did not exist at `init`), so a flush now would bake
 * in a rule set without it.
 */
function roova_destination_reset_rewrites() {
	delete_option( 'rewrite_rules' );
}
add_action( 'after_switch_theme', 'roova_destination_reset_rewrites', 20 );

/**
 * A renamed or moved destination page moves its towns with it.
 *
 * @param int $post_id Saved page.
 */
function roova_destination_page_saved( $post_id ) {
	if ( (int) $post_id === (int) get_option( 'roova_destination_page_id' ) ) {
		roova_destination_reset_rewrites();
	}
}
add_action( 'save_post_page', 'roova_destination_page_saved' );

/**
 * The destination page, when it is actually published.
 *
 * Published rather than merely pointed at: get_permalink() builds a URL for a
 * trashed page just as happily as for a live one, and this URL is printed on
 * the homepage.
 *
 * @return int Page ID, or 0.
 */
function roova_destination_page_id() {
	$page_id = (int) get_option( 'roova_destination_page_id' );

	if ( $page_id && 'publish' !== get_post_status( $page_id ) ) {
		return 0;
	}

	return $page_id;
}

/**
 * The destination page's URL, or '' when there is not one.
 *
 * Empty rather than the home page, because roova_destination_url() uses the
 * emptiness to decide: no destination page means every destination link goes
 * back to the filtered results it used to.
 *
 * @return string
 */
function roova_destination_page_url() {
	$page_id = roova_destination_page_id();

	return $page_id ? get_permalink( $page_id ) : '';
}

/**
 * Is this request the destination page?
 *
 * Matches the template rather than the stored ID, the rule
 * roova_is_search_page(), roova_is_contact_page() and roova_is_auth_page()
 * follow: a page the client rebuilt by hand and assigned the template counts.
 *
 * @return bool
 */
function roova_is_destination_page() {
	return is_page() && 'template-destination.php' === get_page_template_slug( get_queried_object_id() );
}

/* -------------------------------------------------------------------------
 * What this request is about
 * ---------------------------------------------------------------------- */

/**
 * The destination this request opened, from the URL and nowhere else.
 *
 * `roova_dest` only — never the session, for the reason
 * roova_search_page_criteria() gives: a destination remembered from last week
 * must not decide which town a page opens on today. A slug or the town's name
 * both work, so a link a client typed by hand still lands.
 *
 * @return WP_Term|null
 */
function roova_destination_page_term() {
	$taxonomy = roova_destination_taxonomy();

	if ( ! taxonomy_exists( $taxonomy ) ) {
		return null;
	}

	/*
	 * The query string first, so every link printed before 1.13.0 still
	 * lands; then the town in the path (/destination/ampang/), which is the
	 * URL the site prints now. Both are the address bar — neither is the
	 * session.
	 */
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, shareable GET.
	$requested = isset( $_GET['roova_dest'] ) ? sanitize_text_field( wp_unslash( $_GET['roova_dest'] ) ) : '';
	if ( '' === trim( $requested ) && function_exists( 'get_query_var' ) ) {
		$requested = sanitize_text_field( rawurldecode( (string) get_query_var( 'roova_town' ) ) );
	}
	$requested = trim( $requested );

	if ( '' === $requested ) {
		return null;
	}

	$term = get_term_by( 'slug', sanitize_title( $requested ), $taxonomy );
	if ( ! $term ) {
		$term = get_term_by( 'name', $requested, $taxonomy );
	}

	return ( $term instanceof WP_Term ) ? $term : null;
}

/**
 * The criteria this page's hotel list is built from.
 *
 * The dates and party as everywhere else; the destination pinned to the town
 * the page is about, whatever the session remembers.
 *
 * @param WP_Term $term Destination term.
 * @return array
 */
function roova_destination_criteria( $term ) {
	$criteria = roova_get_criteria();

	$criteria['destination'] = $term->slug;
	$criteria['hotel_id']    = 0;

	return roova_normalise_criteria( $criteria );
}

/**
 * Where the destination's map opens, as array( lat, lng ), or null.
 *
 * The term's own coordinates first, then the built-in gazetteer — the order
 * roova_map_places() uses, so the coverage map's pin and this page's map agree
 * about where a town is. A destination with neither is simply not framed by
 * hand; the map fits itself around its pins instead.
 *
 * @param WP_Term $term Destination term.
 * @return array|null array( 'lat' => float, 'lng' => float ).
 */
function roova_destination_coords( $term ) {
	$lat = trim( (string) get_term_meta( $term->term_id, 'roova_lat', true ) );
	$lng = trim( (string) get_term_meta( $term->term_id, 'roova_lng', true ) );

	if ( is_numeric( $lat ) && is_numeric( $lng ) ) {
		return array( 'lat' => (float) $lat, 'lng' => (float) $lng );
	}

	$gazetteer = roova_destination_gazetteer();
	$key       = strtolower( trim( $term->name ) );

	if ( isset( $gazetteer[ $key ] ) ) {
		return array( 'lat' => (float) $gazetteer[ $key ][1], 'lng' => (float) $gazetteer[ $key ][0] );
	}

	return null;
}

/**
 * Where "Open in Google Maps" goes for the town itself.
 *
 * The town by name, never its coordinates — the rule roova_hotel_map_url() and
 * roova_landmark_map_url() both follow, and for the same reason: a dropped pin
 * has no name and nothing to read.
 *
 * @param WP_Term $term Destination term.
 * @return string
 */
function roova_destination_map_url( $term ) {
	return add_query_arg(
		array(
			'api'   => 1,
			'query' => rawurlencode( $term->name ),
		),
		'https://www.google.com/maps/search/'
	);
}

/* -------------------------------------------------------------------------
 * The landmarks
 * ---------------------------------------------------------------------- */

/**
 * The landmarks in this destination, each read out in full.
 *
 * Landmark terms whose Destination is this one — not a hotel's Popular
 * landmarks textarea, which is a list of names typed per hotel. A landmark here
 * is described once, on its own term screen, and this page prints what is
 * there: the category, the picture, the name, the description, the distance and
 * the Maps link.
 *
 * @param WP_Term $term Destination term.
 * @return array[] roova_landmark_details() for each.
 */
function roova_destination_landmarks( $term ) {
	$landmarks = array();

	foreach ( roova_landmark_terms_for_destination( $term->term_id ) as $landmark_term ) {
		$details = roova_landmark_details( $landmark_term );

		if ( $details ) {
			$landmarks[] = $details;
		}
	}

	/**
	 * Filter the landmarks shown on a destination page.
	 *
	 * @param array[] $landmarks roova_landmark_details() for each.
	 * @param WP_Term $term      Destination term.
	 */
	return apply_filters( 'roova_destination_landmarks', $landmarks, $term );
}

/**
 * The category filter asked for in the URL, or '' for all of them.
 *
 * A query argument rather than a script, the rule the search sort and the
 * review list follow: the filter works with JavaScript blocked, and a filtered
 * page can be linked to.
 *
 * @return string Category term slug, or ''.
 */
function roova_destination_landmark_filter() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, shareable GET.
	$slug = isset( $_GET['roova_lmcat'] ) ? sanitize_title( wp_unslash( $_GET['roova_lmcat'] ) ) : '';

	return $slug;
}

/**
 * The filter pills: "All", then every category these landmarks really use.
 *
 * Built from the landmarks on the page rather than from the whole Landmark
 * category attribute, so a town with no cafes in it is not offered a Cafés pill
 * that leads to an empty grid.
 *
 * @param array[] $landmarks roova_destination_landmarks().
 * @param WP_Term $term      Destination term.
 * @return array[] Each: slug, label, count, url, active.
 */
function roova_destination_landmark_categories( $landmarks, $term ) {
	if ( ! $landmarks ) {
		return array();
	}

	$active = roova_destination_landmark_filter();
	$base   = roova_destination_url( $term );

	$counts = array();
	foreach ( $landmarks as $landmark ) {
		if ( ! $landmark['category'] ) {
			continue;
		}

		$slug = $landmark['category']->slug;

		if ( ! isset( $counts[ $slug ] ) ) {
			$counts[ $slug ] = array(
				'slug'  => $slug,
				'label' => $landmark['category']->name,
				'count' => 0,
			);
		}

		$counts[ $slug ]['count']++;
	}

	// One category and nothing else is not a choice — the pills would say the
	// same thing twice.
	if ( count( $counts ) < 2 ) {
		return array();
	}

	$pills = array(
		array(
			'slug'   => '',
			'label'  => __( 'All', 'roova' ),
			'count'  => count( $landmarks ),
			'url'    => remove_query_arg( 'roova_lmcat', $base ),
			'active' => '' === $active,
		),
	);

	foreach ( $counts as $category ) {
		$pills[] = array(
			'slug'   => $category['slug'],
			'label'  => $category['label'],
			'count'  => $category['count'],
			'url'    => add_query_arg( 'roova_lmcat', $category['slug'], $base ) . '#landmarks',
			'active' => $active === $category['slug'],
		);
	}

	return $pills;
}

/**
 * The landmarks left after the category pill the visitor chose.
 *
 * A slug matching no category shows everything rather than nothing: an invented
 * value in the address bar should not make the section look empty.
 *
 * @param array[] $landmarks roova_destination_landmarks().
 * @param string  $slug      Category slug, or ''.
 * @return array[]
 */
function roova_filter_landmarks_by_category( $landmarks, $slug ) {
	$slug = sanitize_title( $slug );

	if ( '' === $slug ) {
		return $landmarks;
	}

	$matched = array();
	foreach ( $landmarks as $landmark ) {
		if ( $landmark['category'] && $landmark['category']->slug === $slug ) {
			$matched[] = $landmark;
		}
	}

	return $matched ? $matched : $landmarks;
}

/* -------------------------------------------------------------------------
 * The map
 * ---------------------------------------------------------------------- */

/**
 * Everything that gets a pin: the hotels here, then the landmarks.
 *
 * The whole town, not the filtered list the cards above it show (asked for
 * directly): every hotel in the destination and every landmark in it. The
 * category pills narrow what a guest is reading about; the map underneath stays
 * the picture of where everything is, so picking "Cafés" does not empty it.
 *
 * A place with no coordinates is left out rather than guessed at, the rule
 * roova_map_places() follows — so a landmark can be a card up there and no
 * marker down here until someone drops its pin. Hotels keep their own marker
 * letter so the two kinds are told apart at a glance.
 *
 * @param array[] $results   roova_search_hotels() rows for this destination.
 * @param array[] $landmarks Every landmark in this destination.
 * @return array[] Each: key, kind, name, detail, lat, lng, url, marker, hotel.
 */
function roova_destination_map_places( $results, $landmarks ) {
	$places = array();
	$number = 0;

	foreach ( $results as $result ) {
		$hotel_id = absint( $result['hotel_id'] );
		$details  = roova_get_hotel_details( $hotel_id );

		if ( ! is_numeric( $details['lat'] ) || ! is_numeric( $details['lng'] ) ) {
			continue;
		}

		$detail = roova_hotel_location_label( $hotel_id );

		if ( ! empty( $result['has_availability'] ) && $result['rate'] ) {
			$detail = trim( $detail );
			$detail = $detail
				/* translators: 1: area or address, 2: nightly rate */
				? sprintf( __( '%1$s · from %2$s', 'roova' ), $detail, wp_strip_all_tags( wc_price( $result['rate'] ) ) )
				/* translators: %s: nightly rate */
				: sprintf( __( 'From %s', 'roova' ), wp_strip_all_tags( wc_price( $result['rate'] ) ) );
		}

		$places[] = array(
			'key'    => 'hotel-' . $hotel_id,
			'kind'   => __( 'Our hotel', 'roova' ),
			'name'   => get_the_title( $hotel_id ),
			'detail' => $detail,
			'lat'    => (float) $details['lat'],
			'lng'    => (float) $details['lng'],
			'url'    => roova_hotel_map_url( $hotel_id ),
			'marker' => 'R',
			'hotel'  => true,
		);
	}

	foreach ( $landmarks as $landmark ) {
		if ( '' === $landmark['lat'] || '' === $landmark['lng'] ) {
			continue;
		}

		$number++;

		$places[] = array(
			'key'    => 'landmark-' . $landmark['term']->term_id,
			'kind'   => $landmark['category_name'] ? $landmark['category_name'] : __( 'Landmark', 'roova' ),
			'name'   => $landmark['name'],
			'detail' => $landmark['distance_label'],
			'lat'    => (float) $landmark['lat'],
			'lng'    => (float) $landmark['lng'],
			'url'    => $landmark['map_url'],
			'marker' => (string) $number,
			'hotel'  => false,
		);
	}

	return $places;
}

/* -------------------------------------------------------------------------
 * The page's markup
 * ---------------------------------------------------------------------- */

/**
 * The hero: the destination's own photograph, its name and its introduction.
 *
 * The picture is the tile image the client already chose for this destination
 * on the homepage mosaic (`roova_image_id`) — one photograph per town, not two
 * to keep in step. With none, the term's colour stands behind the words, and
 * with neither the band is navy; no stock photograph is invented for a town
 * nobody has photographed yet.
 *
 * The introduction is the term's own description, which is where WordPress
 * already puts "what is this destination" — so a client writes it once, on the
 * screen they add the destination on.
 *
 * @param WP_Term $term Destination term.
 */
function roova_destination_hero( $term ) {
	$image_id = (int) get_term_meta( $term->term_id, 'roova_image_id', true );
	$color    = (string) get_term_meta( $term->term_id, 'roova_color', true );
	$intro    = trim( wp_strip_all_tags( $term->description ) );
	$hotels   = roova_destination_hotel_count( $term->term_id );
	?>
	<section class="roova-dp__hero <?php echo $image_id ? '' : 'roova-dp__hero--plain'; ?>"
		<?php echo ( ! $image_id && $color ) ? 'style="background:' . esc_attr( $color ) . '"' : ''; ?>>

		<?php if ( $image_id ) : ?>
			<div class="roova-dp__hero-media" aria-hidden="true">
				<?php roova_background_image( $image_id, '', true ); ?>
			</div>
		<?php endif; ?>

		<div class="roova-dp__hero-scrim" aria-hidden="true"></div>

		<div class="roova-dp__hero-inner">
			<nav class="roova-dp__crumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'roova' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'roova' ); ?></a>
				<span aria-hidden="true">/</span>
				<span><?php echo esc_html( $term->name ); ?></span>
			</nav>

			<h1><?php
				/* translators: %s: destination name. */
				echo esc_html( sprintf( __( 'Budget hotels in %s', 'roova' ), $term->name ) );
			?></h1>

			<?php if ( $intro ) : ?>
				<p class="roova-dp__lede"><?php echo esc_html( $intro ); ?></p>
			<?php endif; ?>

			<?php if ( $hotels ) : ?>
				<p class="roova-dp__count">
					<?php roova_the_icon( 'building', 15 ); ?>
					<?php
					printf(
						/* translators: 1: number of hotels, 2: destination name */
						esc_html( _n( '%1$s hotel in %2$s', '%1$s hotels in %2$s', $hotels, 'roova' ) ),
						esc_html( number_format_i18n( $hotels ) ),
						esc_html( $term->name )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * A section heading: the gold rule, the eyebrow, the title and an optional link.
 *
 * @param string $eyebrow Small uppercase label.
 * @param string $title   Heading.
 * @param array  $link    Optional array( 'url' => string, 'label' => string, 'external' => bool ).
 */
function roova_destination_section_head( $eyebrow, $title, $link = array() ) {
	?>
	<div class="roova-dp__head">
		<div>
			<?php
			/*
			 * Its own ruled eyebrow, not theme.css's: that one is for dark
			 * bands and paints itself cream, which on this white page is a
			 * gold rule in front of nothing. The contact page keeps a second
			 * one for the same reason.
			 */
			?>
			<span class="roova-dp__eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
			<h2><?php echo esc_html( $title ); ?></h2>
		</div>

		<?php if ( ! empty( $link['url'] ) && ! empty( $link['label'] ) ) : ?>
			<a class="roova-dp__head-link" href="<?php echo esc_url( $link['url'] ); ?>"
				<?php echo empty( $link['external'] ) ? '' : 'target="_blank" rel="noopener noreferrer"'; ?>>
				<?php echo esc_html( $link['label'] ); ?>
				<?php roova_the_icon( 'arrow-right', 15 ); ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * The hotels roova keeps in this destination.
 *
 * Deliberately the search results card, roova_search_result_card(), rather than
 * a card of this page's own: it is the card a guest comparing hotels already
 * knows, it carries the availability and the real price for their dates, and
 * one card means the two pages cannot start describing a hotel differently.
 * search.css is loaded here for exactly that reason.
 *
 * @param WP_Term $term     Destination term.
 * @param array   $criteria roova_destination_criteria().
 * @param array[] $results  roova_search_hotels() rows.
 */
function roova_destination_hotels( $term, $criteria, $results ) {
	?>
	<section class="roova-dp__section" id="hotels">
		<?php
		roova_destination_section_head(
			__( 'Our hotels', 'roova' ),
			/* translators: %s: destination name */
			sprintf( __( 'Where we put our guests in %s', 'roova' ), $term->name ),
			array(
				'url'   => roova_destination_search_url( $term ),
				'label' => __( 'See all availability', 'roova' ),
			)
		);
		?>

		<?php if ( $results ) : ?>
			<div class="roova-results">
				<?php foreach ( $results as $result ) : ?>
					<?php roova_search_result_card( $result, $criteria ); ?>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="roova-empty">
				<?php
				printf(
					/* translators: %s: destination name */
					esc_html__( 'No hotels in %s yet. Try another destination.', 'roova' ),
					esc_html( $term->name )
				);
				?>
			</p>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * One landmark's card: its picture, its category, its name, what it is, how far
 * away it is, and the way out to Google Maps.
 *
 * Every one of those is a field on the landmark's own term, and a field left
 * empty leaves its line off rather than printing a blank — the rule the contact
 * page's channels and the hotel's contact card follow.
 *
 * @param array $landmark roova_landmark_details().
 */
function roova_destination_landmark_card( $landmark ) {
	$image_id    = (int) $landmark['image_id'];
	$description = trim( wp_strip_all_tags( $landmark['description'] ) );
	?>
	<a class="roova-lm" href="<?php echo esc_url( $landmark['map_url'] ); ?>" target="_blank" rel="noopener noreferrer"
		title="<?php
			/* translators: %s: landmark name */
			echo esc_attr( sprintf( __( 'Open %s in Google Maps', 'roova' ), $landmark['name'] ) );
		?>">
		<span class="roova-lm__media">
			<?php if ( $image_id ) : ?>
				<?php echo wp_get_attachment_image( $image_id, 'roova-hotel-card', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
			<?php else : ?>
				<span class="roova-lm__placeholder" aria-hidden="true"></span>
			<?php endif; ?>

			<?php if ( $landmark['category_name'] ) : ?>
				<span class="roova-lm__kind"><?php echo esc_html( $landmark['category_name'] ); ?></span>
			<?php endif; ?>
		</span>

		<span class="roova-lm__body">
			<span class="roova-lm__name"><?php echo esc_html( $landmark['name'] ); ?></span>

			<?php if ( $description ) : ?>
				<span class="roova-lm__text"><?php echo esc_html( $description ); ?></span>
			<?php endif; ?>

			<span class="roova-lm__foot">
				<?php if ( $landmark['distance_label'] ) : ?>
					<span class="roova-lm__distance">
						<?php roova_the_icon( 'directions', 14 ); ?>
						<?php echo esc_html( $landmark['distance_label'] ); ?>
					</span>
				<?php endif; ?>

				<span class="roova-lm__map">
					<?php esc_html_e( 'View on map', 'roova' ); ?>
					<?php roova_the_icon( 'arrow-right', 14 ); ?>
				</span>
			</span>
		</span>
	</a>
	<?php
}

/**
 * "Around the hotel / Discover {town}" on a hotel page: a few of the town's
 * landmarks and a way on to the whole destination page.
 *
 * The landmarks are the Landmark terms put in the hotel's destination — the
 * same ones the destination page prints — and which three show is random on
 * every load, the rule roova_other_hotels() follows: it is a suggestion, and a
 * page cache freezing it is harmless. A hotel with no destination, or a
 * destination with no landmarks, draws nothing rather than an empty heading.
 *
 * @param int $hotel_id Hotel product ID.
 */
function roova_hotel_discover( $hotel_id ) {
	$destinations = roova_get_hotel_destinations( $hotel_id );

	if ( ! $destinations ) {
		return;
	}

	$term      = $destinations[0];
	$landmarks = roova_destination_landmarks( $term );

	if ( ! $landmarks ) {
		return;
	}

	shuffle( $landmarks );

	/**
	 * How many landmarks the hotel page shows. 0 turns the section off.
	 *
	 * @param int $count Default 3.
	 */
	$count = (int) apply_filters( 'roova_hotel_discover_count', 3 );

	if ( $count < 1 ) {
		return;
	}

	$landmarks = array_slice( $landmarks, 0, $count );
	?>
	<section class="roova-card roova-discover" id="discover">
		<?php
		roova_destination_section_head(
			__( 'Around the hotel', 'roova' ),
			/* translators: %s: destination name */
			sprintf( __( 'Discover %s', 'roova' ), $term->name )
		);
		?>

		<div class="roova-dp__landmarks">
			<?php foreach ( $landmarks as $landmark ) : ?>
				<?php roova_destination_landmark_card( $landmark ); ?>
			<?php endforeach; ?>
		</div>

		<p class="roova-discover__more">
			<a class="roova-btn roova-btn--outline" href="<?php echo esc_url( roova_destination_url( $term ) ); ?>">
				<?php
				/* translators: %s: destination name */
				echo esc_html( sprintf( __( 'Explore more in %s', 'roova' ), $term->name ) );
				?>
				<?php roova_the_icon( 'arrow-right', 15 ); ?>
			</a>
		</p>
	</section>
	<?php
}

/**
 * "Popular landmarks": the places guests go out for, filtered by category.
 *
 * Draws nothing at all for a destination with no landmarks in it — an empty
 * "nothing here yet" panel on every town of a new site is noise, not
 * information.
 *
 * @param WP_Term $term      Destination term.
 * @param array[] $all       Every landmark in this destination.
 * @param array[] $landmarks The ones left after the chosen category.
 */
function roova_destination_landmarks_section( $term, $all, $landmarks ) {
	if ( ! $landmarks ) {
		return;
	}

	$pills = roova_destination_landmark_categories( $all, $term );
	?>
	<section class="roova-dp__section" id="landmarks">
		<?php
		roova_destination_section_head(
			__( 'Popular landmarks', 'roova' ),
			__( 'What guests go out for', 'roova' )
		);
		?>

		<?php if ( $pills ) : ?>
			<div class="roova-dp__pills">
				<?php foreach ( $pills as $pill ) : ?>
					<a class="roova-dp__pill <?php echo $pill['active'] ? 'is-active' : ''; ?>"
						href="<?php echo esc_url( $pill['url'] ); ?>"
						<?php echo $pill['active'] ? 'aria-current="true"' : ''; ?>>
						<?php echo esc_html( $pill['label'] ); ?>
						<span><?php echo esc_html( number_format_i18n( $pill['count'] ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="roova-dp__landmarks">
			<?php foreach ( $landmarks as $landmark ) : ?>
				<?php roova_destination_landmark_card( $landmark ); ?>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * "On the map": the hotels and the landmarks around them, on one map.
 *
 * The left column is the whole section when the map cannot be drawn — every row
 * is a real link to that place in Google Maps, so a site with no Maps API key,
 * or a visitor with the script blocked, still gets the list and still gets out
 * to a map. With a key, assets/js/destination.js draws the pins and the rows
 * drive them instead of navigating.
 *
 * @param WP_Term $term   Destination term.
 * @param array[] $places roova_destination_map_places().
 */
function roova_destination_map_section( $term, $places ) {
	if ( ! $places ) {
		return;
	}

	$key    = roova_option( 'maps_api_key', '' );
	$coords = roova_destination_coords( $term );
	?>
	<section class="roova-dp__section" id="map">
		<?php
		roova_destination_section_head(
			__( 'On the map', 'roova' ),
			__( 'Our hotels and the landmarks around them', 'roova' ),
			array(
				'url'      => roova_destination_map_url( $term ),
				'label'    => __( 'Open in Google Maps', 'roova' ),
				'external' => true,
			)
		);
		?>

		<div class="roova-dp__map <?php echo $key ? '' : 'roova-dp__map--list'; ?>" data-roova-dest-map>
			<div class="roova-dp__pins">
				<?php foreach ( $places as $index => $place ) : ?>
					<a class="roova-dp__pin <?php echo 0 === $index ? 'is-active' : ''; ?>"
						href="<?php echo esc_url( $place['url'] ); ?>"
						target="_blank"
						rel="noopener noreferrer"
						data-roova-pin="<?php echo esc_attr( $place['key'] ); ?>"
						data-lat="<?php echo esc_attr( $place['lat'] ); ?>"
						data-lng="<?php echo esc_attr( $place['lng'] ); ?>"
						data-marker="<?php echo esc_attr( $place['marker'] ); ?>"
						data-name="<?php echo esc_attr( $place['name'] ); ?>"
						data-detail="<?php echo esc_attr( $place['detail'] ); ?>"
						data-hotel="<?php echo $place['hotel'] ? '1' : '0'; ?>">

						<span class="roova-dp__marker <?php echo $place['hotel'] ? 'roova-dp__marker--hotel' : ''; ?>">
							<?php echo esc_html( $place['marker'] ); ?>
						</span>

						<span class="roova-dp__pin-body">
							<span class="roova-dp__pin-kind"><?php echo esc_html( $place['kind'] ); ?></span>
							<span class="roova-dp__pin-name"><?php echo esc_html( $place['name'] ); ?></span>
							<?php if ( $place['detail'] ) : ?>
								<span class="roova-dp__pin-detail"><?php echo esc_html( $place['detail'] ); ?></span>
							<?php endif; ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>

			<?php if ( $key ) : ?>
				<div class="roova-dp__canvas-wrap">
					<div class="roova-dp__canvas"
						data-roova-dest-canvas
						<?php echo $coords ? 'data-lat="' . esc_attr( $coords['lat'] ) . '" data-lng="' . esc_attr( $coords['lng'] ) . '"' : ''; ?>
						aria-hidden="true"></div>

					<?php
					/*
					 * The card in the corner names whichever pin is selected. It
					 * is printed with the first place already in it, so the map
					 * column is never a blank rectangle while the script loads.
					 */
					$first = $places[0];
					?>
					<a class="roova-dp__active" data-roova-dest-active
						href="<?php echo esc_url( $first['url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="roova-dp__marker <?php echo $first['hotel'] ? 'roova-dp__marker--hotel' : ''; ?>" data-roova-dest-active-marker>
							<?php echo esc_html( $first['marker'] ); ?>
						</span>
						<span>
							<span class="roova-dp__active-name" data-roova-dest-active-name><?php echo esc_html( $first['name'] ); ?></span>
							<span class="roova-dp__active-detail" data-roova-dest-active-detail><?php echo esc_html( $first['detail'] ); ?></span>
						</span>
					</a>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( ! $key ) : ?>
			<p class="roova-dp__note">
				<?php esc_html_e( 'Each place above opens in Google Maps.', 'roova' ); ?>
			</p>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * The page with no destination on it: every town roova covers.
 *
 * Somebody who opens /destination/ with nothing after it, or follows a link to
 * a destination that has since been deleted, gets the choice rather than an
 * error — the same mosaic the homepage draws, from the same tile function.
 */
function roova_destination_chooser() {
	$destinations = roova_get_destinations();
	?>
	<section class="roova-dp__section roova-dp__section--chooser">
		<?php
		roova_destination_section_head(
			__( 'Where we are', 'roova' ),
			__( 'Choose a destination', 'roova' )
		);
		?>

		<?php if ( $destinations ) : ?>
			<div class="roova-destinations">
				<?php foreach ( $destinations as $index => $destination ) : ?>
					<?php roova_destination_tile( $destination, roova_destination_span_class( $index ) ); ?>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="roova-empty"><?php esc_html_e( 'No destinations yet.', 'roova' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
}

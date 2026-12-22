<?php
/**
 * Template tags — the markup the theme's pages are built from.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * The wordmark: the site name with its domain suffix picked out in gold.
 *
 * "roova.my" renders as roova<em>.my</em>; a name without a suffix is printed
 * as it stands.
 *
 * @return string Escaped markup.
 */
function roova_wordmark() {
	$name = get_bloginfo( 'name' );

	if ( preg_match( '/^(.+)(\.[a-z]{2,})$/i', $name, $matches ) ) {
		return esc_html( $matches[1] ) . '<em>' . esc_html( $matches[2] ) . '</em>';
	}

	return esc_html( $name );
}

/**
 * The photograph behind the hero or a band.
 *
 * Uses the image chosen in the Customizer, and falls back to the one the theme
 * ships with so a fresh install looks like the design rather than a flat navy
 * panel. Passing '' as the fallback means "no photo unless one is chosen".
 *
 * @param int    $image_id Attachment ID from the Customizer, or 0.
 * @param string $fallback File name in assets/images/, or ''.
 * @param bool   $eager    Load immediately (true for the hero, above the fold).
 */
function roova_background_image( $image_id, $fallback = '', $eager = false ) {
	if ( $image_id ) {
		echo wp_get_attachment_image(
			(int) $image_id,
			'full',
			false,
			array(
				'alt'      => '',
				'loading'  => $eager ? 'eager' : 'lazy',
				'decoding' => 'async',
			)
		);
		return;
	}

	if ( ! $fallback ) {
		return;
	}

	printf(
		'<img src="%1$s" alt="" loading="%2$s" decoding="async" />',
		esc_url( ROOVA_URI . 'assets/images/' . $fallback ),
		esc_attr( $eager ? 'eager' : 'lazy' )
	);
}

/**
 * The homepage hero: photo panel, scrim, copy and the search card that
 * overlaps its bottom edge.
 */
function roova_hero() {
	/*
	 * These defaults have to match the ones registered in the Customizer —
	 * get_theme_mod() falls back to what the caller passes, not to the
	 * setting's own default.
	 */
	$image_id = (int) roova_option( 'hero_image', 0 );
	$eyebrow  = roova_option( 'hero_eyebrow', __( 'Selangor · KL · Lumut · Port Dickson · Cameron Highlands', 'roova' ) );
	$title    = roova_option( 'hero_title', __( 'Budget hotels & hotel murah in Selangor and KL', 'roova' ) );
	$subtitle = roova_option( 'hero_subtitle', __( 'Book ARK, New Wave and De Glory hotels direct at the best price — near airports, Batu Caves, the coast and the highlands.', 'roova' ) );
	$popular  = roova_popular_searches();
	?>
	<section class="roova-hero">
		<div class="roova-hero__panel">
			<div class="roova-hero__media" aria-hidden="true">
				<?php roova_background_image( $image_id, 'hero.jpg', true ); ?>
			</div>

			<div class="roova-hero__scrim" aria-hidden="true"></div>
			<div class="roova-hero__sheen" aria-hidden="true"></div>

			<div class="roova-hero__content">
				<?php if ( $eyebrow ) : ?>
					<span class="roova-hero__eyebrow roova-eyebrow--ruled"><?php echo esc_html( $eyebrow ); ?></span>
				<?php endif; ?>

				<h1><?php echo esc_html( $title ); ?></h1>

				<?php if ( $subtitle ) : ?>
					<p><?php echo esc_html( $subtitle ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( roova_has_woocommerce() ) : ?>
			<div class="roova-hero__search">
				<?php roova_search_form(); ?>

				<?php if ( $popular ) : ?>
					<div class="roova-popular">
						<span class="roova-popular__label"><?php esc_html_e( 'Popular:', 'roova' ); ?></span>
						<?php foreach ( $popular as $item ) : ?>
							<a class="roova-pill" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * The four booking promises under the hero.
 */
function roova_guarantees_row() {
	$items = roova_guarantees();
	if ( ! $items ) {
		return;
	}
	?>
	<section class="roova-section roova-section--guarantees">
		<div class="wrap">
			<div class="roova-guarantees" data-roova-reveal data-roova-stagger>
				<?php foreach ( $items as $item ) : ?>
					<div class="roova-guarantee">
						<span class="roova-guarantee__icon"><?php roova_the_icon( $item['icon'], 24 ); ?></span>
						<h3><?php echo esc_html( $item['title'] ); ?></h3>
						<?php if ( $item['body'] ) : ?>
							<p><?php echo esc_html( $item['body'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
}

/**
 * A full-bleed photo band, optionally carrying a statement.
 *
 * @param array $args image_id => int, fallback => string, eyebrow => string,
 *                    statement => string, class => string.
 */
function roova_image_band( $args = array() ) {
	$args = wp_parse_args( $args, array(
		'image_id'  => 0,
		'fallback'  => '',
		'eyebrow'   => '',
		'statement' => '',
		'class'     => '',
	) );

	// A band with neither a photo nor words is just a navy stripe — skip it.
	if ( ! $args['image_id'] && ! $args['fallback'] && ! $args['statement'] ) {
		return;
	}
	?>
	<section class="roova-band <?php echo esc_attr( $args['class'] ); ?>">
		<div class="roova-band__media" aria-hidden="true">
			<?php roova_background_image( $args['image_id'], $args['fallback'] ); ?>
		</div>

		<?php /* The scrim exists to keep the copy readable; a wordless band is left as the photograph. */ ?>
		<?php if ( $args['eyebrow'] || $args['statement'] ) : ?>
			<div class="roova-band__scrim" aria-hidden="true"></div>

			<div class="roova-band__content wrap">
				<?php if ( $args['eyebrow'] ) : ?>
					<span class="roova-eyebrow roova-eyebrow--ruled"><?php echo esc_html( $args['eyebrow'] ); ?></span>
				<?php endif; ?>

				<?php if ( $args['statement'] ) : ?>
					<p class="roova-band__statement"><?php echo esc_html( $args['statement'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * The coverage map: real Malaysian geometry with a pin per destination.
 *
 * The town list is rendered server-side so it still reads (and links) when the
 * map libraries do not load; theme.js only draws the geography and the pins.
 */
function roova_coverage_map() {
	$places = roova_map_places();
	if ( ! $places ) {
		return;
	}
	?>
	<section class="roova-section roova-section--map" id="coverage">
		<div class="wrap">
			<div class="roova-coverage" data-roova-atlas data-places="<?php echo esc_attr( wp_json_encode( $places ) ); ?>">
				<div class="roova-coverage__map" data-roova-atlas-canvas></div>

				<aside class="roova-coverage__panel" data-roova-reveal>
					<span class="roova-eyebrow"><?php echo esc_html( roova_option( 'map_eyebrow', __( 'Our map', 'roova' ) ) ); ?></span>
					<h2 class="roova-coverage__title"><?php echo esc_html( roova_option( 'map_title', __( 'Areas we cover', 'roova' ) ) ); ?></h2>

					<div class="roova-coverage__views" data-roova-atlas-views hidden>
						<button type="button" class="roova-pill is-active" data-roova-atlas-view="country"><?php esc_html_e( 'Malaysia', 'roova' ); ?></button>
						<button type="button" class="roova-pill" data-roova-atlas-view="region"><?php esc_html_e( 'Klang Valley', 'roova' ); ?></button>
					</div>

					<div class="roova-coverage__list">
						<?php foreach ( $places as $place ) : ?>
							<a class="roova-coverage__row"
								href="<?php echo esc_url( $place['url'] ); ?>"
								data-roova-atlas-place="<?php echo esc_attr( $place['name'] ); ?>">
								<b><?php echo esc_html( $place['name'] ); ?></b>
								<span>
									<?php
									printf(
										/* translators: %d: number of hotels */
										esc_html( _n( '%d hotel', '%d hotels', $place['hotels'], 'roova' ) ),
										(int) $place['hotels']
									);
									?>
								</span>
							</a>
						<?php endforeach; ?>
					</div>
				</aside>
			</div>
		</div>
	</section>
	<?php
}

/**
 * The search card: destination, dates, guests, submit.
 *
 * @param array $args compact => bool, hotel_id => int, blank_destination => bool.
 */
function roova_search_form( $args = array() ) {
	$args = wp_parse_args( $args, array(
		'compact'           => false,
		'hotel_id'          => 0,
		'class'             => '',
		'blank_destination' => false,
	) );

	$criteria = roova_get_criteria();
	$guests   = (int) $criteria['adults'] + (int) $criteria['children'];

	/*
	 * Destination links carry the term slug, so show the term's real name in the
	 * box rather than "coastal-borneo". Either value searches the same.
	 */
	$destination_label = $args['blank_destination'] ? '' : $criteria['destination'];
	if ( $destination_label && function_exists( 'roova_resolve_destination' ) ) {
		$resolved = roova_resolve_destination( $destination_label );
		if ( $resolved['term'] ) {
			$destination_label = $resolved['term']->name;
		}
	}

	/*
	 * On a hotel page the first box is this hotel's name, fixed. The form
	 * reloads this hotel whatever is typed there, so a box that invited a
	 * different destination would be promising a search it never runs.
	 */
	$on_hotel = $args['compact'] && $args['hotel_id'];

	/*
	 * On a hotel page the form is an "update my stay" control, so it reloads
	 * that hotel with the new dates rather than sending the guest to search.
	 */
	$action = $on_hotel
		? get_permalink( $args['hotel_id'] )
		: roova_search_url();
	?>
	<form class="roova-search <?php echo $args['compact'] ? 'roova-search--compact' : ''; ?> <?php echo esc_attr( $args['class'] ); ?>"
		method="get"
		action="<?php echo esc_url( $action ); ?>"
		data-roova-search>

		<?php /* A GET form drops the query string on its action, so page_id and friends are re-sent by hand. */ ?>
		<?php roova_query_fields( $action ); ?>

		<?php if ( $args['hotel_id'] && $action === roova_search_url() ) : ?>
			<input type="hidden" name="roova_hotel" value="<?php echo esc_attr( $args['hotel_id'] ); ?>" />
		<?php endif; ?>

		<?php
		/*
		 * No data-roova-field, so theme.js opens no suggestion panel for it, and
		 * no name, so the hotel's name is never posted as roova_dest: it would
		 * be stored as the guest's destination and narrow their next search to
		 * this one hotel.
		 */
		if ( $on_hotel ) :
			?>
			<div class="roova-search__field roova-search__field--hotel">
				<label class="roova-search__label" for="roova-search-hotel-<?php echo esc_attr( $args['hotel_id'] ); ?>"><?php esc_html_e( 'Hotel name', 'roova' ); ?></label>
				<div class="roova-search__value">
					<?php roova_the_icon( 'pin', 16 ); ?>
					<input type="text"
						id="roova-search-hotel-<?php echo esc_attr( $args['hotel_id'] ); ?>"
						value="<?php echo esc_attr( get_the_title( $args['hotel_id'] ) ); ?>"
						readonly />
				</div>
			</div>
		<?php else : ?>
		<div class="roova-search__field" data-roova-field="destination">
			<span class="roova-search__label"><?php esc_html_e( 'Destination or hotel name', 'roova' ); ?></span>
			<div class="roova-search__value">
				<?php roova_the_icon( 'pin', 16 ); ?>
				<input type="text"
					name="roova_dest"
					value="<?php echo esc_attr( $destination_label ); ?>"
					placeholder="<?php esc_attr_e( 'Where are you going?', 'roova' ); ?>"
					autocomplete="off"
					data-roova-destination-input />
			</div>
			<div class="roova-panel roova-panel--destination" data-roova-panel="destination" hidden>
				<input type="search" class="roova-panel__search" placeholder="<?php esc_attr_e( 'Search destinations or hotels', 'roova' ); ?>" data-roova-destination-filter />
				<div class="roova-panel__list" data-roova-destination-list></div>
			</div>
		</div>
		<?php endif; ?>

		<span class="roova-search__divider" aria-hidden="true"></span>

		<div class="roova-search__field" data-roova-field="dates">
			<span class="roova-search__label"><?php esc_html_e( 'Check in — out', 'roova' ); ?></span>
			<div class="roova-search__value">
				<?php roova_the_icon( 'calendar', 16 ); ?>
				<span data-roova-dates-label>
					<?php
					printf(
						'%s — %s',
						esc_html( roova_format_date( $criteria['check_in'] ) ),
						esc_html( roova_format_date( $criteria['check_out'] ) )
					);
					?>
				</span>
			</div>
			<input type="hidden" name="checkin" value="<?php echo esc_attr( $criteria['check_in'] ); ?>" data-roova-checkin />
			<input type="hidden" name="checkout" value="<?php echo esc_attr( $criteria['check_out'] ); ?>" data-roova-checkout />
			<div class="roova-panel roova-panel--calendar" data-roova-panel="dates" data-roova-calendar
				<?php echo $args['hotel_id'] ? 'data-hotel-id="' . esc_attr( $args['hotel_id'] ) . '"' : ''; ?> hidden></div>
		</div>

		<span class="roova-search__divider" aria-hidden="true"></span>

		<div class="roova-search__field" data-roova-field="guests">
			<span class="roova-search__label"><?php esc_html_e( 'Rooms and guests', 'roova' ); ?></span>
			<div class="roova-search__value">
				<?php roova_the_icon( 'guests', 16 ); ?>
				<span data-roova-guests-label>
					<?php
					printf(
						/* translators: 1: rooms count phrase, 2: guests count phrase */
						esc_html__( '%1$s · %2$s', 'roova' ),
						esc_html( sprintf( /* translators: %d: rooms */ _n( '%d room', '%d rooms', $criteria['rooms'], 'roova' ), $criteria['rooms'] ) ),
						esc_html( sprintf( /* translators: %d: guests */ _n( '%d guest', '%d guests', $guests, 'roova' ), $guests ) )
					);
					?>
				</span>
			</div>
			<input type="hidden" name="rooms" value="<?php echo esc_attr( $criteria['rooms'] ); ?>" data-roova-rooms />
			<input type="hidden" name="adults" value="<?php echo esc_attr( $criteria['adults'] ); ?>" data-roova-adults />
			<input type="hidden" name="children" value="<?php echo esc_attr( $criteria['children'] ); ?>" data-roova-children />

			<div class="roova-panel roova-panel--guests" data-roova-panel="guests" hidden>
				<?php
				$rows = array(
					'rooms'    => __( 'Rooms', 'roova' ),
					'adults'   => __( 'Adults', 'roova' ),
					'children' => __( 'Children', 'roova' ),
				);
				foreach ( $rows as $key => $label ) :
					?>
					<div class="roova-stepper">
						<span class="roova-stepper__label"><?php echo esc_html( $label ); ?></span>
						<div class="roova-stepper__controls">
							<button type="button" class="roova-stepper__btn" data-roova-step="<?php echo esc_attr( $key ); ?>" data-roova-delta="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field name */ __( 'Decrease %s', 'roova' ), $label ) ); ?>">&minus;</button>
							<span class="roova-stepper__count" data-roova-count="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $criteria[ $key ] ); ?></span>
							<button type="button" class="roova-stepper__btn" data-roova-step="<?php echo esc_attr( $key ); ?>" data-roova-delta="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field name */ __( 'Increase %s', 'roova' ), $label ) ); ?>">+</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<button type="submit" class="roova-search__submit">
			<?php roova_the_icon( 'search', 16 ); ?>
			<span>
				<?php
				if ( $args['compact'] ) {
					esc_html_e( 'Update', 'roova' );
				} else {
					esc_html_e( 'Search', 'roova' );
				}
				?>
			</span>
		</button>
	</form>
	<?php
}

/**
 * A hotel card for sliders, grids and search results.
 *
 * @param int   $hotel_id Hotel product ID.
 * @param array $args     show_price => bool, availability => array|null.
 */
function roova_hotel_card( $hotel_id, $args = array() ) {
	$args = wp_parse_args( $args, array(
		'show_price'   => true,
		'availability' => null,
		'class'        => '',
	) );

	$product = wc_get_product( $hotel_id );
	if ( ! $product ) {
		return;
	}

	$details  = roova_get_hotel_details( $hotel_id );
	$location = roova_hotel_location_label( $hotel_id );
	$url      = roova_criteria_url( get_permalink( $hotel_id ) );
	$stars    = (int) $details['stars'];
	?>
	<article class="roova-hotel-card <?php echo esc_attr( $args['class'] ); ?>">
		<a class="roova-hotel-card__media" href="<?php echo esc_url( $url ); ?>">
			<?php
			if ( has_post_thumbnail( $hotel_id ) ) {
				echo get_the_post_thumbnail( $hotel_id, 'roova-hotel-card', array( 'loading' => 'lazy', 'alt' => esc_attr( get_the_title( $hotel_id ) ) ) );
			} else {
				echo '<span class="roova-hotel-card__placeholder" aria-hidden="true"></span>';
			}
			?>
			<?php if ( $location ) : ?>
				<span class="roova-hotel-card__loc"><?php echo esc_html( $location ); ?></span>
			<?php endif; ?>
		</a>

		<?php
		/*
		 * A sibling of the media link, never a child of it: a browser drops a
		 * button nested inside an anchor, so the heart would be in the HTML and
		 * missing from the DOM. It is laid over the photo in CSS instead.
		 */
		if ( function_exists( 'roova_like_button' ) ) {
			roova_like_button( $hotel_id, array( 'class' => 'roova-like--card' ) );
		}
		?>

		<div class="roova-hotel-card__body">
			<h3 class="roova-hotel-card__name">
				<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $hotel_id ) ); ?></a>
			</h3>

			<?php if ( $stars ) : ?>
				<div class="roova-hotel-card__stars"><?php echo roova_stars( $stars, 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>

			<?php if ( $args['show_price'] ) : ?>
				<div class="roova-hotel-card__price">
					<?php
					if ( is_array( $args['availability'] ) ) {
						if ( $args['availability']['has_availability'] && null !== $args['availability']['rate'] ) {
							roova_from_rate( $args['availability']['rate'] );
						} else {
							echo '<span class="roova-unavailable">' . esc_html__( 'No rooms free for these dates', 'roova' ) . '</span>';
						}
					} else {
						$rate = method_exists( $product, 'get_lowest_room_rate' ) ? $product->get_lowest_room_rate() : $product->get_price();

						if ( '' !== $rate && $rate > 0 ) {
							roova_from_rate( $rate );
						} else {
							// No rate to show yet — invite the guest to look rather than
							// leaving the row blank.
							echo '<span class="roova-hotel-card__check">' . esc_html__( 'Check availability', 'roova' ) . '</span>';
						}
					}
					?>
				</div>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/**
 * "Other hotels": four other hotels, picked at random on each load, at the
 * foot of a hotel page.
 *
 * The cards are the homepage's own, so each opens its hotel page and carries
 * the guest's dates and party there. Nothing is drawn when this is the only
 * hotel on the site.
 *
 * @param int $hotel_id The hotel being viewed, left out of the pick.
 */
function roova_other_hotels( $hotel_id ) {
	$count = (int) apply_filters( 'roova_other_hotels_count', 4 );
	if ( $count < 1 ) {
		return;
	}

	$others = roova_get_hotel_ids( array(
		'post__not_in'   => array( absint( $hotel_id ) ),
		'orderby'        => 'rand',
		'posts_per_page' => $count,
	) );

	if ( ! $others ) {
		return;
	}
	?>
	<section class="roova-other-hotels" aria-labelledby="roova-other-hotels-title">
		<div class="roova-section__head">
			<h2 id="roova-other-hotels-title"><?php esc_html_e( 'Other hotels', 'roova' ); ?></h2>
		</div>

		<div class="roova-hotels-grid">
			<?php foreach ( $others as $other_id ) : ?>
				<?php roova_hotel_card( $other_id ); ?>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * The "from RM120 / night" price row.
 *
 * @param float $rate Nightly rate.
 */
function roova_from_rate( $rate ) {
	printf(
		'<span>%s</span> <strong>%s</strong> <span>%s</span>',
		esc_html__( 'from', 'roova' ),
		wp_kses_post( wc_price( $rate ) ),
		esc_html__( '/ night', 'roova' )
	);
}

/**
 * Fallback card for non-hotel products in a loop.
 *
 * @param WC_Product $product Product.
 */
function roova_simple_product_card( $product ) {
	?>
	<article class="roova-hotel-card">
		<a class="roova-hotel-card__media" href="<?php echo esc_url( $product->get_permalink() ); ?>">
			<?php echo wp_kses_post( $product->get_image( 'roova-hotel-card' ) ); ?>
		</a>
		<div class="roova-hotel-card__body">
			<h3 class="roova-hotel-card__name">
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
			</h3>
			<div class="roova-hotel-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
		</div>
	</article>
	<?php
}

/**
 * A destination tile.
 *
 * @param array  $destination Destination data from roova_get_destinations().
 * @param string $class       Extra class.
 */
function roova_destination_tile( $destination, $class = '' ) {
	$term  = $destination['term'];
	$image = $destination['image_id'] ? wp_get_attachment_image_url( $destination['image_id'], 'roova-hotel-hero' ) : '';
	$color = $destination['color'] ? $destination['color'] : '#0d3a52';
	?>
	<a class="roova-destination <?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( $destination['url'] ); ?>">
		<?php /* The photo is its own layer so hovering zooms it without moving the label. */ ?>
		<span class="roova-destination__bg" aria-hidden="true"
			style="<?php echo $image ? 'background-image:url(' . esc_url( $image ) . ');' : 'background:' . esc_attr( $color ) . ';'; ?>"></span>
		<span class="roova-destination__content">
			<span class="roova-destination__name"><?php echo esc_html( $term->name ); ?></span>
			<span class="roova-destination__rule" aria-hidden="true"></span>
			<span class="roova-destination__count">
				<?php
				printf(
					/* translators: %d: number of hotels */
					esc_html( _n( '%d hotel', '%d hotels', $destination['count'], 'roova' ) ),
					(int) $destination['count']
				);
				?>
			</span>
		</span>
	</a>
	<?php
}

/**
 * A bookable room row on the hotel page.
 *
 * @param int   $room_id  Room product ID.
 * @param array $data     Room data from Roova_Availability::get_bookable_rooms().
 * @param array $criteria Search criteria.
 */
function roova_room_card( $room_id, $data, $criteria ) {
	$product = $data['product'];
	$details = $data['details'];
	$nights  = max( 1, (int) $data['nights'] );
	?>
	<div class="roova-room" id="room-<?php echo esc_attr( $room_id ); ?>">
		<div class="roova-room__media">
			<?php
			if ( $product->get_image_id() ) {
				echo wp_kses_post( $product->get_image( 'roova-room-thumb', array( 'loading' => 'lazy' ) ) );
			} else {
				echo '<span class="roova-room__placeholder" aria-hidden="true"></span>';
			}
			?>
		</div>

		<div class="roova-room__info">
			<h3 class="roova-room__name"><?php echo esc_html( $product->get_name() ); ?></h3>

			<div class="roova-room__meta">
				<?php if ( $details['size'] ) : ?>
					<span><?php roova_the_icon( 'size', 14 ); ?><?php echo esc_html( $details['size'] ); ?></span>
				<?php endif; ?>
				<?php if ( $details['beds'] ) : ?>
					<span><?php roova_the_icon( 'bed', 14 ); ?><?php echo esc_html( $details['beds'] ); ?></span>
				<?php endif; ?>
				<span>
					<?php roova_the_icon( 'guests', 14 ); ?>
					<?php
					printf(
						/* translators: %d: adults */
						esc_html( _n( 'Max %d adult', 'Max %d adults', $details['max_adults'], 'roova' ) ),
						(int) $details['max_adults']
					);
					?>
				</span>

				<?php if ( $details['max_children'] > 0 ) : ?>
					<span>
						<?php roova_the_icon( 'child', 14 ); ?>
						<?php
						/**
						 * Filter the age a guest stops counting as a child.
						 *
						 * @param int $age Maximum child age, in years.
						 */
						$roova_child_age = (int) apply_filters( 'roova_child_max_age', 10 );

						printf(
							/* translators: 1: number of children, 2: oldest age counted as a child */
							esc_html( _n( 'Max %1$d kid (up to %2$d years)', 'Max %1$d kids (up to %2$d years)', $details['max_children'], 'roova' ) ),
							(int) $details['max_children'],
							$roova_child_age
						);
						?>
					</span>
				<?php endif; ?>
			</div>

			<?php
			$amenities = roova_get_amenities( $room_id );
			if ( $amenities ) :
				?>
				<div class="roova-room__amenities">
					<?php foreach ( array_slice( $amenities, 0, 4 ) as $term ) : ?>
						<span>
							<?php echo roova_amenity_icon( $term, 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php echo esc_html( $term->name ); ?>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<button type="button" class="roova-link-btn" data-roova-room-details="<?php echo esc_attr( $room_id ); ?>">
				<?php esc_html_e( 'Room photos and details', 'roova' ); ?>
			</button>
		</div>

		<div class="roova-room__book">
			<div class="roova-room__price">
				<span><?php esc_html_e( 'from', 'roova' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( $data['rate'] ) ); ?></strong>
				<span><?php esc_html_e( '/ night', 'roova' ); ?></span>
			</div>

			<?php if ( $nights > 1 || $criteria['rooms'] > 1 ) : ?>
				<div class="roova-room__total">
					<?php
					printf(
						/* translators: 1: total price, 2: nights phrase, 3: rooms phrase */
						esc_html__( '%1$s total for %2$s, %3$s', 'roova' ),
						wp_kses_post( wc_price( $data['total'] ) ),
						esc_html( sprintf( /* translators: %d: nights */ _n( '%d night', '%d nights', $nights, 'roova' ), $nights ) ),
						esc_html( sprintf( /* translators: %d: rooms */ _n( '%d room', '%d rooms', $criteria['rooms'], 'roova' ), $criteria['rooms'] ) )
					);
					?>
				</div>
			<?php endif; ?>

			<?php if ( ! $data['fits'] ) : ?>
				<p class="roova-room__note">
					<?php
					printf(
						/* translators: 1: adults, 2: children */
						esc_html__( 'Takes up to %1$d adults and %2$d children per room.', 'roova' ),
						(int) $details['max_adults'],
						(int) $details['max_children']
					);
					?>
				</p>
			<?php elseif ( ! $data['bookable'] ) : ?>
				<p class="roova-room__note roova-unavailable">
					<?php if ( $data['in_cart'] > 0 ) : ?>
						<?php esc_html_e( 'Already in your booking', 'roova' ); ?>
					<?php elseif ( $nights < $details['min_nights'] ) : ?>
						<?php
						printf(
							/* translators: %d: minimum nights */
							esc_html( _n( 'Minimum stay of %d night.', 'Minimum stay of %d nights.', $details['min_nights'], 'roova' ) ),
							(int) $details['min_nights']
						);
						?>
					<?php else : ?>
						<?php esc_html_e( 'Sold out for these dates', 'roova' ); ?>
					<?php endif; ?>
				</p>
			<?php else : ?>
				<?php if ( $data['available'] <= 3 ) : ?>
					<p class="roova-room__scarcity">
						<?php
						printf(
							/* translators: %d: rooms left */
							esc_html( _n( 'Only %d left', 'Only %d left', $data['available'], 'roova' ) ),
							(int) $data['available']
						);
						?>
					</p>
				<?php endif; ?>

				<form class="roova-room__form" method="post" action="<?php echo esc_url( roova_criteria_url( get_permalink( roova_get_room_hotel_id( $room_id ) ) ) ); ?>">
					<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $room_id ); ?>" />
					<input type="hidden" name="quantity" value="<?php echo esc_attr( $criteria['rooms'] ); ?>" />
					<input type="hidden" name="roova_checkin" value="<?php echo esc_attr( $criteria['check_in'] ); ?>" />
					<input type="hidden" name="roova_checkout" value="<?php echo esc_attr( $criteria['check_out'] ); ?>" />
					<input type="hidden" name="roova_adults" value="<?php echo esc_attr( $criteria['adults'] ); ?>" />
					<input type="hidden" name="roova_children" value="<?php echo esc_attr( $criteria['children'] ); ?>" />
					<?php wp_nonce_field( 'roova_book_room', 'roova_book_nonce' ); ?>
					<button type="submit" class="roova-btn roova-btn--outline"><?php esc_html_e( 'Book now', 'roova' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * The facilities checklist.
 *
 * @param int $product_id Product ID.
 */
function roova_facilities_grid( $product_id ) {
	$facilities = roova_get_facilities( $product_id );
	if ( ! $facilities ) {
		return;
	}
	?>
	<div class="roova-facilities">
		<?php foreach ( $facilities as $term ) : ?>
			<span class="roova-facility">
				<?php roova_the_icon( 'check', 16 ); ?>
				<span><?php echo esc_html( $term->name ); ?></span>
			</span>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * The destinations a hotel sits in, each linking to that destination's hotels.
 *
 * Falls back to the plain street address when the hotel has no destination term.
 *
 * @param int $hotel_id Hotel product ID.
 */
function roova_hotel_destination_links( $hotel_id ) {
	$terms = roova_get_hotel_destinations( $hotel_id );

	if ( ! $terms ) {
		$details = roova_get_hotel_details( $hotel_id );
		if ( $details['address'] ) {
			echo '<span>' . esc_html( $details['address'] ) . '</span>';
		}
		return;
	}

	$links = array();
	foreach ( $terms as $term ) {
		$links[] = sprintf(
			'<a class="roova-dest-link" href="%1$s" title="%2$s">%3$s</a>',
			esc_url( roova_destination_url( $term ) ),
			/* translators: %s: destination name */
			esc_attr( sprintf( __( 'See every hotel in %s', 'roova' ), $term->name ) ),
			esc_html( $term->name )
		);
	}

	echo implode( '<span class="roova-sep" aria-hidden="true">·</span>', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part escaped above.
}

/**
 * The amenities grid.
 *
 * @param int $product_id Product ID.
 */
function roova_amenities_grid( $product_id ) {
	$amenities = roova_get_amenities( $product_id );
	if ( ! $amenities ) {
		return;
	}
	?>
	<div class="roova-amenities">
		<?php foreach ( $amenities as $term ) : ?>
			<span class="roova-amenity">
				<?php echo roova_amenity_icon( $term, 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo esc_html( $term->name ); ?>
			</span>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * The two landmark columns.
 *
 * @param int $hotel_id Hotel product ID.
 */
function roova_landmarks( $hotel_id ) {
	$details  = roova_get_hotel_details( $hotel_id );
	$popular  = roova_parse_landmarks( $details['landmarks_popular'] );
	$nearby   = roova_parse_landmarks( $details['landmarks_nearby'] );

	if ( ! $popular && ! $nearby ) {
		return;
	}
	?>
	<div class="roova-landmarks">
		<?php
		$columns = array(
			__( 'Popular landmarks', 'roova' ) => $popular,
			__( 'Nearby landmarks', 'roova' )  => $nearby,
		);
		foreach ( $columns as $heading => $items ) :
			if ( ! $items ) {
				continue;
			}
			?>
			<div class="roova-landmarks__col">
				<h4><?php echo esc_html( $heading ); ?></h4>
				<?php foreach ( $items as $item ) : ?>
					<div class="roova-landmark">
						<?php roova_the_icon( 'pin', 14 ); ?>
						<div>
							<?php echo esc_html( $item['name'] ); ?>
							<?php if ( $item['distance'] ) : ?>
								<small><?php echo esc_html( $item['distance'] ); ?></small>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * The guest review score box.
 *
 * @param int $hotel_id Hotel product ID.
 */
function roova_review_box( $hotel_id ) {
	$details = roova_get_hotel_details( $hotel_id );

	/*
	 * Guests' own reviews decide the box as soon as there is one. The numbers on
	 * the Hotel Details tab are the stand-in for a hotel nobody has reviewed
	 * yet — not a second source of truth sitting beside the real one.
	 */
	$summary = function_exists( 'roova_hotel_review_summary' )
		? roova_hotel_review_summary( $hotel_id )
		: array( 'count' => 0 );

	if ( $summary['count'] > 0 ) {
		$score = $summary['score'];
		$count = $summary['count'];
		$bars  = $summary['subscores'];
	} else {
		$score = (float) $details['score'];
		$count = (int) $details['review_count'];
		$bars  = array(
			__( 'Cleanliness', 'roova' ) => (float) $details['score_cleanliness'],
			__( 'Location', 'roova' )    => (float) $details['score_location'],
			__( 'Service', 'roova' )     => (float) $details['score_service'],
		);
	}

	if ( $score <= 0 ) {
		return;
	}
	?>
	<div class="roova-card roova-reviews">
		<div class="roova-reviews__head">
			<span class="roova-reviews__score"><?php echo esc_html( number_format_i18n( $score, 1 ) ); ?></span>
			<span class="roova-reviews__text">
				<?php if ( $details['score_label'] ) : ?>
					<strong><?php echo esc_html( $details['score_label'] ); ?></strong>
				<?php endif; ?>
				<?php if ( $count ) : ?>
					<span>
						<?php
						printf(
							/* translators: %s: number of reviews */
							esc_html( _n( '%s review', '%s reviews', $count, 'roova' ) ),
							esc_html( number_format_i18n( $count ) )
						);
						?>
					</span>
				<?php endif; ?>
			</span>
		</div>

		<?php foreach ( $bars as $label => $value ) : ?>
			<?php if ( $value > 0 ) : ?>
				<div class="roova-reviews__row">
					<span><?php echo esc_html( $label ); ?></span>
					<span class="roova-reviews__bar"><i style="width:<?php echo esc_attr( min( 100, ( $value / 5 ) * 100 ) ); ?>%"></i></span>
					<span><?php echo esc_html( number_format_i18n( $value, 1 ) ); ?></span>
				</div>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * The hotel map, or a placeholder that links out to Google Maps.
 *
 * @param int $hotel_id Hotel product ID.
 */
function roova_hotel_map( $hotel_id ) {
	$details = roova_get_hotel_details( $hotel_id );
	$lat     = trim( (string) $details['lat'] );
	$lng     = trim( (string) $details['lng'] );
	$address = trim( (string) $details['address'] );
	$key     = roova_option( 'maps_api_key', '' );
	$title   = get_the_title( $hotel_id );

	if ( ! $lat && ! $lng && ! $address ) {
		return;
	}

	$link = roova_hotel_map_url( $hotel_id );
	?>
	<div class="roova-card roova-map">
		<span class="roova-eyebrow"><?php esc_html_e( 'Location', 'roova' ); ?></span>

		<?php if ( $address ) : ?>
			<p class="roova-map__address"><?php echo esc_html( $address ); ?></p>
		<?php endif; ?>

		<?php if ( $key && $lat && $lng ) : ?>
			<?php
			/*
			 * The whole map opens Google Maps (asked for directly), which is
			 * why there is no "Get directions" link under it any more. The
			 * anchor is laid *over* the canvas rather than wrapped around it:
			 * the Maps script swallows clicks on its own tiles, and a map
			 * inside an <a> would also be a map a guest cannot drag without
			 * navigating. Panning and zooming go with it, and that is the
			 * trade the card is here for — it is a picture of where the hotel
			 * is, and one tap gets the real thing.
			 */
			?>
			<div class="roova-map__frame">
				<div class="roova-map__canvas"
					data-roova-map
					data-lat="<?php echo esc_attr( $lat ); ?>"
					data-lng="<?php echo esc_attr( $lng ); ?>"
					data-zoom="<?php echo esc_attr( (int) $details['map_zoom'] ); ?>"
					data-title="<?php echo esc_attr( $title ); ?>"
					aria-hidden="true"></div>

				<?php if ( $link ) : ?>
					<a class="roova-map__open" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="roova-map__open-label">
							<?php roova_the_icon( 'pin', 15 ); ?>
							<span><?php esc_html_e( 'Open in Google Maps', 'roova' ); ?></span>
						</span>
					</a>
				<?php endif; ?>
			</div>
		<?php elseif ( $link ) : ?>
			<a class="roova-map__placeholder" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener noreferrer">
				<?php roova_the_icon( 'pin', 26 ); ?>
				<span><?php esc_html_e( 'Open in Google Maps', 'roova' ); ?></span>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * The hotel's contact card: the reception number a guest can ring.
 *
 * Its own section rather than a line under the address, because this is what
 * someone reaches for when they need a person — a late arrival, a transfer, a
 * question no page answers. Renders nothing when no number has been entered,
 * so a hotel without one shows no empty card.
 *
 * @param int $hotel_id Hotel product ID.
 */
function roova_hotel_contact( $hotel_id ) {
	$details = roova_get_hotel_details( $hotel_id );
	$phone   = trim( (string) $details['phone'] );
	$tel     = roova_tel_href( $phone );

	if ( ! $phone ) {
		return;
	}
	?>
	<div class="roova-card roova-contact">
		<span class="roova-eyebrow"><?php esc_html_e( 'Contact', 'roova' ); ?></span>

		<p class="roova-contact__label"><?php esc_html_e( 'Reception', 'roova' ); ?></p>

		<?php if ( $tel ) : ?>
			<a class="roova-contact__phone" href="<?php echo esc_url( 'tel:' . $tel ); ?>">
				<?php roova_the_icon( 'phone', 16 ); ?>
				<span><?php echo esc_html( $phone ); ?></span>
			</a>
		<?php else : ?>
			<p class="roova-contact__phone">
				<?php roova_the_icon( 'phone', 16 ); ?>
				<span><?php echo esc_html( $phone ); ?></span>
			</p>
		<?php endif; ?>

		<p class="roova-contact__note">
			<?php esc_html_e( 'Call the hotel directly about an early check-in, an airport transfer or anything else before you arrive.', 'roova' ); ?>
		</p>
	</div>
	<?php
}

/**
 * The sticky booking box on the hotel page.
 *
 * @param int   $hotel_id Hotel product ID.
 * @param array $criteria Search criteria.
 * @param float $from     Lowest nightly rate, or null.
 */
function roova_booking_box( $hotel_id, $criteria, $from = null ) {
	?>
	<div class="roova-card roova-booking-box">
		<?php if ( null !== $from ) : ?>
			<div class="roova-booking-box__from">
				<span><?php esc_html_e( 'From', 'roova' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( $from ) ); ?></strong>
				<span><?php esc_html_e( '/ night', 'roova' ); ?></span>
			</div>
		<?php endif; ?>

		<?php roova_search_form( array( 'compact' => true, 'hotel_id' => $hotel_id ) ); ?>

		<?php if ( function_exists( 'wc_get_cart_url' ) && WC()->cart && ! WC()->cart->is_empty() ) : ?>
			<a class="roova-btn roova-btn--ghost" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
				<?php esc_html_e( 'View your booking', 'roova' ); ?>
			</a>
		<?php endif; ?>

		<?php
		$details = roova_get_hotel_details( $hotel_id );
		if ( $details['checkin_time'] || $details['checkout_time'] ) :
			?>
			<p class="roova-booking-box__times">
				<?php roova_the_icon( 'clock', 14 ); ?>
				<?php
				printf(
					/* translators: 1: check-in time, 2: check-out time */
					esc_html__( 'Check in from %1$s · check out by %2$s', 'roova' ),
					esc_html( $details['checkin_time'] ),
					esc_html( $details['checkout_time'] )
				);
				?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * The room details modal shell. Contents are filled in over AJAX.
 */
function roova_room_modal() {
	?>
	<div class="roova-modal" data-roova-modal hidden>
		<div class="roova-modal__box" role="dialog" aria-modal="true" aria-labelledby="roova-modal-title">
			<button type="button" class="roova-modal__close" data-roova-modal-close aria-label="<?php esc_attr_e( 'Close', 'roova' ); ?>">
				<?php roova_the_icon( 'close', 16 ); ?>
			</button>
			<div class="roova-modal__gallery" data-roova-modal-gallery></div>
			<div class="roova-modal__body">
				<h3 id="roova-modal-title" data-roova-modal-title></h3>
				<div class="roova-modal__meta" data-roova-modal-meta></div>
				<div class="roova-modal__desc" data-roova-modal-desc></div>
				<div class="roova-modal__amenities" data-roova-modal-amenities></div>
			</div>
		</div>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Search results page
 * ---------------------------------------------------------------------- */

/**
 * Hidden fields for everything already in a URL's query string.
 *
 * A GET form submits its own fields and nothing else — the query string on its
 * action is thrown away by the browser. On a site with plain permalinks the
 * search page is "?page_id=12", so without these the form would land on the
 * home page instead.
 *
 * @param string $url URL the form posts to.
 */
function roova_query_fields( $url ) {
	$query = wp_parse_url( $url, PHP_URL_QUERY );
	if ( ! $query ) {
		return;
	}

	$args = array();
	parse_str( $query, $args );

	foreach ( $args as $key => $value ) {
		if ( is_array( $value ) ) {
			continue;
		}
		printf(
			'<input type="hidden" name="%s" value="%s" />',
			esc_attr( $key ),
			esc_attr( $value )
		);
	}
}

/**
 * Hidden fields carrying the visitor's stay through a form.
 *
 * @param array|null $criteria Criteria, or null for the current ones.
 */
function roova_criteria_fields( $criteria = null ) {
	$criteria = $criteria ? $criteria : roova_get_criteria();

	$fields = array(
		'checkin'  => $criteria['check_in'],
		'checkout' => $criteria['check_out'],
		'rooms'    => $criteria['rooms'],
		'adults'   => $criteria['adults'],
		'children' => $criteria['children'],
	);

	if ( $criteria['destination'] ) {
		$fields['roova_dest'] = $criteria['destination'];
	}
	if ( ! empty( $criteria['hotel_id'] ) ) {
		$fields['roova_hotel'] = $criteria['hotel_id'];
	}

	foreach ( $fields as $key => $value ) {
		printf(
			'<input type="hidden" name="%s" value="%s" />',
			esc_attr( $key ),
			esc_attr( $value )
		);
	}
}

/**
 * The search page's own header: wordmark, account button and the search bar.
 *
 * The page prints its own document, so this is its whole header — see
 * template-search.php.
 */
function roova_search_page_header() {
	$tagline = roova_option( 'search_tagline', __( 'Global hotel booking', 'roova' ) );
	?>
	<header class="roova-sp__bar">
		<div class="roova-sp__bar-inner">
			<a class="roova-sp__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo roova_wordmark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<?php if ( $tagline ) : ?>
					<span class="roova-sp__tagline"><?php echo esc_html( $tagline ); ?></span>
				<?php endif; ?>
			</a>

			<?php if ( has_nav_menu( 'primary' ) ) : ?>
				<nav class="roova-sp__menu" aria-label="<?php esc_attr_e( 'Primary menu', 'roova' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'menu_class'     => 'roova-menu',
							'depth'          => 2,
							'fallback_cb'    => false,
						)
					);
					?>
				</nav>
			<?php endif; ?>

			<div class="roova-sp__actions">
				<?php roova_account_control(); ?>

				<?php if ( has_nav_menu( 'primary' ) ) : ?>
					<button class="roova-nav__toggle roova-sp__toggle" type="button" data-roova-nav-toggle aria-expanded="false">
						<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'roova' ); ?></span>
						<span aria-hidden="true"></span>
					</button>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( roova_has_woocommerce() ) : ?>
			<?php
			/*
			 * The destination box always opens empty here (asked for directly).
			 * The heading below still names what the list is filtered by.
			 */
			?>
			<div class="roova-sp__search"><?php roova_search_form( array( 'blank_destination' => true ) ); ?></div>
		<?php endif; ?>
	</header>
	<?php
}

/**
 * The results count and the sort control.
 *
 * A real form posting back to this page rather than a script: sorting works
 * with JavaScript blocked, and a sorted list can be linked to. theme.js hides
 * the submit button once it has wired the select to submit on change, so a
 * visitor running the script never sees a redundant button.
 *
 * @param int        $count    How many hotels matched.
 * @param array|null $criteria The criteria the list was built from, so a
 *                             re-sort keeps exactly the same filter.
 */
function roova_search_sort_form( $count, $criteria = null ) {
	$action = roova_search_url();
	$sort   = roova_search_sort();
	?>
	<form class="roova-sp__sort" method="get" action="<?php echo esc_url( $action ); ?>">
		<?php
		roova_query_fields( $action );
		roova_criteria_fields( $criteria );
		?>

		<span class="roova-sp__count">
			<?php
			printf(
				/* translators: %s: number of hotels */
				esc_html( _n( '%s hotel', '%s hotels', $count, 'roova' ) ),
				esc_html( number_format_i18n( $count ) )
			);
			?>
		</span>

		<label class="roova-sp__sort-label" for="roova-sort"><?php esc_html_e( 'Sort', 'roova' ); ?></label>

		<select id="roova-sort" name="roova_sort" data-roova-autosubmit>
			<?php foreach ( roova_search_sort_options() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $sort, $key ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>

		<button type="submit" class="roova-sp__sort-go" data-roova-autosubmit-go>
			<?php esc_html_e( 'Apply', 'roova' ); ?>
		</button>
	</form>
	<?php
}

/**
 * The badges a hotel wears on its card.
 *
 * The first badge is drawn in gold and the rest in navy, so a hotel carrying
 * three of them still has one thing the eye lands on. Which badge comes first
 * is the order set under Products → Attributes → Badge.
 *
 * @param int $hotel_id Hotel product ID.
 */
function roova_result_badges( $hotel_id ) {
	if ( ! function_exists( 'roova_get_badges' ) ) {
		return;
	}

	$badges = roova_get_badges( $hotel_id );
	if ( ! $badges ) {
		return;
	}

	/**
	 * Filter how many badges one card may show.
	 *
	 * @param int $limit    Maximum badges, 0 for no limit.
	 * @param int $hotel_id Hotel product ID.
	 */
	$limit = (int) apply_filters( 'roova_result_badge_limit', 3, $hotel_id );
	if ( $limit > 0 ) {
		$badges = array_slice( $badges, 0, $limit );
	}
	?>
	<span class="roova-result__badges">
		<?php foreach ( array_values( $badges ) as $index => $badge ) : ?>
			<span class="roova-result__badge <?php echo 0 === $index ? 'roova-result__badge--lead' : ''; ?>">
				<?php echo esc_html( $badge->name ); ?>
			</span>
		<?php endforeach; ?>
	</span>
	<?php
}

/**
 * One hotel in the search results.
 *
 * Everything on it is the hotel's own: the name, its destination, one of its
 * popular landmarks, five of its amenities, three facilities and three more
 * landmarks, its badges, its score and its cheapest room for these dates. The
 * one fixed line is the front desk — every hotel roova lists is staffed around
 * the clock, so it is a promise the site makes rather than a field to fill in.
 *
 * @param array      $result   One row from roova_search_hotels().
 * @param array|null $criteria Search criteria, or null for the current ones.
 */
function roova_search_result_card( $result, $criteria = null ) {
	$hotel_id = absint( $result['hotel_id'] );
	if ( ! $hotel_id ) {
		return;
	}

	$criteria = $criteria ? $criteria : roova_get_criteria();
	$details  = roova_get_hotel_details( $hotel_id );
	$url      = roova_criteria_url( get_permalink( $hotel_id ) );
	$nights   = roova_nights( $criteria['check_in'], $criteria['check_out'] );

	$landmark  = roova_hotel_feature_landmark( $hotel_id );
	$amenities = array_slice( roova_get_amenities( $hotel_id ), 0, 5 );

	// Three facilities, then three landmarks with the distance left off — the
	// distance already has its place, beside the location. The landmark already
	// printed up there is skipped: the same name twice on one card is a line
	// that says nothing the second time.
	$facilities = array_slice( roova_get_facilities( $hotel_id ), 0, 3 );

	$nearby = array();
	foreach ( roova_hotel_popular_landmarks( $hotel_id ) as $place ) {
		if ( $landmark && $place['name'] === $landmark['name'] ) {
			continue;
		}

		$nearby[] = $place;

		if ( count( $nearby ) >= 3 ) {
			break;
		}
	}

	$summary = function_exists( 'roova_hotel_review_summary' )
		? roova_hotel_review_summary( $hotel_id )
		: array( 'count' => 0 );

	$score   = function_exists( 'roova_hotel_rating' ) ? roova_hotel_rating( $hotel_id ) : 0.0;
	$reviews = $summary['count'] > 0 ? (int) $summary['count'] : (int) $details['review_count'];
	?>
	<article class="roova-result <?php echo $result['has_availability'] ? '' : 'roova-result--unavailable'; ?>" data-roova-hotel="<?php echo esc_attr( $hotel_id ); ?>">
		<div class="roova-result__media">
			<a class="roova-result__photo" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
				<?php
				if ( has_post_thumbnail( $hotel_id ) ) {
					echo get_the_post_thumbnail( $hotel_id, 'roova-hotel-card', array( 'loading' => 'lazy' ) );
				} else {
					echo '<span class="roova-hotel-card__placeholder"></span>';
				}
				?>
			</a>
			<?php roova_result_badges( $hotel_id ); ?>
		</div>

		<div class="roova-result__body">
			<div class="roova-result__title">
				<h2><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $hotel_id ) ); ?></a></h2>
				<?php if ( (int) $details['stars'] ) : ?>
					<span class="roova-result__stars"><?php echo roova_stars( (int) $details['stars'], 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<?php endif; ?>
			</div>

			<p class="roova-result__loc">
				<span class="roova-result__place">
					<?php roova_the_icon( 'pin', 14 ); ?>
					<?php echo esc_html( roova_hotel_location_label( $hotel_id ) ); ?>
				</span>
				<?php if ( $landmark ) : ?>
					<span class="roova-result__landmark">
						<?php
						printf(
							/* translators: 1: distance, for example 400 m; 2: landmark name */
							esc_html__( '%1$s to %2$s', 'roova' ),
							esc_html( $landmark['distance'] ),
							esc_html( $landmark['name'] )
						);
						?>
					</span>
				<?php endif; ?>
			</p>

			<?php if ( $amenities ) : ?>
				<div class="roova-result__amenities">
					<?php foreach ( $amenities as $amenity ) : ?>
						<span>
							<?php echo roova_amenity_icon( $amenity, 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php echo esc_html( $amenity->name ); ?>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $facilities || $nearby ) : ?>
				<p class="roova-result__highlights">
					<?php foreach ( $facilities as $facility ) : ?>
						<span class="roova-result__highlight">
							<?php roova_the_icon( 'check', 13 ); ?>
							<?php echo esc_html( $facility->name ); ?>
						</span>
					<?php endforeach; ?>

					<?php foreach ( $nearby as $place ) : ?>
						<span class="roova-result__highlight roova-result__highlight--near">
							<?php roova_the_icon( 'pin', 13 ); ?>
							<?php echo esc_html( $place['name'] ); ?>
						</span>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>

			<p class="roova-result__desk">
				<?php roova_the_icon( 'reception', 14 ); ?>
				<?php esc_html_e( 'Front desk [24 hours]', 'roova' ); ?>
			</p>
		</div>

		<div class="roova-result__aside">
			<?php if ( $score > 0 ) : ?>
				<div class="roova-result__rating">
					<span class="roova-result__rating-text">
						<?php if ( $details['score_label'] ) : ?>
							<strong><?php echo esc_html( $details['score_label'] ); ?></strong>
						<?php endif; ?>
						<?php if ( $reviews ) : ?>
							<span>
								<?php
								printf(
									/* translators: %s: number of reviews */
									esc_html( _n( '%s review', '%s reviews', $reviews, 'roova' ) ),
									esc_html( number_format_i18n( $reviews ) )
								);
								?>
							</span>
						<?php endif; ?>
					</span>
					<span class="roova-result__score"><?php echo esc_html( number_format_i18n( $score, 1 ) ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( $result['has_availability'] ) : ?>
				<div class="roova-result__buy">
					<?php if ( $result['rooms_left'] > 0 && $result['rooms_left'] <= 3 ) : ?>
						<span class="roova-room__scarcity">
							<?php
							printf(
								/* translators: %d: rooms left */
								esc_html( _n( 'Only %d room left', 'Only %d rooms left', $result['rooms_left'], 'roova' ) ),
								(int) $result['rooms_left']
							);
							?>
						</span>
					<?php endif; ?>

					<span class="roova-result__from"><?php esc_html_e( 'From', 'roova' ); ?></span>

					<p class="roova-result__price">
						<strong><?php echo wp_kses_post( wc_price( $result['rate'] ) ); ?></strong>
						<span><?php esc_html_e( '/ night', 'roova' ); ?></span>
					</p>

					<p class="roova-result__total">
						<?php
						printf(
							/* translators: 1: total price, 2: nights phrase */
							esc_html__( '%1$s for %2$s', 'roova' ),
							wp_kses_post( wc_price( $result['rate'] * $nights ) ),
							esc_html( sprintf( /* translators: %d: nights */ _n( '%d night', '%d nights', $nights, 'roova' ), $nights ) )
						);
						?>
					</p>

					<a class="roova-btn roova-result__cta" href="<?php echo esc_url( $url ); ?>#rooms">
						<?php esc_html_e( 'See rooms', 'roova' ); ?>
						<?php roova_the_icon( 'arrow-right', 15 ); ?>
					</a>
				</div>
			<?php else : ?>
				<div class="roova-result__buy">
					<p class="roova-unavailable"><?php esc_html_e( 'No rooms free for these dates', 'roova' ); ?></p>
					<a class="roova-btn roova-btn--ghost roova-result__cta" href="<?php echo esc_url( get_permalink( $hotel_id ) ); ?>">
						<?php esc_html_e( 'View hotel', 'roova' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

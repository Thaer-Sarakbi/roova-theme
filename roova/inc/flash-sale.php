<?php
/**
 * The homepage flash sale: four double rooms from four hotels, one night
 * tonight, at a fixed price, for one clock hour at a time.
 *
 * - The hour is the clock's own (`floor( time() / 3600 )`), so every visitor
 *   sees the same countdown and the same four rooms, and a new set starts at
 *   the top of every hour without a cron.
 * - The set is picked once per hour and stored, so a page cache, a second
 *   visitor and the add-to-cart all agree on it. The pick is deterministic for
 *   a given hour anyway, so two requests racing at :00 store the same set.
 * - Hotels shown last hour are left out when there are enough others.
 * - The flash price is attached to the cart line only by the flash form. The
 *   same room booked from its hotel page carries no flag and is priced as
 *   usual — that is the whole of "the flash sale is not considered there".
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

/**
 * The section's copy: key => array( label, default, control type ).
 *
 * One list, read by the Customizer and by roova_flash_text(), so the two
 * defaults cannot drift (the get_theme_mod() double-default trap).
 *
 * @return array
 */
function roova_flash_defaults() {
	return array(
		'flash_badge'  => array( __( 'Badge', 'roova' ), __( 'Flash sale', 'roova' ), 'text' ),
		'flash_note'   => array( __( 'Note beside the badge', 'roova' ), __( 'Limited rooms, this hour only', 'roova' ), 'text' ),
		'flash_title'  => array( __( 'Headline (before the price)', 'roova' ), __( 'Book now for only', 'roova' ), 'text' ),
		'flash_timer'  => array( __( 'Countdown label', 'roova' ), __( 'Offer ends in', 'roova' ), 'text' ),
		'flash_button' => array( __( 'Button text', 'roova' ), __( 'Book now', 'roova' ), 'text' ),
	);
}

/**
 * One line of the section's copy. A stored empty string hides the line.
 *
 * @param string $key Setting key, without the roova_ prefix.
 * @return string
 */
function roova_flash_text( $key ) {
	$defaults = roova_flash_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ][1] : '';

	return trim( (string) roova_option( $key, $default ) );
}

/**
 * Is the section switched on?
 *
 * @return bool
 */
function roova_flash_enabled() {
	return (bool) apply_filters( 'roova_flash_enabled', (bool) roova_option( 'flash_show', true ) );
}

/**
 * The flash price for one night. Fixed in code, not a setting (asked for
 * directly); the filter is for a developer, not the client.
 *
 * @return float
 */
function roova_flash_price() {
	return (float) apply_filters( 'roova_flash_price', 30 );
}

/**
 * How many rooms each hour shows.
 *
 * @return int
 */
function roova_flash_count() {
	return max( 1, (int) apply_filters( 'roova_flash_count', 4 ) );
}

/* -------------------------------------------------------------------------
 * The hour
 * ---------------------------------------------------------------------- */

/**
 * The flash hour a moment falls in: whole hours since the epoch.
 *
 * @param int|null $time Unix time, now when null.
 * @return int
 */
function roova_flash_slot( $time = null ) {
	$time = null === $time ? time() : (int) $time;

	return (int) floor( $time / 3600 );
}

/**
 * When a flash hour ends, as Unix time.
 *
 * @param int $slot Flash hour.
 * @return int
 */
function roova_flash_slot_end( $slot ) {
	return ( (int) $slot + 1 ) * 3600;
}

/**
 * How long a flash line may still be paid for once its hour is over.
 *
 * A guest who pressed Book now at :59 is on the checkout form when the hour
 * turns; this is the time they have to finish.
 *
 * @return int Seconds.
 */
function roova_flash_checkout_grace() {
	return max( 0, (int) apply_filters( 'roova_flash_checkout_grace', 15 * 60 ) );
}

/* -------------------------------------------------------------------------
 * Which rooms
 * ---------------------------------------------------------------------- */

/**
 * The words that make a room a double room.
 *
 * @return string[]
 */
function roova_flash_room_keywords() {
	return apply_filters( 'roova_flash_room_keywords', array( 'double' ) );
}

/**
 * Is this room name a double room?
 *
 * A whole word, case-insensitive: "Deluxe Double Room" and "Double (2 pax)"
 * count, "Doubletree Suite" does not. The rule the quad rooms use, and for the
 * same reason — a client renaming a room should not take it out of the sale.
 *
 * @param string $name Room name.
 * @return bool
 */
function roova_flash_is_double( $name ) {
	$name = trim( (string) $name );

	if ( '' === $name ) {
		return false;
	}

	foreach ( roova_flash_room_keywords() as $keyword ) {
		$keyword = trim( (string) $keyword );

		if ( '' !== $keyword && preg_match( '/\b' . preg_quote( $keyword, '/' ) . '\b/iu', $name ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Pick an hour's rooms from the candidates. Pure: no WordPress, no clock.
 *
 * Hotels are ordered by a hash of the hour and their ID — random-looking, but
 * the same answer for the same hour — with last hour's hotels moved to the end
 * so they are only reused when there are not enough others. One room per
 * hotel, chosen the same way.
 *
 * @param array $candidates      hotel_id => int[] room IDs.
 * @param int   $slot            Flash hour.
 * @param int[] $previous_hotels Hotels shown in the hour before.
 * @param int   $count           Rooms wanted.
 * @return int[] Room IDs, one per hotel.
 */
function roova_flash_pick( $candidates, $slot, $previous_hotels = array(), $count = 4 ) {
	$previous_hotels = array_map( 'intval', (array) $previous_hotels );
	$fresh           = array();
	$repeat          = array();

	foreach ( (array) $candidates as $hotel_id => $rooms ) {
		$rooms = array_values( array_filter( array_map( 'intval', (array) $rooms ) ) );
		if ( ! $rooms ) {
			continue;
		}

		$weight = md5( 'roova-flash-' . (int) $slot . '-hotel-' . (int) $hotel_id );

		if ( in_array( (int) $hotel_id, $previous_hotels, true ) ) {
			$repeat[ (int) $hotel_id ] = $weight;
		} else {
			$fresh[ (int) $hotel_id ] = $weight;
		}
	}

	asort( $fresh );
	asort( $repeat );

	$hotels = array_slice( array_merge( array_keys( $fresh ), array_keys( $repeat ) ), 0, max( 0, (int) $count ) );
	$picked = array();

	foreach ( $hotels as $hotel_id ) {
		$best = 0;
		$key  = '';

		foreach ( $candidates[ $hotel_id ] as $room_id ) {
			$room_id = (int) $room_id;
			if ( ! $room_id ) {
				continue;
			}

			$weight = md5( 'roova-flash-' . (int) $slot . '-room-' . $room_id );
			if ( '' === $key || strcmp( $weight, $key ) < 0 ) {
				$key  = $weight;
				$best = $room_id;
			}
		}

		if ( $best ) {
			$picked[] = $best;
		}
	}

	return $picked;
}

/**
 * The night every flash room is sold for: tonight.
 *
 * @return array check_in, check_out (Y-m-d).
 */
function roova_flash_stay() {
	$today = roova_today();

	return array(
		'check_in'  => $today,
		'check_out' => roova_add_days( $today, 1 ),
	);
}

/**
 * Has this hotel been left out of the flash sale?
 *
 * The "Leave out of the flash sale" box on the Hotel Details tab
 * (`_roova_flash_exclude`). A resort whose rooms cost several hundred a night
 * should not be offered at RM30 just because a room there is called "Double".
 *
 * @param int $hotel_id Hotel ID.
 * @return bool
 */
function roova_flash_hotel_excluded( $hotel_id ) {
	$hotel_id = (int) $hotel_id;
	$excluded = $hotel_id && 'yes' === get_post_meta( $hotel_id, '_roova_flash_exclude', true );

	return (bool) apply_filters( 'roova_flash_hotel_excluded', $excluded, $hotel_id );
}

/**
 * Every double room on the site with a free unit tonight, by hotel.
 *
 * @return array hotel_id => int[] room IDs.
 */
function roova_flash_candidates() {
	$query = new WP_Query( array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => 'room',
			),
		),
	) );

	$stay       = roova_flash_stay();
	$candidates = array();

	foreach ( $query->posts as $room_id ) {
		$room_id = (int) $room_id;

		if ( ! roova_flash_is_double( get_the_title( $room_id ) ) ) {
			continue;
		}

		$hotel_id = (int) roova_get_room_hotel_id( $room_id );
		if ( ! $hotel_id || 'publish' !== get_post_status( $hotel_id ) || roova_flash_hotel_excluded( $hotel_id ) ) {
			continue;
		}

		if ( Roova_Availability::available_units( $room_id, $stay['check_in'], $stay['check_out'] ) < 1 ) {
			continue;
		}

		$candidates[ $hotel_id ][] = $room_id;
	}

	return $candidates;
}

/**
 * The stored state: this hour's rooms and the hour before's.
 *
 * @param int|null $slot Flash hour, now when null.
 * @return array slot, rooms, previous_slot, previous_rooms.
 */
function roova_flash_state( $slot = null ) {
	$slot   = null === $slot ? roova_flash_slot() : (int) $slot;
	$stored = get_option( 'roova_flash_sale' );
	$stored = is_array( $stored ) ? $stored : array();

	if ( isset( $stored['slot'] ) && (int) $stored['slot'] === $slot && isset( $stored['rooms'] ) ) {
		return $stored;
	}

	// A new hour: last hour's hotels go to the back of the queue.
	$previous_rooms = ( isset( $stored['slot'], $stored['rooms'] ) && (int) $stored['slot'] === $slot - 1 )
		? array_map( 'intval', (array) $stored['rooms'] )
		: array();

	$previous_hotels = array();
	foreach ( $previous_rooms as $room_id ) {
		$previous_hotels[] = (int) roova_get_room_hotel_id( $room_id );
	}

	$state = array(
		'slot'           => $slot,
		'rooms'          => roova_flash_pick( roova_flash_candidates(), $slot, $previous_hotels, roova_flash_count() ),
		'previous_slot'  => $slot - 1,
		'previous_rooms' => $previous_rooms,
	);

	update_option( 'roova_flash_sale', $state, false );

	return $state;
}

/**
 * This hour's flash rooms.
 *
 * @return int[]
 */
function roova_flash_rooms() {
	$state = roova_flash_state();

	return array_map( 'intval', (array) $state['rooms'] );
}

/**
 * Which flash hour a room may be booked under right now, if any.
 *
 * This hour's rooms, plus last hour's for one minute after the turn: the
 * guest who pressed the button at 10:59:59 should not be told the sale is over
 * by the request that lands at 11:00:01.
 *
 * @param int $room_id Room ID.
 * @return int|null Flash hour, or null.
 */
function roova_flash_slot_for_room( $room_id ) {
	$room_id = (int) $room_id;
	$state   = roova_flash_state();

	if ( in_array( $room_id, array_map( 'intval', (array) $state['rooms'] ), true ) ) {
		return (int) $state['slot'];
	}

	$late = time() - roova_flash_slot_end( (int) $state['previous_slot'] );
	if ( $late >= 0 && $late < 60 && in_array( $room_id, array_map( 'intval', (array) $state['previous_rooms'] ), true ) ) {
		return (int) $state['previous_slot'];
	}

	return null;
}

/* -------------------------------------------------------------------------
 * The cart
 * ---------------------------------------------------------------------- */

/**
 * Did this add-to-cart come from a flash card?
 *
 * @return bool
 */
function roova_flash_requested() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce owns the add-to-cart request; the flag only asks for the flash rule, which is then checked.
	return ! empty( $_REQUEST['roova_flash'] );
}

/**
 * The stay a flash card books, or why it cannot.
 *
 * Tonight, one night, one room, two adults: none of it read from the request,
 * so none of it can be changed by the guest. Called by
 * Roova_Cart::booking_from_request() in place of its own reading.
 *
 * @param int $room_id Room ID.
 * @return array|WP_Error
 */
function roova_flash_booking( $room_id ) {
	$room_id = absint( $room_id );
	$slot    = roova_flash_slot_for_room( $room_id );

	if ( null === $slot ) {
		return new WP_Error( 'roova_flash_ended', __( 'That flash sale room is no longer on offer. Take a look at this hour\'s rooms.', 'roova' ) );
	}

	$stay = roova_flash_stay();

	return array(
		'room_id'   => $room_id,
		'hotel_id'  => roova_get_room_hotel_id( $room_id ),
		'check_in'  => $stay['check_in'],
		'check_out' => $stay['check_out'],
		'nights'    => 1,
		'adults'    => 2,
		'children'  => 0,
		'flash'     => array(
			'slot'  => (int) $slot,
			'price' => roova_flash_price(),
		),
	);
}

/**
 * Is this cart line a flash booking?
 *
 * @param array $item Cart item (or anything carrying roova_booking).
 * @return bool
 */
function roova_flash_is_line( $item ) {
	return ! empty( $item['roova_booking']['flash'] );
}

/**
 * Does the cart hold a flash booking?
 *
 * @param WC_Cart|null $cart Cart.
 * @return bool
 */
function roova_cart_has_flash( $cart = null ) {
	$cart = $cart ? $cart : ( function_exists( 'WC' ) ? WC()->cart : null );
	if ( ! $cart ) {
		return false;
	}

	foreach ( $cart->get_cart() as $item ) {
		if ( roova_flash_is_line( $item ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Has a flash line's time to be paid for run out?
 *
 * @param array    $flash The line's flash data.
 * @param int|null $time  Unix time, now when null.
 * @return bool
 */
function roova_flash_line_expired( $flash, $time = null ) {
	$time = null === $time ? time() : (int) $time;

	return $time >= roova_flash_slot_end( (int) $flash['slot'] ) + roova_flash_checkout_grace();
}

/**
 * Always one room on a flash line.
 *
 * @param int $quantity   Quantity.
 * @param int $product_id Product ID.
 * @return int
 */
function roova_flash_add_quantity( $quantity, $product_id ) {
	unset( $product_id );

	return roova_flash_requested() ? 1 : $quantity;
}
add_filter( 'woocommerce_add_to_cart_quantity', 'roova_flash_add_quantity', 10, 2 );

/**
 * No coupon on a flash booking: the price is the price.
 *
 * @param bool      $valid  Valid so far.
 * @param WC_Coupon $coupon Coupon.
 * @return bool
 * @throws Exception When the cart carries a flash booking.
 */
function roova_flash_block_coupons( $valid, $coupon = null ) {
	unset( $coupon );

	if ( $valid && roova_cart_has_flash() ) {
		throw new Exception( esc_html__( 'Coupons cannot be used on a flash sale booking.', 'roova' ), 100 );
	}

	return $valid;
}
add_filter( 'woocommerce_coupon_is_valid', 'roova_flash_block_coupons', 10, 2 );

/* -------------------------------------------------------------------------
 * The section
 * ---------------------------------------------------------------------- */

/**
 * The price as the design prints it: "RM" and "30", without ".00".
 *
 * @return array symbol, amount.
 */
function roova_flash_price_parts() {
	$price    = roova_flash_price();
	$decimals = floor( $price ) === $price ? 0 : wc_get_price_decimals();

	return array(
		'symbol' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
		'amount' => number_format_i18n( $price, $decimals ),
	);
}

/**
 * The homepage section.
 */
function roova_flash_sale_section() {
	if ( ! roova_flash_enabled() ) {
		return;
	}

	$rooms = roova_flash_rooms();
	if ( ! $rooms ) {
		return;
	}

	$slot  = roova_flash_slot();
	$left  = max( 0, roova_flash_slot_end( $slot ) - time() );
	$price = roova_flash_price_parts();

	$badge  = roova_flash_text( 'flash_badge' );
	$note   = roova_flash_text( 'flash_note' );
	$title  = roova_flash_text( 'flash_title' );
	$timer  = roova_flash_text( 'flash_timer' );
	?>
	<section class="roova-flash" id="flash-sale" data-roova-flash data-slot="<?php echo esc_attr( $slot ); ?>">
		<div class="wrap">
			<div class="roova-flash__panel">
				<span class="roova-flash__glow" aria-hidden="true"></span>

				<div class="roova-flash__head">
					<div class="roova-flash__intro">
						<?php if ( $badge || $note ) : ?>
							<div class="roova-flash__tags">
								<?php if ( $badge ) : ?>
									<span class="roova-flash__badge">
										<svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true" focusable="false"><path d="M13 2L3 14h9l-1 8 10-12h-9z" fill="currentColor"/></svg>
										<?php echo esc_html( $badge ); ?>
									</span>
								<?php endif; ?>
								<?php if ( $note ) : ?>
									<span class="roova-flash__note"><?php echo esc_html( $note ); ?></span>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<h2 class="roova-flash__title">
							<?php if ( $title ) : ?>
								<span class="roova-flash__lead"><?php echo esc_html( $title ); ?></span>
							<?php endif; ?>
							<span class="roova-flash__price">
								<span class="roova-flash__currency"><?php echo esc_html( $price['symbol'] ); ?></span>
								<span class="roova-flash__amount"><?php echo esc_html( $price['amount'] ); ?></span>
								<span class="roova-flash__per"><?php esc_html_e( '/ night', 'roova' ); ?></span>
							</span>
						</h2>
					</div>

					<div class="roova-flash__timer" role="timer" aria-live="off">
						<?php if ( $timer ) : ?>
							<span class="roova-flash__timer-label"><?php echo esc_html( $timer ); ?></span>
						<?php endif; ?>
						<div class="roova-flash__clock">
							<?php // Each offer lasts one hour at most, so the hours box always reads 00. ?>
							<div class="roova-flash__unit">
								<span class="roova-flash__digits" data-roova-flash-hour>00</span>
								<span class="roova-flash__unit-label"><?php esc_html_e( 'Hour', 'roova' ); ?></span>
							</div>
							<span class="roova-flash__colon" aria-hidden="true">:</span>
							<div class="roova-flash__unit">
								<span class="roova-flash__digits" data-roova-flash-min><?php echo esc_html( sprintf( '%02d', floor( $left / 60 ) ) ); ?></span>
								<span class="roova-flash__unit-label"><?php esc_html_e( 'Min', 'roova' ); ?></span>
							</div>
							<span class="roova-flash__colon" aria-hidden="true">:</span>
							<div class="roova-flash__unit">
								<span class="roova-flash__digits" data-roova-flash-sec><?php echo esc_html( sprintf( '%02d', $left % 60 ) ); ?></span>
								<span class="roova-flash__unit-label"><?php esc_html_e( 'Sec', 'roova' ); ?></span>
							</div>
						</div>
					</div>
				</div>

				<?php
				// The homepage prints no store notices of its own, so a flash
				// booking refused here (sold out a second ago, the hour just
				// turned) would otherwise land back on the page saying nothing.
				if ( function_exists( 'wc_notice_count' ) && wc_notice_count() ) :
					?>
					<div class="roova-flash__notices"><?php wc_print_notices(); ?></div>
				<?php endif; ?>

				<div class="roova-flash__grid" data-roova-flash-grid>
					<?php roova_flash_sale_cards( $rooms ); ?>
				</div>
			</div>
		</div>
	</section>
	<?php
}

/**
 * The cards, on their own so the refresh can redraw them.
 *
 * @param int[] $rooms Room IDs.
 */
function roova_flash_sale_cards( $rooms ) {
	foreach ( $rooms as $room_id ) {
		roova_flash_room_card( $room_id );
	}
}

/**
 * One flash room.
 *
 * The photo and the name open the hotel page — for tonight, at that page's own
 * price. Only the button books at the flash price.
 *
 * @param int $room_id Room ID.
 */
function roova_flash_room_card( $room_id ) {
	$room = wc_get_product( $room_id );
	if ( ! $room ) {
		return;
	}

	$hotel_id = (int) roova_get_room_hotel_id( $room_id );
	if ( ! $hotel_id ) {
		return;
	}

	$stay     = roova_flash_stay();
	$criteria = array_merge( roova_get_criteria(), $stay, array(
		'destination' => '',
		'rooms'       => 1,
		'adults'      => 2,
		'children'    => 0,
	) );
	$url      = roova_criteria_url( get_permalink( $hotel_id ), $criteria ) . '#room-' . $room_id;
	$free     = Roova_Availability::available_units( $room_id, $stay['check_in'], $stay['check_out'], array( 'exclude_session_holds' => true ) ) > 0;
	$landmark = roova_hotel_feature_landmark( $hotel_id );
	$location = roova_hotel_location_label( $hotel_id );
	$price    = roova_flash_price_parts();
	$image_id = $room->get_image_id() ? $room->get_image_id() : get_post_thumbnail_id( $hotel_id );
	$button   = roova_flash_text( 'flash_button' );
	$button   = '' !== $button ? $button : __( 'Book now', 'roova' );
	?>
	<article class="roova-flash-card<?php echo $free ? '' : ' is-sold-out'; ?>">
		<a class="roova-flash-card__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
			<?php
			if ( $image_id ) {
				echo wp_get_attachment_image( $image_id, 'roova-hotel-card', false, array( 'loading' => 'lazy', 'alt' => '' ) );
			} else {
				echo '<span class="roova-hotel-card__placeholder"></span>';
			}
			?>
			<span class="roova-flash-card__tag"><?php echo esc_html( $price['symbol'] . $price['amount'] ); ?></span>
		</a>

		<div class="roova-flash-card__body">
			<h3 class="roova-flash-card__title">
				<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $hotel_id ) ); ?></a>
			</h3>
			<?php if ( $location || $landmark ) : ?>
				<p class="roova-flash-card__loc">
					<?php if ( $location ) : ?>
						<span class="roova-flash-card__place"><?php roova_the_icon( 'pin', 14 ); ?><?php echo esc_html( $location ); ?></span>
					<?php endif; ?>
					<?php if ( $landmark ) : ?>
						<span class="roova-flash-card__landmark">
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
			<?php endif; ?>

			<?php if ( $free ) : ?>
				<?php // Back to this section if the booking is refused, where the reason is printed. ?>
				<form class="roova-flash-card__form" method="post" action="<?php echo esc_url( home_url( '/' ) . '#flash-sale' ); ?>">
					<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $room_id ); ?>" />
					<input type="hidden" name="roova_flash" value="1" />
					<button type="submit" class="roova-flash-card__book"><?php echo esc_html( $button ); ?></button>
				</form>
			<?php else : ?>
				<span class="roova-flash-card__book is-disabled" aria-disabled="true"><?php esc_html_e( 'Sold out', 'roova' ); ?></span>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/**
 * The cards for the hour the page asks about, for a page served from cache or
 * left open past the hour.
 *
 * No nonce: it is the same public markup the homepage prints, and a cached
 * homepage carries a nonce that may have expired — which is exactly when this
 * is called.
 */
function roova_ajax_flash_sale() {
	if ( ! roova_flash_enabled() ) {
		wp_send_json_error();
	}

	ob_start();
	roova_flash_sale_cards( roova_flash_rooms() );
	$html = ob_get_clean();

	nocache_headers();
	wp_send_json_success( array(
		'slot' => roova_flash_slot(),
		'html' => $html,
	) );
}
add_action( 'wp_ajax_roova_flash_sale', 'roova_ajax_flash_sale' );
add_action( 'wp_ajax_nopriv_roova_flash_sale', 'roova_ajax_flash_sale' );

/**
 * The countdown script, on the homepage only.
 */
function roova_enqueue_flash_sale_assets() {
	if ( ! is_front_page() || ! roova_flash_enabled() ) {
		return;
	}

	// roova-theme for roovaData.ajaxUrl.
	wp_enqueue_script( 'roova-flash-sale', ROOVA_URI . 'assets/js/flash-sale.js', array( 'roova-theme' ), ROOVA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'roova_enqueue_flash_sale_assets', 20 );

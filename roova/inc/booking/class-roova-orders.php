<?php
/**
 * Turning checkout into bookings, and keeping bookings in step with order status.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Roova_Orders
 */
class Roova_Orders {

	/**
	 * Hooks.
	 */
	public static function init() {
		// Classic checkout: fires after the order and its line items exist,
		// but before payment is taken.
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'on_checkout' ), 10, 3 );
		// Cart/Checkout Blocks (Store API) equivalent.
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'on_store_api_checkout' ), 10, 1 );

		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 4 );

		add_action( 'woocommerce_before_delete_order', array( __CLASS__, 'on_order_deleted' ), 10, 1 );
		add_action( 'woocommerce_trash_order', array( __CLASS__, 'on_order_deleted' ), 10, 1 );
		add_action( 'wp_trash_post', array( __CLASS__, 'on_post_trashed' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'on_post_trashed' ) );
		add_action( 'woocommerce_before_delete_order_item', array( __CLASS__, 'on_order_item_deleted' ) );

		// An unpaid order that times out (or that the guest abandons at the
		// payment page) is cancelled by WooCommerce, not by anyone deciding to
		// cancel a stay. Priority 1, so the mark is on the order before the
		// email listeners on the same hook (priority 10) run.
		add_action( 'woocommerce_order_status_pending_to_cancelled', array( __CLASS__, 'mark_cancelled_unpaid' ), 1, 2 );
		add_action( 'woocommerce_order_status_failed_to_cancelled', array( __CLASS__, 'mark_cancelled_unpaid' ), 1, 2 );
		// Late, so emails registered by other plugins (YayMail, gateways) are
		// in the list too.
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'guard_customer_emails' ), 999 );
	}

	/* ---------------------------------------------------------------------
	 * Unpaid orders that get cancelled
	 * ------------------------------------------------------------------ */

	/**
	 * Put the unpaid-cancellation guard on every customer-facing email.
	 *
	 * The guest walked away from the payment page, usually to book again and
	 * pay. An hour later WooCommerce cancels the abandoned order, and a
	 * "your order has been cancelled" email lands next to the confirmation
	 * of the stay they did pay for. Nothing they booked was cancelled.
	 *
	 * Core WooCommerce sends the customer nothing on pending → cancelled;
	 * the email comes from whatever plugin added one. So the guard goes on
	 * every customer email rather than one ID. The store's own "Cancelled
	 * order" notice to the admin is not a customer email and is left alone.
	 *
	 * @param WC_Email[] $emails Registered emails.
	 * @return WC_Email[]
	 */
	public static function guard_customer_emails( $emails ) {
		foreach ( (array) $emails as $email ) {
			if ( is_object( $email ) && ! empty( $email->id ) && method_exists( $email, 'is_customer_email' ) && $email->is_customer_email() ) {
				add_filter( 'woocommerce_email_enabled_' . $email->id, array( __CLASS__, 'silence_unpaid_cancel_email' ), 20, 3 );
			}
		}
		return $emails;
	}

	/**
	 * Flag an order cancelled straight out of pending/failed, i.e. never paid.
	 *
	 * A flag on the order rather than a static: WooCommerce may defer
	 * transactional emails and send them later from a fresh copy of the order.
	 * save_meta_data() writes only the meta, so no status transition re-runs.
	 *
	 * @param int      $order_id Order ID.
	 * @param WC_Order $order    Order.
	 */
	public static function mark_cancelled_unpaid( $order_id, $order = null ) {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order || $order->get_date_paid() ) {
			return;
		}
		$order->update_meta_data( '_roova_cancelled_unpaid', 1 );
		$order->save_meta_data();
	}

	/**
	 * Refuse the cancellation email for an order that was never paid.
	 *
	 * @param bool          $enabled Whether the email is enabled.
	 * @param WC_Order|null $order   The order the email is about.
	 * @param WC_Email|null $email   The email.
	 * @return bool
	 */
	public static function silence_unpaid_cancel_email( $enabled, $order = null, $email = null ) {
		if ( ! $enabled || ! $order instanceof WC_Order ) {
			return $enabled;
		}
		if ( ! $order->has_status( 'cancelled' ) || ! $order->get_meta( '_roova_cancelled_unpaid' ) || $order->get_date_paid() ) {
			return $enabled;
		}
		/**
		 * Whether to keep a customer email quiet for a never-paid order that
		 * was cancelled. Return false to let a particular email through.
		 *
		 * @param bool     $silence Default true.
		 * @param WC_Order $order   The cancelled order.
		 * @param WC_Email $email   The email about to be sent.
		 */
		return apply_filters( 'roova_silence_unpaid_cancel_email', true, $order, $email ) ? false : $enabled;
	}

	/**
	 * How long an unpaid order's booking row survives, in minutes.
	 *
	 * This is tidy-up, not inventory: an unpaid order holds no dates at all
	 * (see Roova_Availability::active_statuses()). It is only how long the row
	 * waits to be marked cancelled, so the Bookings screen stops listing an
	 * order nobody ever paid for as though it were still going somewhere.
	 *
	 * @return int
	 */
	public static function pending_minutes() {
		return (int) apply_filters( 'roova_pending_order_minutes', (int) roova_option( 'pending_minutes', 60 ) );
	}

	/* ---------------------------------------------------------------------
	 * Checkout
	 * ------------------------------------------------------------------ */

	/**
	 * Classic checkout entry point.
	 *
	 * @param int      $order_id Order ID.
	 * @param array    $posted   Posted data.
	 * @param WC_Order $order    Order.
	 * @throws Exception When a room was taken while the guest was checking out.
	 */
	public static function on_checkout( $order_id, $posted, $order ) {
		unset( $posted );

		$order = $order ? $order : wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		self::commit_order( $order );
	}

	/**
	 * Store API (Blocks) checkout entry point.
	 *
	 * @param WC_Order $order Order.
	 * @throws Exception When a room was taken while the guest was checking out.
	 */
	public static function on_store_api_checkout( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		try {
			self::commit_order( $order );
		} catch ( Exception $error ) {
			// The Store API renders RouteException cleanly in the block
			// checkout; a bare Exception would surface as a server error.
			if ( class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'roova_booking_conflict',
					esc_html( $error->getMessage() ),
					409
				);
			}

			throw $error;
		}
	}

	/**
	 * Attach this order's holds to it, and check the stay can still be honoured.
	 *
	 * Each room is checked inside its own named lock, so two guests racing for
	 * the last unit are serialised and exactly one of them gets past here.
	 *
	 * What this does *not* do is book the room. The rows come out of it as
	 * 'pending', which holds no dates: the order has been placed and not paid
	 * for, and until it is the room stays on sale. `on_status_changed()` turns
	 * these rows into real bookings the moment the order is paid.
	 *
	 * @param WC_Order $order Order.
	 * @throws Exception When a stay can no longer be honoured.
	 */
	public static function commit_order( $order ) {
		$committed = array();

		// Rows already attached to this order must never count against it.
		$own_rows = array();
		foreach ( Roova_Holds::get_by_order( $order->get_id() ) as $row ) {
			$own_rows[ (int) $row['order_item_id'] ] = (int) $row['id'];
		}

		foreach ( $order->get_items() as $item_id => $item ) {
			$booking = $item->get_meta( '_roova_booking', true );
			if ( ! is_array( $booking ) || empty( $booking['room_id'] ) ) {
				continue;
			}

			$room_id       = absint( $booking['room_id'] );
			$units         = max( 1, (int) $item->get_quantity() );
			$cart_item_key = (string) $item->get_meta( '_roova_cart_item_key', true );

			$locked = Roova_Holds::lock( $room_id );

			$hold = self::find_hold_for_item( $item, $booking, $cart_item_key );

			$exclude_ids = array_values( $own_rows );
			if ( $hold ) {
				$exclude_ids[] = (int) $hold['id'];
			}

			$available = Roova_Availability::available_units(
				$room_id,
				$booking['check_in'],
				$booking['check_out'],
				array( 'exclude_ids' => $exclude_ids )
			);

			if ( $available < $units ) {
				if ( $locked ) {
					Roova_Holds::unlock( $room_id );
				}

				// Undo anything already committed for this order so we never
				// leave a half-booked stay behind.
				self::release_order_rows( $order->get_id(), $committed );

				$product = wc_get_product( $room_id );
				$name    = $product ? $product->get_name() : __( 'this room', 'roova' );

				$order->update_status(
					'failed',
					sprintf(
						/* translators: %s: room name */
						__( 'Booking conflict: %s sold out while this order was being placed.', 'roova' ),
						$name
					)
				);

				throw new Exception(
					esc_html(
						sprintf(
							/* translators: %s: room name */
							__( 'Sorry — %s was just booked by someone else for those dates. Please choose different dates or another room.', 'roova' ),
							$name
						)
					)
				);
			}

			// 'pending' is a record of what was ordered, not a claim on the
			// dates — see Roova_Availability::active_statuses().
			$row_data = array(
				'order_id'      => $order->get_id(),
				'order_item_id' => $item_id,
				'status'        => 'pending',
				'units'         => $units,
				'guest_name'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'expires_at'    => self::pending_expiry(),
			);

			if ( $hold ) {
				Roova_Holds::update( (int) $hold['id'], $row_data );
				$committed[] = (int) $hold['id'];
			} else {
				// The hold expired mid-checkout but the room is still free.
				$new_id = Roova_Holds::insert( array_merge(
					$row_data,
					array(
						'room_id'    => $room_id,
						'hotel_id'   => roova_get_room_hotel_id( $room_id ),
						'session_id' => roova_session_id(),
						'check_in'   => $booking['check_in'],
						'check_out'  => $booking['check_out'],
						'adults'     => isset( $booking['adults'] ) ? (int) $booking['adults'] : 1,
						'children'   => isset( $booking['children'] ) ? (int) $booking['children'] : 0,
					)
				) );
				if ( $new_id ) {
					$committed[] = $new_id;
				}
			}

			if ( $locked ) {
				Roova_Holds::unlock( $room_id );
			}
		}

		if ( $committed ) {
			$order->update_meta_data( '_roova_has_bookings', 'yes' );
			$order->save();
		}
	}

	/**
	 * Locate the hold behind an order line.
	 *
	 * The hold's row ID is carried through the cart, so it is the reliable
	 * lookup; the cart item key is only a fallback for lines that predate it.
	 *
	 * @param WC_Order_Item_Product $item          Line item.
	 * @param array                 $booking       Booking payload from the line.
	 * @param string                $cart_item_key Cart item key.
	 * @return array|null
	 */
	protected static function find_hold_for_item( $item, $booking, $cart_item_key ) {
		$hold_id = 0;

		if ( ! empty( $booking['hold_id'] ) ) {
			$hold_id = (int) $booking['hold_id'];
		} elseif ( $item->get_meta( '_roova_hold_id', true ) ) {
			$hold_id = (int) $item->get_meta( '_roova_hold_id', true );
		}

		if ( $hold_id ) {
			$row = Roova_Holds::get( $hold_id );

			// Only accept it if it is still an unclaimed hold for this stay.
			if ( $row
				&& 'hold' === $row['status']
				&& (int) $row['room_id'] === (int) $booking['room_id']
				&& $row['check_in'] === $booking['check_in']
				&& $row['check_out'] === $booking['check_out']
			) {
				return $row;
			}
		}

		return $cart_item_key ? Roova_Holds::get_by_cart_item_key( $cart_item_key ) : null;
	}

	/**
	 * When an unpaid order's row stops being listed as live.
	 *
	 * Nothing about availability depends on this — see pending_minutes().
	 *
	 * @return string|null MySQL datetime, or null for no expiry.
	 */
	protected static function pending_expiry() {
		$minutes = self::pending_minutes();
		if ( $minutes < 1 ) {
			return null;
		}
		return gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) + ( $minutes * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Roll rows back to holds after a failed commit.
	 *
	 * @param int   $order_id Order ID.
	 * @param int[] $row_ids  Rows already committed in this run.
	 */
	protected static function release_order_rows( $order_id, $row_ids ) {
		foreach ( $row_ids as $row_id ) {
			Roova_Holds::update( $row_id, array(
				'status'        => 'cancelled',
				'order_id'      => absint( $order_id ),
				'order_item_id' => null,
				'expires_at'    => null,
			) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Order status
	 * ------------------------------------------------------------------ */

	/**
	 * Booking status for an order status.
	 *
	 * 'confirmed' is the only one of these that takes the room off sale, and
	 * only WooCommerce's own paid statuses reach it. Everything before payment
	 * — pending, on-hold, a draft — maps to 'pending', which records the order
	 * without holding its dates.
	 *
	 * @param string $order_status Order status without the wc- prefix.
	 * @return string
	 */
	public static function map_status( $order_status ) {
		$map = array(
			'pending'    => 'pending',
			'on-hold'    => 'pending',
			'processing' => 'confirmed',
			'completed'  => 'confirmed',
			'cancelled'  => 'cancelled',
			'refunded'   => 'cancelled',
			'failed'     => 'cancelled',
			'checkout-draft' => 'pending',
		);

		return isset( $map[ $order_status ] ) ? $map[ $order_status ] : 'pending';
	}

	/**
	 * Keep booking rows in step with the order.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order.
	 */
	public static function on_status_changed( $order_id, $from, $to, $order ) {
		unset( $from );

		$order = $order ? $order : wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$new_status = self::map_status( $to );
		$rows       = Roova_Holds::get_by_order( $order_id );

		/*
		 * A manually created order, or one whose rows were cleaned up: rebuild
		 * from the line item meta so admin-entered bookings still block dates.
		 * Only for confirmed statuses — a brand new order passes through
		 * 'pending' on its way to checkout's own commit, and rebuilding there
		 * would create a row that competes with the order it belongs to.
		 */
		if ( ! $rows && 'confirmed' === $new_status ) {
			self::rebuild_rows_from_order( $order );
			$rows = Roova_Holds::get_by_order( $order_id );
		}

		foreach ( $rows as $row ) {
			$data = array( 'status' => $new_status );

			if ( 'confirmed' === $new_status ) {
				// Paid: this is the moment the room is actually taken, and a
				// paid stay never expires.
				$data['expires_at'] = null;
			} elseif ( 'pending' === $new_status && empty( $row['expires_at'] ) ) {
				/*
				 * Back to unpaid — a confirmed order put on hold, say. The dates
				 * go back on sale either way; the expiry is only so the row stops
				 * being listed as live. An order awaiting a bank transfer is no
				 * exception: money not yet received is a room not yet sold.
				 */
				$data['expires_at'] = self::pending_expiry();
			}

			Roova_Holds::update( (int) $row['id'], $data );
		}

		if ( 'confirmed' === $new_status ) {
			self::flag_overbooking( $order );
		}
	}

	/**
	 * Recreate booking rows from an order's line item meta.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function rebuild_rows_from_order( $order ) {
		foreach ( $order->get_items() as $item_id => $item ) {
			$booking = $item->get_meta( '_roova_booking', true );
			if ( ! is_array( $booking ) || empty( $booking['room_id'] ) ) {
				continue;
			}

			Roova_Holds::insert( array(
				'room_id'       => absint( $booking['room_id'] ),
				'hotel_id'      => roova_get_room_hotel_id( $booking['room_id'] ),
				'order_id'      => $order->get_id(),
				'order_item_id' => $item_id,
				'status'        => 'pending',
				'check_in'      => $booking['check_in'],
				'check_out'     => $booking['check_out'],
				'units'         => max( 1, (int) $item->get_quantity() ),
				'adults'        => isset( $booking['adults'] ) ? (int) $booking['adults'] : 1,
				'children'      => isset( $booking['children'] ) ? (int) $booking['children'] : 0,
				'guest_name'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			) );
		}
	}

	/**
	 * Warn the front desk if a paid order ended up overbooking a room.
	 *
	 * A paid stay is never silently dropped — staff resolve it instead.
	 *
	 * @param WC_Order $order Order.
	 */
	protected static function flag_overbooking( $order ) {
		foreach ( Roova_Holds::get_by_order( $order->get_id() ) as $row ) {
			$details = roova_get_room_details( $row['room_id'] );
			$booked  = Roova_Availability::booked_units( $row['room_id'], $row['check_in'], $row['check_out'] );

			if ( $booked > $details['units'] ) {
				$product = wc_get_product( $row['room_id'] );
				$order->add_order_note(
					sprintf(
						/* translators: 1: room name, 2: units booked, 3: units available */
						__( 'Overbooking warning: %1$s has %2$d units booked for these dates but only %3$d exist. Please contact the guest.', 'roova' ),
						$product ? $product->get_name() : '#' . $row['room_id'],
						$booked,
						$details['units']
					)
				);
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Deletion
	 * ------------------------------------------------------------------ */

	/**
	 * Free the dates when an order is trashed or deleted.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function on_order_deleted( $order_id ) {
		foreach ( Roova_Holds::get_by_order( $order_id ) as $row ) {
			Roova_Holds::update( (int) $row['id'], array(
				'status'     => 'cancelled',
				'expires_at' => null,
			) );
		}
	}

	/**
	 * Legacy post-storage orders.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_post_trashed( $post_id ) {
		if ( 'shop_order' === get_post_type( $post_id ) ) {
			self::on_order_deleted( $post_id );
		}
	}

	/**
	 * Free the dates when a line item is removed from an order.
	 *
	 * @param int $item_id Order item ID.
	 */
	public static function on_order_item_deleted( $item_id ) {
		global $wpdb;

		$table = Roova_Schema::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'cancelled', order_item_id = NULL, expires_at = NULL WHERE order_item_id = %d", absint( $item_id ) ) );
		// phpcs:enable
	}
}

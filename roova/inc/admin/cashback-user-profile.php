<?php
/**
 * The Cashback rewards section on a user's profile screen.
 *
 * Shows the member's three balances and every entry in their ledger, and lets
 * an admin add a credit (a goodwill gesture, a promotion, cashback from a stay
 * booked off the site) or a deduction (cashback honoured at the desk).
 *
 * Both go through `roova_cashback_record()`, so the history stays a list of
 * entries and every balance is still added up from it. A manual entry's key
 * starts with `manual-`. Only those entries can be removed here, because an
 * earning that came from a stay would be written again by the next
 * `roova_cashback_sync()`.
 *
 * Gated on `edit_users`, like the VIP status field: `edit_user` alone is true
 * for a member editing their own profile.
 *
 * @package Roova
 */

defined( 'ABSPATH' ) || exit;

/**
 * Key prefix of an entry added on this screen.
 */
const ROOVA_CASHBACK_MANUAL_PREFIX = 'manual-';

/**
 * May the current user change someone's cashback?
 *
 * @param int $user_id The user being edited.
 * @return bool
 */
function roova_cashback_can_edit_user( $user_id ) {
	return current_user_can( 'edit_users' ) && current_user_can( 'edit_user', absint( $user_id ) );
}

/**
 * Was this entry added by hand?
 *
 * @param array $entry Ledger entry.
 * @return bool
 */
function roova_cashback_is_manual( $entry ) {
	return 0 === strpos( (string) $entry['key'], ROOVA_CASHBACK_MANUAL_PREFIX );
}

/**
 * The section, under its own heading.
 *
 * @param WP_User $user The user being edited.
 */
function roova_cashback_user_field( $user ) {
	if ( ! roova_cashback_enabled() || ! roova_cashback_can_edit_user( $user->ID ) ) {
		return;
	}

	$balances = roova_cashback_balances( $user->ID );
	$ledger   = roova_cashback_ledger( $user->ID );
	?>
	<h2 id="roova-cashback"><?php esc_html_e( 'Cashback rewards', 'roova' ); ?></h2>

	<table class="form-table" role="presentation">
		<tr>
			<th><?php esc_html_e( 'Balance', 'roova' ); ?></th>
			<td>
				<p>
					<?php
					printf(
						/* translators: 1: available amount, 2: pending amount, 3: total ever earned */
						wp_kses_post( __( '<strong>Available:</strong> %1$s &nbsp;·&nbsp; <strong>Pending:</strong> %2$s &nbsp;·&nbsp; <strong>Total earned:</strong> %3$s', 'roova' ) ),
						wp_kses_post( roova_cashback_amount( $balances['available'] ) ),
						wp_kses_post( roova_cashback_amount( $balances['pending'] ) ),
						wp_kses_post( roova_cashback_amount( $balances['earned'] ) )
					);
					?>
				</p>
				<p class="description"><?php esc_html_e( 'This is what the member sees on the Cashback rewards tab of their account.', 'roova' ); ?></p>
			</td>
		</tr>

		<tr>
			<th><?php esc_html_e( 'History', 'roova' ); ?></th>
			<td>
				<?php if ( ! $ledger ) : ?>
					<p><?php esc_html_e( 'No cashback yet.', 'roova' ); ?></p>
				<?php else : ?>
					<table class="widefat striped roova-cashback-user__ledger">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Date', 'roova' ); ?></th>
								<th><?php esc_html_e( 'Description', 'roova' ); ?></th>
								<th><?php esc_html_e( 'Amount', 'roova' ); ?></th>
								<th><?php esc_html_e( 'Status', 'roova' ); ?></th>
								<th><?php esc_html_e( 'Remove', 'roova' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $ledger as $entry ) : ?>
								<?php
								$redeem = 'redeem' === $entry['type'];
								$label  = '' !== $entry['label'] ? $entry['label'] : ( $redeem ? __( 'Cashback redeemed', 'roova' ) : __( 'Cashback earned', 'roova' ) );
								$state  = roova_cashback_entry_state( $entry );
								if ( ! $redeem && ! roova_cashback_entry_cleared( $entry ) ) {
									$state = sprintf(
										/* translators: %s: date the amount becomes available */
										__( 'Pending until %s', 'roova' ),
										date_i18n( get_option( 'date_format' ), strtotime( $entry['clears'] . ' 00:00:00' ) )
									);
								}
								?>
								<tr>
									<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $entry['earned'] . ' 00:00:00' ) ) ); ?></td>
									<td>
										<?php echo esc_html( $label ); ?>
										<?php if ( $entry['order_id'] ) : ?>
											<?php $order = function_exists( 'wc_get_order' ) ? wc_get_order( $entry['order_id'] ) : null; ?>
											<?php if ( $order ) : ?>
												<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a>
											<?php endif; ?>
										<?php elseif ( roova_cashback_is_manual( $entry ) ) : ?>
											<em>(<?php esc_html_e( 'added by hand', 'roova' ); ?>)</em>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $redeem ? '−' : '+' ); ?><?php echo wp_kses_post( roova_cashback_amount( $entry['amount'] ) ); ?></td>
									<td><?php echo esc_html( $state ); ?></td>
									<td>
										<?php if ( roova_cashback_is_manual( $entry ) ) : ?>
											<label>
												<input type="checkbox" name="roova_cashback_remove[]" value="<?php echo esc_attr( $entry['key'] ); ?>">
												<span class="screen-reader-text"><?php esc_html_e( 'Remove this entry', 'roova' ); ?></span>
											</label>
										<?php else : ?>
											—
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p class="description"><?php esc_html_e( 'Only entries added by hand can be removed. Cashback from a stay follows the booking: it disappears by itself if the order is refunded or cancelled.', 'roova' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>

		<tr>
			<th><label for="roova_cashback_amount"><?php esc_html_e( 'Add or deduct', 'roova' ); ?></label></th>
			<td>
				<?php wp_nonce_field( 'roova_cashback_user_' . $user->ID, 'roova_cashback_user_nonce' ); ?>

				<p>
					<select name="roova_cashback_type" id="roova_cashback_type" aria-label="<?php esc_attr_e( 'Type', 'roova' ); ?>">
						<option value="earn"><?php esc_html_e( 'Add credit', 'roova' ); ?></option>
						<option value="redeem"><?php esc_html_e( 'Deduct (redeemed)', 'roova' ); ?></option>
					</select>

					<input type="number" name="roova_cashback_amount" id="roova_cashback_amount" class="small-text" min="0" step="0.01" placeholder="0.00" style="width: 7em;">
					<?php echo esc_html( function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '' ); ?>
				</p>

				<p>
					<label for="roova_cashback_note"><?php esc_html_e( 'Note shown to the member', 'roova' ); ?></label><br>
					<input type="text" name="roova_cashback_note" id="roova_cashback_note" class="regular-text" maxlength="120" placeholder="<?php esc_attr_e( 'e.g. Goodwill credit', 'roova' ); ?>">
				</p>

				<p>
					<label for="roova_cashback_clears"><?php esc_html_e( 'Available from', 'roova' ); ?></label><br>
					<input type="date" name="roova_cashback_clears" id="roova_cashback_clears" value="<?php echo esc_attr( roova_today() ); ?>">
				</p>

				<p class="description"><?php esc_html_e( 'Leave the amount empty to change nothing. A credit dated in the future shows as Pending until that day. A deduction cannot be more than the available balance. Changes are saved with Update User.', 'roova' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'roova_cashback_user_field' );
add_action( 'edit_user_profile', 'roova_cashback_user_field' );

/**
 * What was posted, checked, waiting for the profile itself to save.
 *
 * `user_profile_update_errors` is the one hook that can refuse a save with a
 * message, but it runs before the user is saved. So the change is checked
 * there, kept here, and written on `profile_update`, which only fires once the
 * save has gone through. A profile refused for another reason (a password
 * mismatch) therefore writes no cashback either.
 *
 * @param array|null $set Pass an array to store it.
 * @return array
 */
function roova_cashback_user_pending( $set = null ) {
	static $pending = array();

	if ( null !== $set ) {
		$pending = $set;
	}

	return $pending;
}

/**
 * Check the posted change, and refuse the save when it is wrong.
 *
 * @param WP_Error $errors Errors.
 * @param bool     $update Whether this is an existing user.
 * @param stdClass $user   The user being saved.
 */
function roova_cashback_validate_user_field( $errors, $update, $user ) {
	if ( ! $update || empty( $user->ID ) || ! isset( $_POST['roova_cashback_user_nonce'] ) ) {
		return;
	}

	$user_id = absint( $user->ID );

	if ( ! roova_cashback_can_edit_user( $user_id ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['roova_cashback_user_nonce'] ) ), 'roova_cashback_user_' . $user_id ) ) {
		return;
	}

	$pending = array(
		'user_id' => $user_id,
		'remove'  => array(),
		'entry'   => null,
	);

	// Removals: only manual entries that really are in this member's ledger.
	if ( ! empty( $_POST['roova_cashback_remove'] ) && is_array( $_POST['roova_cashback_remove'] ) ) {
		$ledger = roova_cashback_ledger( $user_id );

		foreach ( wp_unslash( $_POST['roova_cashback_remove'] ) as $key ) {
			$key = sanitize_text_field( $key );
			if ( isset( $ledger[ $key ] ) && roova_cashback_is_manual( $ledger[ $key ] ) ) {
				$pending['remove'][] = $key;
			}
		}
	}

	$raw = isset( $_POST['roova_cashback_amount'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['roova_cashback_amount'] ) ) ) : '';

	if ( '' !== $raw ) {
		$amount = is_numeric( $raw ) ? round( (float) $raw, 2 ) : 0;
		$type   = ( isset( $_POST['roova_cashback_type'] ) && 'redeem' === $_POST['roova_cashback_type'] ) ? 'redeem' : 'earn';
		$note   = isset( $_POST['roova_cashback_note'] ) ? sanitize_text_field( wp_unslash( $_POST['roova_cashback_note'] ) ) : '';
		$clears = isset( $_POST['roova_cashback_clears'] ) ? roova_sanitize_date( sanitize_text_field( wp_unslash( $_POST['roova_cashback_clears'] ) ) ) : '';

		if ( $amount <= 0 ) {
			$errors->add( 'roova_cashback_amount', __( '<strong>Cashback:</strong> enter an amount above zero.', 'roova' ) );
			return;
		}

		if ( 'redeem' === $type ) {
			// What is left once the entries being removed are gone.
			$available = roova_cashback_balances( $user_id )['available'];
			$ledger    = roova_cashback_ledger( $user_id );
			foreach ( $pending['remove'] as $key ) {
				$gone = $ledger[ $key ];
				if ( 'redeem' === $gone['type'] ) {
					$available += $gone['amount'];
				} elseif ( roova_cashback_entry_cleared( $gone ) ) {
					$available -= $gone['amount'];
				}
			}

			if ( $amount > round( $available, 2 ) + 0.001 ) {
				$errors->add(
					'roova_cashback_amount',
					sprintf(
						/* translators: %s: available balance */
						__( '<strong>Cashback:</strong> a deduction cannot be more than the available balance (%s).', 'roova' ),
						wp_strip_all_tags( roova_cashback_amount( max( 0, $available ) ) )
					)
				);
				return;
			}
		}

		$today = roova_today();

		$pending['entry'] = array(
			'key'    => ROOVA_CASHBACK_MANUAL_PREFIX . $type . '-' . wp_generate_password( 10, false ),
			'type'   => $type,
			'amount' => $amount,
			'label'  => '' !== $note ? $note : ( 'redeem' === $type ? __( 'Cashback redeemed', 'roova' ) : __( 'Cashback credit', 'roova' ) ),
			'icon'   => 'redeem' === $type ? 'minus-circle' : 'gift',
			'earned' => $today,
			// A deduction is spent at once; a credit waits for its date.
			'clears' => ( 'earn' === $type && $clears && $clears > $today ) ? $clears : $today,
		);
	}

	if ( $pending['remove'] || $pending['entry'] ) {
		roova_cashback_user_pending( $pending );
	}
}
add_action( 'user_profile_update_errors', 'roova_cashback_validate_user_field', 10, 3 );

/**
 * Write the checked change once the profile has saved.
 *
 * @param int $user_id The user just saved.
 */
function roova_cashback_save_user_field( $user_id ) {
	$pending = roova_cashback_user_pending();

	if ( ! $pending || (int) $pending['user_id'] !== (int) $user_id ) {
		return;
	}

	roova_cashback_user_pending( array() );

	foreach ( $pending['remove'] as $key ) {
		roova_cashback_remove( $user_id, $key );
	}

	if ( $pending['entry'] ) {
		$key = roova_cashback_record( $user_id, $pending['entry'] );

		if ( $key ) {
			/**
			 * Fires after cashback is added or deducted by hand on a profile.
			 *
			 * @param int   $user_id User ID.
			 * @param array $entry   The entry written.
			 * @param int   $admin   The admin who wrote it.
			 */
			do_action( 'roova_cashback_manual_entry', $user_id, $pending['entry'], get_current_user_id() );
		}
	}
}
add_action( 'profile_update', 'roova_cashback_save_user_field' );

/**
 * A "Cashback" column on Users, showing the available balance.
 *
 * @param array $columns Columns.
 * @return array
 */
function roova_cashback_user_column( $columns ) {
	if ( roova_cashback_enabled() && current_user_can( 'edit_users' ) ) {
		$columns['roova_cashback'] = __( 'Cashback', 'roova' );
	}

	return $columns;
}
add_filter( 'manage_users_columns', 'roova_cashback_user_column' );

/**
 * Fill the column.
 *
 * @param string $output      Current output.
 * @param string $column_name Column key.
 * @param int    $user_id     User ID.
 * @return string
 */
function roova_cashback_user_column_value( $output, $column_name, $user_id ) {
	if ( 'roova_cashback' !== $column_name ) {
		return $output;
	}

	$balances = roova_cashback_balances( $user_id );

	if ( $balances['available'] <= 0 && $balances['pending'] <= 0 ) {
		return '—';
	}

	$out = roova_cashback_amount( $balances['available'] );

	if ( $balances['pending'] > 0 ) {
		$out .= '<br><small>' . sprintf(
			/* translators: %s: pending amount */
			esc_html__( '+ %s pending', 'roova' ),
			wp_kses_post( roova_cashback_amount( $balances['pending'] ) )
		) . '</small>';
	}

	return $out;
}
add_filter( 'manage_users_custom_column', 'roova_cashback_user_column_value', 10, 3 );

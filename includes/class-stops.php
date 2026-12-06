<?php
/**
 * Reasons to stop or hold a reminder.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The plugin's own table.

/**
 * Decides whether a cart may get its next message.
 */
class Stops {

	const WAIT = 'wait';

	/**
	 * Why this cart must not get a message now.
	 *
	 * @param object $cart  Cart row.
	 * @param int    $step  Step about to be sent.
	 * @param int    $first First enabled step.
	 * @return string '' to go on, 'wait' to try later, or the status to set.
	 */
	public static function reason( $cart, $step, $first ) {
		if ( Contact::is_opted_out( $cart->email ) || Contact::is_opted_out( $cart->phone ) ) {
			return 'optout';
		}
		if ( '' !== $cart->email && Contact::newsletter_unsubscribed( $cart->email ) ) {
			return 'optout';
		}

		$order_reason = self::order_reason( $cart, $step, $first );
		if ( '' !== $order_reason ) {
			return $order_reason;
		}

		if ( self::owns_everything( $cart ) ) {
			return 'owned';
		}

		if ( $step === $first && self::recently_reminded( $cart ) ) {
			return 'cooldown';
		}

		/**
		 * Filters the stop reason for a cart. Return '' to send, 'wait' to hold, or a status.
		 *
		 * @since 1.0.0
		 * @param string $reason Reason.
		 * @param object $cart   Cart row.
		 * @param int    $step   Step about to be sent.
		 */
		return (string) apply_filters( 'askserv_cr_stop_reason', '', $cart, $step );
	}

	/**
	 * Orders made by this contact since the cart was saved.
	 *
	 * @param object $cart  Cart row.
	 * @param int    $step  Step about to be sent.
	 * @param int    $first First enabled step.
	 * @return string
	 */
	private static function order_reason( $cart, $step, $first ) {
		$args = array(
			'status'       => array( 'pending', 'on-hold', 'processing', 'completed' ),
			'limit'        => 20,
			'date_created' => '>' . strtotime( $cart->created_at . ' UTC' ),
		);
		if ( '' !== $cart->email ) {
			$args['billing_email'] = $cart->email;
		} elseif ( $cart->user_id ) {
			$args['customer_id'] = (int) $cart->user_id;
		} else {
			return '';
		}
		foreach ( wc_get_orders( $args ) as $order ) {
			if ( $order->is_paid() ) {
				return $step > $first ? 'recovered' : 'converted';
			}
			if ( $order->has_status( 'on-hold' ) ) {
				return 'ordered';
			}
			$changed = $order->get_date_modified();
			if ( $order->has_status( 'pending' ) && $changed && $changed->getTimestamp() > time() - HOUR_IN_SECONDS ) {
				return self::WAIT; // The customer is on the payment page right now.
			}
		}
		return '';
	}

	/**
	 * Whether the customer already bought every product in the cart.
	 *
	 * @param object $cart Cart row.
	 * @return bool
	 */
	private static function owns_everything( $cart ) {
		if ( '' === $cart->email && ! $cart->user_id ) {
			return false;
		}
		$items = Carts::items( $cart );
		if ( ! $items ) {
			return true;
		}
		foreach ( $items as $item ) {
			if ( ! wc_customer_bought_product( $cart->email, (int) $cart->user_id, (int) $item['product_id'] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether another cart of this contact got a reminder inside the cool-down period.
	 *
	 * @param object $cart Cart row.
	 * @return bool
	 */
	private static function recently_reminded( $cart ) {
		global $wpdb;
		$days = max( 0, (int) Settings::get( 'cooldown_days' ) );
		if ( ! $days ) {
			return false;
		}
		$table = esc_sql( Install::table( 'carts' ) );
		$since = Carts::now( -$days * DAY_IN_SECONDS );
		if ( '' !== $cart->email ) {
			$found = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$table} WHERE email = %s AND id <> %d AND last_sent_at > %s LIMIT 1", $cart->email, $cart->id, $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$found = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$table} WHERE phone = %s AND id <> %d AND last_sent_at > %s LIMIT 1", $cart->phone, $cart->id, $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return (bool) $found;
	}
}

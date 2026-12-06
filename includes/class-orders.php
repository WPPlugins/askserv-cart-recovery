<?php
/**
 * Links paid and waiting orders back to carts.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Order status hooks.
 */
class Orders {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'paid' ), 20 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'paid' ), 20 );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'paid' ), 20 );
		add_action( 'woocommerce_order_status_on-hold', array( __CLASS__, 'on_hold' ), 20 );
	}

	/**
	 * Contact details of an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return string[] email, phone.
	 */
	private static function contact( $order ) {
		return array(
			Contact::email( $order->get_billing_email() ),
			Contact::phone( $order->get_billing_phone(), $order->get_billing_country() ),
		);
	}

	/**
	 * A paid order closes the contact's carts as converted or recovered.
	 *
	 * @param int $order_id Order id.
	 */
	public static function paid( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->is_paid() || $order->get_meta( '_askserv_cr_done' ) ) {
			return;
		}
		list( $email, $phone ) = self::contact( $order );
		if ( '' === $email && '' === $phone ) {
			return;
		}
		$order->update_meta_data( '_askserv_cr_done', 1 );
		$order->save_meta_data();

		$first = Settings::enabled_steps();
		$first = $first ? $first[0] : 1;
		foreach ( Carts::close_contact( $email, $phone, 'converted', array( 'open', 'done', 'ordered' ), $order->get_id() ) as $cart ) {
			$reminded = ! empty( $cart->last_sent_at );
			if ( $reminded ) {
				Carts::update( $cart->id, array( 'status' => 'recovered' ) );
				// Credit the message the customer clicked last, else the last one sent.
				$source = Carts::last_event( $cart->id, 'click' );
				$source = $source ? $source : Carts::last_event( $cart->id, 'sent' );
				Carts::log( $cart->id, 'order', $source ? $source->channel : '', $source ? (int) $source->step : max( $first, (int) $cart->next_step - 1 ), (float) $order->get_total() );
			}
			break; // One order recovers the newest cart only.
		}
	}

	/**
	 * An on-hold order (waiting for a manual payment) stops the reminders.
	 *
	 * @param int $order_id Order id.
	 */
	public static function on_hold( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		list( $email, $phone ) = self::contact( $order );
		Carts::close_contact( $email, $phone, 'ordered', array( 'open' ), $order->get_id() );
	}
}

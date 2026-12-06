<?php
/**
 * Channel registry: which channels send at each step.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Sends a step on every channel that applies.
 */
class Channels {

	/**
	 * Text replacements shared by every channel.
	 *
	 * @param object $cart    Cart row.
	 * @param int    $step    Step.
	 * @param string $channel Channel.
	 * @return array
	 */
	public static function replacements( $cart, $step, $channel ) {
		$names = Carts::product_names( $cart );
		$first = '' !== $cart->first_name ? $cart->first_name : __( 'there', 'askserv-cart-recovery' );
		return array(
			'{first_name}'    => $first,
			'{product}'       => $names ? $names[0] : '',
			'{products}'      => self::join_names( $names ),
			'{store}'         => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{cart_total}'    => wp_strip_all_tags( wc_price( (float) $cart->cart_total, array( 'currency' => $cart->currency ) ) ),
			'{discount}'      => Coupons::discount_label( $cart->currency ),
			'{coupon}'        => $cart->coupon,
			'{coupon_expiry}' => Coupons::expiry_label( $cart->coupon ),
			'{link}'          => Recovery::link( $cart, $step, $channel ),
		);
	}

	/**
	 * "A, B and C".
	 *
	 * @param string[] $names Names.
	 * @return string
	 */
	private static function join_names( array $names ) {
		if ( count( $names ) < 2 ) {
			return $names ? $names[0] : '';
		}
		$last = array_pop( $names );
		/* translators: 1: comma separated product names, 2: last product name. */
		return sprintf( __( '%1$s and %2$s', 'askserv-cart-recovery' ), implode( ', ', $names ), $last );
	}

	/**
	 * Sends one step on all channels that apply.
	 *
	 * @param object $cart Cart row.
	 * @param int    $step Step.
	 * @return bool Whether anything was sent.
	 */
	public static function send_step( $cart, $step ) {
		$sent = false;

		if ( '' !== $cart->email && ! Contact::is_opted_out( $cart->email, 'email' ) && Channel_Email::send( $cart, $step ) ) {
			Carts::log( $cart->id, 'sent', 'email', $step );
			$sent = true;
		}

		$phone_ok = '' !== $cart->phone && $cart->phone_consent;

		if ( $phone_ok && Channel_Whatsapp::ready() && in_array( $step, array_map( 'intval', (array) Settings::get( 'wa_steps' ) ), true ) && ! Contact::is_opted_out( $cart->phone, 'whatsapp' ) && Channel_Whatsapp::send( $cart, $step ) ) {
			Carts::log( $cart->id, 'sent', 'whatsapp', $step );
			$sent = true;
		}

		if ( $phone_ok && Channel_Sms::ready() && in_array( $step, array_map( 'intval', (array) Settings::get( 'sms_steps' ) ), true ) && ! Contact::is_opted_out( $cart->phone, 'sms' ) && Channel_Sms::send( $cart, $step ) ) {
			Carts::log( $cart->id, 'sent', 'sms', $step );
			$sent = true;
		}

		/**
		 * Fires after a step was processed, for extra channels.
		 *
		 * @since 1.0.0
		 * @param object $cart Cart row.
		 * @param int    $step Step.
		 * @param bool   $sent Whether a built-in channel sent something.
		 */
		do_action( 'askserv_cr_step_sent', $cart, $step, $sent );

		return (bool) apply_filters( 'askserv_cr_step_result', $sent, $cart, $step );
	}
}

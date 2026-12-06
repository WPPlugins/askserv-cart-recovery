<?php
/**
 * Sends each reminder when it is due.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * The reminder sequence.
 */
class Sequence {

	const EXPIRE_AFTER = 3 * DAY_IN_SECONDS;

	/**
	 * Processes due carts.
	 */
	public static function run() {
		foreach ( Carts::due( 50 ) as $cart ) {
			self::process( $cart );
		}
	}

	/**
	 * Handles one cart.
	 *
	 * @param object $cart Cart row.
	 * @return string What happened: sent, waiting, stopped:<status>, not-due, done.
	 */
	public static function process( $cart ) {
		$steps = Settings::enabled_steps();
		$step  = self::next_enabled( $steps, (int) $cart->next_step );
		if ( ! $step ) {
			Carts::update( $cart->id, array( 'status' => 'done' ) );
			return 'done';
		}

		$delays  = Settings::step_delays();
		$updated = strtotime( $cart->updated_at . ' UTC' );
		$due_at  = $updated + (int) $delays[ $step ];
		if ( $due_at > time() ) {
			return 'not-due';
		}
		if ( time() - $updated > self::EXPIRE_AFTER ) {
			Carts::update( $cart->id, array( 'status' => 'expired' ) );
			return 'stopped:expired';
		}

		$reason = Stops::reason( $cart, $step, $steps[0] );
		if ( Stops::WAIT === $reason ) {
			return 'waiting';
		}
		if ( '' !== $reason ) {
			Carts::update( $cart->id, array( 'status' => $reason ) );
			return 'stopped:' . $reason;
		}

		if ( Settings::coupon_step() === $step && Settings::get( 'coupon_enabled' ) && '' === $cart->coupon ) {
			$code = Coupons::create( $cart );
			if ( $code ) {
				Carts::update( $cart->id, array( 'coupon' => $code ) );
				$cart->coupon = $code;
			}
		}

		/**
		 * Fires before a step is sent (for example to switch to the customer's language).
		 *
		 * @since 1.0.0
		 * @param object $cart Cart row.
		 * @param int    $step Step.
		 */
		do_action( 'askserv_cr_before_send', $cart, $step );
		$sent = Channels::send_step( $cart, $step );
		/**
		 * Fires after a step was sent, to undo anything done before it.
		 *
		 * @since 1.0.0
		 * @param object $cart Cart row.
		 * @param int    $step Step.
		 * @param bool   $sent Whether anything was sent.
		 */
		do_action( 'askserv_cr_after_send', $cart, $step, $sent );

		$next = self::next_enabled( $steps, $step + 1 );
		$data = array( 'next_step' => $next ? $next : $step + 1 );
		if ( $sent ) {
			$data['last_sent_at'] = Carts::now();
		}
		if ( ! $next ) {
			$data['status'] = 'done';
		}
		Carts::update( $cart->id, $data );
		return $sent ? 'sent' : 'nothing-to-send';
	}

	/**
	 * First enabled step at or after a step number.
	 *
	 * @param int[] $steps Enabled steps, ascending.
	 * @param int   $from  Step number.
	 * @return int 0 when none.
	 */
	private static function next_enabled( array $steps, $from ) {
		foreach ( $steps as $step ) {
			if ( $step >= $from ) {
				return (int) $step;
			}
		}
		return 0;
	}
}

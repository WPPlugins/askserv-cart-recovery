<?php
/**
 * Background jobs through WooCommerce's Action Scheduler.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Schedules the 5-minute message run and the daily clean-up.
 */
class Scheduler {

	const GROUP = 'askserv-cart-recovery';
	const TICK  = 'askserv_cr_tick';
	const DAILY = 'askserv_cr_daily';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( self::TICK, array( __CLASS__, 'tick' ) );
		add_action( self::DAILY, array( Cleanup::class, 'run' ) );
	}

	/**
	 * Makes sure both recurring jobs exist.
	 */
	public static function schedule() {
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return;
		}
		if ( ! as_has_scheduled_action( self::TICK, array(), self::GROUP ) ) {
			as_schedule_recurring_action( time() + MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS, self::TICK, array(), self::GROUP );
		}
		if ( ! as_has_scheduled_action( self::DAILY, array(), self::GROUP ) ) {
			as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, self::DAILY, array(), self::GROUP );
		}
	}

	/**
	 * The 5-minute run.
	 */
	public static function tick() {
		update_option( 'askserv_cr_last_tick', time(), false );
		Sequence::run();
	}

	/**
	 * Whether the message run looks stuck (no run in the last hour).
	 *
	 * @return bool
	 */
	public static function looks_stuck() {
		$last = (int) get_option( 'askserv_cr_last_tick', 0 );
		return $last > 0 ? ( time() - $last > HOUR_IN_SECONDS ) : false;
	}
}

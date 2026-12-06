<?php
/**
 * Daily clean-up.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The plugin's own tables.

/**
 * Removes old carts and unused expired coupons.
 */
class Cleanup {

	/**
	 * Runs the clean-up.
	 */
	public static function run() {
		self::old_carts();
		self::expired_coupons();
	}

	/**
	 * Deletes carts (and their events) older than the retention period.
	 */
	private static function old_carts() {
		global $wpdb;
		$days   = max( 7, (int) Settings::get( 'retention_days' ) );
		$carts  = esc_sql( Install::table( 'carts' ) );
		$events = esc_sql( Install::table( 'events' ) );
		$before = Carts::now( -$days * DAY_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "DELETE e FROM {$events} e INNER JOIN {$carts} c ON c.id = e.cart_id WHERE c.updated_at < %s", $before ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$carts} WHERE updated_at < %s", $before ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Moves unused reminder coupons to the trash 7 days after they expired.
	 */
	private static function expired_coupons() {
		$ids = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'meta_key'       => Coupons::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs once a day.
			)
		);
		foreach ( $ids as $id ) {
			$coupon  = new \WC_Coupon( $id );
			$expires = $coupon->get_date_expires();
			if ( $coupon->get_usage_count() > 0 || ! $expires || $expires->getTimestamp() > time() - 7 * DAY_IN_SECONDS ) {
				continue;
			}
			wp_trash_post( $id );
		}
	}
}

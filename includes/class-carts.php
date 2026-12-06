<?php
/**
 * Cart records.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The plugin's own tables; nothing to cache across requests.

/**
 * Reads and writes rows of the carts table.
 */
class Carts {

	const OPEN     = 'open';
	const STATUSES = array( 'open', 'converted', 'recovered', 'ordered', 'optout', 'owned', 'cooldown', 'expired', 'done' );

	/**
	 * Current UTC time in MySQL format.
	 *
	 * @param int $offset Seconds to add.
	 * @return string
	 */
	public static function now( $offset = 0 ) {
		return gmdate( 'Y-m-d H:i:s', time() + $offset );
	}

	/**
	 * One cart by id.
	 *
	 * @param int $id Id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'carts' ) );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * One cart by its link token.
	 *
	 * @param string $token Token.
	 * @return object|null
	 */
	public static function get_by_token( $token ) {
		global $wpdb;
		if ( ! preg_match( '/^[A-Za-z0-9]{32,64}$/', (string) $token ) ) {
			return null;
		}
		$table = esc_sql( Install::table( 'carts' ) );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token = %s", $token ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * The newest open cart for an email or phone.
	 *
	 * @param string $email Email.
	 * @param string $phone Phone.
	 * @return object|null
	 */
	public static function find_open( $email, $phone ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'carts' ) );
		if ( '' !== $email ) {
			return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'open' AND email = %s ORDER BY id DESC LIMIT 1", $email ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( '' !== $phone ) {
			return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'open' AND email = '' AND phone = %s ORDER BY id DESC LIMIT 1", $phone ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return null;
	}

	/**
	 * Inserts a cart and returns its id.
	 *
	 * @param array $data Columns.
	 * @return int
	 */
	public static function insert( array $data ) {
		global $wpdb;
		$now  = self::now();
		$data = wp_parse_args(
			$data,
			array(
				'token'      => wp_generate_password( 32, false, false ),
				'status'     => self::OPEN,
				'next_step'  => 1,
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		$wpdb->insert( Install::table( 'carts' ), $data );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Updates columns of one cart.
	 *
	 * @param int   $id    Id.
	 * @param array $data  Columns.
	 * @param array $where Extra conditions, for example array( 'status' => 'open' ).
	 * @return bool
	 */
	public static function update( $id, array $data, array $where = array() ) {
		global $wpdb;
		return false !== $wpdb->update( Install::table( 'carts' ), $data, array_merge( array( 'id' => (int) $id ), $where ) );
	}

	/**
	 * Marks activity on every open cart of a contact.
	 *
	 * @param string $email Email.
	 * @param string $phone Phone.
	 */
	public static function touch_contact( $email, $phone ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'carts' ) );
		if ( '' !== $email ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET updated_at = %s WHERE status = 'open' AND email = %s", self::now(), $email ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} elseif ( '' !== $phone ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET updated_at = %s WHERE status = 'open' AND phone = %s", self::now(), $phone ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}

	/**
	 * Sets a status on every cart of a contact that is in one of the given statuses.
	 *
	 * @param string   $email  Email.
	 * @param string   $phone  Phone.
	 * @param string   $status New status.
	 * @param string[] $from   Current statuses that may change.
	 * @param int      $order_id Order id to record, 0 to keep.
	 * @return object[] The carts that changed (before the change).
	 */
	public static function close_contact( $email, $phone, $status, array $from, $order_id = 0 ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'carts' ) );
		$from  = array_values( array_intersect( $from, self::STATUSES ) );
		if ( ! $from ) {
			return array();
		}
		$since = self::now( -30 * DAY_IN_SECONDS );
		if ( '' !== $email ) {
			$found = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s AND created_at > %s ORDER BY id DESC", $email, $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} elseif ( '' !== $phone ) {
			$found = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE phone = %s AND created_at > %s ORDER BY id DESC", $phone, $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			return array();
		}
		$rows = array();
		foreach ( $found as $row ) {
			if ( in_array( $row->status, $from, true ) ) {
				$rows[] = $row;
			}
		}
		foreach ( $rows as $row ) {
			$data = array( 'status' => $status );
			if ( $order_id ) {
				$data['order_id'] = (int) $order_id;
			}
			self::update( $row->id, $data );
		}
		return $rows;
	}

	/**
	 * Open carts whose next message may be due.
	 *
	 * @param int $limit Max rows.
	 * @return object[]
	 */
	public static function due( $limit = 50 ) {
		global $wpdb;
		$table  = esc_sql( Install::table( 'carts' ) );
		$delays = Settings::step_delays();
		$min    = $delays ? min( $delays ) : 15 * MINUTE_IN_SECONDS;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'open' AND updated_at <= %s ORDER BY updated_at ASC LIMIT %d", self::now( -$min ), $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Decoded cart items.
	 *
	 * @param object $cart Cart row.
	 * @return array[]
	 */
	public static function items( $cart ) {
		$items = json_decode( (string) $cart->items, true );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Product names in the cart, in its language.
	 *
	 * @param object $cart Cart row.
	 * @return string[]
	 */
	public static function product_names( $cart ) {
		$names = array();
		foreach ( self::items( $cart ) as $item ) {
			/** This filter is documented in includes/class-recovery.php */
			$product = wc_get_product( (int) apply_filters( 'askserv_cr_restore_product_id', (int) ( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'] ) ) );
			if ( $product ) {
				$names[] = $product->get_name();
			}
		}
		return $names;
	}

	/**
	 * The newest event of a type for a cart.
	 *
	 * @param int    $cart_id Cart id.
	 * @param string $type    sent | click | order.
	 * @return object|null
	 */
	public static function last_event( $cart_id, $type ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'events' ) );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE cart_id = %d AND type = %s ORDER BY id DESC LIMIT 1", $cart_id, $type ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * The newest event of a type across all carts.
	 *
	 * @param string $type sent | click | order.
	 * @return object|null
	 */
	public static function last_event_any( $type ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'events' ) );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE type = %s ORDER BY id DESC LIMIT 1", $type ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * All events of a cart, oldest first.
	 *
	 * @param int $cart_id Cart id.
	 * @return object[]
	 */
	public static function events( $cart_id ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'events' ) );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE cart_id = %d ORDER BY id ASC", $cart_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Logs an event.
	 *
	 * @param int    $cart_id Cart id.
	 * @param string $type    sent | click | order.
	 * @param string $channel email | whatsapp | sms.
	 * @param int    $step    Step.
	 * @param float  $amount  Order total for orders.
	 */
	public static function log( $cart_id, $type, $channel = '', $step = 0, $amount = 0.0 ) {
		global $wpdb;
		$wpdb->insert(
			Install::table( 'events' ),
			array(
				'cart_id'    => (int) $cart_id,
				'type'       => $type,
				'channel'    => $channel,
				'step'       => (int) $step,
				'amount'     => (float) $amount,
				'created_at' => self::now(),
			)
		);
	}
}

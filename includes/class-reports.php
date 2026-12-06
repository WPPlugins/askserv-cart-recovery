<?php
/**
 * Report data for the admin screens.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The plugin's own tables, read on an admin screen.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Only the plugin's table names are interpolated; values use placeholders.

/**
 * Numbers behind the results screen and the carts list.
 */
class Reports {

	/**
	 * Status labels and their colour.
	 *
	 * @return array status => array( label, kind ).
	 */
	public static function statuses() {
		return array(
			'open'      => array( __( 'In progress', 'askserv-cart-recovery' ), 'info' ),
			'done'      => array( __( 'All reminders sent, no order', 'askserv-cart-recovery' ), '' ),
			'converted' => array( __( 'Ordered before any reminder', 'askserv-cart-recovery' ), 'ok' ),
			'recovered' => array( __( 'Recovered', 'askserv-cart-recovery' ), 'ok' ),
			'ordered'   => array( __( 'Ordered, awaiting payment', 'askserv-cart-recovery' ), 'warn' ),
			'optout'    => array( __( 'Stopped reminders', 'askserv-cart-recovery' ), 'bad' ),
			'owned'     => array( __( 'Already owns the products', 'askserv-cart-recovery' ), '' ),
			'cooldown'  => array( __( 'Reminded recently', 'askserv-cart-recovery' ), '' ),
			'expired'   => array( __( 'Expired', 'askserv-cart-recovery' ), '' ),
		);
	}

	/**
	 * Revenue of recovered orders between two dates, by currency.
	 *
	 * @param string $from From (UTC, MySQL).
	 * @param string $to   To (UTC, MySQL).
	 * @return array currency => amount.
	 */
	private static function revenue( $from, $to ) {
		global $wpdb;
		$events = esc_sql( Install::table( 'events' ) );
		$carts  = esc_sql( Install::table( 'carts' ) );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT c.currency, SUM(e.amount) AS total FROM {$events} e INNER JOIN {$carts} c ON c.id = e.cart_id WHERE e.type = 'order' AND e.created_at >= %s AND e.created_at < %s GROUP BY c.currency", $from, $to ) );
		$money  = array();
		foreach ( $rows as $row ) {
			$money[ $row->currency ? $row->currency : get_woocommerce_currency() ] = (float) $row->total;
		}
		return $money;
	}

	/**
	 * Key numbers for a period.
	 *
	 * @param int $days Days back from now.
	 * @return array
	 */
	public static function totals( $days ) {
		global $wpdb;
		$carts   = esc_sql( Install::table( 'carts' ) );
		$events  = esc_sql( Install::table( 'events' ) );
		$since   = Carts::now( -$days * DAY_IN_SECONDS );
		$row     = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS captured, SUM(last_sent_at IS NOT NULL) AS reminded, SUM(status = 'recovered') AS recovered,
				SUM(status = 'recovered' AND coupon <> '') AS with_coupon FROM {$carts} WHERE created_at >= %s",
				$since
			),
			ARRAY_A
		);
		$sent    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$events} WHERE type = 'sent' AND created_at >= %s", $since ) );
		$clicked = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT e.cart_id) FROM {$events} e INNER JOIN {$carts} c ON c.id = e.cart_id WHERE e.type = 'click' AND c.created_at >= %s", $since ) );
		$money   = self::revenue( $since, Carts::now( 60 ) );
		$before  = self::revenue( Carts::now( -2 * $days * DAY_IN_SECONDS ), $since );
		$store   = get_woocommerce_currency();
		$now     = isset( $money[ $store ] ) ? $money[ $store ] : 0.0;
		$prev    = isset( $before[ $store ] ) ? $before[ $store ] : 0.0;

		return array(
			'captured'    => (int) $row['captured'],
			'reminded'    => (int) $row['reminded'],
			'recovered'   => (int) $row['recovered'],
			'with_coupon' => (int) $row['with_coupon'],
			'sent'        => $sent,
			'clicked'     => $clicked,
			'money'       => $money,
			'change'      => $prev > 0 ? (int) round( ( $now - $prev ) / $prev * 100 ) : null,
			'rate'        => (int) $row['reminded'] ? (int) round( (int) $row['recovered'] / (int) $row['reminded'] * 100 ) : 0,
		);
	}

	/**
	 * Money as text, several currencies joined with +.
	 *
	 * @param array $money currency => amount.
	 * @return string
	 */
	public static function money_text( array $money ) {
		if ( ! $money ) {
			return wp_strip_all_tags( wc_price( 0 ) );
		}
		$parts = array();
		foreach ( $money as $currency => $amount ) {
			$parts[] = wp_strip_all_tags( wc_price( $amount, array( 'currency' => $currency ) ) );
		}
		return implode( ' + ', $parts );
	}

	/**
	 * Recovered revenue per day in the store currency, oldest first.
	 *
	 * @param int $days Days.
	 * @return array Y-m-d => amount.
	 */
	public static function daily( $days ) {
		global $wpdb;
		$events = esc_sql( Install::table( 'events' ) );
		$carts  = esc_sql( Install::table( 'carts' ) );
		$start  = new \DateTimeImmutable( 'today', wp_timezone() );
		$start  = $start->modify( '-' . ( $days - 1 ) . ' days' );
		$series = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$series[ $start->modify( "+{$i} days" )->format( 'Y-m-d' ) ] = 0.0;
		}
		$utc_from = $start->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT e.created_at, e.amount FROM {$events} e INNER JOIN {$carts} c ON c.id = e.cart_id WHERE e.type = 'order' AND e.created_at >= %s AND (c.currency = %s OR c.currency = '')", $utc_from, get_woocommerce_currency() ) );
		foreach ( $rows as $row ) {
			$day = wp_date( 'Y-m-d', strtotime( $row->created_at . ' UTC' ) );
			if ( isset( $series[ $day ] ) ) {
				$series[ $day ] += (float) $row->amount;
			}
		}
		return $series;
	}

	/**
	 * Recovered orders per message and channel.
	 *
	 * @param int $days Days.
	 * @return array key => array( label, count ).
	 */
	public static function channels( $days ) {
		global $wpdb;
		$events = esc_sql( Install::table( 'events' ) );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT channel, step, COUNT(*) AS n FROM {$events} WHERE type = 'order' AND created_at >= %s GROUP BY channel, step", Carts::now( -$days * DAY_IN_SECONDS ) ) );
		$out    = array(
			/* translators: %d: email number. */
			'email1'   => array( sprintf( __( 'Email %d', 'askserv-cart-recovery' ), 1 ), 0 ),
			/* translators: %d: email number. */
			'email2'   => array( sprintf( __( 'Email %d (coupon)', 'askserv-cart-recovery' ), 2 ), 0 ),
			/* translators: %d: email number. */
			'email3'   => array( sprintf( __( 'Email %d', 'askserv-cart-recovery' ), 3 ), 0 ),
			'whatsapp' => array( __( 'WhatsApp', 'askserv-cart-recovery' ), 0 ),
			'sms'      => array( __( 'SMS', 'askserv-cart-recovery' ), 0 ),
		);
		foreach ( $rows as $row ) {
			$key = ( 'email' === $row->channel || '' === $row->channel ) ? 'email' . max( 1, min( 3, (int) $row->step ) ) : $row->channel;
			if ( isset( $out[ $key ] ) ) {
				$out[ $key ][1] += (int) $row->n;
			}
		}
		return $out;
	}

	/**
	 * Latest recovered carts.
	 *
	 * @param int $limit Rows.
	 * @return object[] Cart rows with ->src_channel, ->src_step, ->amount, ->won_at.
	 */
	public static function recent( $limit = 6 ) {
		global $wpdb;
		$events = esc_sql( Install::table( 'events' ) );
		$carts  = esc_sql( Install::table( 'carts' ) );
		return $wpdb->get_results( $wpdb->prepare( "SELECT c.*, e.channel AS src_channel, e.step AS src_step, e.amount AS amount, e.created_at AS won_at FROM {$events} e INNER JOIN {$carts} c ON c.id = e.cart_id WHERE e.type = 'order' ORDER BY e.id DESC LIMIT %d", $limit ) );
	}

	/**
	 * Readable name of a message.
	 *
	 * @param string $channel Channel.
	 * @param int    $step    Step.
	 * @return string
	 */
	public static function source_label( $channel, $step ) {
		if ( 'whatsapp' === $channel ) {
			return __( 'WhatsApp', 'askserv-cart-recovery' );
		}
		if ( 'sms' === $channel ) {
			return __( 'SMS', 'askserv-cart-recovery' );
		}
		/* translators: %d: email number. */
		return sprintf( __( 'Email %d', 'askserv-cart-recovery' ), max( 1, (int) $step ) );
	}

	/**
	 * Carts for the list.
	 *
	 * @param int    $days   Days.
	 * @param string $status Status filter.
	 * @param string $search Email, phone or name search.
	 * @return object[] Cart rows with ->sent.
	 */
	public static function carts( $days, $status, $search ) {
		global $wpdb;
		$carts  = esc_sql( Install::table( 'carts' ) );
		$events = esc_sql( Install::table( 'events' ) );
		$where  = $wpdb->prepare( 'c.created_at >= %s', Carts::now( -$days * DAY_IN_SECONDS ) );
		if ( isset( self::statuses()[ $status ] ) ) {
			$where .= $wpdb->prepare( ' AND c.status = %s', $status );
		}
		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= $wpdb->prepare( ' AND (c.email LIKE %s OR c.phone LIKE %s OR c.first_name LIKE %s)', $like, $like, $like );
		}
		return $wpdb->get_results( "SELECT c.*, (SELECT COUNT(*) FROM {$events} e WHERE e.cart_id = c.id AND e.type = 'sent') AS sent FROM {$carts} c WHERE {$where} ORDER BY c.id DESC LIMIT 300" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Built from prepared parts above.
	}

	/**
	 * What happened to one cart, for the side panel.
	 *
	 * @param object $cart Cart row.
	 * @return array[] Each: title, detail, state (done | won | '').
	 */
	public static function timeline( $cart ) {
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$when   = static function ( $mysql ) use ( $format ) {
			return wp_date( $format, strtotime( $mysql . ' UTC' ) );
		};
		$items  = array(
			array( __( 'Cart saved', 'askserv-cart-recovery' ), $when( $cart->created_at ), 'done' ),
		);
		foreach ( Carts::events( $cart->id ) as $event ) {
			$source = self::source_label( $event->channel, $event->step );
			if ( 'sent' === $event->type ) {
				/* translators: %s: message name, for example Email 1. */
				$items[] = array( sprintf( __( '%s sent', 'askserv-cart-recovery' ), $source ), $when( $event->created_at ), 'done' );
			} elseif ( 'click' === $event->type ) {
				/* translators: %s: message name. */
				$items[] = array( sprintf( __( 'Opened the link in %s', 'askserv-cart-recovery' ), $source ), $when( $event->created_at ), 'done' );
			} elseif ( 'order' === $event->type ) {
				$items[] = array( __( 'Paid the order', 'askserv-cart-recovery' ), wp_strip_all_tags( wc_price( (float) $event->amount, array( 'currency' => $cart->currency ) ) ) . ' · ' . $when( $event->created_at ), 'won' );
			}
		}
		if ( Carts::OPEN === $cart->status ) {
			$items[] = array( __( 'Next reminder', 'askserv-cart-recovery' ), __( 'Waiting for its time', 'askserv-cart-recovery' ), '' );
		}
		return $items;
	}
}

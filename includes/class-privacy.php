<?php
/**
 * WordPress personal data export and erase tools.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The plugin's own tables.

/**
 * Privacy policy text, exporter and eraser.
 */
class Privacy {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/**
	 * Suggested text for the privacy policy page.
	 */
	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . esc_html__( 'When you enter your email or phone at checkout and do not finish the order, we save your cart (products, email, phone if you agreed to WhatsApp or SMS reminders, and first name) to send you up to three reminders. We stop when you order, when you use the link to stop reminders, or after a few days. Saved carts are deleted automatically after a set period.', 'askserv-cart-recovery' ) . '</p>';
		wp_add_privacy_policy_content( 'ASKSERV Cart Recovery', wp_kses_post( $text ) );
	}

	/**
	 * Registers the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['askserv-cart-recovery'] = array(
			'exporter_friendly_name' => __( 'Abandoned carts', 'askserv-cart-recovery' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['askserv-cart-recovery'] = array(
			'eraser_friendly_name' => __( 'Abandoned carts', 'askserv-cart-recovery' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Carts for an email.
	 *
	 * @param string $email Email.
	 * @return object[]
	 */
	private static function carts_for( $email ) {
		global $wpdb;
		$table = esc_sql( Install::table( 'carts' ) );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", Contact::email( $email ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Exports a person's carts.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function export( $email ) {
		$data = array();
		foreach ( self::carts_for( $email ) as $cart ) {
			$data[] = array(
				'group_id'    => 'askserv-cart-recovery',
				'group_label' => __( 'Abandoned carts', 'askserv-cart-recovery' ),
				'item_id'     => 'askserv-cr-' . $cart->id,
				'data'        => array(
					array(
						'name'  => __( 'Email', 'askserv-cart-recovery' ),
						'value' => $cart->email,
					),
					array(
						'name'  => __( 'Phone', 'askserv-cart-recovery' ),
						'value' => $cart->phone,
					),
					array(
						'name'  => __( 'Products', 'askserv-cart-recovery' ),
						'value' => implode( ', ', Carts::product_names( $cart ) ),
					),
					array(
						'name'  => __( 'Saved on', 'askserv-cart-recovery' ),
						'value' => $cart->created_at . ' UTC',
					),
					array(
						'name'  => __( 'Status', 'askserv-cart-recovery' ),
						'value' => $cart->status,
					),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erases a person's carts and their events.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function erase( $email ) {
		global $wpdb;
		$removed = 0;
		foreach ( self::carts_for( $email ) as $cart ) {
			$wpdb->delete( Install::table( 'events' ), array( 'cart_id' => (int) $cart->id ) );
			$removed += (int) $wpdb->delete( Install::table( 'carts' ), array( 'id' => (int) $cart->id ) );
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}

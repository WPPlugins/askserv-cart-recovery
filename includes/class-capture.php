<?php
/**
 * Saves the cart when the customer's email or phone appears at checkout.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Checkout capture, activity tracking and consent fields.
 */
class Capture {

	const SESSION_KEY = 'askserv_cr_cart';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_askserv_cr_capture', array( __CLASS__, 'ajax_capture' ) );
		add_action( 'wp_ajax_nopriv_askserv_cr_capture', array( __CLASS__, 'ajax_capture' ) );

		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'classic_fields' ), 30 );
		add_action( 'woocommerce_init', array( __CLASS__, 'block_fields' ) );

		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'cart_changed' ), 30 );
		add_action( 'woocommerce_cart_item_removed', array( __CLASS__, 'cart_changed' ), 30 );
		add_action( 'woocommerce_after_cart_item_quantity_update', array( __CLASS__, 'cart_changed' ), 30 );

		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'order_placed' ), 20 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'order_placed' ), 20 );
	}

	/**
	 * Whether a phone channel (WhatsApp or SMS) is switched on.
	 *
	 * @return bool
	 */
	public static function phone_channels_on() {
		return ! empty( Settings::get( 'wa_enabled' ) ) || ! empty( Settings::get( 'sms_enabled' ) );
	}

	/**
	 * Label of the phone consent checkbox.
	 *
	 * @return string
	 */
	public static function phone_consent_label() {
		return __( 'Send me order reminders on WhatsApp or SMS', 'askserv-cart-recovery' );
	}

	/**
	 * Text shown under the email field in notice mode.
	 *
	 * @return string
	 */
	public static function notice_text() {
		return __( 'We may send you a reminder about this order.', 'askserv-cart-recovery' );
	}

	/**
	 * Adds the notice and consent fields to the classic checkout.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public static function classic_fields( $fields ) {
		if ( 'checkbox' === Settings::get( 'consent_mode' ) ) {
			$fields['billing']['askserv_cr_email_consent'] = array(
				'type'     => 'checkbox',
				'label'    => __( 'Send me a reminder if I do not finish my order', 'askserv-cart-recovery' ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 121,
			);
		} elseif ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['description'] = self::notice_text();
		}
		if ( self::phone_channels_on() ) {
			$fields['billing']['askserv_cr_phone_consent'] = array(
				'type'     => 'checkbox',
				'label'    => self::phone_consent_label(),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
				'priority' => 101,
			);
		}
		return $fields;
	}

	/**
	 * Adds the consent checkboxes to the checkout block.
	 */
	public static function block_fields() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		if ( 'checkbox' === Settings::get( 'consent_mode' ) ) {
			woocommerce_register_additional_checkout_field(
				array(
					'id'       => 'askserv-cr/email-consent',
					'label'    => __( 'Send me a reminder if I do not finish my order', 'askserv-cart-recovery' ),
					'location' => 'contact',
					'type'     => 'checkbox',
				)
			);
		}
		if ( self::phone_channels_on() ) {
			woocommerce_register_additional_checkout_field(
				array(
					'id'       => 'askserv-cr/phone-consent',
					'label'    => self::phone_consent_label(),
					'location' => 'contact',
					'type'     => 'checkbox',
				)
			);
		}
	}

	/**
	 * Loads the capture script on the checkout page.
	 */
	public static function enqueue() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return;
		}
		wp_enqueue_script( 'askserv-cr-capture', ASKSERV_CR_URL . 'assets/js/capture.js', array(), ASKSERV_CR_VERSION, true );
		wp_localize_script(
			'askserv-cr-capture',
			'askservCr',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'askserv_cr_capture' ),
				'consentMode'  => Settings::get( 'consent_mode' ),
				'notice'       => self::notice_text(),
				'phoneConsent' => self::phone_channels_on(),
			)
		);
	}

	/**
	 * Original product id when a translation plugin maps products, else the id.
	 *
	 * @param int $id Product id.
	 * @return int
	 */
	private static function original_id( $id ) {
		/**
		 * Filters the product id stored for a cart item (for example to store the original language product).
		 *
		 * @since 1.0.0
		 * @param int $id Product id.
		 */
		return (int) apply_filters( 'askserv_cr_stored_product_id', (int) $id );
	}

	/**
	 * Currency the customer sees for the cart.
	 *
	 * WooCommerce Multilingual (WPML) converts cart totals in AJAX requests while get_woocommerce_currency()
	 * there can still answer the shop's base currency, so its client currency is asked first.
	 *
	 * @return string ISO 4217 code.
	 */
	public static function currency() {
		$currency = get_woocommerce_currency();
		global $woocommerce_wpml;
		if ( is_object( $woocommerce_wpml ) && ! empty( $woocommerce_wpml->multi_currency ) && method_exists( $woocommerce_wpml->multi_currency, 'get_client_currency' ) ) {
			$client = (string) $woocommerce_wpml->multi_currency->get_client_currency();
			if ( preg_match( '/^[A-Z]{3}$/', $client ) ) {
				$currency = $client;
			}
		}
		/**
		 * Filters the currency saved with a cart (for other multi-currency plugins).
		 *
		 * @since 1.0.2
		 * @param string $currency ISO 4217 code of the cart total.
		 */
		$currency = (string) apply_filters( 'askserv_cr_cart_currency', $currency );
		return preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : get_woocommerce_currency();
	}

	/**
	 * Current cart items as plain data.
	 *
	 * @return array[]
	 */
	public static function cart_items() {
		$items = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$items[] = array(
				'product_id'   => self::original_id( $item['product_id'] ),
				'variation_id' => empty( $item['variation_id'] ) ? 0 : self::original_id( $item['variation_id'] ),
				'variation'    => empty( $item['variation'] ) ? array() : array_map( 'sanitize_text_field', (array) $item['variation'] ),
				'quantity'     => (int) $item['quantity'],
				'line_total'   => (float) $item['line_total'] + (float) $item['line_tax'],
			);
		}
		return $items;
	}

	/**
	 * Saves or refreshes the cart from the checkout form.
	 */
	public static function ajax_capture() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'askserv_cr_capture' ) ) {
			wp_send_json_error( array( 'saved' => false ), 403 );
		}
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			wp_send_json_success( array( 'saved' => false ) );
		}

		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$limit = 'askserv_cr_rl_' . md5( $ip );
		$count = (int) get_transient( $limit );
		if ( $count >= 40 ) {
			wp_send_json_success( array( 'saved' => false ) );
		}
		set_transient( $limit, $count + 1, HOUR_IN_SECONDS );

		$country       = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : WC()->countries->get_base_country();
		$email         = isset( $_POST['email'] ) ? Contact::email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in Contact::email().
		$phone         = isset( $_POST['phone'] ) ? Contact::phone( sanitize_text_field( wp_unslash( $_POST['phone'] ) ), $country ) : '';
		$email_consent = ! empty( $_POST['email_consent'] );
		$phone_consent = ! empty( $_POST['phone_consent'] );

		if ( 'checkbox' === Settings::get( 'consent_mode' ) && ! $email_consent ) {
			$email = '';
		}
		if ( ! $phone_consent ) {
			$phone = '';
		}
		if ( '' === $email && '' === $phone ) {
			wp_send_json_success( array( 'saved' => false ) );
		}

		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$url = wp_validate_redirect( $url, wc_get_checkout_url() );
		$url = remove_query_arg( array( 'askserv_cr', 'askserv_cr_wa', 'askserv_cr_unsub', 's', 'c', 'add-to-cart', 'quantity' ), strtok( $url, '#' ) ); // Keep ?page_id= on sites without pretty links.

		$items = self::cart_items();
		$data  = array(
			'first_name' => isset( $_POST['first_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['first_name'] ) ), 0, 100 ) : '',
			'items'      => wp_json_encode( $items ),
			'cart_total' => (float) WC()->cart->get_total( 'edit' ),
			'currency'   => self::currency(),
			'locale'     => determine_locale(),
			'page_url'   => $url,
			'user_id'    => get_current_user_id(),
			'updated_at' => Carts::now(),
		);
		if ( '' !== $phone ) {
			$data['phone']         = $phone;
			$data['phone_consent'] = 1;
		}

		$cart = Carts::find_open( $email, $phone );
		if ( $cart ) {
			if ( '' !== $email && '' === $cart->email ) {
				$data['email'] = $email;
			}
			Carts::update( $cart->id, $data );
			$id = (int) $cart->id;
		} else {
			$data['email'] = $email;
			$id            = Carts::insert( $data );
		}

		if ( $id && WC()->session ) {
			WC()->session->set( self::SESSION_KEY, $id );
		}
		wp_send_json_success( array( 'saved' => (bool) $id ) );
	}

	/**
	 * A cart change counts as activity and refreshes the saved items.
	 */
	public static function cart_changed() {
		if ( ! WC()->session || ! WC()->cart ) {
			return;
		}
		$id = (int) WC()->session->get( self::SESSION_KEY );
		if ( ! $id ) {
			return;
		}
		$items = self::cart_items();
		if ( ! $items ) {
			return; // WooCommerce empties the cart after a successful order; keep the last list.
		}
		Carts::update(
			$id,
			array(
				'items'      => wp_json_encode( $items ),
				'updated_at' => Carts::now(),
			),
			array( 'status' => Carts::OPEN )
		);
	}

	/**
	 * Placing an order is activity: no reminder while the customer is paying.
	 *
	 * @param int|\WC_Order $order Order or id.
	 */
	public static function order_placed( $order ) {
		$order = is_object( $order ) ? $order : wc_get_order( $order );
		if ( ! $order ) {
			return;
		}
		Carts::touch_contact( Contact::email( $order->get_billing_email() ), Contact::phone( $order->get_billing_phone(), $order->get_billing_country() ) );
	}
}

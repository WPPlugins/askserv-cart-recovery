<?php
/**
 * The return link and the opt-out link.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Restores carts from reminder links and handles opt-outs.
 */
class Recovery {

	const LINK_DAYS = 30;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 5 );
	}

	/**
	 * Return link for a cart.
	 *
	 * @param object $cart    Cart row.
	 * @param int    $step    Step the link belongs to.
	 * @param string $channel Channel.
	 * @return string
	 */
	public static function link( $cart, $step, $channel ) {
		return add_query_arg(
			array(
				'askserv_cr' => $cart->token,
				's'          => (int) $step,
				'c'          => $channel,
			),
			home_url( '/' )
		);
	}

	/**
	 * Opt-out link for a cart.
	 *
	 * @param object $cart Cart row.
	 * @return string
	 */
	public static function unsubscribe_link( $cart ) {
		return add_query_arg( 'askserv_cr_unsub', $cart->token, home_url( '/' ) );
	}

	/**
	 * Routes the two links.
	 *
	 * Links in messages only open a confirmation page. Nothing changes until the
	 * visitor presses the button on that page, and the form it sends checks a nonce.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Only checks which form was sent; each branch verifies its nonce before reading anything else.
		$restore_sent = isset( $_POST['askserv_cr_restore'] );
		$unsub_sent   = isset( $_POST['askserv_cr_unsub'] );
		$restore_link = isset( $_GET['askserv_cr'] ) || isset( $_GET['askserv_cr_wa'] );
		$unsub_link   = isset( $_GET['askserv_cr_unsub'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing
		if ( ! $restore_sent && ! $unsub_sent && ! $restore_link && ! $unsub_link ) {
			return;
		}

		if ( $restore_sent || $unsub_sent ) {
			$field  = $restore_sent ? 'askserv_cr_restore' : 'askserv_cr_unsub';
			$token  = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Needed to build the nonce action; verified on the next line before use.
			$action = ( $restore_sent ? 'askserv_cr_restore_' : 'askserv_cr_unsub_' ) . $token;
			if ( '' === $token || ! isset( $_POST['askserv_cr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['askserv_cr_nonce'] ) ), $action ) ) {
				wp_die( esc_html__( 'This link has expired. Please open it again from the message.', 'askserv-cart-recovery' ), esc_html( get_bloginfo( 'name' ) ), array( 'response' => 403 ) );
			}
			// Nonce is present and valid from here on.
			if ( $unsub_sent ) {
				self::unsubscribe( $token );
			}
			$step    = isset( $_POST['askserv_cr_step'] ) ? absint( $_POST['askserv_cr_step'] ) : 0;
			$channel = isset( $_POST['askserv_cr_channel'] ) ? sanitize_key( wp_unslash( $_POST['askserv_cr_channel'] ) ) : 'email';
			self::restore( $token, $step, $channel );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Links in emails to logged-out customers. These branches only show a confirmation page and change nothing.
		if ( $unsub_link ) {
			self::confirm_unsubscribe( sanitize_text_field( wp_unslash( $_GET['askserv_cr_unsub'] ) ) );
		}
		$step    = 0;
		$channel = 'email';
		if ( isset( $_GET['askserv_cr'] ) ) {
			$token   = sanitize_text_field( wp_unslash( $_GET['askserv_cr'] ) );
			$step    = isset( $_GET['s'] ) ? absint( $_GET['s'] ) : 0;
			$channel = isset( $_GET['c'] ) ? sanitize_key( wp_unslash( $_GET['c'] ) ) : 'email';
		} else {
			$parts   = explode( '-', sanitize_text_field( wp_unslash( $_GET['askserv_cr_wa'] ) ) ); // token-step.
			$token   = $parts[0];
			$step    = isset( $parts[1] ) ? max( 1, absint( $parts[1] ) ) : 1;
			$channel = 'whatsapp';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		self::confirm_restore( $token, $step, $channel );
	}

	/**
	 * Asks the visitor to confirm before the saved cart is put back.
	 *
	 * @param string $token   Token.
	 * @param int    $step    Step.
	 * @param string $channel Channel.
	 */
	private static function confirm_restore( $token, $step, $channel ) {
		nocache_headers();
		$cart = Carts::get_by_token( $token );
		if ( ! $cart || strtotime( $cart->created_at . ' UTC' ) < time() - self::LINK_DAYS * DAY_IN_SECONDS ) {
			wp_safe_redirect( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) );
			exit;
		}
		$list  = '';
		$names = Carts::product_names( $cart );
		if ( $names ) {
			$list = '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $names ) ) . '</li></ul>';
		}
		$form = '<p>' . esc_html__( 'Put these items back in your cart and continue to checkout?', 'askserv-cart-recovery' ) . '</p>'
			. $list
			. '<form method="post" action="' . esc_url( home_url( '/' ) ) . '">'
			. '<input type="hidden" name="askserv_cr_restore" value="' . esc_attr( $token ) . '">'
			. '<input type="hidden" name="askserv_cr_step" value="' . esc_attr( (string) (int) $step ) . '">'
			. '<input type="hidden" name="askserv_cr_channel" value="' . esc_attr( $channel ) . '">'
			. wp_nonce_field( 'askserv_cr_restore_' . $token, 'askserv_cr_nonce', false, false )
			. '<p><button type="submit" class="button">' . esc_html__( 'Restore my cart', 'askserv-cart-recovery' ) . '</button></p></form>';
		self::page( $form );
	}

	/**
	 * Puts the cart back and sends the customer to checkout.
	 *
	 * @param string $token   Token.
	 * @param int    $step    Step.
	 * @param string $channel Channel.
	 */
	private static function restore( $token, $step, $channel ) {
		$cart = Carts::get_by_token( $token );
		if ( ! $cart || ! WC()->cart || strtotime( $cart->created_at . ' UTC' ) < time() - self::LINK_DAYS * DAY_IN_SECONDS ) {
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}

		Carts::log( $cart->id, 'click', in_array( $channel, array( 'email', 'whatsapp', 'sms' ), true ) ? $channel : 'email', $step );
		if ( Carts::OPEN === $cart->status ) {
			Carts::update( $cart->id, array( 'updated_at' => Carts::now() ) );
		}
		if ( WC()->session ) {
			WC()->session->set( Capture::SESSION_KEY, (int) $cart->id );
		}

		$missing = false;
		$in_cart = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$in_cart[] = (int) ( $item['variation_id'] ? $item['variation_id'] : $item['product_id'] );
		}
		foreach ( Carts::items( $cart ) as $item ) {
			/**
			 * Filters the product id restored into the cart (for example its translation).
			 *
			 * @since 1.0.0
			 * @param int $id Stored product id.
			 */
			$product_id   = (int) apply_filters( 'askserv_cr_restore_product_id', (int) $item['product_id'] );
			$variation_id = empty( $item['variation_id'] ) ? 0 : (int) apply_filters( 'askserv_cr_restore_product_id', (int) $item['variation_id'] );
			if ( in_array( $variation_id ? $variation_id : $product_id, $in_cart, true ) ) {
				continue;
			}
			$product = wc_get_product( $variation_id ? $variation_id : $product_id );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				$missing = true;
				continue;
			}
			WC()->cart->add_to_cart( $product_id, max( 1, (int) $item['quantity'] ), $variation_id, isset( $item['variation'] ) ? (array) $item['variation'] : array() );
		}
		if ( $missing ) {
			wc_add_notice( __( 'Some items from your earlier cart are no longer available and were left out.', 'askserv-cart-recovery' ), 'notice' );
		}

		if ( WC()->customer ) {
			if ( '' !== $cart->email && ! WC()->customer->get_billing_email() ) {
				WC()->customer->set_billing_email( $cart->email );
			}
			if ( '' !== $cart->first_name && ! WC()->customer->get_billing_first_name() ) {
				WC()->customer->set_billing_first_name( $cart->first_name );
			}
			WC()->customer->save();
		}

		if ( Coupons::is_valid( $cart->coupon ) && ! WC()->cart->has_discount( $cart->coupon ) ) {
			WC()->cart->apply_coupon( $cart->coupon );
		}

		$target = $cart->page_url ? $cart->page_url : wc_get_checkout_url();
		/**
		 * Filters where the reminder link sends the customer after the cart is restored.
		 *
		 * @since 1.0.0
		 * @param string $target URL.
		 * @param object $cart   Cart row.
		 */
		$target = (string) apply_filters( 'askserv_cr_restore_redirect', $target, $cart );
		wp_safe_redirect( wp_validate_redirect( $target, wc_get_checkout_url() ) );
		exit;
	}

	/**
	 * Asks the customer to confirm the opt-out with a nonce-protected form.
	 *
	 * @param string $token Token.
	 */
	private static function confirm_unsubscribe( $token ) {
		nocache_headers();
		if ( ! Carts::get_by_token( $token ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		$form = '<p>' . esc_html__( 'Stop order reminders from this store?', 'askserv-cart-recovery' ) . '</p>'
			. '<form method="post" action="' . esc_url( home_url( '/' ) ) . '">'
			. '<input type="hidden" name="askserv_cr_unsub" value="' . esc_attr( $token ) . '">'
			. wp_nonce_field( 'askserv_cr_unsub_' . $token, 'askserv_cr_nonce', false, false )
			. '<p><button type="submit" class="button">' . esc_html__( 'Stop reminders', 'askserv-cart-recovery' ) . '</button></p></form>';
		self::page( $form );
	}

	/**
	 * Shows a small confirmation page with a form.
	 *
	 * @param string $html Escaped page body.
	 */
	private static function page( $html ) {
		wp_die(
			wp_kses(
				$html,
				array(
					'p'      => array(),
					'ul'     => array(),
					'li'     => array(),
					'form'   => array(
						'method' => true,
						'action' => true,
					),
					'input'  => array(
						'type'  => true,
						'name'  => true,
						'value' => true,
						'id'    => true,
					),
					'button' => array(
						'type'  => true,
						'class' => true,
					),
				)
			),
			esc_html( get_bloginfo( 'name' ) ),
			array(
				'response'  => 200,
				'link_url'  => esc_url( home_url( '/' ) ),
				'link_text' => esc_html__( 'Back to the store', 'askserv-cart-recovery' ),
			)
		);
	}

	/**
	 * Stops all reminders for the cart's contact.
	 *
	 * @param string $token Token.
	 */
	private static function unsubscribe( $token ) {
		$cart = Carts::get_by_token( $token );
		if ( $cart ) {
			Contact::opt_out( $cart->email );
			Contact::opt_out( $cart->phone );
			Carts::close_contact( $cart->email, $cart->phone, 'optout', array( 'open' ) );
			if ( Carts::OPEN === $cart->status ) {
				Carts::update( $cart->id, array( 'status' => 'optout' ) );
			}
		}
		wp_die(
			esc_html__( 'Done. We will not send you order reminders again.', 'askserv-cart-recovery' ),
			esc_html( get_bloginfo( 'name' ) ),
			array(
				'response'  => 200,
				'link_url'  => esc_url( home_url( '/' ) ),
				'link_text' => esc_html__( 'Back to the store', 'askserv-cart-recovery' ),
			)
		);
	}
}

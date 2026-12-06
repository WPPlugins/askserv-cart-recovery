<?php
/**
 * Personal coupons.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Creates single-use coupons tied to the customer's email.
 */
class Coupons {

	const META = '_askserv_cr_cart';

	/**
	 * Creates the coupon for a cart.
	 *
	 * @param object $cart Cart row.
	 * @return string Code, or '' on failure.
	 */
	public static function create( $cart ) {
		$amount = (float) Settings::get( 'coupon_amount' );
		if ( $amount <= 0 ) {
			return '';
		}
		$type = 'fixed_cart' === Settings::get( 'coupon_type' ) ? 'fixed_cart' : 'percent';
		$code = 'CR-' . strtoupper( wp_generate_password( 8, false, false ) );

		$coupon = new \WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( $type );
		$coupon->set_amount( $amount );
		$coupon->set_individual_use( true );
		$coupon->set_usage_limit( 1 );
		$coupon->set_usage_limit_per_user( 1 );
		$coupon->set_date_expires( time() + max( 1, (int) Settings::get( 'coupon_hours' ) ) * HOUR_IN_SECONDS );
		$coupon->set_exclude_sale_items( ! empty( Settings::get( 'coupon_exclude_sale' ) ) );
		if ( (float) Settings::get( 'coupon_min_total' ) > 0 ) {
			$coupon->set_minimum_amount( (float) Settings::get( 'coupon_min_total' ) );
		}
		if ( '' !== $cart->email ) {
			$coupon->set_email_restrictions( array( $cart->email ) );
		}
		/* translators: %d: cart id. */
		$coupon->set_description( sprintf( __( 'ASKSERV Cart Recovery, cart #%d', 'askserv-cart-recovery' ), (int) $cart->id ) );
		$coupon->update_meta_data( self::META, (int) $cart->id );
		return $coupon->save() ? $code : '';
	}

	/**
	 * Readable discount, for example "10%" or "$5.00".
	 *
	 * @param string $currency Currency of the cart.
	 * @return string
	 */
	public static function discount_label( $currency = '' ) {
		$amount = (float) Settings::get( 'coupon_amount' );
		if ( 'fixed_cart' === Settings::get( 'coupon_type' ) ) {
			return wp_strip_all_tags( wc_price( $amount, array( 'currency' => $currency ) ) );
		}
		return wc_format_decimal( $amount, 2, true ) . '%';
	}

	/**
	 * Expiry date of a coupon in the site's date format.
	 *
	 * @param string $code Coupon code.
	 * @return string
	 */
	public static function expiry_label( $code ) {
		if ( '' === $code ) {
			return '';
		}
		$coupon  = new \WC_Coupon( $code );
		$expires = $coupon->get_date_expires();
		return $expires ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $expires->getTimestamp() ) : '';
	}

	/**
	 * Whether a coupon can still be used.
	 *
	 * @param string $code Coupon code.
	 * @return bool
	 */
	public static function is_valid( $code ) {
		if ( '' === $code ) {
			return false;
		}
		$coupon  = new \WC_Coupon( $code );
		$expires = $coupon->get_date_expires();
		return $coupon->get_id() && ( ! $expires || $expires->getTimestamp() > time() ) && $coupon->get_usage_count() < max( 1, $coupon->get_usage_limit() );
	}
}

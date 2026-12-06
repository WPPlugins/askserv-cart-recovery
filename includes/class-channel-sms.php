<?php
/**
 * SMS reminders through Twilio.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Sends SMS with the store owner's Twilio account.
 */
class Channel_Sms {

	/**
	 * Whether SMS is set up.
	 *
	 * @return bool
	 */
	public static function ready() {
		return Settings::get( 'sms_enabled' ) && Settings::get( 'sms_sid' ) && Settings::get( 'sms_token' ) && Settings::get( 'sms_from' );
	}

	/**
	 * Sends the SMS for a step.
	 *
	 * @param object $cart Cart row.
	 * @param int    $step Step.
	 * @return bool
	 */
	public static function send( $cart, $step ) {
		$map  = Channels::replacements( $cart, $step, 'sms' );
		$text = strtr( Settings::sms_text(), $map );
		/* translators: %s: opt-out link. */
		$text .= ' ' . sprintf( __( 'Stop: %s', 'askserv-cart-recovery' ), Recovery::unsubscribe_link( $cart ) );
		return ! is_wp_error( self::deliver( $cart->phone, $text ) );
	}

	/**
	 * Sends one SMS.
	 *
	 * @param string $to   Phone in international form.
	 * @param string $text Message.
	 * @return true|\WP_Error
	 */
	public static function deliver( $to, $text ) {
		$sid      = (string) Settings::get( 'sms_sid' );
		$response = wp_remote_post(
			'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $sid ) . '/Messages.json',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $sid . ':' . Settings::get( 'sms_token' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication.
				),
				'body'    => array(
					'To'   => $to,
					'From' => Settings::get( 'sms_from' ),
					'Body' => $text,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			return new \WP_Error( 'askserv_cr_sms', isset( $data['message'] ) ? $data['message'] : 'HTTP ' . $code );
		}
		return true;
	}
}

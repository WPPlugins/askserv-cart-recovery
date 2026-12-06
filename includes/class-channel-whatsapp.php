<?php
/**
 * WhatsApp reminders through Meta's official WhatsApp Cloud API.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * WhatsApp reminders, sent with an approved template at the steps the store picks.
 */
class Channel_Whatsapp {

	/**
	 * Graph API base URL.
	 *
	 * @return string
	 */
	private static function api() {
		/**
		 * Filters the Meta Graph API version used for WhatsApp.
		 *
		 * @since 1.0.0
		 * @param string $version Version, for example v21.0.
		 */
		return 'https://graph.facebook.com/' . apply_filters( 'askserv_cr_graph_version', 'v21.0' ) . '/';
	}

	/**
	 * Whether WhatsApp is set up and the template is approved.
	 *
	 * @return bool
	 */
	public static function ready() {
		return Settings::get( 'wa_enabled' ) && Settings::get( 'wa_phone_id' ) && Settings::get( 'wa_token' ) && 'APPROVED' === Settings::get( 'wa_status' );
	}

	/**
	 * The template's text in the chosen language.
	 *
	 * @param string $language en | ar.
	 * @return array body, complete, stop.
	 */
	private static function template_text( $language ) {
		// Fixed per language: Meta reviews the template in the language it is filed under.
		$texts = array(
			'en' => array(
				'body'     => 'Hi {{1}}, your order for {{2}} is still waiting. You can complete it from the button below.',
				'complete' => 'Complete my order',
				'stop'     => 'Stop reminders',
			),
			'ar' => array(
				'body'     => 'مرحبًا {{1}}، طلبك {{2}} ما زال بانتظارك. يمكنك إتمامه من الزر التالي.',
				'complete' => 'إتمام الطلب',
				'stop'     => 'إيقاف التذكيرات',
			),
		);
		return isset( $texts[ $language ] ) ? $texts[ $language ] : $texts['en'];
	}

	/**
	 * Language code of the template.
	 *
	 * @return string
	 */
	private static function language() {
		return 'ar' === Settings::get( 'wa_language' ) ? 'ar' : 'en';
	}

	/**
	 * Calls the Graph API.
	 *
	 * @param string     $method GET | POST.
	 * @param string     $path   Path after the version.
	 * @param array|null $body   JSON body.
	 * @return array|\WP_Error Decoded response.
	 */
	private static function request( $method, $path, $body = null ) {
		$args = array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . Settings::get( 'wa_token' ),
				'Content-Type'  => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( self::api() . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$code = wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP ' . $code;
			return new \WP_Error( 'askserv_cr_whatsapp', $message );
		}
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Files the reminder template with Meta for review.
	 *
	 * @return true|\WP_Error
	 */
	public static function submit_template() {
		$waba = Settings::get( 'wa_waba_id' );
		if ( ! $waba || ! Settings::get( 'wa_token' ) ) {
			return new \WP_Error( 'askserv_cr_whatsapp', __( 'Add the business account id and the access token first.', 'askserv-cart-recovery' ) );
		}
		$text   = self::template_text( self::language() );
		$return = add_query_arg( 'askserv_cr_wa', '', home_url( '/' ) );
		$stop   = add_query_arg( 'askserv_cr_unsub', '', home_url( '/' ) );
		$result = self::request(
			'POST',
			rawurlencode( $waba ) . '/message_templates',
			array(
				'name'       => Settings::get( 'wa_template' ),
				'language'   => self::language(),
				'category'   => 'MARKETING',
				'components' => array(
					array(
						'type'    => 'BODY',
						'text'    => $text['body'],
						'example' => array( 'body_text' => array( array( 'Sara', 'Blue T-shirt' ) ) ),
					),
					array(
						'type'    => 'BUTTONS',
						'buttons' => array(
							array(
								'type'    => 'URL',
								'text'    => $text['complete'],
								'url'     => $return . '{{1}}',
								'example' => array( $return . 'abc123' ),
							),
							array(
								'type'    => 'URL',
								'text'    => $text['stop'],
								'url'     => $stop . '{{1}}',
								'example' => array( $stop . 'abc123' ),
							),
						),
					),
				),
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		Settings::save( array( 'wa_status' => isset( $result['status'] ) ? sanitize_text_field( $result['status'] ) : 'PENDING' ) );
		return true;
	}

	/**
	 * Reads the template's review status from Meta and stores it.
	 *
	 * @return string|\WP_Error Status.
	 */
	public static function refresh_status() {
		$waba = Settings::get( 'wa_waba_id' );
		if ( ! $waba ) {
			return new \WP_Error( 'askserv_cr_whatsapp', __( 'Add the business account id first.', 'askserv-cart-recovery' ) );
		}
		$result = self::request( 'GET', rawurlencode( $waba ) . '/message_templates?fields=name,status,language&name=' . rawurlencode( Settings::get( 'wa_template' ) ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$status = 'NOT_FOUND';
		foreach ( isset( $result['data'] ) ? (array) $result['data'] : array() as $template ) {
			if ( isset( $template['language'], $template['status'] ) && self::language() === $template['language'] ) {
				$status = sanitize_text_field( $template['status'] );
			}
		}
		Settings::save( array( 'wa_status' => $status ) );
		return $status;
	}

	/**
	 * Sends the reminder to the cart's phone.
	 *
	 * @param object $cart Cart row.
	 * @param int    $step Step.
	 * @return bool
	 */
	public static function send( $cart, $step = 1 ) {
		$map    = Channels::replacements( $cart, (int) $step, 'whatsapp' );
		$result = self::request(
			'POST',
			rawurlencode( Settings::get( 'wa_phone_id' ) ) . '/messages',
			array(
				'messaging_product' => 'whatsapp',
				'to'                => ltrim( $cart->phone, '+' ),
				'type'              => 'template',
				'template'          => array(
					'name'       => Settings::get( 'wa_template' ),
					'language'   => array( 'code' => self::language() ),
					'components' => array(
						array(
							'type'       => 'body',
							'parameters' => array(
								array(
									'type' => 'text',
									'text' => $map['{first_name}'],
								),
								array(
									'type' => 'text',
									'text' => $map['{product}'],
								),
							),
						),
						array(
							'type'       => 'button',
							'sub_type'   => 'url',
							'index'      => '0',
							'parameters' => array(
								array(
									'type' => 'text',
									'text' => $cart->token . '-' . (int) $step,
								),
							),
						),
						array(
							'type'       => 'button',
							'sub_type'   => 'url',
							'index'      => '1',
							'parameters' => array(
								array(
									'type' => 'text',
									'text' => $cart->token,
								),
							),
						),
					),
				),
			)
		);
		return ! is_wp_error( $result );
	}

	/**
	 * Checks the phone number id and token by reading the number's details.
	 *
	 * @return string|\WP_Error Display phone number.
	 */
	public static function test_connection() {
		$result = self::request( 'GET', rawurlencode( Settings::get( 'wa_phone_id' ) ) . '?fields=display_phone_number,verified_name' );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return isset( $result['display_phone_number'] ) ? sanitize_text_field( $result['display_phone_number'] ) : '';
	}
}

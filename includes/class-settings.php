<?php
/**
 * Settings storage and defaults.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the single settings option.
 */
class Settings {

	const OPTION = 'askserv_cr_settings';

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values. Empty texts mean "use the translated default".
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'consent_mode'        => 'notice',
			'cooldown_days'       => 30,
			'retention_days'      => 90,
			'delete_on_uninstall' => 0,
			'step1_enabled'       => 1,
			'step2_enabled'       => 1,
			'step3_enabled'       => 1,
			'step1_subject'       => '',
			'step1_body'          => '',
			'step2_subject'       => '',
			'step2_body'          => '',
			'step3_subject'       => '',
			'step3_body'          => '',
			'coupon_enabled'      => 1,
			'coupon_type'         => 'percent',
			'coupon_amount'       => 10,
			'coupon_hours'        => 48,
			'coupon_min_total'    => 0,
			'coupon_exclude_sale' => 0,
			'wa_enabled'          => 0,
			'wa_phone_id'         => '',
			'wa_waba_id'          => '',
			'wa_token'            => '',
			'wa_template'         => 'askserv_cart_reminder',
			'wa_language'         => 'en',
			'wa_status'           => '',
			'wa_connected'        => '',
			'wa_steps'            => array( 1 ),
			'sms_enabled'         => 0,
			'sms_sid'             => '',
			'sms_token'           => '',
			'sms_from'            => '',
			'sms_steps'           => array( 1 ),
			'sms_text'            => '',
		);
	}

	/**
	 * Stores defaults on first activation without touching saved values.
	 */
	public static function ensure_defaults() {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults(), '', false );
		}
	}

	/**
	 * All settings merged over defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Saves a full settings array.
	 *
	 * @param array $values Values.
	 */
	public static function save( array $values ) {
		update_option( self::OPTION, wp_parse_args( $values, self::all() ), false );
		self::$cache = null;
	}

	/**
	 * Delay in seconds before each message, counted from the last activity.
	 * Fixed in this plugin; the paid add-on can change them.
	 *
	 * @return int[] step => seconds.
	 */
	public static function step_delays() {
		$delays = array(
			1 => 15 * MINUTE_IN_SECONDS,
			2 => 6 * HOUR_IN_SECONDS,
			3 => DAY_IN_SECONDS,
		);
		/**
		 * Filters the delay before each reminder step, in seconds.
		 *
		 * @since 1.0.0
		 * @param int[] $delays step => seconds.
		 */
		return (array) apply_filters( 'askserv_cr_step_delays', $delays );
	}

	/**
	 * Enabled steps in order.
	 *
	 * @return int[]
	 */
	public static function enabled_steps() {
		$steps = array();
		foreach ( array_keys( self::step_delays() ) as $step ) {
			if ( ! empty( self::get( 'step' . $step . '_enabled' ) ) || ! in_array( $step, array( 1, 2, 3 ), true ) ) {
				$steps[] = (int) $step;
			}
		}
		return $steps;
	}

	/**
	 * The step that carries the coupon.
	 *
	 * @return int
	 */
	public static function coupon_step() {
		/**
		 * Filters which reminder step creates and carries the coupon.
		 *
		 * @since 1.0.0
		 * @param int $step Step number.
		 */
		return (int) apply_filters( 'askserv_cr_coupon_step', 2 );
	}

	/**
	 * Email subject for a step, falling back to the translated default.
	 *
	 * @param int $step Step.
	 * @return string
	 */
	public static function subject( $step ) {
		$value = trim( (string) self::get( 'step' . $step . '_subject' ) );
		return '' !== $value ? $value : self::default_subject( $step );
	}

	/**
	 * Translated default subject.
	 *
	 * @param int $step Step.
	 * @return string
	 */
	public static function default_subject( $step ) {
		$defaults = array(
			/* translators: {product} is replaced with the product name. */
			1 => __( 'Your order is waiting: {product}', 'askserv-cart-recovery' ),
			/* translators: {discount} is replaced with the discount, for example 10%. */
			2 => __( '{discount} off your order, for a limited time', 'askserv-cart-recovery' ),
			3 => __( 'Last reminder: your discount ends soon', 'askserv-cart-recovery' ),
		);
		return isset( $defaults[ $step ] ) ? $defaults[ $step ] : $defaults[1];
	}

	/**
	 * Email body for a step, falling back to the translated default.
	 *
	 * @param int $step Step.
	 * @return string
	 */
	public static function body( $step ) {
		$value = trim( (string) self::get( 'step' . $step . '_body' ) );
		return '' !== $value ? $value : self::default_body( $step );
	}

	/**
	 * Translated default body.
	 *
	 * @param int $step Step.
	 * @return string
	 */
	public static function default_body( $step ) {
		$defaults = array(
			1 => __( "Hi {first_name},\n\nYou started an order for {products} but did not finish it. Everything is still in your cart, and you can complete it from the button below.", 'askserv-cart-recovery' ),
			2 => __( "Hi {first_name},\n\nYour order for {products} is still waiting. Here is {discount} off with the code {coupon}, valid until {coupon_expiry}. It is applied for you when you open the button below.", 'askserv-cart-recovery' ),
			3 => __( "Hi {first_name},\n\nThis is our last reminder about your order for {products}. Your code {coupon} ends on {coupon_expiry}.", 'askserv-cart-recovery' ),
		);
		return isset( $defaults[ $step ] ) ? $defaults[ $step ] : $defaults[1];
	}

	/**
	 * SMS text, falling back to the translated default.
	 *
	 * @return string
	 */
	public static function sms_text() {
		$value = trim( (string) self::get( 'sms_text' ) );
		return '' !== $value ? $value : self::default_sms_text();
	}

	/**
	 * Translated default SMS text.
	 *
	 * @return string
	 */
	public static function default_sms_text() {
		return __( '{store}: your order for {product} is waiting. Complete it here: {link}', 'askserv-cart-recovery' );
	}
}

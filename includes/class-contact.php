<?php
/**
 * Contact helpers: email and phone clean-up, opt-outs.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The plugin's own table.

/**
 * Cleans contact details and keeps the opt-out list.
 */
class Contact {

	/**
	 * Lowercase valid email, or empty string.
	 *
	 * @param string $email Raw email.
	 * @return string
	 */
	public static function email( $email ) {
		$email = strtolower( sanitize_email( (string) $email ) );
		return is_email( $email ) ? $email : '';
	}

	/**
	 * Phone in international form (+ and digits), or empty string.
	 *
	 * @param string $phone   Raw phone.
	 * @param string $country Two-letter billing country, used for local numbers.
	 * @return string
	 */
	public static function phone( $phone, $country = '' ) {
		$phone = strtr( // phpcs:ignore Generic.Formatting.MultipleStatementAlignment
			(string) $phone,
			array(
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing,WordPress.Arrays.MultipleStatementAlignment
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing,WordPress.Arrays.MultipleStatementAlignment
			)
		);
		$plus   = 0 === strpos( ltrim( $phone ), '+' );
		$digits = preg_replace( '/\D+/', '', $phone );
		if ( '' === $digits ) {
			return '';
		}
		if ( ! $plus && 0 === strpos( $digits, '00' ) ) {
			$digits = substr( $digits, 2 );
			$plus   = true;
		}
		if ( ! $plus ) {
			$code = '';
			if ( $country && function_exists( 'WC' ) && WC()->countries ) {
				$code = ltrim( (string) WC()->countries->get_country_calling_code( strtoupper( $country ) ), '+' );
			}
			if ( '' === $code ) {
				return '';
			}
			$digits = $code . ltrim( $digits, '0' );
		}
		$length = strlen( $digits );
		return ( $length >= 8 && $length <= 15 ) ? '+' . $digits : '';
	}

	/**
	 * Stable hash used for the opt-out list.
	 *
	 * @param string $contact Email or phone.
	 * @return string
	 */
	private static function hash( $contact ) {
		return hash( 'sha256', strtolower( trim( (string) $contact ) ) );
	}

	/**
	 * Records an opt-out.
	 *
	 * @param string $contact Email or phone.
	 * @param string $channel all | email | whatsapp | sms.
	 */
	public static function opt_out( $contact, $channel = 'all' ) {
		global $wpdb;
		if ( '' === (string) $contact ) {
			return;
		}
		$table = esc_sql( Install::table( 'optout' ) );
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (hash, channel, created_at) VALUES (%s, %s, %s)", self::hash( $contact ), $channel, Carts::now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Whether a contact opted out of a channel (or of everything).
	 *
	 * @param string $contact Email or phone.
	 * @param string $channel Channel.
	 * @return bool
	 */
	public static function is_opted_out( $contact, $channel = 'all' ) {
		global $wpdb;
		if ( '' === (string) $contact ) {
			return false;
		}
		$table = esc_sql( Install::table( 'optout' ) );
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$table} WHERE hash = %s AND channel IN ('all', %s) LIMIT 1", self::hash( $contact ), $channel ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Whether the email unsubscribed in a newsletter plugin (MailPoet or Mailster).
	 *
	 * @param string $email Email.
	 * @return bool
	 */
	public static function newsletter_unsubscribed( $email ) {
		$out = false;
		if ( '' !== $email && class_exists( '\MailPoet\API\API' ) ) {
			try {
				$subscriber = \MailPoet\API\API::MP( 'v1' )->getSubscriber( $email );
				$out        = isset( $subscriber['status'] ) && in_array( $subscriber['status'], array( 'unsubscribed', 'bounced' ), true );
			} catch ( \Exception $e ) {
				$out = false; // Not a subscriber.
			}
		}
		if ( ! $out && '' !== $email && function_exists( 'mailster' ) ) {
			$subscriber = mailster( 'subscribers' )->get_by_mail( $email );
			$out        = $subscriber && in_array( (int) $subscriber->status, array( 2, 3, 4 ), true );
		}
		/**
		 * Filters whether an email counts as unsubscribed from store messages.
		 *
		 * @since 1.0.0
		 * @param bool   $out   Unsubscribed.
		 * @param string $email Email.
		 */
		return (bool) apply_filters( 'askserv_cr_is_unsubscribed', $out, $email );
	}
}

<?php
/**
 * Reminder emails through the store's WooCommerce email system.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and sends reminder emails.
 */
class Channel_Email {

	/**
	 * Sends the email for a step.
	 *
	 * @param object $cart Cart row.
	 * @param int    $step Step.
	 * @return bool
	 */
	public static function send( $cart, $step ) {
		$mail = self::build( $cart, $step );
		if ( ! $mail ) {
			return false;
		}
		/**
		 * Lets another mail service send the reminder. Return true or false to take over, null to use WooCommerce.
		 *
		 * @since 1.0.0
		 * @param bool|null $sent    Null.
		 * @param string    $to      Recipient.
		 * @param string    $subject Subject.
		 * @param string    $html    Full HTML.
		 * @param object    $cart    Cart row.
		 * @param int       $step    Step.
		 */
		$pre = apply_filters( 'askserv_cr_pre_send_email', null, $cart->email, $mail['subject'], $mail['html'], $cart, $step );
		if ( null !== $pre ) {
			return (bool) $pre;
		}
		/**
		 * Filters the headers of a reminder email (for example a Reply-To).
		 *
		 * @since 1.0.0
		 * @param string[] $headers Headers.
		 * @param object   $cart    Cart row.
		 * @param int      $step    Step.
		 */
		$headers = (array) apply_filters( 'askserv_cr_email_headers', array( 'Content-Type: text/html; charset=UTF-8' ), $cart, $step );
		return (bool) WC()->mailer()->send( $cart->email, $mail['subject'], $mail['html'], $headers );
	}

	/**
	 * Subject and HTML for a step. Also used for the test email.
	 *
	 * @param object $cart Cart row.
	 * @param int    $step Step.
	 * @return array|null subject, html.
	 */
	public static function build( $cart, $step ) {
		$map = Channels::replacements( $cart, $step, 'email' );
		if ( '' === $map['{product}'] ) {
			return null;
		}
		$subject = strtr( Settings::subject( $step ), $map );
		$escaped = array_map( 'esc_html', $map );
		$body    = wpautop( strtr( esc_html( Settings::body( $step ) ), $escaped ) );

		$color  = sanitize_hex_color( get_option( 'woocommerce_email_base_color', '#7f54b3' ) );
		$color  = $color ? $color : '#7f54b3';
		$button = '<p style="margin:24px 0;"><a href="' . esc_url( $map['{link}'] ) . '" style="display:inline-block;background:' . esc_attr( $color ) . ';color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 28px;border-radius:6px;">'
			. esc_html( $step >= Settings::coupon_step() && '' !== $cart->coupon ? __( 'Complete my order with the discount', 'askserv-cart-recovery' ) : __( 'Complete my order', 'askserv-cart-recovery' ) )
			. '</a></p>';

		$coupon = '';
		if ( '' !== $cart->coupon && $step >= Settings::coupon_step() ) {
			$coupon = '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:8px 0 16px;border:2px dashed ' . esc_attr( $color ) . ';border-radius:8px;"><tr><td style="padding:16px;text-align:center;">'
				. '<div style="font-size:13px;opacity:.8;">' . esc_html__( 'Your discount code', 'askserv-cart-recovery' ) . '</div>'
				. '<div dir="ltr" style="font-size:24px;font-weight:bold;letter-spacing:2px;margin-top:6px;">' . esc_html( $cart->coupon ) . '</div>'
				. '</td></tr></table>';
		}

		$footer = '<p style="font-size:12px;opacity:.75;margin-top:24px;">'
			/* translators: %s: store name. */
			. esc_html( sprintf( __( 'You received this email because you started an order at %s.', 'askserv-cart-recovery' ), $map['{store}'] ) )
			. ' <a href="' . esc_url( Recovery::unsubscribe_link( $cart ) ) . '">' . esc_html__( 'Do not send me order reminders', 'askserv-cart-recovery' ) . '</a></p>';

		$content = $body . $coupon . $button . $footer;
		/**
		 * Filters the inner HTML of a reminder email before WooCommerce wraps it.
		 *
		 * @since 1.0.0
		 * @param string $content HTML.
		 * @param object $cart    Cart row.
		 * @param int    $step    Step.
		 */
		$content = (string) apply_filters( 'askserv_cr_email_content', $content, $cart, $step );

		$heading = strtr( Settings::subject( $step ), $map );
		$html    = WC()->mailer()->wrap_message( $heading, $content ); // WooCommerce inlines the styles when it sends.

		return array(
			'subject' => wp_strip_all_tags( $subject ),
			'html'    => $html,
		);
	}
}

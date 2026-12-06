<?php
/**
 * Admin: menu, screen router, saving and tools.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * The Cart Recovery admin screen.
 */
class Admin {

	const SLUG = 'askserv-cart-recovery';
	const CAP  = 'manage_woocommerce';
	const NAME = 'Cart Recovery'; // Official English name, shown in every language.

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_askserv_cr_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_askserv_cr_action', array( __CLASS__, 'action' ) );
		add_action( 'admin_notices', array( __CLASS__, 'welcome_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ASKSERV_CR_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'askserv_ui_theme_labels', array( __CLASS__, 'theme_labels' ) );
	}

	/**
	 * Tabs: key => label, icon, tag.
	 *
	 * @return array
	 */
	public static function tabs() {
		return array(
			'dash'     => array( __( 'Results', 'askserv-cart-recovery' ), 'chart', '' ),
			'carts'    => array( __( 'Carts', 'askserv-cart-recovery' ), 'cart', '' ),
			'messages' => array( __( 'Messages', 'askserv-cart-recovery' ), 'mail', '' ),
			'coupon'   => array( __( 'Coupon', 'askserv-cart-recovery' ), 'tag', '' ),
			'whatsapp' => array( __( 'WhatsApp', 'askserv-cart-recovery' ), 'chat', '' ),
			'sms'      => array( __( 'SMS', 'askserv-cart-recovery' ), 'phone', '' ),
			'privacy'  => array( __( 'Consent & privacy', 'askserv-cart-recovery' ), 'shield', '' ),
			'status'   => array( __( 'Status & tools', 'askserv-cart-recovery' ), 'pulse', '' ),
		);
	}

	/**
	 * Screen URL.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $tab = 'dash', array $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::SLUG,
					'tab'  => $tab,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Menu entry under the shared ASKSERV menu (one menu for all ASKSERV plugins).
	 */
	public static function menu() {
		if ( method_exists( '\ASKSERV_UI', 'add_page' ) ) {
			self::$hook = \ASKSERV_UI::add_page( self::NAME, self::CAP, self::SLUG, array( __CLASS__, 'page' ) );
			return;
		}
		// Another active ASKSERV plugin loaded an older copy of the library: own menu, as before.
		self::$hook = (string) add_menu_page( self::NAME, self::NAME, self::CAP, self::SLUG, array( __CLASS__, 'page' ), \ASKSERV_UI::menu_icon(), 56 );
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( 'messages' ) ) . '">' . esc_html__( 'Settings', 'askserv-cart-recovery' ) . '</a>' );
		return $links;
	}

	/**
	 * Translated labels for the appearance switch.
	 *
	 * @return array
	 */
	public static function theme_labels() {
		return array(
			'light' => array( 'sun', __( 'Light', 'askserv-cart-recovery' ) ),
			'dark'  => array( 'moon', __( 'Dark', 'askserv-cart-recovery' ) ),
			'auto'  => array( 'screen', __( 'Match device', 'askserv-cart-recovery' ) ),
		);
	}

	/**
	 * Assets on our screen only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( '' === self::$hook || self::$hook !== $hook ) {
			return;
		}
		\ASKSERV_UI::enqueue();
		wp_enqueue_script( 'askserv-cr-admin', ASKSERV_CR_URL . 'assets/js/admin.js', array( 'askserv-ui' ), ASKSERV_CR_VERSION, true );
	}

	/**
	 * One-time notice after activation, on the dashboard and plugins screens.
	 */
	public static function welcome_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! get_option( 'askserv_cr_welcome' ) || ! current_user_can( self::CAP ) ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=askserv_cr_action&do=dismiss_welcome' ), 'askserv_cr_action' );
		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a> · <a href="%5$s">%6$s</a></p></div>',
			esc_html( self::NAME ),
			esc_html__( 'is ready. Three reminder emails and a personal coupon are already set up.', 'askserv-cart-recovery' ),
			esc_url( self::url( 'dash', array( 'guide' => 1 ) ) ),
			esc_html__( 'Open the setup guide', 'askserv-cart-recovery' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss', 'askserv-cart-recovery' )
		);
	}

	/**
	 * The current tab.
	 *
	 * @return string
	 */
	public static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dash'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
		return isset( self::tabs()[ $tab ] ) ? $tab : 'dash';
	}

	/**
	 * Renders the screen.
	 */
	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tab  = self::current_tab();
		$tabs = array();
		foreach ( self::tabs() as $key => $item ) {
			$tabs[ $key ] = array( $item[0], $item[1], self::url( $key ), $item[2] );
		}
		$flash = get_transient( 'askserv_cr_flash_' . get_current_user_id() );
		if ( $flash ) {
			delete_transient( 'askserv_cr_flash_' . get_current_user_id() );
		}

		\ASKSERV_UI::open(
			array(
				'name'     => self::NAME,
				'subtitle' => __( 'Abandoned cart recovery', 'askserv-cart-recovery' ),
				'status'   => Scheduler::looks_stuck() ? array( __( 'Reminders paused', 'askserv-cart-recovery' ), 'warn' ) : array( __( 'Running', 'askserv-cart-recovery' ), 'ok' ),
				'actions'  => '<button type="button" class="asui-btn" data-asui-open="#askserv-cr-guide">' . esc_html__( 'Setup guide', 'askserv-cart-recovery' ) . '</button>',
				'tabs'     => $tabs,
				'current'  => $tab,
				'flash'    => is_array( $flash ) ? $flash : array(),
				'sample'   => Screens::sample(),
			)
		);
		$method = 'tab_' . $tab;
		Screens::$method();
		Screens::guide();
		\ASKSERV_UI::close(
			array(
				'unsaved' => __( 'You have unsaved changes.', 'askserv-cart-recovery' ),
				'save'    => __( 'Save changes', 'askserv-cart-recovery' ),
				'discard' => __( 'Discard', 'askserv-cart-recovery' ),
			)
		);
	}

	/**
	 * Stores a message for the next screen and redirects.
	 *
	 * @param string $kind    ok | bad.
	 * @param string $message Message.
	 * @param string $tab     Tab to return to.
	 */
	private static function back( $kind, $message, $tab ) {
		set_transient( 'askserv_cr_flash_' . get_current_user_id(), array( $message, 'ok' === $kind ? '' : 'bad' ), MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url( isset( self::tabs()[ $tab ] ) ? $tab : 'dash', 'messages' === $tab && isset( $_POST['msg'] ) ? array( 'msg' => absint( $_POST['msg'] ) ) : array() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by the caller.
		exit;
	}

	/**
	 * Saves a settings form. Only the fields the form sent are changed.
	 */
	public static function save() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'askserv-cart-recovery' ) );
		}
		check_admin_referer( 'askserv_cr_save' );
		$tab      = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'dash';
		$raw      = isset( $_POST['askserv_cr'] ) ? (array) wp_unslash( $_POST['askserv_cr'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized below.
		$defaults = Settings::defaults();
		$old      = Settings::all();
		$clean    = array();

		foreach ( $defaults as $key => $default ) {
			if ( ! array_key_exists( $key, $raw ) ) {
				continue;
			}
			$value = $raw[ $key ];
			if ( in_array( $key, array( 'sms_steps', 'wa_steps' ), true ) ) {
				$clean[ $key ] = array_values( array_intersect( array( 1, 2, 3 ), array_map( 'absint', (array) $value ) ) );
			} elseif ( preg_match( '/^step([123])_(subject|body)$/', $key, $m ) ) {
				$text          = 'body' === $m[2] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
				$default_text  = 'body' === $m[2] ? self::default_text( 'body', (int) $m[1] ) : self::default_text( 'subject', (int) $m[1] );
				$clean[ $key ] = trim( $text ) === trim( $default_text ) ? '' : $text; // Keep the translatable default when unchanged.
			} elseif ( 'sms_text' === $key ) {
				$text          = sanitize_textarea_field( $value );
				$clean[ $key ] = trim( $text ) === trim( self::default_text( 'sms', 0 ) ) ? '' : $text;
			} elseif ( in_array( $key, array( 'coupon_amount', 'coupon_min_total' ), true ) ) {
				$clean[ $key ] = max( 0, (float) wc_format_decimal( $value ) );
			} elseif ( is_int( $default ) ) {
				$clean[ $key ] = max( 0, (int) $value );
			} elseif ( 'consent_mode' === $key ) {
				$clean[ $key ] = 'checkbox' === $value ? 'checkbox' : 'notice';
			} elseif ( 'coupon_type' === $key ) {
				$clean[ $key ] = 'fixed_cart' === $value ? 'fixed_cart' : 'percent';
			} elseif ( 'wa_language' === $key ) {
				$clean[ $key ] = 'ar' === $value ? 'ar' : 'en';
			} elseif ( 'wa_template' === $key ) {
				$clean[ $key ] = substr( preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $value ) ), 0, 64 );
				$clean[ $key ] = '' === $clean[ $key ] ? $defaults['wa_template'] : $clean[ $key ];
			} elseif ( in_array( $key, array( 'wa_token', 'sms_token' ), true ) ) {
				$value = trim( (string) $value );
				if ( '' !== $value && false === strpos( $value, '•' ) ) { // Empty or masked means "keep the saved one".
					$clean[ $key ] = sanitize_text_field( $value );
				}
			} elseif ( 'wa_status' !== $key ) {
				$clean[ $key ] = sanitize_text_field( $value );
			}
		}
		if ( isset( $clean['retention_days'] ) ) {
			$clean['retention_days'] = max( 7, $clean['retention_days'] );
		}
		if ( isset( $clean['coupon_hours'] ) ) {
			$clean['coupon_hours'] = max( 1, $clean['coupon_hours'] );
		}
		// A new template name or language needs a new review by Meta.
		if ( ( isset( $clean['wa_template'] ) && $clean['wa_template'] !== $old['wa_template'] ) || ( isset( $clean['wa_language'] ) && $clean['wa_language'] !== $old['wa_language'] ) ) {
			$clean['wa_status'] = '';
		}

		Settings::save( $clean );
		self::back( 'ok', __( 'Settings saved.', 'askserv-cart-recovery' ), $tab );
	}

	/**
	 * The translated default of a text.
	 *
	 * @param string $kind subject | body | sms.
	 * @param int    $step Step.
	 * @return string
	 */
	private static function default_text( $kind, $step ) {
		if ( 'sms' === $kind ) {
			return Settings::default_sms_text();
		}
		return 'body' === $kind ? Settings::default_body( $step ) : Settings::default_subject( $step );
	}

	/**
	 * Runs a tool button.
	 */
	public static function action() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'askserv-cart-recovery' ) );
		}
		check_admin_referer( 'askserv_cr_action' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked just above (the dismiss link uses GET).
		$tool = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
		$tab  = isset( $_REQUEST['tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['tab'] ) ) : 'status';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		switch ( $tool ) {
			case 'dismiss_welcome':
				delete_option( 'askserv_cr_welcome' );
				wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
				exit;

			case 'test_email':
				$step = isset( $_POST['step'] ) ? max( 1, min( 3, absint( $_POST['step'] ) ) ) : 2;
				$user = wp_get_current_user();
				$cart = Screens::sample_cart( $user->user_email, $user->first_name );
				if ( ! $cart ) {
					self::back( 'bad', __( 'Publish at least one product first, so the test has something to show.', 'askserv-cart-recovery' ), $tab );
				}
				$ok = Channel_Email::send( $cart, $step );
				/* translators: %s: email address. */
				self::back( $ok ? 'ok' : 'bad', $ok ? sprintf( __( 'Test email sent to %s.', 'askserv-cart-recovery' ), $user->user_email ) : __( 'The email could not be sent. Check that your site can send email.', 'askserv-cart-recovery' ), $tab );
				break;

			case 'wa_test':
				$result = Channel_Whatsapp::test_connection();
				if ( ! is_wp_error( $result ) ) {
					Settings::save( array( 'wa_connected' => $result ) );
				}
				/* translators: %s: WhatsApp phone number. */
				self::back( is_wp_error( $result ) ? 'bad' : 'ok', is_wp_error( $result ) ? $result->get_error_message() : sprintf( __( 'Connected to %s.', 'askserv-cart-recovery' ), $result ), $tab );
				break;

			case 'wa_submit':
				$result = Channel_Whatsapp::submit_template();
				self::back( is_wp_error( $result ) ? 'bad' : 'ok', is_wp_error( $result ) ? $result->get_error_message() : __( 'Template sent to Meta for review. Refresh the status in a few minutes.', 'askserv-cart-recovery' ), $tab );
				break;

			case 'wa_status':
				$result = Channel_Whatsapp::refresh_status();
				/* translators: %s: review status. */
				self::back( is_wp_error( $result ) ? 'bad' : 'ok', is_wp_error( $result ) ? $result->get_error_message() : sprintf( __( 'Review status: %s', 'askserv-cart-recovery' ), Screens::wa_status_label( $result ) ), $tab );
				break;

			case 'sms_test':
				$to = isset( $_POST['to'] ) ? Contact::phone( sanitize_text_field( wp_unslash( $_POST['to'] ) ) ) : '';
				if ( '' === $to ) {
					self::back( 'bad', __( 'Enter the number in international form, starting with +.', 'askserv-cart-recovery' ), $tab );
				}
				/* translators: %s: store name. */
				$result = Channel_Sms::deliver( $to, sprintf( __( 'Test message from %s.', 'askserv-cart-recovery' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) );
				self::back( is_wp_error( $result ) ? 'bad' : 'ok', is_wp_error( $result ) ? $result->get_error_message() : __( 'Test SMS sent.', 'askserv-cart-recovery' ), $tab );
				break;

			case 'run_now':
				Scheduler::tick();
				self::back( 'ok', __( 'Reminder check finished.', 'askserv-cart-recovery' ), $tab );
				break;

			case 'cleanup_now':
				Cleanup::run();
				self::back( 'ok', __( 'Clean-up finished.', 'askserv-cart-recovery' ), $tab );
				break;
		}
		self::back( 'bad', __( 'Unknown action.', 'askserv-cart-recovery' ), $tab );
	}
}

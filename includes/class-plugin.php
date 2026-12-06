<?php
/**
 * Main plugin bootstrap.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Wires every part of the plugin together.
 */
final class Plugin {

	/**
	 * Single instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks everything up.
	 */
	private function __construct() {
		Install::maybe_upgrade();

		Capture::init();
		Orders::init();
		Recovery::init();
		Scheduler::init();
		Privacy::init();

		if ( is_admin() ) {
			Admin::init();
		}

		/**
		 * Fires after ASKSERV Cart Recovery has loaded. Add-ons hook in here.
		 *
		 * @since 1.0.0
		 */
		do_action( 'askserv_cr_loaded' );
	}
}

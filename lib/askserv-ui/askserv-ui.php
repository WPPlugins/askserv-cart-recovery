<?php
/**
 * ASKSERV UI bootstrap. Each ASKSERV plugin ships a copy of this library and includes this file.
 * When several plugins ship different copies, only the newest version is loaded, once.
 *
 * @package ASKSERV\UI
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'askserv_ui_register' ) ) {
	/**
	 * Registers one bundled copy of the library.
	 *
	 * @param string $version Library version.
	 * @param string $dir     Absolute folder of the copy.
	 * @param string $url     URL of the copy.
	 */
	function askserv_ui_register( $version, $dir, $url ) {
		$GLOBALS['askserv_ui_copies'][ $version ] = array( $dir, $url );
	}

	/**
	 * Loads the newest registered copy.
	 */
	function askserv_ui_load() {
		if ( class_exists( 'ASKSERV_UI' ) || empty( $GLOBALS['askserv_ui_copies'] ) ) {
			return;
		}
		$copies = $GLOBALS['askserv_ui_copies'];
		uksort( $copies, 'version_compare' );
		$version           = array_key_last( $copies );
		list( $dir, $url ) = $copies[ $version ];
		require_once $dir . '/includes/class-askserv-ui.php';
		ASKSERV_UI::boot( $version, $dir, $url );
	}
	add_action( 'plugins_loaded', 'askserv_ui_load', 1 );
}

askserv_ui_register( '1.1.0', __DIR__, plugin_dir_url( __FILE__ ) );

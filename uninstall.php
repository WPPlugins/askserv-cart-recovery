<?php
/**
 * Removes the plugin's data when the owner chose to.
 *
 * @package ASKSERV\CartRecovery
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$askserv_cr_settings = get_option( 'askserv_cr_settings', array() );
if ( empty( $askserv_cr_settings['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'carts', 'events', 'optout' ) as $askserv_cr_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $wpdb->prefix . 'askserv_cr_' . $askserv_cr_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- Fixed table names.
}
delete_option( 'askserv_cr_settings' );
delete_option( 'askserv_cr_db_version' );
delete_option( 'askserv_cr_last_tick' );
delete_option( 'askserv_cr_installed' );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'askserv_cr_tick', array(), 'askserv-cart-recovery' );
	as_unschedule_all_actions( 'askserv_cr_daily', array(), 'askserv-cart-recovery' );
}

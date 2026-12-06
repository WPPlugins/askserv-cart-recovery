<?php
/**
 * Database tables and upgrades.
 *
 * @package ASKSERV\CartRecovery
 */

namespace ASKSERV\CartRecovery;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades the plugin's tables.
 */
class Install {

	const DB_VERSION = '1';

	/**
	 * Table name helper.
	 *
	 * @param string $name carts | events | optout.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'askserv_cr_' . $name;
	}

	/**
	 * Activation: tables, defaults, schedules.
	 */
	public static function activate() {
		if ( false === get_option( 'askserv_cr_db_version' ) ) {
			add_option( 'askserv_cr_welcome', 1, '', false ); // First install: show the welcome notice once.
		}
		self::create_tables();
		Settings::ensure_defaults();
		add_option( 'askserv_cr_installed', time(), '', false );
		update_option( 'askserv_cr_db_version', self::DB_VERSION, false );
	}

	/**
	 * Deactivation: stop the scheduled jobs. Data stays.
	 */
	public static function deactivate() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( Scheduler::TICK, array(), Scheduler::GROUP );
			as_unschedule_all_actions( Scheduler::DAILY, array(), Scheduler::GROUP );
		}
	}

	/**
	 * Runs the table setup when the stored version is older.
	 */
	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'askserv_cr_db_version' ) ) {
			self::activate();
		}
	}

	/**
	 * Creates or updates the tables with dbDelta.
	 */
	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$collate = $wpdb->get_charset_collate();

		dbDelta(
			'CREATE TABLE ' . self::table( 'carts' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL DEFAULT '',
			phone varchar(32) NOT NULL DEFAULT '',
			phone_consent tinyint(1) NOT NULL DEFAULT 0,
			first_name varchar(100) NOT NULL DEFAULT '',
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			items longtext NOT NULL,
			cart_total decimal(19,4) NOT NULL DEFAULT 0,
			currency varchar(8) NOT NULL DEFAULT '',
			locale varchar(20) NOT NULL DEFAULT '',
			page_url text NOT NULL,
			token varchar(64) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'open',
			next_step tinyint(3) unsigned NOT NULL DEFAULT 1,
			coupon varchar(60) NOT NULL DEFAULT '',
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			last_sent_at datetime NULL,
			PRIMARY KEY  (id),
			KEY email (email),
			KEY phone (phone),
			KEY token (token),
			KEY status_updated (status, updated_at)
		) $collate;"
		);

		dbDelta(
			'CREATE TABLE ' . self::table( 'events' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			cart_id bigint(20) unsigned NOT NULL,
			type varchar(20) NOT NULL,
			channel varchar(20) NOT NULL DEFAULT '',
			step tinyint(3) unsigned NOT NULL DEFAULT 0,
			amount decimal(19,4) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY cart_id (cart_id),
			KEY type_created (type, created_at)
		) $collate;"
		);

		dbDelta(
			'CREATE TABLE ' . self::table( 'optout' ) . " (
			hash char(64) NOT NULL,
			channel varchar(20) NOT NULL DEFAULT 'all',
			created_at datetime NOT NULL,
			PRIMARY KEY  (hash, channel)
		) $collate;"
		);
	}
}

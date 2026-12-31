<?php
namespace Pxlabsc2c\Pro\Rules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets up the table, the daily clean-up and a starter rule; takes the clean-up away again.
 */
class Pxlabsc2c_Installer {

	const DB_VERSION = '1';
	const OPTION     = 'pxlabsc2c_db_version';

	/**
	 * Construct method
	 */
	public function __construct() {
		// Plugin updates do not run the activation hook.
		add_action( 'init', array( __CLASS__, 'install' ), 20 );
	}

	/**
	 * Install what is missing.
	 */
	public static function install() {
		if ( ! wp_next_scheduled( Pxlabsc2c_Database::CRON ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', Pxlabsc2c_Database::CRON );
		}
		if ( self::DB_VERSION === get_option( self::OPTION ) ) {
			return;
		}

		Pxlabsc2c_Database::create_table();
		if ( false === get_option( self::OPTION ) && ! Pxlabsc2c_Rules::all() ) {
			// Paused, so nothing changes on the site until it is switched on.
			Pxlabsc2c_Rules::save(
				array(
					'title'     => __( 'Code Blocks', 'copy-to-clipboard' ),
					'selector'  => 'pre',
					'is_active' => false,
				)
			);
		}
		update_option( self::OPTION, self::DB_VERSION );
	}

	/**
	 * Deactivation: stop the daily clean-up.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( Pxlabsc2c_Database::CRON );
	}
}

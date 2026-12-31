<?php
/**
 * Copy rules: autoloading and start.
 *
 * @package copy-to-clipboard
 */

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'pxlabsc2c_autoload_rules' ) ) {
	/**
	 * Load Pxlabsc2c\Pro\Rules\Pxlabsc2c_Foo from Pro/Rules/Pxlabsc2c_Foo.php
	 *
	 * @param string $class_name .
	 */
	function pxlabsc2c_autoload_rules( $class_name ) {
		$prefix = 'Pxlabsc2c\\Pro\\Rules\\';
		$file   = __DIR__ . '/' . substr( $class_name, strlen( $prefix ) ) . '.php';

		if ( 0 === strpos( $class_name, $prefix ) && is_readable( $file ) ) {
			require_once $file;
		}
	}
}

if ( ! function_exists( 'pxlabsc2c_start_rules' ) ) {
	/**
	 * Start every part of the feature
	 */
	function pxlabsc2c_start_rules() {
		spl_autoload_register( 'pxlabsc2c_autoload_rules' );

		new \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Rules();
		new \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Installer();
		new \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Database();
		new \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Tracker();
		new \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Admin_Routes();
		new \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Frontend();
		new \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Admin_Page();

		register_deactivation_hook( COPYTOCLIPBOARD_PRO_FILE, array( \Pxlabsc2c\Pro\Rules\Pxlabsc2c_Installer::class, 'deactivate' ) );
	}
}

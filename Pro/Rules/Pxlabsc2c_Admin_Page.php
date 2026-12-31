<?php
namespace Pxlabsc2c\Pro\Rules;

use Pxlabsc2c\Pxlabsc2c_Main_Page;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The React app, on the main page of the plugin.
 */
class Pxlabsc2c_Admin_Page {

	const HANDLE = 'pxlabsc2c_admin';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'pxlabsc2c_main_page', array( $this, 'render' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 15 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Screens of the app that have their own menu item. main.tsx marks the open one.
	 */
	public function admin_menu() {
		$screens = array(
			'/rules/new' => __( 'Add New', 'copy-to-clipboard' ),
			'/analytics' => __( 'Analytics', 'copy-to-clipboard' ),
		);

		foreach ( $screens as $route => $title ) {
			// An address in place of a page slug: WordPress prints it as the link.
			add_submenu_page( Pxlabsc2c_Main_Page::PAGE, esc_html( $title ), esc_html( $title ), 'manage_options', 'admin.php?page=' . Pxlabsc2c_Main_Page::PAGE . '#' . $route );
		}
	}

	/**
	 * Address of a screen of the app.
	 *
	 * @param string $route Route, such as "/rules/12".
	 *
	 * @return string
	 */
	public static function url( $route = '/' ) {
		return Pxlabsc2c_Main_Page::url() . '#' . $route;
	}

	/**
	 * Where the app mounts
	 */
	public function render() {
		echo '<div id="copy-to-clipboard-admin-app"></div>';
	}

	/**
	 * Load the app on its own screen only
	 *
	 * @param string $hook Screen.
	 */
	public function enqueue( $hook ) {
		if ( 'toplevel_page_' . Pxlabsc2c_Main_Page::PAGE !== $hook ) {
			return;
		}

		$url = plugins_url( 'Pro/assets/', COPYTOCLIPBOARD_PRO_FILE );
		wp_enqueue_style( self::HANDLE, $url . 'admin.css', array(), COPYTOCLIPBOARD_PRO_VER );
		wp_enqueue_script( self::HANDLE, $url . 'admin.js', array( 'wp-api-fetch', 'wp-i18n' ), COPYTOCLIPBOARD_PRO_VER, true );
		wp_set_script_translations( self::HANDLE, 'copy-to-clipboard' );

		$post_types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$post_types[ $type->name ] = $type->labels->singular_name;
		}

		wp_add_inline_script(
			self::HANDLE,
			'window.pxlabsc2c_admin=' . wp_json_encode(
				array(
					'version'      => COPYTOCLIPBOARD_PRO_VER,
					'siteUrl'      => home_url( '/' ),
					'icons'        => \Pxlabsc2c\Pxlabsc2c_Icons::all(),
					'defaults'     => Pxlabsc2c_Schema::defaults(),
					'styleFields'  => Pxlabsc2c_Schema::STYLE_FIELDS,
					'postTypes'    => $post_types,
					'roles'        => array_map( 'translate_user_role', wp_roles()->get_names() ),
					'builderUrl'   => admin_url( 'admin.php?page=' . \COPYTOCLIPBOARD\Inc\Classes\Admin_Menu::BUILDER ),
					'previewCss'   => plugins_url( 'Pro/assets/rules.css', COPYTOCLIPBOARD_PRO_FILE ) . '?ver=' . COPYTOCLIPBOARD_PRO_VER,
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
}

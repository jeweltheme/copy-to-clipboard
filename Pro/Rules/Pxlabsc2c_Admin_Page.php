<?php
namespace Pxlabsc2c\Pro\Rules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Copy Rules screen: mounts the React app.
 */
class Pxlabsc2c_Admin_Page {

	const PAGE   = 'pxlabsc2c_rules';
	const HANDLE = 'pxlabsc2c_admin';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 15 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Address of a screen of the app.
	 *
	 * @param string $route Route, such as "/rules/12".
	 *
	 * @return string
	 */
	public static function url( $route = '/' ) {
		return admin_url( 'admin.php?page=' . self::PAGE . '#' . $route );
	}

	/**
	 * Copy Rules submenu
	 */
	public function admin_menu() {
		add_submenu_page(
			'copy-to-clipboard',
			esc_html__( 'Copy Rules', 'copy-to-clipboard' ),
			esc_html__( 'Copy Rules', 'copy-to-clipboard' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Where the app mounts
	 */
	public function render() {
		echo '<div id="copy-to-clipboard-admin-app"></div>';
	}

	/**
	 * Load the app on its own screen only
	 */
	public function enqueue() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) {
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
					'dashboardUrl' => admin_url( 'admin.php?page=copy-to-clipboard' ),
					'previewCss'   => plugins_url( 'Pro/assets/rules.css', COPYTOCLIPBOARD_PRO_FILE ) . '?ver=' . COPYTOCLIPBOARD_PRO_VER,
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
}

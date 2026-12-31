<?php
namespace COPYTOCLIPBOARD\Pro;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pro add-on, needs the free plugin to be active
 *
 * Jewel Theme <support@jeweltheme.com>
 */
final class Copy_To_Clipboard_Pro {

	const FREE_PLUGIN = 'copy-to-clipboard/copy-to-clipboard.php';

	/**
	 * Construct method
	 */
	public function __construct() {
		spl_autoload_register( array( $this, 'autoload' ) );

		// Free and Pro load in alphabetical order, both are there on plugins_loaded.
		add_action( 'plugins_loaded', array( $this, 'includes' ), 0 );
	}

	/**
	 * Load COPYTOCLIPBOARD\Pro\Foo\Bar from Pro/Foo/Bar.php
	 *
	 * @param string $class_name .
	 */
	public function autoload( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$file = COPYTOCLIPBOARD_PRO_DIR . 'Pro/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Start the Pro features, or ask for the free plugin
	 */
	public function includes() {
		if ( ! class_exists( '\\COPYTOCLIPBOARD\\Copy_To_Clipboard' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_free_plugin_notice' ) );
			return;
		}

		require_once COPYTOCLIPBOARD_PRO_DIR . 'Pro/License/manager.php';

		if ( copy_to_clipboard_is_premium() ) {
			new Selectors();
			new Coupon();
			new Analytics();

			require_once COPYTOCLIPBOARD_PRO_DIR . 'Pro/Rules/bootstrap.php';
			pxlabsc2c_start_rules();
		}
	}

	/**
	 * Notice with a button to install or activate the free plugin
	 */
	public function missing_free_plugin_notice() {
		if ( array_key_exists( self::FREE_PLUGIN, get_plugins() ) ) {
			$capability = 'activate_plugins';
			$url        = wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . self::FREE_PLUGIN ), 'activate-plugin_' . self::FREE_PLUGIN );
			$button     = __( 'Activate Copy to Clipboard', 'copy-to-clipboard' );
		} else {
			$capability = 'install_plugins';
			$url        = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=copy-to-clipboard' ), 'install-plugin_copy-to-clipboard' );
			$button     = __( 'Install Copy to Clipboard', 'copy-to-clipboard' );
		}

		if ( ! current_user_can( $capability ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%1$s</p><p><a href="%2$s" class="button-primary">%3$s</a></p></div>',
			esc_html__( 'Copy to Clipboard Pro needs the free Copy to Clipboard plugin to be installed and active.', 'copy-to-clipboard' ),
			esc_url( $url ),
			esc_html( $button )
		);
	}
}

new Copy_To_Clipboard_Pro();

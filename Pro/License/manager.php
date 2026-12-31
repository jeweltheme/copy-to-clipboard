<?php

use COPYTOCLIPBOARD\Pro\Helper_Pro;
use COPYTOCLIPBOARD\Pro\License\Loader;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'copy_to_clipboard_license_client' ) ) {
	/**
	 * License Client function
	 *
	 * @author Jewel Theme <support@jeweltheme.com>
	 */
	function copy_to_clipboard_license_client() {
		global $copy_to_clipboard_license_client;

		if ( ! isset( $copy_to_clipboard_license_client ) ) {
			$copy_to_clipboard_license_client = new Loader(
				array(
					'plugin_root'      => COPYTOCLIPBOARD_PRO_FILE,
					'software_version' => COPYTOCLIPBOARD_PRO_VER,
					'software_title'   => COPYTOCLIPBOARD_PRO,
					'product_id'       => '', // The customer enters it with the license key.
					'redirect_url'     => admin_url( 'admin.php?page=' . COPYTOCLIPBOARD_PRO_SLUG . '-license-activation' ),
					'software_type'    => 'plugin', // theme/plugin .
					'api_end_point'    => Helper_Pro::license_endpoint(),
					'text_domain'      => 'copy-to-clipboard',
					'license_menu'     => array(
						'position'    => 40,
						'menu_type'   => 'add_submenu_page',
						'parent_slug' => 'copy-to-clipboard',
					),
				)
			);
		}

		return $copy_to_clipboard_license_client;
	}

	// Init the license client.
	copy_to_clipboard_license_client();

	// Signal that the license client was initiated.
	do_action( 'copy_to_clipboard_license_client_loaded' );
}

<?php
namespace COPYTOCLIPBOARD\Libs;

use COPYTOCLIPBOARD\Inc\Classes\Shortcode;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Assets' ) ) {

	/**
	 * Assets Class
	 *
	 * Jewel Theme <support@jeweltheme.com>
	 * @version     1.0.2
	 */
	class Assets {

		/**
		 * Constructor method
		 *
		 * @author Jewel Theme <support@jeweltheme.com>
		 */
		public function __construct() {
			add_action( 'wp_enqueue_scripts', array( $this, 'copy_to_clipboard_enqueue_scripts' ), 100 );
			add_action( 'admin_enqueue_scripts', array( $this, 'copy_to_clipboard_admin_enqueue_scripts' ), 100 );

			add_action('init', array($this, 'copy_to_clipboard_register_block'));
		}

		public function copy_to_clipboard_register_block() {
			// Registered on init so the block and the Builder can use the same handles.
			wp_register_style( 'copy-to-clipboard-frontend', COPYTOCLIPBOARD_ASSETS . 'css/copy-to-clipboard-frontend.css', array(), COPYTOCLIPBOARD_VER );
			wp_register_script( 'copy-to-clipboard-frontend', COPYTOCLIPBOARD_ASSETS . 'js/copy-to-clipboard-frontend.js', array( 'clipboard' ), COPYTOCLIPBOARD_VER, true );

			// Dependencies must match GLOBALS in vite.config.mjs.
			wp_register_script( 'copy-to-clipboard-block', COPYTOCLIPBOARD_ASSETS . 'blocks/copy-to-clipboard/index.js', array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ), COPYTOCLIPBOARD_VER, true );
			wp_set_script_translations( 'copy-to-clipboard-block', 'copy-to-clipboard', COPYTOCLIPBOARD_PATH . 'languages' );

			register_block_type(
				COPYTOCLIPBOARD_PATH . 'assets/blocks/copy-to-clipboard',
				array( 'render_callback' => array( Shortcode::class, 'render_block' ) )
			);
		}

		/**
		 * Get environment mode
		 *
		 * @author Jewel Theme <support@jeweltheme.com>
		 */
		public function get_mode() {
			return defined( 'WP_DEBUG' ) && WP_DEBUG ? 'development' : 'production';
		}

		/**
		 * Enqueue Scripts
		 *
		 * @method wp_enqueue_scripts()
		 */
		public function copy_to_clipboard_enqueue_scripts() {

			// CSS Files .
			wp_enqueue_style( 'copy-to-clipboard-frontend' );

			// JS Files .
			wp_enqueue_script( 'copy-to-clipboard-frontend' );
		}


		/**
		 * Enqueue Scripts
		 *
		 * @method admin_enqueue_scripts()
		 */
		public function copy_to_clipboard_admin_enqueue_scripts( $hook ) {
			// CSS Files .
			wp_enqueue_style( 'copy-to-clipboard-admin', COPYTOCLIPBOARD_ASSETS . 'css/copy-to-clipboard-admin.css', array( 'dashicons' ), COPYTOCLIPBOARD_VER, 'all' );

			// No file of its own, it only carries the data below. Enqueue alone does not register it then .
			wp_register_script( 'copy-to-clipboard-admin', false, array( 'jquery' ), COPYTOCLIPBOARD_VER, true );
			wp_enqueue_script( 'copy-to-clipboard-admin' );
			wp_localize_script(
				'copy-to-clipboard-admin',
				'COPYTOCLIPBOARDCORE',
				array(
					'admin_ajax'        => admin_url( 'admin-ajax.php' ),
					'recommended_nonce' => wp_create_nonce( 'copy_to_clipboard_recommended_nonce' ),
					'is_premium'        => copy_to_clipboard_is_premium(),
					'is_agency'         => copy_to_clipboard_is_plan( 'agency' ),
				)
			);

			if ( 'toplevel_page_copy-to-clipboard' === $hook ) {
				wp_enqueue_style( 'copy-to-clipboard-builder', COPYTOCLIPBOARD_ASSETS . 'css/copy-to-clipboard-builder.css', array( 'wp-components', 'copy-to-clipboard-frontend' ), COPYTOCLIPBOARD_VER );
				wp_enqueue_script( 'copy-to-clipboard-builder', COPYTOCLIPBOARD_ASSETS . 'js/copy-to-clipboard-builder.js', array( 'wp-components', 'wp-element', 'wp-i18n', 'copy-to-clipboard-frontend' ), COPYTOCLIPBOARD_VER, true );
				wp_set_script_translations( 'copy-to-clipboard-builder', 'copy-to-clipboard', COPYTOCLIPBOARD_PATH . 'languages' );
			}
		}
	}
}
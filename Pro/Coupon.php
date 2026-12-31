<?php
namespace COPYTOCLIPBOARD\Pro;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coupon options of the shortcode and block: "reveal" and "link"
 *
 * Jewel Theme <support@jeweltheme.com>
 */
class Coupon {

	/**
	 * Construct method
	 */
	public function __construct() {
		add_filter( 'shortcode_atts_copy2clip', array( $this, 'shortcode_atts' ), 10, 3 );
		add_filter( 'copy_to_clipboard_button_attributes', array( $this, 'button_attributes' ), 10, 2 );
		add_action( 'init', array( $this, 'register_scripts' ), 20 );
		add_action( 'wp_footer', array( $this, 'enqueue_script' ), 5 );
	}

	/**
	 * Read the Pro attributes and mask the code
	 *
	 * @param array $out   Attributes with defaults.
	 * @param array $pairs Defaults.
	 * @param array $atts  Attributes as written by the user.
	 *
	 * @return array
	 */
	public function shortcode_atts( $out, $pairs, $atts ) {
		$out['link']   = isset( $atts['link'] ) ? $atts['link'] : '';
		$out['reveal'] = isset( $atts['reveal'] ) ? $atts['reveal'] : '';

		if ( 'yes' === $out['reveal'] && '' === $out['display_text'] ) {
			$code = html_entity_decode( $out['text_to_copied'], ENT_QUOTES, 'UTF-8' );
			// The last two characters make a longer code look real.
			$out['display_text'] = '••••' . ( mb_strlen( $code ) > 4 ? htmlspecialchars( mb_substr( $code, -2 ), ENT_QUOTES, 'UTF-8' ) : '' );
		}

		return $out;
	}

	/**
	 * Pass the options on to dev/pro/frontend.js
	 *
	 * @param array $button .
	 * @param array $atts .
	 *
	 * @return array
	 */
	public function button_attributes( $button, $atts ) {
		if ( 'yes' === $atts['reveal'] ) {
			$button['data-reveal'] = 'yes';
		}

		$link = esc_url( $atts['link'], array( 'http', 'https' ) );
		if ( $link ) {
			$button['data-link'] = $link;
		}

		return $button;
	}

	/**
	 * Register the scripts
	 */
	public function register_scripts() {
		$url = plugins_url( 'Pro/assets/', COPYTOCLIPBOARD_PRO_FILE );

		wp_register_script( 'copy-to-clipboard-pro-frontend', $url . 'frontend.js', array( 'copy-to-clipboard-frontend' ), COPYTOCLIPBOARD_PRO_VER, true );

		// The fields must be there before the block or the Builder renders.
		wp_register_script( 'copy-to-clipboard-pro-editor', $url . 'editor.js', array( 'wp-components', 'wp-element', 'wp-hooks', 'wp-i18n' ), COPYTOCLIPBOARD_PRO_VER, true );
		wp_scripts()->registered['copy-to-clipboard-block']->deps[] = 'copy-to-clipboard-pro-editor';
		add_action(
			'admin_enqueue_scripts',
			function () {
				if ( wp_script_is( 'copy-to-clipboard-builder' ) ) {
					wp_scripts()->registered['copy-to-clipboard-builder']->deps[] = 'copy-to-clipboard-pro-editor';
				}
			},
			110
		);
	}

	/**
	 * Only on pages with a copy button
	 */
	public function enqueue_script() {
		if ( wp_script_is( 'copy-to-clipboard-frontend' ) ) {
			wp_enqueue_script( 'copy-to-clipboard-pro-frontend' );
		}
	}
}

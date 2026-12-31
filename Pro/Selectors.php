<?php
namespace COPYTOCLIPBOARD\Pro;

use COPYTOCLIPBOARD\Inc\Classes\Settings;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Automatic copy buttons by CSS selector and post type
 *
 * Pixar Labs <hello@pixarlabs.com>
 */
class Selectors {

	const OPTION = 'copy_to_clipboard_pro_settings';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_filter( 'copy_to_clipboard_selectors', array( $this, 'selectors' ) );
		// After the free plugin added the section.
		add_action( 'admin_init', array( $this, 'register' ), 20 );
	}

	/**
	 * Add the custom selectors, or none at all on other post types
	 *
	 * @param string[] $selectors .
	 *
	 * @return string[]
	 */
	public function selectors( $selectors ) {
		$post_types = copy_to_clipboard_option( self::OPTION, 'post_types', array() );

		if ( $post_types && ! is_singular( $post_types ) ) {
			return array();
		}

		return array_merge( $selectors, copy_to_clipboard_option( self::OPTION, 'selectors', array() ) );
	}

	/**
	 * Add the fields to the settings page of the free plugin
	 */
	public function register() {
		register_setting( Settings::PAGE, self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );

		add_settings_field( 'copy_to_clipboard_selectors', esc_html__( 'Other elements', 'copy-to-clipboard' ), array( $this, 'selectors_field' ), Settings::PAGE, Settings::PAGE, array( 'label_for' => 'copy_to_clipboard_selectors' ) );
		add_settings_field( 'copy_to_clipboard_post_types', esc_html__( 'Show only on', 'copy-to-clipboard' ), array( $this, 'post_types_field' ), Settings::PAGE, Settings::PAGE );
	}

	/**
	 * One selector per line
	 */
	public function selectors_field() {
		printf(
			'<textarea id="copy_to_clipboard_selectors" name="%1$s[selectors]" rows="5" class="large-text code" placeholder=".coupon-code">%2$s</textarea><p class="description">%3$s</p>',
			esc_attr( self::OPTION ),
			esc_textarea( implode( "\n", copy_to_clipboard_option( self::OPTION, 'selectors', array() ) ) ),
			esc_html__( 'CSS selectors of elements that contain text, one per line.', 'copy-to-clipboard' )
		);
	}

	/**
	 * Post type checkboxes
	 */
	public function post_types_field() {
		$selected = copy_to_clipboard_option( self::OPTION, 'post_types', array() );

		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Show only on', 'copy-to-clipboard' ) . '</legend>';
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
			printf(
				'<label><input type="checkbox" name="%1$s[post_types][]" value="%2$s" %3$s> %4$s</label><br>',
				esc_attr( self::OPTION ),
				esc_attr( $post_type->name ),
				checked( in_array( $post_type->name, $selected, true ), true, false ),
				esc_html( $post_type->label )
			);
		}
		echo '<p class="description">' . esc_html__( 'Applies to all automatic buttons. Select none to show them everywhere.', 'copy-to-clipboard' ) . '</p></fieldset>';
	}

	/**
	 * Sanitize the option, also when WordPress passes an already clean one
	 *
	 * @param mixed $value .
	 *
	 * @return array
	 */
	public static function sanitize( $value ) {
		$selectors = isset( $value['selectors'] ) ? $value['selectors'] : array();
		$selectors = is_array( $selectors ) ? $selectors : explode( "\n", $selectors );

		return array(
			'selectors'  => array_values( array_filter( array_map( 'sanitize_text_field', $selectors ) ) ),
			'post_types' => array_values( array_intersect( isset( $value['post_types'] ) ? (array) $value['post_types'] : array(), get_post_types( array( 'public' => true ) ) ) ),
		);
	}
}

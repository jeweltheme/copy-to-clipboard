<?php
namespace COPYTOCLIPBOARD\Inc\Classes;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [copy2clip] shortcode, also used to render the block
 *
 * Jewel Theme <support@jeweltheme.com>
 */
class Shortcode {

	/**
	 * Construct method
	 */
	public function __construct() {
		add_shortcode( 'copy2clip', array( __CLASS__, 'render' ) );
	}

	/**
	 * Render the text field and copy button
	 *
	 * @param array|string $atts Shortcode or block attributes.
	 *
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'text_to_copied' => __( 'Hello, this content will be copied', 'copy-to-clipboard' ),
				'btn_copy_text'  => __( 'Copy', 'copy-to-clipboard' ),
				'btn_clip_text'  => 'copy',
				'copied_text'    => __( 'Copied', 'copy-to-clipboard' ),
				'btn_position'   => '',
				'btn_bg_color'   => '',
				'btn_text_color' => '',
				'tooltip'        => '',
			),
			$atts,
			'copy2clip'
		);

		// clipboard.js throws on any other action.
		$action = 'cut' === $atts['btn_clip_text'] ? 'cut' : 'copy';

		$class = 'copy-to-clipboard';
		if ( in_array( $atts['btn_position'], array( 'left', 'below' ), true ) ) {
			$class .= ' copy2clip-' . $atts['btn_position'];
		}

		$style = '';
		foreach ( array( '--copy2clip-bg' => 'btn_bg_color', '--copy2clip-color' => 'btn_text_color' ) as $property => $name ) {
			$color = sanitize_hex_color( $atts[ $name ] );
			if ( $color ) {
				$style .= $property . ':' . $color . ';';
			}
		}

		return '<div class="' . esc_attr( $class ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>
				<input class="copy2clip-btn-wrap" type="text" aria-label="' . esc_attr__( 'Text to copy', 'copy-to-clipboard' ) . '" value="' . esc_attr( $atts['text_to_copied'] ) . '" />
				<button type="button" class="copy2clip-btn" data-clipboard-action="' . esc_attr( $action ) . '" data-copied-text="' . esc_attr( $atts['copied_text'] ) . '"' . ( 'yes' === $atts['tooltip'] ? ' data-tooltip="yes"' : '' ) . '>' . esc_html( $atts['btn_copy_text'] ) . '</button>
			</div>';
	}

	/**
	 * Render the block
	 *
	 * @param array $attributes Block attributes, an empty one means default.
	 *
	 * @return string
	 */
	public static function render_block( $attributes ) {
		// Block values are raw text while shortcode values are HTML encoded, and
		// esc_attr() keeps existing entities: without this "&lt;" would copy as "<".
		$atts = array();
		foreach ( $attributes as $name => $value ) {
			if ( is_string( $value ) && '' !== $value ) {
				$atts[ $name ] = str_replace( '&', '&amp;', $value );
			}
		}

		return '<div ' . get_block_wrapper_attributes() . '>' . self::render( $atts ) . '</div>';
	}
}

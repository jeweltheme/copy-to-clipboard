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
		wp_enqueue_style( 'copy-to-clipboard-frontend' );
		wp_enqueue_script( 'copy-to-clipboard-frontend' );

		// A button saved in the Builder, attributes given in the shortcode win.
		$atts = (array) $atts;
		if ( ! empty( $atts['id'] ) ) {
			$saved = Buttons::get( (int) $atts['id'] );
			if ( null === $saved ) {
				return '';
			}
			$atts = array_merge( self::encode( $saved ), $atts );
		}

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
				'layout'         => '',
				'display_text'   => '',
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

		$button = array(
			'data-clipboard-action' => $action,
			'data-copied-text'      => $atts['copied_text'],
		);
		if ( 'yes' === $atts['tooltip'] ) {
			$button['data-tooltip'] = 'yes';
		}

		// Without a field holding the exact text, the button carries it.
		$layout = in_array( $atts['layout'], array( 'inline', 'button' ), true ) ? $atts['layout'] : '';
		if ( $layout || '' !== $atts['display_text'] ) {
			$button['data-clipboard-text'] = $atts['text_to_copied'];
		}

		/**
		 * Filter the attributes of the copy button. Values are HTML encoded like shortcode attributes.
		 *
		 * @param array $button Attribute name => value.
		 * @param array $atts   Shortcode attributes.
		 */
		$button = apply_filters( 'copy_to_clipboard_button_attributes', $button, $atts );

		$button_html = '<button type="button" class="copy2clip-btn"';
		foreach ( $button as $name => $value ) {
			$button_html .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}
		$button_html .= '>' . esc_html( $atts['btn_copy_text'] ) . '</button>';

		$shown = '' !== $atts['display_text'] ? $atts['display_text'] : $atts['text_to_copied'];
		$style = $style ? ' style="' . esc_attr( $style ) . '"' : '';

		// Spans, so that these two can be used inside a sentence.
		if ( $layout ) {
			return '<span class="' . esc_attr( $class . ' copy2clip-layout-' . $layout ) . '"' . $style . '>' .
				( 'inline' === $layout ? '<span class="copy2clip-text">' . esc_html( $shown ) . '</span>' : '' ) .
				$button_html . '</span>';
		}

		return '<div class="' . esc_attr( $class ) . '"' . $style . '>
				<input class="copy2clip-btn-wrap" type="text" aria-label="' . esc_attr__( 'Text to copy', 'copy-to-clipboard' ) . '" value="' . esc_attr( $shown ) . '"' . ( '' !== $atts['display_text'] ? ' readonly' : '' ) . ' />
				' . $button_html . '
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
		return '<div ' . get_block_wrapper_attributes() . '>' . self::render( self::encode( $attributes ) ) . '</div>';
	}

	/**
	 * Block and saved values are raw text while shortcode values are HTML encoded, and
	 * esc_attr() keeps existing entities: without this "&lt;" would copy as "<".
	 *
	 * @param array $attributes Raw values.
	 *
	 * @return array
	 */
	private static function encode( $attributes ) {
		$atts = array();
		foreach ( $attributes as $name => $value ) {
			if ( is_string( $value ) && '' !== $value ) {
				$atts[ $name ] = str_replace( '&', '&amp;', $value );
			}
		}

		return $atts;
	}
}

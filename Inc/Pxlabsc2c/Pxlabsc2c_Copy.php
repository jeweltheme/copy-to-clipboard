<?php
namespace Pxlabsc2c;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints a copy button in one of four looks. Shortcodes, blocks and widgets all use it.
 */
class Pxlabsc2c_Copy {

	const HANDLE  = 'pxlabsc2c_copy';
	const PRESETS = array( 'inline', 'button', 'icon', 'cover' );
	const COPY_AS = array( 'text', 'html', 'text_and_html', 'image', 'json', 'svg' );

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_assets' ), 5 );
		add_filter( 'copy_to_clipboard_selectors', array( $this, 'skip_widgets' ), 20 );
	}

	/**
	 * Register the script and style
	 */
	public function register_assets() {
		wp_register_style( self::HANDLE, COPYTOCLIPBOARD_ASSETS . 'css/pxlabsc2c-copy.css', array(), COPYTOCLIPBOARD_VER );
		wp_register_script( self::HANDLE, COPYTOCLIPBOARD_ASSETS . 'js/pxlabsc2c-copy.js', array(), COPYTOCLIPBOARD_VER, true );
		wp_add_inline_script(
			self::HANDLE,
			'window.pxlabsc2c_copy_i18n=' . wp_json_encode(
				array(
					'copied'     => __( 'Copied!', 'copy-to-clipboard' ),
					'error'      => __( 'Copy failed', 'copy-to-clipboard' ),
					'asText'     => __( 'Copied as text', 'copy-to-clipboard' ),
					'needsHttps' => __( 'Copied as text (images need HTTPS)', 'copy-to-clipboard' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}

	/**
	 * Load the script and style. After wp_head they are printed in the footer.
	 */
	public static function enqueue() {
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		/**
		 * Fires when the page has, or can get, a copy button from a shortcode, block or widget.
		 */
		do_action( 'pxlabsc2c_copy_enqueued' );
	}

	/**
	 * Our widgets have a button already, so the automatic buttons leave them alone.
	 *
	 * @param string[] $selectors CSS selectors.
	 *
	 * @return string[]
	 */
	public function skip_widgets( $selectors ) {
		foreach ( $selectors as $i => $selector ) {
			if ( 'pre' === $selector || 'blockquote' === $selector ) {
				$selectors[ $i ] = $selector . ':not(.pxlabsc2c_own)';
			}
		}
		return $selectors;
	}

	/**
	 * Every option with its default.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'source'        => 'shortcode',
			// What is copied: this text, or the element that "target" (CSS selector) finds.
			'text'          => '',
			'target'        => '',
			// CSS selector, looked up inside the widget that holds the button.
			'from'          => '',
			'copy_as'       => 'text',
			// What is shown, as HTML. For the inline and cover looks.
			'display'       => '',
			'hidden'        => false,
			'preset'        => 'inline',
			'button_text'   => __( 'Copy', 'copy-to-clipboard' ),
			'success_text'  => __( 'Copied!', 'copy-to-clipboard' ),
			'tooltip'       => __( 'Copy to clipboard', 'copy-to-clipboard' ),
			'show_icon'     => true,
			'icon'          => 'clipboard',
			'icon_position' => 'left',
			'color'         => '',
			'bg'            => '',
			'hover_bg'      => '',
			'icon_color'    => '',
			'class'         => '',
			'id'            => '',
			'tag'           => '',
			'analytics'     => true,
			'redirect'      => '',
		);
	}

	/**
	 * A CSS colour, or an empty string. It ends up in a custom property.
	 *
	 * @param string $color Colour: hex, name, rgb(), hsl() or var().
	 *
	 * @return string
	 */
	private static function color( $color ) {
		$color = trim( (string) $color );
		return preg_match( '/^(#[0-9a-f]{3,8}|[a-z]+|(rgb|rgba|hsl|hsla|var)\([a-z0-9\s,.%\/#_-]+\))$/i', $color ) ? $color : '';
	}

	/**
	 * Icon that turns into a check mark after copying.
	 *
	 * @param string $key Icon key.
	 *
	 * @return string
	 */
	private static function icon( $key ) {
		return '<span class="pxlabsc2c_icons" aria-hidden="true">' . Pxlabsc2c_Icons::svg( $key ) . Pxlabsc2c_Icons::svg( 'check' ) . '</span>';
	}

	/**
	 * HTML attributes as a string
	 *
	 * @param array $attributes Name => raw value.
	 *
	 * @return string
	 */
	private static function attributes( $attributes ) {
		$html = '';
		foreach ( $attributes as $name => $value ) {
			// Not esc_attr(): it keeps "&lt;" as it is, which would then be copied as "<".
			$html .= ' ' . $name . '="' . htmlspecialchars( wp_check_invalid_utf8( (string) $value ), ENT_QUOTES, 'UTF-8', true ) . '"';
		}
		return $html;
	}

	/**
	 * The copy button. Loads what it needs.
	 *
	 * @param array $args See defaults(). Texts are raw, not HTML encoded, except "display".
	 *
	 * @return string
	 */
	public static function render( $args ) {
		self::enqueue();
		$args   = wp_parse_args( $args, self::defaults() );
		$preset = in_array( $args['preset'], self::PRESETS, true ) ? $args['preset'] : 'inline';

		$data = array(
			'data-pxlabsc2c-source' => $args['source'],
			'data-pxlabsc2c-done'   => $args['success_text'],
		);
		if ( '' !== $args['target'] ) {
			$data['data-pxlabsc2c-target'] = $args['target'];
		} elseif ( '' !== $args['from'] ) {
			$data['data-pxlabsc2c-from'] = $args['from'];
		} else {
			$data['data-pxlabsc2c-text'] = $args['text'];
		}
		if ( 'text' !== $args['copy_as'] && in_array( $args['copy_as'], self::COPY_AS, true ) ) {
			$data['data-pxlabsc2c-as'] = $args['copy_as'];
		}
		if ( ! $args['analytics'] ) {
			$data['data-pxlabsc2c-analytics'] = '0';
		}

		/**
		 * Filter the HTML attributes of a copy button.
		 *
		 * @param array $data Name => raw value.
		 * @param array $args Options of the button, see Pxlabsc2c_Copy::defaults().
		 */
		$data = apply_filters( 'pxlabsc2c_copy_attributes', $data, $args );

		$box = array( 'class' => 'pxlabsc2c_copy pxlabsc2c_copy--' . $preset );
		foreach ( preg_split( '/\s+/', (string) $args['class'], -1, PREG_SPLIT_NO_EMPTY ) as $class ) {
			$box['class'] .= ' ' . sanitize_html_class( $class );
		}
		if ( '' !== $args['id'] ) {
			$box['id'] = sanitize_html_class( $args['id'] );
		}
		$style = '';
		foreach ( array( 'color', 'bg', 'hover_bg', 'icon_color' ) as $name ) {
			$color = self::color( $args[ $name ] );
			if ( '' !== $color ) {
				$style .= '--pxlabsc2c-copy-' . str_replace( '_', '-', $name ) . ':' . $color . ';';
			}
		}
		if ( $style ) {
			$box['style'] = $style;
		}

		$icon    = $args['show_icon'] ? self::icon( $args['icon'] ) : '';
		$label   = '<span class="pxlabsc2c_copy_label">' . esc_html( $args['button_text'] ) . '</span>';
		$content = 'right' === $args['icon_position'] ? $label . $icon : $icon . $label;
		$display = wp_kses_post( $args['display'] );

		switch ( $preset ) {
			case 'button':
				return '<button type="button"' . self::attributes( $box + $data ) . '>' . $content . '</button>';

			case 'icon':
				$box['aria-label']             = $args['tooltip'];
				$box['data-pxlabsc2c-tooltip'] = $args['tooltip'];
				return '<button type="button"' . self::attributes( $box + $data ) . '>' . self::icon( $args['icon'] ) . '</button>';

			case 'cover':
				return '<span' . self::attributes( $box ) . '><span class="pxlabsc2c_copy_content">' . $display . '</span>' .
					'<button type="button" class="pxlabsc2c_copy_overlay"' . self::attributes( $data ) . '><span class="pxlabsc2c_copy_pill">' . $content . '</span></button></span>';
		}

		// Inline: the text itself is the button. A span, since a text can hold other markup.
		$name = trim( wp_strip_all_tags( $display ) );
		$box += array(
			'role'       => 'button',
			'tabindex'   => '0',
			'aria-label' => '' !== $name && ! $args['hidden'] ? $args['tooltip'] . ': ' . html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) : $args['tooltip'],
		);
		$tag  = 'span';
		if ( 'a' === $args['tag'] ) {
			// Looks like the links of the theme.
			$tag          = 'a';
			$box['href']  = '#';
			$box['class'] = str_replace( 'pxlabsc2c_copy--inline', 'pxlabsc2c_copy--inline pxlabsc2c_copy--link', $box['class'] );
		}
		if ( $args['hidden'] && ! $icon ) {
			$icon = self::icon( $args['icon'] );
		}

		return '<' . $tag . self::attributes( $box + $data ) . '>' . ( $args['hidden'] ? '' : '<span class="pxlabsc2c_copy_text">' . $display . '</span>' ) . $icon . '</' . $tag . '>';
	}

	/**
	 * HTML as the text a person would copy: line breaks kept, tags gone.
	 *
	 * @param string $html HTML.
	 *
	 * @return string
	 */
	public static function to_text( $html ) {
		$html = preg_replace( '/\s*<br\s*\/?>[ \t]*\n?/i', "\n", (string) $html );
		$html = preg_replace( '/<\/(p|div|h[1-6]|blockquote|pre|ul|ol)>\s*/i', "\n\n", $html );
		$html = preg_replace( '/<\/(li|tr)>\s*/i', "\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( "/\n{3,}/", "\n\n", $text ) );
	}
}

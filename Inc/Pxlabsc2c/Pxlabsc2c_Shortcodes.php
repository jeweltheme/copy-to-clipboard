<?php
namespace Pxlabsc2c;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [pxlabsc2c_copy], and [copy], [ctc] and [copy_inline] where no other plugin has them.
 */
class Pxlabsc2c_Shortcodes {

	/**
	 * Tags that are ours on this site.
	 *
	 * @var string[]
	 */
	private $tags = array( 'pxlabsc2c_copy' );

	/**
	 * Construct method
	 */
	public function __construct() {
		// Late: the short names stay with a plugin that uses them.
		add_action( 'init', array( $this, 'register' ), 99 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_early' ), 20 );
		add_filter( 'no_texturize_shortcodes', array( $this, 'no_texturize' ) );
	}

	/**
	 * Register the shortcodes
	 */
	public function register() {
		add_shortcode( 'pxlabsc2c_copy', array( $this, 'copy' ) );
		foreach ( array( 'copy', 'ctc', 'copy_inline' ) as $tag ) {
			if ( ! shortcode_exists( $tag ) ) {
				$this->tags[] = $tag;
				add_shortcode( $tag, array( $this, 'copy_inline' === $tag ? 'copy_inline' : 'copy' ) );
			}
		}
	}

	/**
	 * Text to copy keeps its straight quotes and dashes: curly ones break code.
	 *
	 * @param string[] $tags Shortcodes left alone by wptexturize().
	 *
	 * @return string[]
	 */
	public function no_texturize( $tags ) {
		return array_merge( $tags, $this->tags );
	}

	/**
	 * Load the files in the head where a shortcode is expected. Elsewhere rendering one loads them.
	 */
	public function enqueue_early() {
		if ( ! is_singular() ) {
			return;
		}

		/**
		 * Filter the shortcodes of other plugins that can hold ours, also in content they load later.
		 *
		 * @param string[] $tags Shortcode tags.
		 */
		$containers = apply_filters( 'pxlabsc2c_container_shortcodes', array( 'wpdatatable', 'supsystic-tables' ) );
		foreach ( array_merge( $this->tags, $containers ) as $tag ) {
			if ( has_shortcode( get_post()->post_content, $tag ) ) {
				Pxlabsc2c_Copy::enqueue();
				return;
			}
		}
	}

	/**
	 * [copy text="…"], or [copy]…[/copy]
	 *
	 * @param array|string $atts    Attributes.
	 * @param string|null  $content Enclosed content.
	 *
	 * @return string
	 */
	public function copy( $atts, $content = null ) {
		$given = array();
		foreach ( (array) $atts as $name => $value ) {
			// "button-text" and "button_text" are the same.
			$given[ str_replace( '-', '_', $name ) ] = $value;
		}
		$atts = shortcode_atts(
			array(
				'text'          => '',
				'display'       => '',
				'target'        => '',
				'copy_as'       => 'text',
				'preset'        => '',
				'button_text'   => '',
				'success_text'  => '',
				'tooltip'       => '',
				'icon'          => 'clipboard',
				'icon_position' => 'left',
				'show_icon'     => 'yes',
				'color'         => '',
				'bg'            => '',
				'hover_bg'      => '',
				'icon_color'    => '',
				'class'         => '',
				'id'            => '',
				'analytics'     => 'yes',
				'redirect'      => '',
				// Other names for the same, used by older content.
				'link'          => '',
				'copied_text'   => '',
				'style'         => '',
				'tag'           => '',
				'title'         => '',
				'content'       => '',
				'hidden'        => '',
			),
			$given,
			'pxlabsc2c_copy'
		);

		$content = trim( (string) $content );
		$as_html = in_array( $atts['copy_as'], array( 'html', 'text_and_html', 'image', 'svg' ), true );
		$inner   = $as_html ? $content : Pxlabsc2c_Copy::to_text( $content );

		// "content" is copied and "text" shown; without it, "text" is both.
		$text = '' !== $atts['content'] ? $atts['content'] : $atts['text'];
		$text = '' !== $text ? $this->decode( $text ) : $inner;
		if ( '' !== $content ) {
			$shown = do_shortcode( $content );
		} elseif ( '' !== $atts['display'] ) {
			$shown = $this->decode( $atts['display'] );
		} else {
			$shown = '' !== $atts['content'] && '' !== $atts['text'] ? $this->decode( $atts['text'] ) : esc_html( $text );
		}
		if ( '' === $text && '' === $atts['target'] ) {
			return '';
		}

		$args = array(
			'source'        => 'shortcode',
			'text'          => $text,
			'display'       => $shown,
			'target'        => $this->decode( $atts['target'] ),
			'copy_as'       => $atts['copy_as'],
			'preset'        => '' !== $atts['preset'] ? $atts['preset'] : $atts['style'],
			'icon'          => $atts['icon'],
			'icon_position' => $atts['icon_position'],
			'show_icon'     => $this->is_on( $atts['show_icon'] ),
			'color'         => $atts['color'],
			'bg'            => $atts['bg'],
			'hover_bg'      => $atts['hover_bg'],
			'icon_color'    => $atts['icon_color'],
			'class'         => $atts['class'],
			'id'            => $atts['id'],
			'tag'           => strtolower( $atts['tag'] ),
			'hidden'        => 'yes' === $atts['hidden'],
			'analytics'     => $this->is_on( $atts['analytics'] ),
			'redirect'      => $this->decode( '' !== $atts['redirect'] ? $atts['redirect'] : $atts['link'] ),
		);
		// Left out when empty, so the defaults apply.
		$labels = array(
			'button_text'  => $atts['button_text'],
			'success_text' => '' !== $atts['success_text'] ? $atts['success_text'] : $atts['copied_text'],
			'tooltip'      => '' !== $atts['tooltip'] ? $atts['tooltip'] : $atts['title'],
		);
		foreach ( array_filter( $labels, 'strlen' ) as $name => $label ) {
			$args[ $name ] = sanitize_text_field( $this->decode( $label ) );
		}

		return Pxlabsc2c_Copy::render( $args );
	}

	/**
	 * [copy_inline]: an older form of [copy]
	 *
	 * @param array|string $atts    Attributes.
	 * @param string|null  $content Enclosed content.
	 *
	 * @return string
	 */
	public function copy_inline( $atts, $content = null ) {
		$atts   = (array) $atts;
		$mapped = array_intersect_key( $atts, array_flip( array( 'text', 'display', 'hidden' ) ) );

		$mapped['preset'] = 'inline';
		if ( isset( $atts['tooltip'] ) ) {
			$mapped['success_text'] = $atts['tooltip'];
		}
		if ( isset( $atts['style'] ) ) {
			$mapped['class'] = 'pxlabsc2c_style_' . $atts['style'];
		}
		return $this->copy( $mapped, $content );
	}

	/**
	 * Attribute values can hold HTML entities, such as &#91; for "[".
	 *
	 * @param string $value Value.
	 *
	 * @return string
	 */
	private function decode( $value ) {
		return html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Whether a yes/no attribute is on
	 *
	 * @param string $value Value.
	 *
	 * @return bool
	 */
	private function is_on( $value ) {
		return ! in_array( strtolower( trim( $value ) ), array( '0', 'no', 'off', 'false', 'disabled' ), true );
	}
}

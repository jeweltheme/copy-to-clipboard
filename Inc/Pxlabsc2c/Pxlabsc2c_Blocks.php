<?php
namespace Pxlabsc2c;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks: Copy Button, Copy Icon, Icon, Social Share and Term Title.
 */
class Pxlabsc2c_Blocks {

	const EDITOR = 'pxlabsc2c_blocks';

	// Longer texts do not fit in the address of a share link.
	const SHARE_LENGTH = 500;

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'block_categories_all', array( $this, 'category' ) );
	}

	/**
	 * Register the blocks. Their editor side is src/blocks/pxlabsc2c/index.jsx.
	 */
	public function register() {
		// Dependencies must match GLOBALS in vite.config.mjs.
		wp_register_script( self::EDITOR, COPYTOCLIPBOARD_ASSETS . 'blocks/pxlabsc2c/index.js', array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-core-data', 'wp-data', 'wp-element', 'wp-i18n' ), COPYTOCLIPBOARD_VER, true );
		wp_add_inline_script( self::EDITOR, 'window.pxlabsc2c_block_icons=' . wp_json_encode( Pxlabsc2c_Icons::all() + self::networks(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		wp_set_script_translations( self::EDITOR, 'copy-to-clipboard', COPYTOCLIPBOARD_PATH . 'languages' );

		foreach ( array( 'copy-button', 'copy-icon', 'icon', 'social-share', 'term-title' ) as $name ) {
			register_block_type(
				COPYTOCLIPBOARD_PATH . 'assets/blocks/pxlabsc2c/' . $name,
				array( 'render_callback' => array( $this, str_replace( '-', '_', $name ) ) )
			);
		}
	}

	/**
	 * Category for the blocks
	 *
	 * @param array $categories Block categories.
	 *
	 * @return array
	 */
	public function category( $categories ) {
		$categories[] = array(
			'slug'  => 'pxlabsc2c',
			'title' => __( 'Copy to Clipboard', 'copy-to-clipboard' ),
		);
		return $categories;
	}

	/**
	 * The post a block is in, as text. In a query loop, that is each post of the loop.
	 *
	 * @param \WP_Block $block Block.
	 *
	 * @return string
	 */
	private function post_text( $block ) {
		$post = isset( $block->context['postId'] ) ? get_post( $block->context['postId'] ) : null;
		if ( ! $post || post_password_required( $post ) || ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $post->ID ) ) ) {
			return '';
		}
		return Pxlabsc2c_Copy::to_text( strip_shortcodes( $post->post_content ) );
	}

	/**
	 * What to copy: the block's own content, or else the post.
	 *
	 * @param array     $attributes Attributes.
	 * @param \WP_Block $block      Block.
	 *
	 * @return string
	 */
	private function text( $attributes, $block ) {
		return '' !== $attributes['content'] ? $attributes['content'] : $this->post_text( $block );
	}

	/**
	 * Copy Button
	 *
	 * @param array     $attributes Attributes.
	 * @param string    $content    Inner content.
	 * @param \WP_Block $block      Block.
	 *
	 * @return string
	 */
	public function copy_button( $attributes, $content, $block ) {
		$text = $this->text( $attributes, $block );
		if ( '' === $text ) {
			return '';
		}
		$args = array(
			'source' => 'block',
			'preset' => 'button',
			'text'   => $text,
		);
		if ( '' !== $attributes['buttonText'] ) {
			$args['button_text'] = $attributes['buttonText'];
		}
		if ( '' !== $attributes['buttonTextCopied'] ) {
			$args['success_text'] = $attributes['buttonTextCopied'];
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . Pxlabsc2c_Copy::render( $args ) . '</div>';
	}

	/**
	 * Copy Icon
	 *
	 * @param array     $attributes Attributes.
	 * @param string    $content    Inner content.
	 * @param \WP_Block $block      Block.
	 *
	 * @return string
	 */
	public function copy_icon( $attributes, $content, $block ) {
		$text = $this->text( $attributes, $block );
		if ( '' === $text ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . Pxlabsc2c_Copy::render(
			array(
				'source' => 'block',
				'preset' => 'icon',
				'text'   => $text,
			)
		) . '</div>';
	}

	/**
	 * Icon: with an alignment, and shortcodes in its content
	 *
	 * @param array $attributes Attributes.
	 *
	 * @return string
	 */
	public function icon( $attributes ) {
		if ( '' === $attributes['content'] ) {
			return '';
		}
		$text    = $attributes['content'];
		$changed = do_shortcode( $text );
		$align   = in_array( $attributes['alignment'], array( 'center', 'right' ), true ) ? $attributes['alignment'] : 'left';

		return '<div ' . get_block_wrapper_attributes( array( 'style' => 'text-align:' . $align ) ) . '>' . Pxlabsc2c_Copy::render(
			array(
				'source' => 'block',
				'preset' => 'icon',
				// Only what a shortcode printed is HTML; text such as "<b>" stays as typed.
				'text'   => $changed === $text ? $text : Pxlabsc2c_Copy::to_text( $changed ),
			)
		) . '</div>';
	}

	/**
	 * Brand icons (single path, 24x24)
	 *
	 * @return string[]
	 */
	public static function networks() {
		$paths = array(
			'whatsapp' => array( '#25d366', 'M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.7.3-.8.9-.9 2-.5 3 .7 1.8 2.2 3.5 4.3 4.5 1.9.8 2.5.8 3.3.7.7-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2 0-.1-.2-.2-.4-.3Z' ),
			'facebook' => array( '#1877f2', 'M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7A10 10 0 0 0 22 12Z' ),
			'twitter'  => array( 'currentColor', 'M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.4 21H2.3l7.2-8.3L2 3h6.4l4.4 5.8L17.8 3Zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5Z' ),
		);
		$icons = array();
		foreach ( $paths as $name => $icon ) {
			$icons[ $name ] = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="' . $icon[0] . '" d="' . $icon[1] . '"/></svg>';
		}
		return $icons;
	}

	/**
	 * Social Share
	 *
	 * @param array     $attributes Attributes.
	 * @param string    $content    Inner content.
	 * @param \WP_Block $block      Block.
	 *
	 * @return string
	 */
	public function social_share( $attributes, $content, $block ) {
		$post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;
		if ( ! $post_id ) {
			return '';
		}
		Pxlabsc2c_Copy::enqueue();

		// Quotes and short messages are shared whole, of an article only the title.
		$text = $this->post_text( $block );
		if ( '' === $text || mb_strlen( $text ) > self::SHARE_LENGTH ) {
			$text = html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' );
		}
		$url   = rawurlencode( (string) get_permalink( $post_id ) );
		$text  = rawurlencode( $text );
		$links = array(
			'whatsapp' => array( 'WhatsApp', 'https://api.whatsapp.com/send?text=' . $text . '%0A' . $url ),
			'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $url . '&quote=' . $text ),
			'twitter'  => array( 'X', 'https://twitter.com/intent/tweet?text=' . $text . '&url=' . $url ),
		);

		$icons = self::networks();
		$html  = $attributes['showLabel'] ? '<span class="pxlabsc2c_share_label">' . esc_html( $attributes['label'] ) . '</span>' : '';
		foreach ( $links as $name => $link ) {
			if ( $attributes[ $name ] ) {
				/* translators: %s: social network */
				$label = sprintf( __( 'Share on %s (opens in a new tab)', 'copy-to-clipboard' ), $link[0] );
				$html .= '<a href="' . esc_url( $link[1] ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $label ) . '">' . $icons[ $name ] . '</a>';
			}
		}
		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'pxlabsc2c_share' ) ) . '>' . $html . '</div>';
	}

	/**
	 * Term Title: the chosen term, or the one of the archive being viewed
	 *
	 * @param array $attributes Attributes.
	 *
	 * @return string
	 */
	public function term_title( $attributes ) {
		$term = $attributes['termId'] ? get_term( (int) $attributes['termId'], $attributes['taxonomy'] ) : get_queried_object();
		if ( ! $term instanceof \WP_Term ) {
			return '';
		}
		$title = esc_html( $term->name );
		$link  = get_term_link( $term );
		if ( $attributes['termId'] && ! is_wp_error( $link ) ) {
			$title = '<a href="' . esc_url( $link ) . '">' . $title . '</a>';
		}
		return '<h2 ' . get_block_wrapper_attributes() . '>' . $title . '</h2>';
	}
}

<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A quote with its author
 */
class Pxlabsc2c_Blockquote extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_blockquote';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Blockquote', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-blockquote';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$quote  = '"To improve is to change; to be perfect is to change often."';
		$author = '— Winston Churchill';
		$this->copy_section( $quote . "\n\n" . $author );
		$this->section(
			'blockquote_section',
			$this->get_title(),
			array(
				'blockquote' => array(
					'label'   => esc_html__( 'Quote', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXTAREA,
					'default' => $quote,
				),
				'author'     => array(
					'label'   => esc_html__( 'Author', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => $author,
				),
			)
		);
		$this->button_sections( esc_html__( 'Copy Quote', 'copy-to-clipboard' ) );
		$this->box_style_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$author   = '' !== $settings['author'] ? '<cite>' . esc_html( $settings['author'] ) . '</cite>' : '';
		$this->output( '<div class="pxlabsc2c_widget"><blockquote class="pxlabsc2c_box pxlabsc2c_own">' . wpautop( wp_kses_post( $settings['blockquote'] ) ) . $author . '</blockquote>' . $this->button( array( 'text' => $settings['copy_content'] ) ) . '</div>' );
	}
}

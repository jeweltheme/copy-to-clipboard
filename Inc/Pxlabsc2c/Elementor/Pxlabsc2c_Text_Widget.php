<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A formatted text with a copy button: Message, Wish, Shayari and SMS
 */
abstract class Pxlabsc2c_Text_Widget extends Pxlabsc2c_Widget {

	/**
	 * Text the widget starts with
	 *
	 * @return string
	 */
	abstract protected function sample();

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->copy_section( $this->sample() );
		$this->start_controls_section( 'text_section', array( 'label' => $this->get_title() ) );
		$this->add_responsive_control(
			'line_gap',
			array(
				'label'      => esc_html__( 'Space Between Paragraphs', 'copy-to-clipboard' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .pxlabsc2c_box p:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => $this->get_title(),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => wpautop( $this->sample() ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->end_controls_section();
		/* translators: %s: name of the widget, such as Message */
		$this->button_sections( sprintf( esc_html__( 'Copy %s', 'copy-to-clipboard' ), $this->get_title() ) );
		$this->box_style_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		if ( '' === trim( $settings['text'] ) ) {
			return;
		}
		// Without a text of its own to copy, what is shown is copied.
		$copy = '' !== trim( $settings['copy_content'] ) ? $settings['copy_content'] : \Pxlabsc2c\Pxlabsc2c_Copy::to_text( $settings['text'] );
		$this->output( '<div class="pxlabsc2c_widget"><div class="pxlabsc2c_box">' . wpautop( wp_kses_post( $settings['text'] ) ) . '</div>' . $this->button( array( 'text' => $copy ) ) . '</div>' );
	}
}

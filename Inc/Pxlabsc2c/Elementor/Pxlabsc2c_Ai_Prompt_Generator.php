<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fields that make up a prompt to copy
 */
class Pxlabsc2c_Ai_Prompt_Generator extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_ai_prompt_generator';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'AI Prompt Generator', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-ai';
	}

	/**
	 * Fields: ID => label and default
	 *
	 * @return array[]
	 */
	private function fields() {
		return array(
			'task'     => array( esc_html__( 'Task', 'copy-to-clipboard' ), 'Write a cold email' ),
			'topic'    => array( esc_html__( 'Topic', 'copy-to-clipboard' ), 'Job application' ),
			'style'    => array( esc_html__( 'Style', 'copy-to-clipboard' ), 'Business' ),
			'tone'     => array( esc_html__( 'Tone', 'copy-to-clipboard' ), 'Formal' ),
			'audience' => array( esc_html__( 'Audience', 'copy-to-clipboard' ), 'Hiring manager' ),
			'length'   => array( esc_html__( 'Length', 'copy-to-clipboard' ), '1 paragraph' ),
			'format'   => array( esc_html__( 'Format', 'copy-to-clipboard' ), 'Text' ),
		);
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$controls = array();
		foreach ( $this->fields() as $name => $field ) {
			$controls[ 'display_' . $name ] = array(
				/* translators: %s: name of the field, such as Topic */
				'label'     => sprintf( esc_html__( 'Show %s', 'copy-to-clipboard' ), $field[0] ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			);
			$controls[ $name ]              = array(
				'label'     => $field[0],
				'type'      => Controls_Manager::TEXT,
				'default'   => $field[1],
				'condition' => array( 'display_' . $name => 'yes' ),
			);
		}
		$this->section( 'fields_section', esc_html__( 'Prompt Fields', 'copy-to-clipboard' ), $controls );
		$this->section(
			'output_section',
			esc_html__( 'Prompt', 'copy-to-clipboard' ),
			array(
				'output_heading' => array(
					'label'   => esc_html__( 'Heading', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => esc_html__( 'Generated prompt:', 'copy-to-clipboard' ),
				),
			)
		);
		$this->button_sections( esc_html__( 'Copy Prompt', 'copy-to-clipboard' ) );
		$this->box_style_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$html     = '';
		$lines    = array();
		foreach ( $this->fields() as $name => $field ) {
			if ( 'yes' !== $settings[ 'display_' . $name ] ) {
				continue;
			}
			$id    = 'pxlabsc2c_' . $this->get_id() . '_' . $name;
			$value = trim( $settings[ $name ] );
			$html .= '<dt><label for="' . esc_attr( $id ) . '">' . $field[0] . '</label></dt><dd><input type="text" id="' . esc_attr( $id ) . '" data-pxlabsc2c-field="' . esc_attr( $field[0] ) . '" value="' . esc_attr( $value ) . '"></dd>';
			if ( '' !== $value ) {
				$lines[] = $field[0] . ': ' . $value;
			}
		}
		$heading = $settings['output_heading'];
		$this->output(
			'<div class="pxlabsc2c_widget pxlabsc2c_prompt"><div class="pxlabsc2c_box"><dl class="pxlabsc2c_fields">' . $html . '</dl><h3>' . esc_html( $heading ) . '</h3>' .
			'<textarea class="pxlabsc2c_prompt_text" rows="8" aria-label="' . esc_attr( $heading ) . '">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea></div>' .
			$this->button( array( 'from' => '.pxlabsc2c_prompt_text' ) ) . '</div>'
		);
	}
}

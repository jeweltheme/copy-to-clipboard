<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A phone number with a copy icon
 */
class Pxlabsc2c_Phone_Number extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_phone_number';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Phone Number', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-tel-field';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->section(
			'phone_number_section',
			$this->get_title(),
			array(
				'phone_number' => array(
					'label'   => esc_html__( 'Phone Number', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => '+1234567890',
				),
			)
		);
		$this->box_style_section( '.pxlabsc2c_widget > a' );
	}

	/**
	 * Output
	 */
	protected function render() {
		$value = trim( $this->get_settings_for_display( 'phone_number' ) );
		if ( '' === $value ) {
			return;
		}
		$link = 'tel:' . preg_replace( '/[^0-9+*#,;]/', '', $value );
		$this->output( '<span class="pxlabsc2c_widget pxlabsc2c_widget--inline"><a href="' . esc_url( $link ) . '">' . esc_html( $value ) . '</a>' . $this->icon( $value ) . '</span>' );
	}
}

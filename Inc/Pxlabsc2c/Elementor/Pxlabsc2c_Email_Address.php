<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An email address with a copy icon
 */
class Pxlabsc2c_Email_Address extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_email_address';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Email Address', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-email-field';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->section(
			'email_section',
			$this->get_title(),
			array(
				'email' => array(
					'label'   => esc_html__( 'Email Address', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => 'hello@example.com',
				),
			)
		);
		$this->box_style_section( '.pxlabsc2c_widget > a' );
	}

	/**
	 * Output
	 */
	protected function render() {
		$value = trim( $this->get_settings_for_display( 'email' ) );
		if ( '' === $value ) {
			return;
		}
		$link = 'mailto:' . $value;
		$this->output( '<span class="pxlabsc2c_widget pxlabsc2c_widget--inline"><a href="' . esc_url( $link ) . '">' . esc_html( $value ) . '</a>' . $this->icon( $value ) . '</span>' );
	}
}

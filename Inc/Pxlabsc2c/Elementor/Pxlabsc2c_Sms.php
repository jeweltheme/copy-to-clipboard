<?php
namespace Pxlabsc2c\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A text message to copy
 */
class Pxlabsc2c_Sms extends Pxlabsc2c_Text_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_sms';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'SMS', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-mobile';
	}

	/**
	 * Text the widget starts with
	 *
	 * @return string
	 */
	protected function sample() {
		return "On my way! I will be there in ten minutes.";
	}
}

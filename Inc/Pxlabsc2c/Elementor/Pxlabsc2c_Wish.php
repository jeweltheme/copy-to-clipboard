<?php
namespace Pxlabsc2c\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wish to copy
 */
class Pxlabsc2c_Wish extends Pxlabsc2c_Text_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_wish';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Wish', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-heart';
	}

	/**
	 * Text the widget starts with
	 *
	 * @return string
	 */
	protected function sample() {
		return "Wishing you a happy and prosperous Diwali.\n\nMay its light fill your home with joy.";
	}
}

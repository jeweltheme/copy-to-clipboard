<?php
namespace Pxlabsc2c\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A Shayari, a short poem, to copy
 */
class Pxlabsc2c_Shayari extends Pxlabsc2c_Text_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_shayari';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Shayari', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-t-letter';
	}

	/**
	 * Text the widget starts with
	 *
	 * @return string
	 */
	protected function sample() {
		return "शायरी वाली बातें";
	}
}

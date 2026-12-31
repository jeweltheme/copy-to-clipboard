<?php
namespace Pxlabsc2c\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A message to copy
 */
class Pxlabsc2c_Message extends Pxlabsc2c_Text_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_message';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Message', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-comments';
	}

	/**
	 * Text the widget starts with
	 *
	 * @return string
	 */
	protected function sample() {
		return "May your day be full of happy hours, and your life full of happy days.\n\nHappy birthday!";
	}
}

<?php
namespace Pxlabsc2c\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A button that copies a text that is not shown
 */
class Pxlabsc2c_Copy_Button extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_copy_button';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Copy Button', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-button';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->copy_section( esc_html__( 'This text is copied.', 'copy-to-clipboard' ) );
		$this->button_sections();
	}

	/**
	 * Output
	 */
	protected function render() {
		$this->output( '<div class="pxlabsc2c_widget">' . $this->button( array( 'text' => $this->get_settings_for_display( 'copy_content' ) ) ) . '</div>' );
	}
}

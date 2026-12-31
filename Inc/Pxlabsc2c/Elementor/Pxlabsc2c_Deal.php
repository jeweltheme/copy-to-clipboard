<?php
namespace Pxlabsc2c\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An offer with a link to it
 */
class Pxlabsc2c_Deal extends Pxlabsc2c_Offer_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_deal';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Deal', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-basket-solid';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->offer_sections();
		$this->section( 'link_section', esc_html__( 'Button', 'copy-to-clipboard' ), $this->link_controls( esc_html__( 'Get Deal', 'copy-to-clipboard' ) ) );
		$this->box_style_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$this->offer( 'pxlabsc2c_deal', '<a class="elementor-button"' . $this->link_attributes() . '>' . esc_html( $this->get_settings_for_display( 'link_text' ) ) . '</a>' );
	}
}

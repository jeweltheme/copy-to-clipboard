<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An offer with a coupon code, which can be hidden until it is clicked
 */
class Pxlabsc2c_Coupon extends Pxlabsc2c_Offer_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_coupon';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Coupon', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart-solid';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->offer_sections();
		$covered = array( 'display_slide_button' => 'yes' );
		$this->section(
			'coupon_section',
			esc_html__( 'Coupon Code', 'copy-to-clipboard' ),
			array(
				'coupon_code'          => array(
					'label'   => esc_html__( 'Coupon Code', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => 'SAVE50',
				),
				'display_slide_button' => array(
					'label'       => esc_html__( 'Hide the Code Until Clicked', 'copy-to-clipboard' ),
					'description' => esc_html__( 'The click shows and copies the code, and opens the link.', 'copy-to-clipboard' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => 'yes',
				),
			) + $this->link_controls( esc_html__( 'Show Coupon Code', 'copy-to-clipboard' ), $covered )
		);
		$this->button_sections( esc_html__( 'Copy Code', 'copy-to-clipboard' ) );
		$this->box_style_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$code     = trim( $settings['coupon_code'] );
		$class    = 'pxlabsc2c_coupon';
		$cta      = '<span class="pxlabsc2c_coupon_code">' . esc_html( $code ) . '</span>' . $this->button( array( 'text' => $code ) );

		if ( 'yes' === $settings['display_slide_button'] ) {
			$link = $this->link_attributes();
			$cta .= '<a class="pxlabsc2c_coupon_reveal" data-pxlabsc2c-source="elementor" data-pxlabsc2c-text="' . esc_attr( $code ) . '"' . ( $link ? $link : ' role="button" tabindex="0"' ) . '>' . esc_html( $settings['link_text'] ) . '</a>';
		} else {
			$class .= ' pxlabsc2c_coupon--open';
		}
		$this->offer( $class, '<div class="pxlabsc2c_coupon_cta">' . $cta . '</div>' );
	}
}

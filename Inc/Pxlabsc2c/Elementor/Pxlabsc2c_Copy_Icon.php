<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An icon that copies a text that is not shown
 */
class Pxlabsc2c_Copy_Icon extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_copy_icon';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Copy Icon', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-copy';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->copy_section( esc_html__( 'This text is copied.', 'copy-to-clipboard' ) );

		$icon = '{{WRAPPER}} button.pxlabsc2c_copy--icon';
		$this->start_controls_section(
			'icon_style_section',
			array(
				'label' => esc_html__( 'Icon', 'copy-to-clipboard' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Color', 'copy-to-clipboard' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $icon => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_hover_color',
			array(
				'label'     => esc_html__( 'Color on Hover', 'copy-to-clipboard' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $icon . ':hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'     => esc_html__( 'Size', 'copy-to-clipboard' ),
				'type'      => Controls_Manager::SLIDER,
				'selectors' => array( $icon => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$this->output( '<span class="pxlabsc2c_widget">' . $this->icon( $this->get_settings_for_display( 'copy_content' ) ) . '</span>' );
	}
}

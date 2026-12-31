<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;
use Pxlabsc2c\Pxlabsc2c_Copy;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What all our widgets share
 */
abstract class Pxlabsc2c_Widget extends Widget_Base {

	/**
	 * Category in the widget panel
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'pxlabsc2c' );
	}

	/**
	 * Search words
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'copy', 'clipboard', 'copy to clipboard' );
	}

	/**
	 * Styles to load where the widget is used
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( Pxlabsc2c_Copy::HANDLE );
	}

	/**
	 * Scripts to load where the widget is used
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( Pxlabsc2c_Copy::HANDLE );
	}

	/**
	 * Add a section of content controls. All can take dynamic values.
	 *
	 * @param string $id       Section ID.
	 * @param string $label    Section title.
	 * @param array  $controls Control ID => arguments.
	 */
	protected function section( $id, $label, $controls ) {
		$this->start_controls_section( $id, array( 'label' => $label ) );
		foreach ( $controls as $name => $control ) {
			if ( in_array( $control['type'], array( Controls_Manager::TEXT, Controls_Manager::TEXTAREA, Controls_Manager::WYSIWYG, Controls_Manager::URL, Controls_Manager::MEDIA ), true ) ) {
				$control += array( 'dynamic' => array( 'active' => true ) );
			}
			$this->add_control( $name, $control );
		}
		$this->end_controls_section();
	}

	/**
	 * Section with the text to copy
	 *
	 * @param string $text Default.
	 */
	protected function copy_section( $text ) {
		$this->section(
			'copy_content_section',
			esc_html__( 'Text to Copy', 'copy-to-clipboard' ),
			array(
				'copy_content' => array(
					'label'   => esc_html__( 'Text to Copy', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXTAREA,
					'default' => $text,
					'rows'    => 10,
				),
			)
		);
	}

	/**
	 * Sections for the copy button: texts, icon and style
	 *
	 * @param string $text Default text.
	 */
	protected function button_sections( $text = '' ) {
		$icon = array( 'show_icon' => 'yes' );
		$this->section(
			'copy_button_section',
			esc_html__( 'Copy Button', 'copy-to-clipboard' ),
			array(
				'copy_button_text'        => array(
					'label'   => esc_html__( 'Text', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => $text ? $text : esc_html__( 'Copy to Clipboard', 'copy-to-clipboard' ),
				),
				'copy_button_text_copied' => array(
					'label'   => esc_html__( 'Text After Copying', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => esc_html__( 'Copied!', 'copy-to-clipboard' ),
				),
				'show_icon'               => array(
					'label'   => esc_html__( 'Show Icon', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::SWITCHER,
					'default' => 'yes',
				),
				'icon_direction'          => array(
					'label'     => esc_html__( 'Icon Position', 'copy-to-clipboard' ),
					'type'      => Controls_Manager::SELECT,
					'default'   => 'left',
					'options'   => array(
						'left'  => esc_html__( 'Before Text', 'copy-to-clipboard' ),
						'right' => esc_html__( 'After Text', 'copy-to-clipboard' ),
					),
					'condition' => $icon,
				),
				'icon_gap'                => array(
					'label'     => esc_html__( 'Icon Gap', 'copy-to-clipboard' ),
					'type'      => Controls_Manager::SLIDER,
					'selectors' => array( '{{WRAPPER}} .pxlabsc2c_copy--button' => 'gap: {{SIZE}}{{UNIT}};' ),
					'condition' => $icon,
				),
			)
		);

		$button = '{{WRAPPER}} button.pxlabsc2c_copy--button';
		$this->start_controls_section(
			'copy_button_style_section',
			array(
				'label' => esc_html__( 'Copy Button', 'copy-to-clipboard' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'copy_button_typography',
				'selector' => $button,
			)
		);
		foreach ( array(
			'color'    => array( esc_html__( 'Text Color', 'copy-to-clipboard' ), '--pxlabsc2c-copy-color' ),
			'bg'       => array( esc_html__( 'Background', 'copy-to-clipboard' ), '--pxlabsc2c-copy-bg' ),
			'hover_bg' => array( esc_html__( 'Background on Hover', 'copy-to-clipboard' ), '--pxlabsc2c-copy-hover-bg' ),
		) as $name => $color ) {
			$this->add_control(
				'copy_button_' . $name,
				array(
					'label'     => $color[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $button => $color[1] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'copy_button_border',
				'selector' => $button,
			)
		);
		foreach ( array(
			'border-radius' => esc_html__( 'Border Radius', 'copy-to-clipboard' ),
			'padding'       => esc_html__( 'Padding', 'copy-to-clipboard' ),
		) as $property => $label ) {
			$this->add_responsive_control(
				'copy_button_' . str_replace( '-', '_', $property ),
				array(
					'label'      => $label,
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', 'em', '%' ),
					'selectors'  => array( $button => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Style section for the text and its box
	 *
	 * @param string $selector CSS selector inside the widget.
	 */
	protected function box_style_section( $selector = '.pxlabsc2c_box' ) {
		$box = '{{WRAPPER}} ' . $selector;
		$this->start_controls_section(
			'box_style_section',
			array(
				'label' => esc_html__( 'Content', 'copy-to-clipboard' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'box_typography',
				'selector' => $box,
			)
		);
		$this->add_control(
			'box_color',
			array(
				'label'     => esc_html__( 'Text Color', 'copy-to-clipboard' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $box => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'box_background',
			array(
				'label'     => esc_html__( 'Background', 'copy-to-clipboard' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $box => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * The copy button, as set in its sections
	 *
	 * @param array $what "text", or "from": what to copy.
	 *
	 * @return string
	 */
	protected function button( $what ) {
		$settings = $this->get_settings_for_display();
		return '<div class="pxlabsc2c_actions">' . Pxlabsc2c_Copy::render(
			$what + array(
				'source'        => 'elementor',
				'preset'        => 'button',
				'button_text'   => $settings['copy_button_text'],
				'success_text'  => $settings['copy_button_text_copied'],
				'show_icon'     => 'yes' === $settings['show_icon'],
				'icon_position' => $settings['icon_direction'],
			)
		) . '</div>';
	}

	/**
	 * A text that is its own copy button
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	protected function inline( $text ) {
		$text = trim( $text );
		return '' === $text ? '' : Pxlabsc2c_Copy::render(
			array(
				'source'  => 'elementor',
				'text'    => $text,
				'display' => esc_html( $text ),
			)
		);
	}

	/**
	 * A copy icon
	 *
	 * @param string $text Text to copy.
	 *
	 * @return string
	 */
	protected function icon( $text ) {
		return Pxlabsc2c_Copy::render(
			array(
				'source' => 'elementor',
				'preset' => 'icon',
				'text'   => $text,
			)
		);
	}

	/**
	 * Print HTML made of the escaped parts above
	 *
	 * @param string $html HTML.
	 */
	protected function output( $html ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped where it is made.
	}
}

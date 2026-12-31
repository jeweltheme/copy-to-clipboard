<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;
use Elementor\Utils;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What Deal and Coupon share: image, heading, description and details
 */
abstract class Pxlabsc2c_Offer_Widget extends Pxlabsc2c_Widget {

	/**
	 * Controls for the offer
	 */
	protected function offer_sections() {
		$this->section(
			'offer_section',
			$this->get_title(),
			array(
				'image'          => array(
					'label'   => esc_html__( 'Image', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::MEDIA,
					'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				),
				'heading'        => array(
					'label'   => esc_html__( 'Heading', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => esc_html__( 'Up to 50% off', 'copy-to-clipboard' ),
				),
				'description'    => array(
					'label'   => esc_html__( 'Short Description', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::WYSIWYG,
					'default' => esc_html__( 'Up to 50% off on all products.', 'copy-to-clipboard' ),
				),
				'details'        => array(
					'label'   => esc_html__( 'Details', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::WYSIWYG,
					'default' => '<ul><li>' . esc_html__( 'For new and existing customers.', 'copy-to-clipboard' ) . '</li></ul>',
				),
				'toggle_details' => array(
					'label'   => esc_html__( 'Show Details on Click', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::SWITCHER,
					'default' => 'yes',
				),
			)
		);
	}

	/**
	 * Controls for a link
	 *
	 * @param string $text      Default text.
	 * @param array  $condition When to show them.
	 *
	 * @return array
	 */
	protected function link_controls( $text, $condition = array() ) {
		$controls = array(
			'link_text'   => array(
				'label'   => esc_html__( 'Text', 'copy-to-clipboard' ),
				'type'    => Controls_Manager::TEXT,
				'default' => $text,
			),
			'button_link' => array(
				'label'   => esc_html__( 'Link', 'copy-to-clipboard' ),
				'type'    => Controls_Manager::URL,
				'options' => false,
				'default' => array( 'url' => '' ),
			),
			'link_target' => array(
				'label'   => esc_html__( 'Open In', 'copy-to-clipboard' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '_blank',
				'options' => array(
					'_blank' => esc_html__( 'New Tab', 'copy-to-clipboard' ),
					'_self'  => esc_html__( 'Same Tab', 'copy-to-clipboard' ),
				),
			),
		);
		foreach ( $controls as $name => $control ) {
			$controls[ $name ]['condition'] = $condition;
		}
		return $controls;
	}

	/**
	 * The offer around its button
	 *
	 * @param string $class Extra class.
	 * @param string $cta   HTML of the button.
	 */
	protected function offer( $class, $cta ) {
		$settings = $this->get_settings_for_display();
		$html     = '<div class="pxlabsc2c_widget pxlabsc2c_offer ' . esc_attr( $class ) . '"><div class="pxlabsc2c_box"><div class="pxlabsc2c_offer_head">';
		if ( ! empty( $settings['image']['url'] ) ) {
			$alt   = ! empty( $settings['image']['id'] ) ? get_post_meta( $settings['image']['id'], '_wp_attachment_image_alt', true ) : '';
			$html .= '<div class="pxlabsc2c_offer_image"><img src="' . esc_url( $settings['image']['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy"></div>';
		}
		$html .= '<div class="pxlabsc2c_offer_text"><h3>' . esc_html( $settings['heading'] ) . '</h3>' . wpautop( wp_kses_post( $settings['description'] ) ) . '</div>' . $cta . '</div>';

		$details = trim( $settings['details'] );
		if ( '' !== $details ) {
			$details = wpautop( wp_kses_post( $details ) );
			$html   .= 'yes' === $settings['toggle_details'] ? '<details><summary>' . esc_html__( 'Show Details', 'copy-to-clipboard' ) . '</summary>' . $details . '</details>' : $details;
		}
		$this->output( $html . '</div></div>' );
	}

	/**
	 * Attributes for the link set in link_controls()
	 *
	 * @return string
	 */
	protected function link_attributes() {
		$settings = $this->get_settings_for_display();
		$url      = isset( $settings['button_link']['url'] ) ? $settings['button_link']['url'] : '';
		if ( ! $url ) {
			return '';
		}
		return ' href="' . esc_url( $url ) . '"' . ( '_self' === $settings['link_target'] ? ' target="_self"' : ' target="_blank" rel="noopener"' );
	}
}

<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;
use Pxlabsc2c\Pxlabsc2c_Copy;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A sample email. Parts in [ ] are highlighted.
 */
class Pxlabsc2c_Email_Sample extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_email_sample';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Email Sample', 'copy-to-clipboard' );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-mail';
	}

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->section(
			'email_section',
			$this->get_title(),
			array(
				'sample_email' => array(
					'label'       => esc_html__( 'Email Sample', 'copy-to-clipboard' ),
					'type'        => Controls_Manager::TEXTAREA,
					'default'     => "Subject: Application for [Job Title] - [Your Name]\n\nDear [Hiring Manager's Name],\n\nI would like to apply for the [Job Title] position at [Company Name]. My background in [Relevant Skill] fits it well, and I would be glad to tell you more.\n\nKind regards,\n[Your Name]\n[Your Contact Information]",
					'rows'        => 10,
					'description' => esc_html__( 'Text in [ ] is highlighted.', 'copy-to-clipboard' ),
				),
			)
		);
		$this->button_sections( esc_html__( 'Copy Email', 'copy-to-clipboard' ) );
		$this->box_style_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$email = trim( $this->get_settings_for_display( 'sample_email' ) );
		if ( '' === $email ) {
			return;
		}
		$shown = preg_replace( '/\[[^\[\]]*\]/', '<mark>$0</mark>', wp_kses_post( $email ) );
		$this->output( '<div class="pxlabsc2c_widget"><div class="pxlabsc2c_box">' . wpautop( $shown ) . '</div>' . $this->button( array( 'text' => Pxlabsc2c_Copy::to_text( nl2br( $email ) ) ) ) . '</div>' );
	}
}

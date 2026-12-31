<?php
namespace Pxlabsc2c\Elementor;

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Contact details, each of which can be copied, and social profiles
 */
class Pxlabsc2c_Contact_Information extends Pxlabsc2c_Widget {

	/**
	 * Widget ID
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pxlabsc2c_contact_information';
	}

	/**
	 * Name in the widget panel
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Contact Information', 'copy-to-clipboard' );
	}

	/**
	 * Styles to load where the widget is used: also the icon font, for the networks
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array_merge( parent::get_style_depends(), array( 'elementor-icons-fa-brands' ) );
	}

	/**
	 * Icon in the widget panel
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-call-to-action';
	}

	// Domain => Font Awesome icon. Elementor comes with that icon set.
	const NETWORKS = array(
		'facebook.com'  => 'facebook-f',
		'twitter.com'   => 'x-twitter',
		'x.com'         => 'x-twitter',
		'linkedin.com'  => 'linkedin-in',
		'instagram.com' => 'instagram',
		'youtube.com'   => 'youtube',
		'github.com'    => 'github',
		'pinterest.com' => 'pinterest-p',
		'tiktok.com'    => 'tiktok',
		'wa.me'         => 'whatsapp',
		'whatsapp.com'  => 'whatsapp',
		't.me'          => 'telegram-plane',
	);

	/**
	 * Controls
	 */
	protected function register_controls() {
		$this->copy_section( "Name: John Doe\nEmail: hello@example.com\nPhone: +1 123 456 7890\nAddress: 123 Street, City, Country" );

		$field = new Repeater();
		$field->add_control(
			'label',
			array(
				'label' => esc_html__( 'Label', 'copy-to-clipboard' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$field->add_control(
			'value',
			array(
				'label'       => esc_html__( 'Value', 'copy-to-clipboard' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->section(
			'fields_section',
			$this->get_title(),
			array(
				'contact_heading' => array(
					'label'   => esc_html__( 'Heading', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => $this->get_title(),
				),
				'contact_fields'  => array(
					'label'       => esc_html__( 'Contact Details', 'copy-to-clipboard' ),
					'type'        => Controls_Manager::REPEATER,
					'fields'      => $field->get_controls(),
					'title_field' => '{{{ label }}} {{{ value }}}',
					'default'     => array(
						array(
							'label' => esc_html__( 'Name', 'copy-to-clipboard' ),
							'value' => 'John Doe',
						),
						array(
							'label' => esc_html__( 'Email', 'copy-to-clipboard' ),
							'value' => 'hello@example.com',
						),
						array(
							'label' => esc_html__( 'Phone', 'copy-to-clipboard' ),
							'value' => '+1 123 456 7890',
						),
						array(
							'label' => esc_html__( 'Address', 'copy-to-clipboard' ),
							'value' => '123 Street, City, Country',
						),
					),
				),
			)
		);

		$profile = new Repeater();
		$profile->add_control(
			'link',
			array(
				'label'       => esc_html__( 'Link', 'copy-to-clipboard' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$this->section(
			'social_section',
			esc_html__( 'Social Profiles', 'copy-to-clipboard' ),
			array(
				'social_heading'  => array(
					'label'   => esc_html__( 'Heading', 'copy-to-clipboard' ),
					'type'    => Controls_Manager::TEXT,
					'default' => esc_html__( 'Social Profiles', 'copy-to-clipboard' ),
				),
				'social_profiles' => array(
					'label'       => esc_html__( 'Profiles', 'copy-to-clipboard' ),
					'type'        => Controls_Manager::REPEATER,
					'fields'      => $profile->get_controls(),
					'title_field' => '{{{ link }}}',
					'default'     => array(
						array( 'link' => 'https://facebook.com' ),
						array( 'link' => 'https://x.com' ),
						array( 'link' => 'https://linkedin.com' ),
					),
				),
			)
		);
		$this->button_sections( esc_html__( 'Copy Contact Details', 'copy-to-clipboard' ) );
		$this->box_style_section();
	}

	/**
	 * Output
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$html     = '';
		if ( '' !== $settings['contact_heading'] ) {
			$html .= '<h3>' . esc_html( $settings['contact_heading'] ) . '</h3>';
		}
		if ( $settings['contact_fields'] ) {
			$html .= '<dl class="pxlabsc2c_fields">';
			foreach ( $settings['contact_fields'] as $field ) {
				$html .= '<dt>' . esc_html( $field['label'] ) . '</dt><dd>' . $this->inline( $field['value'] ) . '</dd>';
			}
			$html .= '</dl>';
		}
		if ( $settings['social_profiles'] ) {
			$html .= '' !== $settings['social_heading'] ? '<h3>' . esc_html( $settings['social_heading'] ) . '</h3>' : '';
			$html .= '<div class="pxlabsc2c_social">';
			foreach ( $settings['social_profiles'] as $profile ) {
				$html .= $this->profile( $profile['link'] );
			}
			$html .= '</div>';
		}
		$this->output( '<div class="pxlabsc2c_widget"><div class="pxlabsc2c_box">' . $html . '</div>' . $this->button( array( 'text' => $settings['copy_content'] ) ) . '</div>' );
	}

	/**
	 * Link to a profile: the icon of its network, or else its address
	 *
	 * @param string $link Address.
	 *
	 * @return string
	 */
	private function profile( $link ) {
		$host = preg_replace( '/^(www|m|web)\./', '', strtolower( (string) wp_parse_url( $link, PHP_URL_HOST ) ) );
		if ( '' === $host ) {
			return '';
		}
		$text = esc_html( $host );
		if ( isset( self::NETWORKS[ $host ] ) ) {
			$icon = Icons_Manager::try_get_icon_html(
				array(
					'value'   => 'fab fa-' . self::NETWORKS[ $host ],
					'library' => 'fa-brands',
				),
				array( 'aria-hidden' => 'true' )
			);
			$text = $icon ? $icon : $text;
		}
		return '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $host ) . '">' . $text . '</a>';
	}
}

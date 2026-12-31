<?php
namespace Pxlabsc2c\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Elementor widgets
 */
class Pxlabsc2c_Elementor {

	/**
	 * Construct method
	 */
	public function __construct() {
		// Only fired by Elementor 3.5 and newer; without Elementor nothing here runs.
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
	}

	/**
	 * Category in the widget panel
	 *
	 * @param \Elementor\Elements_Manager $manager .
	 */
	public function register_category( $manager ) {
		$manager->add_category( 'pxlabsc2c', array( 'title' => esc_html__( 'Copy to Clipboard', 'copy-to-clipboard' ) ) );
	}

	/**
	 * Register the widgets
	 *
	 * @param \Elementor\Widgets_Manager $manager .
	 */
	public function register_widgets( $manager ) {
		$manager->register( new Pxlabsc2c_Email_Sample() );
		$manager->register( new Pxlabsc2c_Email_Address() );
		$manager->register( new Pxlabsc2c_Phone_Number() );
		$manager->register( new Pxlabsc2c_Copy_Button() );
		$manager->register( new Pxlabsc2c_Copy_Icon() );
		$manager->register( new Pxlabsc2c_Blockquote() );
		$manager->register( new Pxlabsc2c_Code_Snippet() );
		$manager->register( new Pxlabsc2c_Message() );
		$manager->register( new Pxlabsc2c_Wish() );
		$manager->register( new Pxlabsc2c_Shayari() );
		$manager->register( new Pxlabsc2c_Sms() );
		$manager->register( new Pxlabsc2c_Deal() );
		$manager->register( new Pxlabsc2c_Coupon() );
		$manager->register( new Pxlabsc2c_Ai_Prompt_Generator() );
		$manager->register( new Pxlabsc2c_Table() );
		$manager->register( new Pxlabsc2c_Contact_Information() );
	}
}

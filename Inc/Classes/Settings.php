<?php
namespace COPYTOCLIPBOARD\Inc\Classes;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page for the copy buttons added automatically
 *
 * Jewel Theme <support@jeweltheme.com>
 */
class Settings {

	// Settings group, page slug and section. Pro adds its fields to the same ones.
	const PAGE = 'copy-to-clipboard-settings';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 20 );
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Settings submenu
	 */
	public function admin_menu() {
		add_submenu_page(
			'copy-to-clipboard',
			esc_html__( 'Copy to Clipboard Settings', 'copy-to-clipboard' ),
			esc_html__( 'Settings', 'copy-to-clipboard' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Register the option and its fields
	 */
	public function register() {
		register_setting( self::PAGE, 'copy_to_clipboard_settings', array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );

		add_settings_section(
			self::PAGE,
			esc_html__( 'Automatic copy buttons', 'copy-to-clipboard' ),
			function () {
				echo '<p>' . esc_html__( 'Add a copy button to existing content on the whole site, without editing any post.', 'copy-to-clipboard' ) . '</p>';
			},
			self::PAGE
		);

		$fields = array(
			'code'   => array( __( 'Code', 'copy-to-clipboard' ), __( 'Add a copy button to code blocks and preformatted text', 'copy-to-clipboard' ) ),
			'quotes' => array( __( 'Quotes', 'copy-to-clipboard' ), __( 'Add a copy button to quotes', 'copy-to-clipboard' ) ),
		);

		foreach ( $fields as $key => $field ) {
			add_settings_field(
				'copy_to_clipboard_' . $key,
				esc_html( $field[0] ),
				function () use ( $key, $field ) {
					printf(
						'<label><input type="checkbox" name="copy_to_clipboard_settings[%1$s]" value="1" %2$s> %3$s</label>',
						esc_attr( $key ),
						checked( copy_to_clipboard_option( 'copy_to_clipboard_settings', $key ), 1, false ),
						esc_html( $field[1] )
					);
				},
				self::PAGE,
				self::PAGE
			);
		}
	}

	/**
	 * Keep only the known checkboxes
	 *
	 * @param mixed $value .
	 *
	 * @return array
	 */
	public function sanitize( $value ) {
		return array(
			'code'   => empty( $value['code'] ) ? 0 : 1,
			'quotes' => empty( $value['quotes'] ) ? 0 : 1,
		);
	}

	/**
	 * Render the page
	 */
	public function render() {
		echo '<div class="wrap"><h1>' . esc_html__( 'Copy to Clipboard Settings', 'copy-to-clipboard' ) . '</h1>';
		// Only pages under "Settings" show this on their own.
		settings_errors();
		echo '<form method="post" action="options.php">';
		settings_fields( self::PAGE );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form>';

		if ( ! copy_to_clipboard_is_premium() ) {
			echo '<div class="card"><h2>' . esc_html__( 'Copy to Clipboard Pro', 'copy-to-clipboard' ) . '</h2><ul class="ul-disc">
				<li>' . esc_html__( 'Automatic buttons on any element, by CSS selector and post type', 'copy-to-clipboard' ) . '</li>
				<li>' . esc_html__( 'Coupons: hide the code until it is copied and open the shop at the same time', 'copy-to-clipboard' ) . '</li>
				<li>' . esc_html__( 'Analytics: see which texts get copied and on which page, with CSV export', 'copy-to-clipboard' ) . '</li>
				</ul><p><a class="button" href="https://pixarlabs.com/copy-to-clipboard" target="_blank" rel="noopener">' . esc_html__( 'See Pro', 'copy-to-clipboard' ) . '</a></p></div>';
		}

		echo '</div>';
	}
}

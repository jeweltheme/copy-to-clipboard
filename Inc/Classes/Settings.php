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

		if ( ! copy_to_clipboard_is_premium() ) {
			$this->register_pro_previews();
		}
	}

	/**
	 * Show what the Pro add-on would add here. These are pictures of its fields: they have no
	 * name and do nothing, because WordPress.org does not allow locked features in the code.
	 */
	private function register_pro_previews() {
		$previews = array(
			__( 'Other elements', 'copy-to-clipboard' ) => function () {
				echo '<textarea rows="3" class="large-text code" placeholder=".coupon-code" aria-label="' . esc_attr__( 'Other elements', 'copy-to-clipboard' ) . '" disabled></textarea><p class="description">' . esc_html__( 'Add buttons to any element by CSS selector.', 'copy-to-clipboard' ) . '</p>';
			},
			__( 'Show only on', 'copy-to-clipboard' )   => function () {
				echo '<label><input type="checkbox" disabled> ' . esc_html__( 'Posts', 'copy-to-clipboard' ) . '</label><br><label><input type="checkbox" disabled> ' . esc_html__( 'Pages', 'copy-to-clipboard' ) . '</label><p class="description">' . esc_html__( 'Choose the post types that get automatic buttons.', 'copy-to-clipboard' ) . '</p>';
			},
			__( 'Analytics', 'copy-to-clipboard' )      => function () {
				echo '<label><input type="checkbox" disabled> ' . esc_html__( 'Count which texts are copied and on which page, with CSV export', 'copy-to-clipboard' ) . '</label>';
			},
		);

		foreach ( $previews as $title => $callback ) {
			add_settings_field(
				'copy_to_clipboard_pro_' . md5( $title ),
				esc_html( $title ) . ' <span class="copy-to-clipboard-badge-pro">' . esc_html__( 'Pro', 'copy-to-clipboard' ) . '</span>',
				$callback,
				self::PAGE,
				self::PAGE,
				array( 'class' => 'copy-to-clipboard-pro-row' )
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
			list( $url, $label ) = copy_to_clipboard_pro_link();
			echo '<p>' . esc_html__( 'Options marked "Pro" are part of Copy to Clipboard Pro, a separate add-on. It also has coupons that stay hidden until they are copied.', 'copy-to-clipboard' ) . ' <a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
		}

		echo '</div>';
	}
}

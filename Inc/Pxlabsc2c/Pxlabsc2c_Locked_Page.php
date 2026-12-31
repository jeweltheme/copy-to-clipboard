<?php
namespace Pxlabsc2c;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what Copy Rules is while Pro is not active. Only a description: the feature itself
 * is in the Pro add-on, which puts its own page at this address.
 */
class Pxlabsc2c_Locked_Page {

	// The same as Pxlabsc2c_Admin_Page::PAGE.
	const PAGE = 'pxlabsc2c_rules';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 15 );
	}

	/**
	 * Copy Rules submenu
	 */
	public function admin_menu() {
		if ( copy_to_clipboard_is_premium() ) {
			return;
		}
		add_submenu_page(
			'copy-to-clipboard',
			esc_html__( 'Copy Rules', 'copy-to-clipboard' ),
			esc_html__( 'Copy Rules', 'copy-to-clipboard' ) . ' <span class="dashicons dashicons-lock" style="font-size:14px;line-height:20px;height:auto" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( '(Pro)', 'copy-to-clipboard' ) . '</span>',
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the page
	 */
	public function render() {
		list( $url, $label ) = copy_to_clipboard_pro_link();

		$features = array(
			__( 'Any element', 'copy-to-clipboard' )     => __( 'Add copy buttons to code, quotes, coupons or table cells by CSS selector, without editing a post.', 'copy-to-clipboard' ),
			__( 'Your look', 'copy-to-clipboard' )       => __( 'Button, icon or cover, in eight positions, with your colors and a live preview. Save looks to use them again.', 'copy-to-clipboard' ),
			__( 'Where you want', 'copy-to-clipboard' )  => __( 'Show buttons only on chosen pages, post types, addresses or devices, or to certain users.', 'copy-to-clipboard' ),
			__( 'Six formats', 'copy-to-clipboard' )     => __( 'Copy as text, formatted text, HTML, image, JSON or SVG.', 'copy-to-clipboard' ),
			__( 'Copy analytics', 'copy-to-clipboard' )  => __( 'See what is copied and on which page, with CSV export and without personal data.', 'copy-to-clipboard' ),
		);

		echo '<div class="wrap"><h1>' . esc_html__( 'Copy Rules', 'copy-to-clipboard' ) . ' <span class="copy-to-clipboard-badge-pro">' . esc_html__( 'Pro', 'copy-to-clipboard' ) . '</span></h1>';
		echo '<div class="card" style="max-width:640px;padding:8px 24px 24px"><h2>' . esc_html__( 'Copy buttons on your whole site, with one rule', 'copy-to-clipboard' ) . '</h2><ul>';
		foreach ( $features as $title => $text ) {
			echo '<li style="margin:14px 0"><strong>' . esc_html( $title ) . '</strong><br>' . esc_html( $text ) . '</li>';
		}
		echo '</ul><p><a class="button button-primary button-hero" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p></div></div>';
	}
}

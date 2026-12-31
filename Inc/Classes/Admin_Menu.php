<?php
namespace COPYTOCLIPBOARD\Inc\Classes;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Menu Class
 *
 * Pixar Labs <hello@pixarlabs.com>
 */
class Admin_Menu {

    const BUILDER = 'copy-to-clipboard-builder';

    /**
     * Construct method
     */
    public function __construct()
    {
        add_action('admin_menu', array($this, 'admin_menu'));
        // Right after "Recommended".
        add_action('admin_menu', array($this, 'builder_menu'), 71);
    }

    public function admin_menu()
    {
        $render = array( \Pxlabsc2c\Pxlabsc2c_Main_Page::class, 'render' );

        add_menu_page(
            esc_html__( 'Copy to Clipboard', 'copy-to-clipboard' ),
            esc_html__( 'Copy2Clipboard', 'copy-to-clipboard' ),
            'manage_options',
            'copy-to-clipboard',
            $render,
            'dashicons-clipboard',
            4
        );

        // Same slug as the parent, names its first submenu item.
        add_submenu_page(
            'copy-to-clipboard',
            esc_html__( 'Copy to Clipboard', 'copy-to-clipboard' ),
            esc_html__( 'Dashboard', 'copy-to-clipboard' ),
            'manage_options',
            'copy-to-clipboard',
            $render
        );
    }

    public function builder_menu()
    {
        add_submenu_page(
            'copy-to-clipboard',
            esc_html__( 'Copy to Clipboard Builder', 'copy-to-clipboard' ),
            esc_html__( 'Builder', 'copy-to-clipboard' ),
            'manage_options',
            self::BUILDER,
            array( $this, 'copy_to_clipboard_builder' )
        );
    }

    public function copy_to_clipboard_builder(){
        echo '<div class="wrap"><h1>' . esc_html__( 'Copy to Clipboard Builder', 'copy-to-clipboard' ) . '</h1><div id="copy-to-clipboard-builder"></div></div>';
    }

}

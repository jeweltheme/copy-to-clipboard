<?php
namespace COPYTOCLIPBOARD\Inc\Classes;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Menu Class
 *
 * Jewel Theme <support@jeweltheme.com>
 */
class Admin_Menu {

    /**
     * Construct method
     */
    public function __construct()
    {
        add_action('admin_menu', array($this, 'admin_menu'));
    }



    public function admin_menu()
    {
        add_menu_page(
            esc_html__( 'Copy to Clipboard Builder', 'copy-to-clipboard' ),
            esc_html__( 'Copy2Clipboard', 'copy-to-clipboard' ),
            'manage_options',
            'copy-to-clipboard',
            array( $this, 'copy_to_clipboard_builder' ),
            'dashicons-clipboard',
            4
        );

        // Same slug as the parent, names its first submenu item.
        add_submenu_page(
            'copy-to-clipboard',
            esc_html__( 'Copy to Clipboard Builder', 'copy-to-clipboard' ),
            esc_html__( 'Builder', 'copy-to-clipboard' ),
            'manage_options',
            'copy-to-clipboard',
            array( $this, 'copy_to_clipboard_builder' )
        );
    }


    public function copy_to_clipboard_builder(){
        echo '<div class="wrap"><h1>' . esc_html__( 'Copy to Clipboard Builder', 'copy-to-clipboard' ) . '</h1><div id="copy-to-clipboard-builder"></div></div>';
    }

}

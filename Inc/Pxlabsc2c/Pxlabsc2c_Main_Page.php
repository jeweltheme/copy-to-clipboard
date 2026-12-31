<?php
namespace Pxlabsc2c;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The main page of the plugin. Pro puts its app here through the action "pxlabsc2c_main_page".
 * Without it the page leads to the Builder, holds the settings and says what Pro adds. That is
 * only a description: the feature itself is in the Pro add-on.
 */
class Pxlabsc2c_Main_Page {

	const PAGE = 'copy-to-clipboard';

	// Addresses these screens had before they moved here, and the route in the Pro app.
	const MOVED = array(
		'pxlabsc2c_rules'             => '',
		'copy-to-clipboard-settings'  => 'settings',
		'copy-to-clipboard-analytics' => 'analytics',
	);

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'redirect' ), PHP_INT_MAX );
		add_action( 'load-toplevel_page_' . self::PAGE, array( $this, 'hide_notices' ) );
	}

	/**
	 * Address of the page
	 *
	 * @param string $tab "settings", or nothing for the first tab.
	 *
	 * @return string
	 */
	public static function url( $tab = '' ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE );
		if ( '' === $tab ) {
			return $url;
		}

		return has_action( 'pxlabsc2c_main_page' ) ? $url . '#/' . $tab : add_query_arg( 'tab', $tab, $url );
	}

	/**
	 * Send old addresses here, before WordPress says that the page does not exist
	 */
	public function redirect() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( isset( self::MOVED[ $page ] ) && current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( self::url( self::MOVED[ $page ] ) );
			exit;
		}
	}

	/**
	 * Keep the notices of every plugin off the page, which has its own header at the top
	 */
	public function hide_notices() {
		// The last moment before WordPress prints notices, so late ones are caught too.
		add_action(
			'in_admin_header',
			function () {
				foreach ( array( 'admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices' ) as $name ) {
					remove_all_actions( $name );
				}
			},
			PHP_INT_MAX
		);
	}

	/**
	 * Render the page
	 */
	public static function render() {
		if ( has_action( 'pxlabsc2c_main_page' ) ) {
			do_action( 'pxlabsc2c_main_page' );
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the tab.
		$settings = isset( $_GET['tab'] ) && 'settings' === $_GET['tab'];

		self::header( $settings );
		echo '<div class="wrap">';
		if ( $settings ) {
			\COPYTOCLIPBOARD\Inc\Classes\Settings::render();
		} else {
			self::dashboard();
		}
		echo '</div>';
	}

	/**
	 * Same header as the Pro app, with a way to get Pro in place of the Pro label
	 *
	 * @param bool $settings Whether the settings are open.
	 */
	private static function header( $settings ) {
		list( $url ) = copy_to_clipboard_pro_link();

		$tabs = array(
			array( self::url(), __( 'Dashboard', 'copy-to-clipboard' ), ! $settings ),
			array( self::url( 'settings' ), __( 'Settings', 'copy-to-clipboard' ), $settings ),
		);
		?>
		<header class="pxlabsc2c_main_header">
			<div class="pxlabsc2c_main_title">
				<span class="pxlabsc2c_main_logo"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg></span>
				<div>
					<h1><?php esc_html_e( 'Copy to Clipboard', 'copy-to-clipboard' ); ?></h1>
					<span class="pxlabsc2c_main_version">
						v<?php echo esc_html( COPYTOCLIPBOARD_VER ); ?>
						<a class="pxlabsc2c_main_upgrade" href="<?php echo esc_url( $url ); ?>"><svg viewBox="0 0 24 24" width="10" height="10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 3l1.9 5.1a2 2 0 0 0 1.2 1.2L19 11l-4.9 1.7a2 2 0 0 0-1.2 1.2L11 19l-1.9-5.1a2 2 0 0 0-1.2-1.2L3 11l4.9-1.7a2 2 0 0 0 1.2-1.2zM20 2v4M22 4h-4M19 18v4M21 20h-4"/></svg><?php esc_html_e( 'Upgrade', 'copy-to-clipboard' ); ?></a>
					</span>
				</div>
			</div>
			<nav class="pxlabsc2c_main_nav" aria-label="<?php esc_attr_e( 'Copy to Clipboard', 'copy-to-clipboard' ); ?>">
				<?php foreach ( $tabs as $tab ) : ?>
					<a href="<?php echo esc_url( $tab[0] ); ?>"<?php echo $tab[2] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tab[1] ); ?></a>
				<?php endforeach; ?>
			</nav>
		</header>
		<?php
	}

	/**
	 * First tab: the way to the Builder, and what Pro adds
	 */
	private static function dashboard() {
		list( $url, $label ) = copy_to_clipboard_pro_link();

		$features = array(
			__( 'Any element', 'copy-to-clipboard' )     => __( 'Add copy buttons to code, quotes, coupons or table cells by CSS selector, without editing a post.', 'copy-to-clipboard' ),
			__( 'Your look', 'copy-to-clipboard' )       => __( 'Button, icon or cover, in eight positions, with your colors and a live preview. Save looks to use them again.', 'copy-to-clipboard' ),
			__( 'Where you want', 'copy-to-clipboard' )  => __( 'Show buttons only on chosen pages, post types, addresses or devices, or to certain users.', 'copy-to-clipboard' ),
			__( 'Six formats', 'copy-to-clipboard' )     => __( 'Copy as text, formatted text, HTML, image, JSON or SVG.', 'copy-to-clipboard' ),
			__( 'Copy analytics', 'copy-to-clipboard' )  => __( 'See what is copied and on which page, with CSV export and without personal data.', 'copy-to-clipboard' ),
		);

		echo '<div class="card pxlabsc2c_main_card"><h2>' . esc_html__( 'Create a copy button', 'copy-to-clipboard' ) . '</h2><p>' . esc_html__( 'Set up a button with a live preview, then paste its shortcode into any post, page or widget.', 'copy-to-clipboard' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=' . \COPYTOCLIPBOARD\Inc\Classes\Admin_Menu::BUILDER ) ) . '">' . esc_html__( 'Open the Builder', 'copy-to-clipboard' ) . '</a></p></div>';

		echo '<div class="card pxlabsc2c_main_card"><h2>' . esc_html__( 'Copy Rules', 'copy-to-clipboard' ) . ' <span class="copy-to-clipboard-badge-pro">' . esc_html__( 'Pro', 'copy-to-clipboard' ) . '</span></h2><ul>';
		foreach ( $features as $title => $text ) {
			echo '<li><strong>' . esc_html( $title ) . '</strong><br>' . esc_html( $text ) . '</li>';
		}
		echo '</ul><p><a class="button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p></div>';
	}
}

<?php
namespace Pxlabsc2c\Pro\Rules;

use Pxlabsc2c\Pxlabsc2c_Icons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the copy script on pages that need it, with the rules that apply there.
 */
class Pxlabsc2c_Frontend {

	const HANDLE = 'pxlabsc2c_frontend';

	/**
	 * Rules that apply to this page.
	 *
	 * @var array[]
	 */
	private $rules = array();

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_rules' ) );
		add_action( 'pxlabsc2c_copy_enqueued', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'count_other_buttons' ), 6 );
		add_filter( 'pxlabsc2c_copy_attributes', array( $this, 'link' ), 10, 2 );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
	}

	/**
	 * Register the script and style; rules, shortcodes, blocks and widgets enqueue them.
	 */
	public function register_assets() {
		wp_register_style( self::HANDLE, plugins_url( 'Pro/assets/rules.css', COPYTOCLIPBOARD_PRO_FILE ), array(), COPYTOCLIPBOARD_PRO_VER );
		wp_register_script( self::HANDLE, plugins_url( 'Pro/assets/rules.js', COPYTOCLIPBOARD_PRO_FILE ), array(), COPYTOCLIPBOARD_PRO_VER, true );
	}

	/**
	 * Enqueue the script and style, and print the page's settings once.
	 */
	public static function enqueue() {
		static $printed = false;
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
		if ( $printed ) {
			return;
		}
		$printed = true;

		$config = array(
			'icons'     => Pxlabsc2c_Icons::all(),
			'eventsUrl' => apply_filters( 'pxlabsc2c_analytics_enabled', true ) ? rest_url( 'copy-to-clipboard/v1/analytics/events' ) : '',
			'token'     => Pxlabsc2c_Tracker::token(),
			'postId'    => is_singular() ? get_queried_object_id() : 0,
			'i18n'      => array(
				'copied'     => __( 'Copied!', 'copy-to-clipboard' ),
				'error'      => __( 'Copy failed', 'copy-to-clipboard' ),
				'asText'     => __( 'Copied as text', 'copy-to-clipboard' ),
				'needsHttps' => __( 'Copied as text (images need HTTPS)', 'copy-to-clipboard' ),
			),
		);
		wp_add_inline_script( self::HANDLE, 'window.pxlabsc2c_config=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * Also count copies of the [copy2clip] shortcode, its block and the automatic buttons.
	 */
	public function count_other_buttons() {
		if ( wp_script_is( 'copy-to-clipboard-frontend' ) ) {
			self::enqueue();
		}
	}

	/**
	 * The page a shortcode opens after copying: rules.js reads it.
	 *
	 * @param array $attributes HTML attributes of the button.
	 * @param array $args       Options of the button.
	 *
	 * @return array
	 */
	public function link( $attributes, $args ) {
		$link = esc_url_raw( $args['redirect'], array( 'http', 'https' ) );
		if ( $link ) {
			$attributes['data-pxlabsc2c-link'] = $link;
		}
		return $attributes;
	}

	/**
	 * Load the injector when a rule applies to this page.
	 */
	public function enqueue_rules() {
		$context = null;
		foreach ( Pxlabsc2c_Rules::all( true ) as $rule ) {
			$context = null === $context ? Pxlabsc2c_Conditions::context() : $context;
			$shown   = Pxlabsc2c_Conditions::match( $rule['display_conditions'], $context );
			if ( ! $shown ) {
				continue;
			}
			unset( $rule['display_conditions'], $rule['modified'], $rule['is_active'] );
			if ( is_array( $shown ) ) {
				$rule['devices'] = $shown;
			}
			$this->rules[] = $rule;
		}

		$this->rules = (array) apply_filters( 'pxlabsc2c_rules', $this->rules );
		if ( ! $this->rules ) {
			return;
		}

		self::enqueue();
		// Titles are for the admin bar only.
		$public = array_map(
			static function ( $rule ) {
				unset( $rule['title'] );
				return $rule;
			},
			$this->rules
		);
		wp_add_inline_script( self::HANDLE, 'window.pxlabsc2c_rules=' . wp_json_encode( array_values( $public ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * Links to edit the rules on this page, for administrators.
	 *
	 * @param \WP_Admin_Bar $bar Admin bar.
	 */
	public function admin_bar( $bar ) {
		if ( is_admin() || ! $this->rules || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$bar->add_node(
			array(
				'id'    => 'copy-to-clipboard',
				'title' => esc_html__( 'Copy to Clipboard', 'copy-to-clipboard' ),
				'href'  => Pxlabsc2c_Admin_Page::url( '/rules' ),
			)
		);
		foreach ( $this->rules as $rule ) {
			$bar->add_node(
				array(
					'parent' => 'copy-to-clipboard',
					'id'     => 'pxlabsc2c_rule_' . $rule['id'],
					/* translators: %s: rule name */
					'title'  => esc_html( sprintf( __( 'Edit: %s', 'copy-to-clipboard' ), $rule['title'] ) ),
					'href'   => Pxlabsc2c_Admin_Page::url( '/rules/' . $rule['id'] ),
				)
			);
		}
	}
}

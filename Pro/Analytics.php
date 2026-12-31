<?php
namespace COPYTOCLIPBOARD\Pro;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts what visitors copy, without storing anything about the visitor
 *
 * Jewel Theme <support@jeweltheme.com>
 */
class Analytics {

	const PAGE         = 'copy-to-clipboard-analytics';
	const LABEL_LENGTH = 100;
	const DAYS         = 30;

	// The endpoint is public, this keeps a flood of requests from filling the database.
	const MAX_ROWS_PER_DAY = 1000;

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'create_table' ) );
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
		add_filter( 'copy_to_clipboard_button_attributes', array( $this, 'button_attributes' ), 10, 2 );
		add_action( 'wp_footer', array( $this, 'script_data' ), 6 );
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 25 );
		add_action( 'admin_post_copy_to_clipboard_export', array( $this, 'export' ) );
	}

	/**
	 * Table name
	 *
	 * @return string
	 */
	private static function table() {
		global $wpdb;

		return $wpdb->prefix . 'copy_to_clipboard_stats';
	}

	/**
	 * Create the table once per site
	 */
	public function create_table() {
		if ( get_option( 'copy_to_clipboard_stats_version' ) ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(
			'CREATE TABLE ' . self::table() . ' (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			day date NOT NULL,
			post_id bigint(20) unsigned NOT NULL,
			label_hash char(32) NOT NULL,
			label varchar(' . self::LABEL_LENGTH . ') NOT NULL,
			copies int(10) unsigned NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY item (day,post_id,label_hash)
			) ' . $wpdb->get_charset_collate() . ';'
		);

		update_option( 'copy_to_clipboard_stats_version', 1 );
	}

	/**
	 * Beginning of a text on one line
	 *
	 * @param string $text .
	 *
	 * @return string
	 */
	private static function label( $text ) {
		return trim( mb_substr( trim( preg_replace( '/\s+/u', ' ', $text ) ), 0, self::LABEL_LENGTH ) );
	}

	/**
	 * Proof that a label comes from a button of this site
	 *
	 * @param string $label .
	 *
	 * @return string
	 */
	private static function sign( $label ) {
		return wp_hash( 'copy_to_clipboard|' . $label );
	}

	/**
	 * Give shortcode and block buttons a signed label
	 *
	 * @param array $button .
	 * @param array $atts .
	 *
	 * @return array
	 */
	public function button_attributes( $button, $atts ) {
		$label = self::label( html_entity_decode( $atts['text_to_copied'], ENT_QUOTES, 'UTF-8' ) );

		// Attribute values are expected to be HTML encoded.
		$button['data-label']     = htmlspecialchars( $label, ENT_QUOTES, 'UTF-8' );
		$button['data-signature'] = self::sign( $label );

		return $button;
	}

	/**
	 * Tell the script where to report, except for people who work on the site
	 */
	public function script_data() {
		if ( current_user_can( 'edit_posts' ) || ! wp_script_is( 'copy-to-clipboard-pro-frontend' ) ) {
			return;
		}

		wp_add_inline_script(
			'copy-to-clipboard-pro-frontend',
			'var copy2clipStats = ' . wp_json_encode(
				array(
					'url'  => rest_url( 'copy-to-clipboard/v1/copied' ),
					'post' => is_singular() ? get_queried_object_id() : 0,
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Register the endpoint
	 */
	public function register_route() {
		register_rest_route(
			'copy-to-clipboard/v1',
			'/copied',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'count' ),
				// Visitors are not logged in, and a nonce would expire on cached pages.
				'permission_callback' => '__return_true',
				'args'                => array(
					'post'      => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
					'label'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'signature' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Count one copy
	 *
	 * @param \WP_REST_Request $request .
	 *
	 * @return \WP_REST_Response
	 */
	public function count( $request ) {
		global $wpdb;

		$post  = $request['post'] ? get_post( $request['post'] ) : null;
		$post  = $post && 'publish' === $post->post_status ? $post : null;
		$label = self::label( $request['label'] );

		// Anybody can send anything, and an element can hold private data such as a license
		// key on an account page. So keep only texts that the site itself published.
		if ( ! hash_equals( self::sign( $label ), $request['signature'] ) && ! ( $post && self::contains( $post->post_content, $label ) ) ) {
			$label = '';
		}

		$day     = wp_date( 'Y-m-d' );
		$post_id = $post ? $post->ID : 0;
		$hash    = md5( $label );
		$table   = self::table();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$updated = $wpdb->query( $wpdb->prepare( "UPDATE $table SET copies = copies + 1 WHERE day = %s AND post_id = %d AND label_hash = %s", $day, $post_id, $hash ) );

		if ( ! $updated && $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE day = %s", $day ) ) < self::MAX_ROWS_PER_DAY ) {
			$wpdb->query( $wpdb->prepare( "INSERT INTO $table (day, post_id, label_hash, label, copies) VALUES (%s, %d, %s, %s, 1) ON DUPLICATE KEY UPDATE copies = copies + 1", $day, $post_id, $hash, $label ) );
		}
		// phpcs:enable

		return new \WP_REST_Response( null, 204 );
	}

	/**
	 * Whether a post contains a text, ignoring markup, spaces and typographic quotes
	 *
	 * @param string $content .
	 * @param string $label .
	 *
	 * @return bool
	 */
	private static function contains( $content, $label ) {
		$letters = function ( $text ) {
			return preg_replace( '/[^\p{L}\p{N}]+/u', '', $text );
		};
		$label   = $letters( $label );

		return '' !== (string) $label && false !== strpos( $letters( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' ) ), $label );
	}

	/**
	 * Analytics submenu
	 */
	public function admin_menu() {
		add_submenu_page(
			'copy-to-clipboard',
			esc_html__( 'Copy Analytics', 'copy-to-clipboard' ),
			esc_html__( 'Analytics', 'copy-to-clipboard' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Label for display
	 *
	 * @param string $label .
	 *
	 * @return string
	 */
	private static function label_text( $label ) {
		return '' === $label ? __( '(other text)', 'copy-to-clipboard' ) : $label;
	}

	/**
	 * Render the page
	 */
	public function render() {
		global $wpdb;

		$table = self::table();
		$since = wp_date( 'Y-m-d', time() - ( self::DAYS - 1 ) * DAY_IN_SECONDS );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(copies) FROM $table WHERE day >= %s", $since ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT MAX(label) AS label, post_id, SUM(copies) AS copies FROM $table WHERE day >= %s GROUP BY label_hash, post_id ORDER BY copies DESC LIMIT 50", $since ) );
		// phpcs:enable

		echo '<div class="wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Copy Analytics', 'copy-to-clipboard' ) . '</h1> ';
		echo '<a class="page-title-action" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=copy_to_clipboard_export' ), 'copy_to_clipboard_export' ) ) . '">' . esc_html__( 'Export CSV', 'copy-to-clipboard' ) . '</a><hr class="wp-header-end">';
		/* translators: 1: number of copies, 2: number of days */
		echo '<p>' . esc_html( sprintf( __( 'Copies in the last %2$s days: %1$s. Most copied texts first. Your own team is not counted.', 'copy-to-clipboard' ), number_format_i18n( $total ), number_format_i18n( self::DAYS ) ) ) . '</p>';

		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Text', 'copy-to-clipboard' ) . '</th><th scope="col">' . esc_html__( 'Page', 'copy-to-clipboard' ) . '</th><th scope="col">' . esc_html__( 'Copies', 'copy-to-clipboard' ) . '</th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="3">' . esc_html__( 'Nothing has been copied yet.', 'copy-to-clipboard' ) . '</td></tr>';
		}
		foreach ( $rows as $row ) {
			$url   = $row->post_id ? get_permalink( (int) $row->post_id ) : '';
			$title = $url ? get_the_title( (int) $row->post_id ) : '';
			echo '<tr><td>' . esc_html( self::label_text( $row->label ) ) . '</td><td>' .
				( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ? $title : $url ) . '</a>' : '&mdash;' ) .
				'</td><td>' . esc_html( number_format_i18n( $row->copies ) ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Download all counts by day
	 */
	public function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You can\'t access this page', 'copy-to-clipboard' ), 403 );
		}
		check_admin_referer( 'copy_to_clipboard_export' );

		global $wpdb;

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="copy-analytics-' . wp_date( 'Y-m-d' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array( 'day', 'text', 'page', 'copies' ), ',', '"', '\\' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $wpdb->get_results( 'SELECT day, label, post_id, copies FROM ' . self::table() . ' ORDER BY day DESC, copies DESC' ) as $row ) {
			// A spreadsheet would run a text starting with one of these as a formula.
			$label = preg_replace( '/^(?=[=+\-@])/', "'", self::label_text( $row->label ) );
			fputcsv( $output, array( $row->day, $label, $row->post_id ? get_permalink( (int) $row->post_id ) : '', $row->copies ), ',', '"', '\\' );
		}
		exit;
	}
}

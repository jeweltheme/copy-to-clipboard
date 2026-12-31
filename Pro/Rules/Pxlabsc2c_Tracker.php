<?php
namespace Pxlabsc2c\Pro\Rules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Takes copy events from visitors' browsers.
 */
class Pxlabsc2c_Tracker {

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * The public events route.
	 */
	public function register_routes() {
		register_rest_route(
			'copy-to-clipboard/v1',
			'/analytics/events',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'track' ),
				'permission_callback' => array( $this, 'can_track' ),
			)
		);
	}

	/**
	 * What our pages send to show an event is theirs. Not a nonce: those expire inside cached pages.
	 *
	 * @return string
	 */
	public static function token() {
		return substr( wp_hash( 'pxlabsc2c_track' ), 0, 20 );
	}

	/**
	 * Visitors are logged out, so the check is on the request: our token, our
	 * site as the origin, and a limit per address.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return bool|\WP_Error
	 */
	public function can_track( $request ) {
		$token  = $request->get_param( 'token' );
		$origin = $request->get_header( 'origin' );
		$valid  = is_string( $token ) && hash_equals( self::token(), $token );

		if ( ! $valid || ( $origin && wp_parse_url( $origin, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return new \WP_Error( 'forbidden', __( 'This event was not sent from this site.', 'copy-to-clipboard' ), array( 'status' => 403 ) );
		}

		// REMOTE_ADDR only: forwarded headers can be made up. Behind a proxy, use the filter.
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip    = (string) apply_filters( 'pxlabsc2c_analytics_client_ip', $ip );
		$limit = (int) apply_filters( 'pxlabsc2c_analytics_rate_limit', 60 );
		$key   = 'pxlabsc2c_rate_' . substr( wp_hash( $ip . '|' . floor( time() / MINUTE_IN_SECONDS ) ), 0, 20 );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return new \WP_Error( 'rate_limited', __( 'Too many events. Please slow down.', 'copy-to-clipboard' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $count + 1, 2 * MINUTE_IN_SECONDS );

		return true;
	}

	/**
	 * Store one event.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function track( $request ) {
		$data = wp_parse_args(
			array_filter( (array) $request->get_json_params(), 'is_scalar' ),
			array(
				'rule_id' => 0,
				'source'  => '',
				'success' => true,
				'reason'  => '',
				'post_id' => 0,
				'url'     => '',
				'device'  => '',
				'browser' => '',
			)
		);

		$rule_id = absint( $data['rule_id'] );
		if ( ! in_array( $data['source'], Pxlabsc2c_Database::SOURCES, true ) || ( 'injector' === $data['source'] && ! Pxlabsc2c_Rules::post( $rule_id, Pxlabsc2c_Rules::RULE ) ) ) {
			return new \WP_Error( 'invalid_event', __( 'Unknown event source.', 'copy-to-clipboard' ), array( 'status' => 400 ) );
		}

		$success = rest_sanitize_boolean( $data['success'] );
		$post_id = absint( $data['post_id'] );
		$path    = wp_parse_url( esc_url_raw( (string) $data['url'] ), PHP_URL_PATH );

		$stored = Pxlabsc2c_Database::insert(
			array(
				'rule_id'        => 'injector' === $data['source'] ? $rule_id : 0,
				'source'         => $data['source'],
				'success'        => $success ? 1 : 0,
				'failure_reason' => $success ? '' : substr( sanitize_key( $data['reason'] ), 0, 100 ),
				'post_id'        => $post_id,
				'post_type'      => $post_id ? (string) get_post_type( $post_id ) : '',
				// The path only: query strings can hold personal data.
				'page_url'       => mb_substr( $path ? $path : '/', 0, 500 ),
				'device'         => in_array( $data['device'], array( 'desktop', 'tablet', 'mobile' ), true ) ? $data['device'] : '',
				'browser'        => in_array( $data['browser'], array( 'chrome', 'edge', 'firefox', 'opera', 'safari' ), true ) ? $data['browser'] : 'other',
			)
		);

		return $stored
			? new \WP_REST_Response( array( 'success' => true ), 201 )
			: new \WP_Error( 'not_stored', __( 'The event could not be stored.', 'copy-to-clipboard' ), array( 'status' => 500 ) );
	}
}

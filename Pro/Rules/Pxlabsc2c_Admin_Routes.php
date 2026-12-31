<?php
namespace Pxlabsc2c\Pro\Rules;

use COPYTOCLIPBOARD\Inc\Classes\Settings;
use COPYTOCLIPBOARD\Pro\Selectors;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin app's routes: rules, style presets and reports.
 */
class Pxlabsc2c_Admin_Routes {

	const NAMESPACE_V1 = 'copy-to-clipboard/v1';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the routes.
	 */
	public function register_routes() {
		$id = '/(?P<id>\d+)';

		$this->route( '/rules', array( 'GET' => 'get_rules', 'POST' => 'save_rule' ) );
		$this->route( '/rules/bulk', array( 'POST' => 'bulk_rules' ) );
		$this->route( '/rules' . $id, array( 'GET' => 'get_rule', 'POST' => 'save_rule', 'DELETE' => 'delete_rule' ) );
		$this->route( '/rules' . $id . '/duplicate', array( 'POST' => 'duplicate_rule' ) );
		$this->route( '/presets', array( 'GET' => 'get_presets', 'POST' => 'save_preset' ) );
		$this->route( '/presets' . $id, array( 'POST' => 'save_preset', 'DELETE' => 'delete_preset' ) );
		$this->route( '/analytics/summary', array( 'GET' => 'get_summary' ) );
		$this->route( '/analytics/report', array( 'GET' => 'get_report' ) );
		$this->route( '/settings', array( 'GET' => 'get_settings', 'POST' => 'save_settings' ) );
	}

	/**
	 * Register one path, a callback per method, all for administrators.
	 *
	 * @param string $path    Path.
	 * @param array  $methods Method => callback name.
	 */
	private function route( $path, $methods ) {
		$endpoints = array();
		foreach ( $methods as $method => $callback ) {
			$endpoints[] = array(
				'methods'             => $method,
				'callback'            => array( $this, $callback ),
				'permission_callback' => array( $this, 'can_manage' ),
			);
		}
		register_rest_route( self::NAMESPACE_V1, $path, $endpoints );
	}

	/**
	 * Administrators only.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * The automatic copy buttons: the options of the free plugin and of Pro together.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_settings() {
		return new \WP_REST_Response( Settings::sanitize( get_option( 'copy_to_clipboard_settings' ) ) + Selectors::sanitize( get_option( Selectors::OPTION ) ) );
	}

	/**
	 * Save the automatic copy buttons.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response
	 */
	public function save_settings( $request ) {
		$data = (array) $request->get_json_params();
		update_option( 'copy_to_clipboard_settings', Settings::sanitize( $data ) );
		update_option( Selectors::OPTION, Selectors::sanitize( $data ) );

		return $this->get_settings();
	}

	/**
	 * Every rule, with its copies in the last 30 days and the change from the 30 days before.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_rules() {
		$copies = Pxlabsc2c_Database::copies_per_rule( 30 );
		$before = Pxlabsc2c_Database::copies_per_rule( 30, 30 );
		$rules  = Pxlabsc2c_Rules::all();
		foreach ( $rules as $i => $rule ) {
			$count = isset( $copies[ $rule['id'] ] ) ? $copies[ $rule['id'] ] : 0;

			$rules[ $i ]['copies_30d'] = $count;
			// Nothing to compare with when there were no copies before.
			$rules[ $i ]['change_30d'] = empty( $before[ $rule['id'] ] ) ? null : round( ( $count / $before[ $rule['id'] ] - 1 ) * 100, 1 );
		}
		return new \WP_REST_Response( $rules );
	}

	/**
	 * One rule.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_rule( $request ) {
		$rule = Pxlabsc2c_Rules::get( absint( $request['id'] ) );
		return $rule ? new \WP_REST_Response( $rule ) : $this->not_found();
	}

	/**
	 * Create a rule, or change the given fields of one.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_rule( $request ) {
		$id = $this->url_id( $request );
		if ( $id && ! Pxlabsc2c_Rules::post( $id, Pxlabsc2c_Rules::RULE ) ) {
			return $this->not_found();
		}
		return $this->saved( Pxlabsc2c_Rules::save( (array) $request->get_json_params(), $id ), $id );
	}

	/**
	 * Delete a rule.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_rule( $request ) {
		return $this->deleted( $this->url_id( $request ), Pxlabsc2c_Rules::RULE );
	}

	/**
	 * Copy a rule. The copy starts paused, so a page does not get two buttons.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function duplicate_rule( $request ) {
		$rule = Pxlabsc2c_Rules::get( $this->url_id( $request ) );
		if ( ! $rule ) {
			return $this->not_found();
		}
		/* translators: %s: the name of the rule that was copied */
		$rule['title']     = sprintf( __( '%s (Copy)', 'copy-to-clipboard' ), $rule['title'] );
		$rule['is_active'] = false;

		return $this->saved( Pxlabsc2c_Rules::save( $rule ), 0 );
	}

	/**
	 * Activate, pause or delete several rules.
	 *
	 * @param \WP_REST_Request $request Request: `action` and `ids`.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function bulk_rules( $request ) {
		$action = $request->get_param( 'action' );
		$ids    = array_filter( wp_parse_id_list( $request->get_param( 'ids' ) ) );
		if ( ! in_array( $action, array( 'activate', 'pause', 'delete' ), true ) || ! $ids ) {
			return new \WP_Error( 'invalid_bulk', __( 'Choose rules and an action.', 'copy-to-clipboard' ), array( 'status' => 400 ) );
		}

		$done = 0;
		foreach ( $ids as $id ) {
			if ( 'delete' === $action ) {
				$done += Pxlabsc2c_Rules::delete( $id, Pxlabsc2c_Rules::RULE ) ? 1 : 0;
			} elseif ( Pxlabsc2c_Rules::post( $id, Pxlabsc2c_Rules::RULE ) ) {
				$done += is_wp_error( Pxlabsc2c_Rules::save( array( 'is_active' => 'activate' === $action ), $id ) ) ? 0 : 1;
			}
		}
		return new \WP_REST_Response( array( 'done' => $done ) );
	}

	/**
	 * Every style preset.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_presets() {
		return new \WP_REST_Response( Pxlabsc2c_Rules::presets() );
	}

	/**
	 * Create or change a style preset.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_preset( $request ) {
		$id = $this->url_id( $request );
		if ( $id && ! Pxlabsc2c_Rules::post( $id, Pxlabsc2c_Rules::PRESET ) ) {
			return $this->not_found();
		}
		return $this->saved( Pxlabsc2c_Rules::save_preset( (array) $request->get_json_params(), $id ), $id );
	}

	/**
	 * Delete a style preset.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_preset( $request ) {
		return $this->deleted( $this->url_id( $request ), Pxlabsc2c_Rules::PRESET );
	}

	/**
	 * Totals for the dashboard.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_summary() {
		return new \WP_REST_Response( Pxlabsc2c_Database::summary() );
	}

	/**
	 * The report for a period: `days`, or `from` and `to` as dates in the site's time zone.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_report( $request ) {
		$args = wp_parse_args(
			array_filter( $request->get_query_params(), 'is_scalar' ),
			array(
				'days'    => 30,
				'from'    => '',
				'to'      => '',
				'rule_id' => 0,
			)
		);

		$to   = time() + 1; // The end is exclusive, and copies made right now count.
		$from = $to - max( 1, min( 395, absint( $args['days'] ) ) ) * DAY_IN_SECONDS;

		if ( $args['from'] || $args['to'] ) {
			$start = \DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $args['from'], wp_timezone() );
			$end   = \DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $args['to'], wp_timezone() );
			if ( ! $start || ! $end || $start > $end || $end->getTimestamp() - $start->getTimestamp() > 400 * DAY_IN_SECONDS ) {
				return new \WP_Error( 'invalid_range', __( 'Choose a start date before the end date, at most 400 days apart.', 'copy-to-clipboard' ), array( 'status' => 400 ) );
			}
			$from = $start->getTimestamp();
			$to   = $end->modify( '+1 day' )->getTimestamp();
		}

		return new \WP_REST_Response( Pxlabsc2c_Database::report( $from, $to, absint( $args['rule_id'] ) ) );
	}

	/**
	 * The ID in the address; one in the body is never used.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return int 0 when the address has none.
	 */
	private function url_id( $request ) {
		$params = $request->get_url_params();
		return isset( $params['id'] ) ? absint( $params['id'] ) : 0;
	}

	/**
	 * The answer to a save.
	 *
	 * @param array|\WP_Error $result What was saved.
	 * @param int             $id     0 when it was created.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function saved( $result, $id ) {
		return is_wp_error( $result ) ? $result : new \WP_REST_Response( $result, $id ? 200 : 201 );
	}

	/**
	 * Delete and answer.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type Post type.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function deleted( $id, $type ) {
		return Pxlabsc2c_Rules::delete( $id, $type ) ? new \WP_REST_Response( array( 'deleted' => true ) ) : $this->not_found();
	}

	/**
	 * 404.
	 *
	 * @return \WP_Error
	 */
	private function not_found() {
		return new \WP_Error( 'not_found', __( 'That item no longer exists.', 'copy-to-clipboard' ), array( 'status' => 404 ) );
	}
}

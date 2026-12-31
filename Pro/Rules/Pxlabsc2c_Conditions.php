<?php
namespace Pxlabsc2c\Pro\Rules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Display conditions: OR groups of AND rules, `{ id, rules: [ { param, op, value } ] }`.
 */
class Pxlabsc2c_Conditions {

	/**
	 * Operators each parameter takes.
	 */
	const PARAMS = array(
		'post_type'      => array( 'eq', 'neq' ),
		'user_logged_in' => array( 'is' ),
		'page_id'        => array( 'eq', 'neq' ),
		'post_id'        => array( 'eq', 'neq' ),
		'user_role'      => array( 'eq', 'neq' ),
		'device'         => array( 'is' ),
		'url_contains'   => array( 'contains', 'not_contains' ),
	);

	/**
	 * Clean condition groups. Incomplete rules and empty groups are dropped.
	 *
	 * @param mixed $groups Raw groups.
	 *
	 * @return array
	 */
	public static function sanitize( $groups ) {
		$clean = array();

		foreach ( is_array( $groups ) ? $groups : array() as $group ) {
			$rules = array();
			foreach ( isset( $group['rules'] ) && is_array( $group['rules'] ) ? $group['rules'] : array() as $rule ) {
				$param = isset( $rule['param'] ) && is_string( $rule['param'] ) ? $rule['param'] : '';
				$value = isset( $rule['value'] ) && is_scalar( $rule['value'] ) ? sanitize_text_field( (string) $rule['value'] ) : '';
				if ( ! isset( self::PARAMS[ $param ] ) || '' === $value ) {
					continue;
				}
				$ops     = self::PARAMS[ $param ];
				$rules[] = array(
					'param' => $param,
					'op'    => isset( $rule['op'] ) && in_array( $rule['op'], $ops, true ) ? $rule['op'] : $ops[0],
					'value' => $value,
				);
			}
			if ( $rules ) {
				$clean[] = array(
					'id'    => isset( $group['id'] ) && is_scalar( $group['id'] ) ? sanitize_key( (string) $group['id'] ) : wp_unique_id( 'group' ),
					'rules' => $rules,
				);
			}
		}

		return $clean;
	}

	/**
	 * The page being viewed.
	 *
	 * @return array
	 */
	public static function context() {
		$user = wp_get_current_user();
		$post = is_singular() ? get_queried_object() : null;

		$context = array(
			'post_type'      => $post instanceof \WP_Post ? $post->post_type : '',
			'post_id'        => $post instanceof \WP_Post ? (string) $post->ID : '',
			'page_id'        => $post instanceof \WP_Post && 'page' === $post->post_type ? (string) $post->ID : '',
			'user_logged_in' => $user->exists() ? 'yes' : 'no',
			'user_role'      => (array) $user->roles,
			'url_contains'   => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( home_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : '',
		);

		return apply_filters( 'pxlabsc2c_conditions_context', $context );
	}

	/**
	 * Match groups against the page.
	 *
	 * The visitor's device is left to the browser, so a cached page still works
	 * for everyone: when the answer depends on it, the devices that qualify come back.
	 *
	 * @param array $groups  Condition groups.
	 * @param array $context From context().
	 *
	 * @return bool|string[] True or false, or the devices the rule shows on.
	 */
	public static function match( $groups, $context ) {
		if ( ! $groups ) {
			return true;
		}

		$devices = array();
		foreach ( $groups as $group ) {
			$group_devices = array( 'desktop', 'tablet', 'mobile' );
			$needs_device  = false;

			foreach ( $group['rules'] as $rule ) {
				if ( 'device' === $rule['param'] ) {
					$needs_device  = true;
					$group_devices = array_intersect( $group_devices, array( $rule['value'] ) );
				} elseif ( ! self::rule_matches( $rule, $context ) ) {
					continue 2;
				}
			}

			if ( ! $needs_device ) {
				return true;
			}
			$devices = array_merge( $devices, $group_devices );
		}

		return $devices ? array_values( array_unique( $devices ) ) : false;
	}

	/**
	 * One rule against the page.
	 *
	 * @param array $rule    Rule.
	 * @param array $context Context.
	 *
	 * @return bool
	 */
	private static function rule_matches( $rule, $context ) {
		$actual = isset( $context[ $rule['param'] ] ) ? $context[ $rule['param'] ] : '';

		switch ( $rule['op'] ) {
			case 'neq':
				return ! in_array( $rule['value'], (array) $actual, true );
			case 'contains':
				return false !== stripos( $actual, $rule['value'] );
			case 'not_contains':
				return false === stripos( $actual, $rule['value'] );
			default:
				return in_array( $rule['value'], (array) $actual, true );
		}
	}
}

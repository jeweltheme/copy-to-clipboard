<?php
namespace COPYTOCLIPBOARD\Inc\Classes;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Buttons saved in the Builder, shown with [copy2clip id="1"]
 *
 * Jewel Theme <support@jeweltheme.com>
 */
class Buttons {

	const OPTION = 'copy_to_clipboard_buttons';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Saved buttons and the id of the next one. Ids are never used twice:
	 * a shortcode of a deleted button must not show another button.
	 *
	 * @return array
	 */
	private static function data() {
		$data = get_option( self::OPTION );

		return is_array( $data ) ? $data : array(
			'next'  => 1,
			'items' => array(),
		);
	}

	/**
	 * All saved buttons
	 *
	 * @return array[] Each with id, title and attributes.
	 */
	public static function all() {
		$data = self::data();

		return array_values( $data['items'] );
	}

	/**
	 * Attributes of one saved button
	 *
	 * @param int $id .
	 *
	 * @return array|null
	 */
	public static function get( $id ) {
		$data = self::data();

		return isset( $data['items'][ $id ] ) ? $data['items'][ $id ]['attributes'] : null;
	}

	/**
	 * Routes used by the Builder
	 */
	public function register_routes() {
		$permission = function () {
			return current_user_can( 'manage_options' );
		};

		register_rest_route(
			'copy-to-clipboard/v1',
			'/buttons',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save' ),
				'permission_callback' => $permission,
				'args'                => array(
					'id'         => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'title'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'attributes' => array(
						'type'    => 'object',
						'default' => array(),
					),
				),
			)
		);

		register_rest_route(
			'copy-to-clipboard/v1',
			'/buttons/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'delete' ),
				'permission_callback' => $permission,
			)
		);
	}

	/**
	 * Add a button, or change the one with the given id
	 *
	 * @param \WP_REST_Request $request .
	 *
	 * @return array|\WP_Error
	 */
	public function save( $request ) {
		$data = self::data();
		$id   = (int) $request['id'];

		if ( $id && ! isset( $data['items'][ $id ] ) ) {
			return new \WP_Error( 'copy_to_clipboard_not_found', __( 'This button does not exist anymore.', 'copy-to-clipboard' ), array( 'status' => 404 ) );
		}
		if ( ! $id ) {
			$id = $data['next']++;
		}

		// Kept as typed, also HTML: text to copy can be code. Shortcode::render() escapes it.
		$attributes = array();
		foreach ( (array) $request['attributes'] as $name => $value ) {
			if ( is_string( $value ) && '' !== $value ) {
				$attributes[ sanitize_key( $name ) ] = wp_check_invalid_utf8( $value );
			}
		}

		$title = sanitize_text_field( $request['title'] );

		$data['items'][ $id ] = array(
			'id'         => $id,
			/* translators: %d: number of the button */
			'title'      => '' !== $title ? $title : sprintf( __( 'Button %d', 'copy-to-clipboard' ), $id ),
			'attributes' => $attributes,
		);
		update_option( self::OPTION, $data, false );

		return $data['items'][ $id ];
	}

	/**
	 * Delete a button
	 *
	 * @param \WP_REST_Request $request .
	 *
	 * @return array
	 */
	public function delete( $request ) {
		$data = self::data();
		unset( $data['items'][ (int) $request['id'] ] );
		update_option( self::OPTION, $data, false );

		return array( 'deleted' => true );
	}
}

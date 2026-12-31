<?php
namespace Pxlabsc2c\Pro\Rules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Storage for rules and style presets: a private post type each, the values in one meta.
 */
class Pxlabsc2c_Rules {

	const RULE   = 'pxlabsc2c_rule';
	const PRESET = 'pxlabsc2c_preset';
	const META   = '_pxlabsc2c_data';

	/**
	 * Construct method
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_types' ) );
	}

	/**
	 * Private post types: only our REST routes read and write them.
	 */
	public function register_post_types() {
		foreach ( array(
			self::RULE   => __( 'Copy rules', 'copy-to-clipboard' ),
			self::PRESET => __( 'Copy style presets', 'copy-to-clipboard' ),
		) as $type => $label ) {
			register_post_type(
				$type,
				array(
					'label'        => $label,
					'public'       => false,
					'show_ui'      => false,
					'show_in_rest' => false,
					'rewrite'      => false,
					'query_var'    => false,
					'supports'     => array( 'title' ),
				)
			);
		}
	}

	/**
	 * All rules, newest first.
	 *
	 * @param bool $active_only Leave out paused rules.
	 *
	 * @return array[]
	 */
	public static function all( $active_only = false ) {
		$rules = array_map( array( __CLASS__, 'format_rule' ), self::posts( self::RULE ) );

		return $active_only ? array_values( array_filter( $rules, static function ( $rule ) {
			return $rule['is_active'];
		} ) ) : $rules;
	}

	/**
	 * One rule, or null.
	 *
	 * @param int $id Rule ID.
	 *
	 * @return array|null
	 */
	public static function get( $id ) {
		$post = self::post( $id, self::RULE );
		return $post ? self::format_rule( $post ) : null;
	}

	/**
	 * Create or update a rule.
	 *
	 * @param array $data Raw values.
	 * @param int   $id   Rule ID; 0 creates one.
	 *
	 * @return array|\WP_Error
	 */
	public static function save( $data, $id = 0 ) {
		$rule = Pxlabsc2c_Schema::sanitize_rule( $data, $id ? (array) self::get( $id ) : array() );
		if ( '' === $rule['selector'] ) {
			return new \WP_Error( 'missing_selector', __( 'Enter a CSS selector to target.', 'copy-to-clipboard' ), array( 'status' => 400 ) );
		}

		$title = '' !== $rule['title'] ? $rule['title'] : $rule['selector'];
		unset( $rule['title'] );

		$saved = self::write( self::RULE, $title, $rule, $id );
		return is_wp_error( $saved ) ? $saved : self::get( $saved );
	}

	/**
	 * All style presets.
	 *
	 * @return array[]
	 */
	public static function presets() {
		return array_map( array( __CLASS__, 'format_preset' ), self::posts( self::PRESET ) );
	}

	/**
	 * Create or update a style preset.
	 *
	 * @param array $data Raw values: name, visual_style, style.
	 * @param int   $id   Preset ID; 0 creates one.
	 *
	 * @return array|\WP_Error
	 */
	public static function save_preset( $data, $id = 0 ) {
		$post = $id ? self::post( $id, self::PRESET ) : null;
		$data = wp_parse_args(
			$data,
			$post ? self::format_preset( $post ) : array(
				'name'         => '',
				'visual_style' => 'button',
				'style'        => array(),
			)
		);

		$name = is_scalar( $data['name'] ) ? sanitize_text_field( (string) $data['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'missing_name', __( 'Give the preset a name.', 'copy-to-clipboard' ), array( 'status' => 400 ) );
		}

		$visual = in_array( $data['visual_style'], Pxlabsc2c_Schema::VISUAL_STYLES, true ) ? $data['visual_style'] : 'button';
		$saved  = self::write(
			self::PRESET,
			$name,
			array(
				'visual_style' => $visual,
				'style'        => Pxlabsc2c_Schema::sanitize_style( $data['style'], $visual ),
			),
			$id
		);

		return is_wp_error( $saved ) ? $saved : self::format_preset( get_post( $saved ) );
	}

	/**
	 * Delete a rule or a preset for good.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type Post type it has to be.
	 *
	 * @return bool
	 */
	public static function delete( $id, $type ) {
		return self::post( $id, $type ) && wp_delete_post( $id, true );
	}

	/**
	 * A post of the given type, or null.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type Post type.
	 *
	 * @return \WP_Post|null
	 */
	public static function post( $id, $type ) {
		$post = $id ? get_post( $id ) : null;
		return $post && $type === $post->post_type ? $post : null;
	}

	/**
	 * Posts of a type.
	 *
	 * @param string $type Post type.
	 *
	 * @return \WP_Post[]
	 */
	private static function posts( $type ) {
		return get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'orderby'          => 'ID',
				'order'            => 'DESC',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * Write a post and its values.
	 *
	 * @param string $type  Post type.
	 * @param string $title Title.
	 * @param array  $data  Values.
	 * @param int    $id    Post ID; 0 creates one.
	 *
	 * @return int|\WP_Error
	 */
	private static function write( $type, $title, $data, $id ) {
		$post = array(
			'post_type'   => $type,
			'post_status' => 'publish',
			'post_title'  => wp_slash( $title ),
		);
		if ( $id ) {
			$post['ID'] = $id;
		}

		$saved = wp_insert_post( $post, true );
		if ( ! is_wp_error( $saved ) ) {
			update_post_meta( $saved, self::META, wp_slash( $data ) );
		}
		return $saved;
	}

	/**
	 * A stored rule as the app and the scripts use it.
	 *
	 * @param \WP_Post $post Post.
	 *
	 * @return array
	 */
	private static function format_rule( $post ) {
		$rule          = Pxlabsc2c_Schema::sanitize_rule( get_post_meta( $post->ID, self::META, true ) );
		$rule['title'] = $post->post_title;

		return array(
			'id'       => $post->ID,
			'modified' => mysql_to_rfc3339( $post->post_modified_gmt ) . 'Z',
		) + $rule;
	}

	/**
	 * A stored preset.
	 *
	 * @param \WP_Post $post Post.
	 *
	 * @return array
	 */
	private static function format_preset( $post ) {
		$data   = (array) get_post_meta( $post->ID, self::META, true );
		$visual = isset( $data['visual_style'] ) ? $data['visual_style'] : 'button';

		return array(
			'id'           => $post->ID,
			'name'         => $post->post_title,
			'visual_style' => $visual,
			'style'        => Pxlabsc2c_Schema::sanitize_style( isset( $data['style'] ) ? $data['style'] : array(), $visual ),
		);
	}
}

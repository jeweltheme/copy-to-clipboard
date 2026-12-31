<?php
namespace Pxlabsc2c\Pro\Rules;

use Pxlabsc2c\Pxlabsc2c_Icons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a rule and a style preset hold: defaults, allowed values and cleaning.
 */
class Pxlabsc2c_Schema {

	const VISUAL_STYLES = array( 'button', 'icon', 'cover' );
	const COPY_AS       = array( 'text', 'html', 'text_and_html', 'image', 'json', 'svg' );
	const IMAGE_FORMATS = array( 'png', 'jpeg', 'webp' );
	const POSITIONS     = array(
		'inside_top_left',
		'inside_top_right',
		'inside_bottom_left',
		'inside_bottom_right',
		'outside_before_left',
		'outside_before_right',
		'outside_after_left',
		'outside_after_right',
	);

	/**
	 * Style fields per visual style: a hex colour, or array( default, min, max ).
	 * An empty colour means "worked out from the others" (hover) or none (transparent).
	 */
	const STYLE_FIELDS = array(
		'button' => array(
			'text_color'     => '#ffffff',
			'bg_color'       => '#4f46e5',
			'hover_bg_color' => '',
			'border_radius'  => array( 6, 0, 100 ),
			'font_size'      => array( 13, 8, 48 ),
			'padding_x'      => array( 16, 0, 80 ),
			'padding_y'      => array( 8, 0, 60 ),
		),
		'icon'   => array(
			'icon_color'       => '#6b7280',
			'icon_hover_color' => '#4f46e5',
			'bg_color'         => '#ffffff',
			'border_color'     => '#e5e7eb',
			'icon_size'        => array( 16, 8, 64 ),
			'padding'          => array( 8, 0, 60 ),
			'border_radius'    => array( 6, 0, 100 ),
			'border_width'     => array( 1, 0, 10 ),
		),
		'cover'  => array(
			'overlay_color'        => '#0f172a',
			'hover_overlay_color'  => '#4f46e5',
			'overlay_opacity'      => array( 20, 0, 100 ),
			'blur'                 => array( 2, 0, 20 ),
			'cover_text_color'     => '#0f172a',
			'cover_bg_color'       => '#ffffff',
			'cover_hover_bg_color' => '#f1f5f9',
			'cover_border_radius'  => array( 9999, 0, 9999 ),
			'cover_font_size'      => array( 12, 8, 48 ),
			'cover_padding_x'      => array( 14, 0, 80 ),
			'cover_padding_y'      => array( 7, 0, 60 ),
		),
	);

	/**
	 * A new rule.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'title'              => '',
			'selector'           => 'pre',
			'exclude_selector'   => '',
			'visual_style'       => 'button',
			'button_text'        => __( 'Copy', 'copy-to-clipboard' ),
			'success_text'       => __( 'Copied!', 'copy-to-clipboard' ),
			'tooltip_text'       => __( 'Copy to clipboard', 'copy-to-clipboard' ),
			'button_position'    => 'inside_top_right',
			'copy_as'            => 'text',
			'image_format'       => 'png',
			'icon_enabled'       => true,
			'icon_position'      => 'left',
			'icon_key'           => 'clipboard',
			'custom_css_class'   => '',
			'is_active'          => true,
			'analytics_enabled'  => true,
			'display_conditions' => array(),
			'style'              => self::style_defaults( 'button' ),
		);
	}

	/**
	 * Default style values for a visual style.
	 *
	 * @param string $visual_style button|icon|cover.
	 *
	 * @return array
	 */
	public static function style_defaults( $visual_style ) {
		$out = array();
		foreach ( self::STYLE_FIELDS[ $visual_style ] as $key => $field ) {
			$out[ $key ] = is_array( $field ) ? $field[0] : $field;
		}
		return $out;
	}

	/**
	 * Clean a rule. Missing keys keep the value in $base.
	 *
	 * @param array $input Raw values.
	 * @param array $base  Values to start from (the stored rule, or the defaults).
	 *
	 * @return array
	 */
	public static function sanitize_rule( $input, $base = array() ) {
		$defaults = self::defaults();
		$base     = wp_parse_args( $base, $defaults );
		$given    = is_array( $input ) ? $input : array();
		$input    = wp_parse_args( $given, $base );
		$visual   = self::one_of( $input['visual_style'], self::VISUAL_STYLES, 'button' );

		// Styles share names such as bg_color: a changed look starts from its own defaults.
		if ( ! isset( $given['style'] ) && $visual !== $base['visual_style'] ) {
			$input['style'] = array();
		}

		$rule = array( 'visual_style' => $visual );
		foreach ( array( 'title', 'selector', 'exclude_selector', 'button_text', 'success_text', 'tooltip_text' ) as $key ) {
			$rule[ $key ] = self::text( $input[ $key ] );
		}
		foreach ( array( 'icon_enabled', 'is_active', 'analytics_enabled' ) as $key ) {
			$rule[ $key ] = rest_sanitize_boolean( $input[ $key ] );
		}

		$classes = preg_split( '/\s+/', self::text( $input['custom_css_class'] ), -1, PREG_SPLIT_NO_EMPTY );

		$rule['custom_css_class']   = implode( ' ', array_filter( array_map( 'sanitize_html_class', $classes ) ) );
		$rule['button_position']    = self::one_of( $input['button_position'], self::POSITIONS, 'inside_top_right' );
		$rule['copy_as']            = self::one_of( $input['copy_as'], self::COPY_AS, 'text' );
		$rule['image_format']       = self::one_of( $input['image_format'], self::IMAGE_FORMATS, 'png' );
		$rule['icon_position']      = self::one_of( $input['icon_position'], array( 'left', 'right' ), 'left' );
		$rule['icon_key']           = self::one_of( $input['icon_key'], array_keys( Pxlabsc2c_Icons::PATHS ), 'clipboard' );
		$rule['display_conditions'] = Pxlabsc2c_Conditions::sanitize( $input['display_conditions'] );
		$rule['style']              = self::sanitize_style( $input['style'], $visual );

		return $rule;
	}

	/**
	 * Clean the style values of one visual style; anything else is dropped.
	 *
	 * @param mixed  $input  Raw values.
	 * @param string $visual button|icon|cover.
	 *
	 * @return array
	 */
	public static function sanitize_style( $input, $visual ) {
		$input = is_array( $input ) ? $input : array();
		$out   = array();

		foreach ( self::STYLE_FIELDS[ $visual ] as $key => $field ) {
			$is_number = is_array( $field );
			$default   = $is_number ? $field[0] : $field;
			$value     = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? $input[ $key ] : $default;

			if ( $is_number ) {
				$out[ $key ] = is_numeric( $value ) ? (int) max( $field[1], min( $field[2], round( (float) $value ) ) ) : $default;
				continue;
			}

			// An emptied colour stays empty: hover falls back to a darker shade, backgrounds to none.
			$value       = trim( (string) $value );
			$out[ $key ] = '' === $value || preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value ) ? strtolower( $value ) : $default;
		}

		return $out;
	}

	/**
	 * One line of plain text.
	 *
	 * @param mixed $value Raw value.
	 *
	 * @return string
	 */
	private static function text( $value ) {
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	/**
	 * The value when it is allowed, else the fallback.
	 *
	 * @param mixed  $value    Raw value.
	 * @param array  $allowed  Allowed values.
	 * @param string $fallback Fallback.
	 *
	 * @return string
	 */
	private static function one_of( $value, $allowed, $fallback ) {
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}

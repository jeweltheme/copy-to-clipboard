<?php
namespace Pxlabsc2c;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The icon set shared by rules, shortcodes, blocks and widgets.
 */
class Pxlabsc2c_Icons {

	/**
	 * Inner SVG markup per icon key (24x24, stroked).
	 */
	const PATHS = array(
		'clipboard' => '<rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>',
		'copy'      => '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
		'paperclip' => '<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>',
		'link'      => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		'document'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
		'check'     => '<path d="M20 6 9 17l-5-5"/>',
		'eye'       => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
		'click'     => '<path d="m9 9 5 12 1.8-5.2L21 14Z"/><path d="M7.2 2.2 8 5.1M5.1 8l-2.9-.8M14 4.1 12 6M6 12l-1.9 2"/>',
		'lock'      => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
	);

	/**
	 * Full SVG for one icon. Unknown keys fall back to the clipboard.
	 *
	 * @param string $key  Icon key.
	 * @param string $class Extra class.
	 *
	 * @return string
	 */
	public static function svg( $key, $class = '' ) {
		$paths = self::PATHS;
		$inner = isset( $paths[ $key ] ) ? $paths[ $key ] : $paths['clipboard'];

		return '<svg' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
	}

	/**
	 * Every icon as a full SVG, for the scripts.
	 *
	 * @return array<string,string>
	 */
	public static function all() {
		$icons = array();
		foreach ( array_keys( self::PATHS ) as $key ) {
			$icons[ $key ] = self::svg( $key );
		}
		return $icons;
	}
}

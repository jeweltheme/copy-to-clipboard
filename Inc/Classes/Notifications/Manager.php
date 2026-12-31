<?php
namespace COPYTOCLIPBOARD\Inc\Classes\Notifications;

use COPYTOCLIPBOARD\Inc\Classes\Notifications\Base\Data;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notice Manager
 *
 * Pixar Labs <hello@pixarlabs.com>
 */
class Manager extends Data {

	/**
	 * Constructor method
	 *
	 * @author Pixar Labs <hello@pixarlabs.com>
	 */
	public function __construct() {

		// Register Ask_For_Rating Notice.
		$this->register( new Ask_For_Rating() );

		// Register Subscribe Notice .
		$this->register( new Subscribe() );

		// Register What we Collect Notice .
		$this->register( new What_We_Collect() );
	}
}
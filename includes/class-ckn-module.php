<?php
/**
 * Module bootstrap.
 *
 * Coordinates Newsletter sub-systems after Core registration.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Module
 *
 * Entry point for the Newsletter module.
 */
class CKN_Module {

	/**
	 * Singleton instance.
	 *
	 * @var CKN_Module|null
	 */
	private static ?CKN_Module $instance = null;

	/**
	 * Return the singleton instance.
	 *
	 * @return CKN_Module
	 */
	public static function get_instance(): CKN_Module {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		// Intentionally left empty.
	}

	/**
	 * Initialise the module.
	 *
	 * @return void
	 */
	public function init(): void {
		// Register compatibility checks with Core's scanner.
		CKN_Scanner::register_checks();

		// Boot signup form (shortcode, block, AJAX handler).
		CKN_Form::get_instance()->init();

		// Boot archive page.
		CKN_Archive::get_instance()->init();

		// Boot admin interface.
		if ( is_admin() ) {
			CKN_Admin::get_instance()->init();
		}
	}
}
